<?php
/*
  Limbile site-ului: română (limba principală), engleză, franceză, germană, spaniolă.

  Două feluri de texte:
    - textele fixe ale temei (butoane, titluri de secțiuni, mesaje): traduse de
      mână în limbi/en.php, fr.php, de.php, es.php, căutate după textul românesc:
        echo mi_t('Sari la conținut');
    - conținutul (articole, evenimente, categorii, meniu, setările temei):
      tradus automat de modelul muzeului (asistent/traduceri.php) și păstrat în
      tabelul #__muzeu_traduceri. La afișare se ia traducerea doar dacă e făcută
      după ultima modificare a textului românesc; altfel rămâne textul românesc.
        $titlu = mi_tr('articol', $id, 'title', $titluRomanesc);
  Se încarcă cu: require_once JPATH_THEMES . '/muzeulianca/partials/limba.php';
*/

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;

if (function_exists('mi_t')) {
	return;
}

// limbile, in ordinea din bara de sus: cod scurt => [eticheta Joomla, numele in limba ei, numele in romana]
function mi_limbi(): array
{
	return [
		'ro' => ['tag' => 'ro-RO', 'nume' => 'Română', 'ro' => 'română', 'locale' => 'ro_RO'],
		'en' => ['tag' => 'en-GB', 'nume' => 'English', 'ro' => 'engleză', 'locale' => 'en_GB'],
		'fr' => ['tag' => 'fr-FR', 'nume' => 'Français', 'ro' => 'franceză', 'locale' => 'fr_FR'],
		'de' => ['tag' => 'de-DE', 'nume' => 'Deutsch', 'ro' => 'germană', 'locale' => 'de_DE'],
		'es' => ['tag' => 'es-ES', 'nume' => 'Español', 'ro' => 'spaniolă', 'locale' => 'es_ES'],
	];
}

// limba paginii, cod scurt (ro, en, fr, de, es)
function mi_limba(): string
{
	$l = substr(strtolower(Factory::getApplication()->getLanguage()->getTag()), 0, 2);

	return isset(mi_limbi()[$l]) ? $l : 'ro';
}

// un text fix al temei, in limba paginii (daca lipseste din dictionar, ramane in romana)
function mi_t(string $ro): string
{
	static $dict = [];
	$l = mi_limba();
	if ($l === 'ro') {
		return $ro;
	}
	if (!isset($dict[$l])) {
		$f       = dirname(__DIR__) . '/limbi/' . $l . '.php';
		$dict[$l] = is_file($f) ? (require $f) : [];
	}

	return $dict[$l][$ro] ?? $ro;
}

// toate traducerile limbei curente, citite o singura data pe pagina
function mi_traduceri(?string $l = null): array
{
	static $cache = [];
	$l ??= mi_limba();
	if ($l === 'ro') {
		return [];
	}
	if (!isset($cache[$l])) {
		$cache[$l] = [];
		try {
			$db   = Factory::getContainer()->get(DatabaseInterface::class);
			$rows = $db->setQuery('SELECT tip, item_id, camp, text, sursa_hash FROM #__muzeu_traduceri WHERE limba = ' . $db->quote($l))->loadAssocList();
			foreach ($rows as $r) {
				$cache[$l][$r['tip'] . ':' . $r['item_id'] . ':' . $r['camp']] = [$r['text'], $r['sursa_hash']];
			}
		} catch (\Throwable $ex) {
			// tabelul lipseste (limbile nu sunt instalate): site-ul ramane in romana
		}
	}

	return $cache[$l];
}

// a fost aratata pe pagina macar o traducere automata? (pentru nota de sub text)
function mi_automat(bool $marcheaza = false): bool
{
	static $da = false;
	if ($marcheaza) {
		$da = true;
	}

	return $da;
}

// un text de continut in limba paginii: traducerea, daca e la zi cu textul romanesc
function mi_tr(string $tip, int $id, string $camp, ?string $sursa, ?string $l = null): string
{
	$sursa = (string) $sursa;
	$l ??= mi_limba();
	if ($l === 'ro' || trim($sursa) === '') {
		return $sursa;
	}
	// titlurile scurte (meniu, pagini) traduse de mana in dictionar au prioritate
	if ($camp === 'title' && $l === mi_limba() && ($d = mi_t($sursa)) !== $sursa) {
		return $d;
	}
	$r = mi_traduceri($l)[$tip . ':' . $id . ':' . $camp] ?? null;
	if ($r && $r[1] === md5($sursa)) {
		mi_automat(true);

		return $r[0];
	}

	return $sursa;
}

// un articol intreg (din pagina articolului): titlu, text, descriere, textele pozelor
// intoarce true daca textul articolului a fost inlocuit cu traducerea (pentru nota de sub text)
function mi_articol(object $item): bool
{
	if (mi_limba() === 'ro' || empty($item->id)) {
		return false;
	}
	$doc      = Factory::getApplication()->getDocument();
	$vechi    = (string) $item->title;
	$tradus   = false;
	$id = (int) $item->id;
	$item->title = mi_tr('articol', $id, 'title', $item->title);
	// titlul din bara browserului l-a pus deja Joomla, in romana
	if ($item->title !== $vechi && $vechi !== '') {
		$doc->setTitle(str_replace($vechi, $item->title, (string) $doc->getTitle()));
	}
	if (isset($item->metadesc)) {
		$item->metadesc = mi_tr('articol', $id, 'metadesc', $item->metadesc);
	}
	$intro = mi_tr('articol', $id, 'introtext', $item->introtext ?? '');
	$full  = mi_tr('articol', $id, 'fulltext', $item->fulltext ?? '');
	if ($intro !== ($item->introtext ?? '') || $full !== ($item->fulltext ?? '')) {
		$item->introtext = $intro;
		$item->fulltext  = $full;
		$item->text      = HTMLHelper::_('content.prepare', $intro . ($full !== '' ? ' ' . $full : ''), '', 'com_content.article');
		$tradus          = true;
		// stirile, comunicatele (nota cp-nota) si textele legale (mi-legal-limba) au traducerea scrisa de mana,
		// sau raman voit in romana: fara nota „traducere automata” sub text
		if (!preg_match('/class="(cp-nota|mi-legal-limba)"/', $intro)) {
			mi_corp_tradus(true);
		}
	}
	if (!empty($item->metadesc)) {
		$doc->setDescription($item->metadesc);
	}
	if (!empty($item->images)) {
		$img = is_string($item->images) ? json_decode($item->images, true) : (array) $item->images;
		foreach (['image_intro_alt', 'image_fulltext_alt', 'image_intro_caption', 'image_fulltext_caption'] as $k) {
			if (!empty($img[$k])) {
				$img[$k] = mi_tr('articol', $id, $k, $img[$k]);
			}
		}
		$item->images = is_string($item->images) ? json_encode($img, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $img;
	}

	return $tradus;
}

// pagina are textul unui articol tradus automat? (index.php pune atunci nota sub continut)
function mi_corp_tradus(bool $marcheaza = false): bool
{
	static $da = false;
	if ($marcheaza) {
		$da = true;
	}

	return $da;
}

// nota de sub un text tradus automat, cu legatura spre originalul romanesc
function mi_nota_traducere(): string
{
	return '<p class="mt-note" lang="' . mi_limba() . '">' . mi_t('Traducere automată din limba română. Textul original este cel în română.')
		. ' <a href="' . htmlspecialchars(mi_url('ro'), ENT_QUOTES, 'UTF-8') . '" hreflang="ro" lang="ro">' . mi_t('Citește în română') . '</a></p>';
}

/*
  Un text care nu sta in baza de date (inventarul colectiilor, descrierile pozelor
  din albume, numele scanarilor 3D): se cauta dupa text. Daca nu e tradus inca,
  il notam in #__muzeu_texte, iar traducatorul (asistent/traduceri.php) il ia la rand.
*/
function mi_text(?string $ro): string
{
	static $noi = [];
	$ro = (string) $ro;
	$l  = mi_limba();
	if ($l === 'ro' || trim($ro) === '' || !preg_match('/\pL/u', $ro)) {
		return $ro;
	}
	if (($d = mi_t($ro)) !== $ro) {
		return $d;
	}
	$id = crc32($ro);
	$t  = mi_tr('text', $id, 'text', $ro);
	if ($t === $ro && !isset($noi[$id])) {
		if (!$noi) {
			// la sfarsitul paginii, toate textele noi intr-o singura scriere
			register_shutdown_function(static function () use (&$noi) {
				try {
					$db = Factory::getContainer()->get(DatabaseInterface::class);
					$v  = array_map(static fn ($k, $s) => '(' . (int) $k . ', ' . $db->quote($s) . ')', array_keys($noi), $noi);
					$db->setQuery('INSERT IGNORE INTO #__muzeu_texte (id, text) VALUES ' . implode(', ', $v))->execute();
				} catch (\Throwable $ex) {
				}
			});
		}
		$noi[$id] = $ro;
	}

	return $t;
}

// un titlu cunoscut doar dupa text (fir de navigare, titlul paginii): cautat printre titlurile traduse
function mi_titlu(?string $ro): string
{
	$ro = (string) $ro;
	if (mi_limba() === 'ro' || trim($ro) === '') {
		return $ro;
	}
	if (($d = mi_t($ro)) !== $ro) {
		return $d;
	}
	$h = md5($ro);
	foreach (mi_traduceri() as $cheie => [$text, $hash]) {
		if ($hash === $h && str_ends_with($cheie, ':title')) {
			mi_automat(true);

			return $text;
		}
	}

	return mi_t($ro);
}

// pagina de acasa in limba curenta
function mi_acasa(?string $l = null): string
{
	$l ??= mi_limba();

	return Uri::base(true) . ($l === 'ro' ? '/' : '/index.php/' . $l . '/');
}

// un rand de articol citit din baza de date (liste: stiri, povesti): titlul si textele in limba paginii
function mi_rand(object $r): object
{
	if (mi_limba() !== 'ro' && !empty($r->id)) {
		foreach (['title', 'introtext', 'fulltext', 'metadesc'] as $k) {
			if (isset($r->$k)) {
				$r->$k = mi_tr('articol', (int) $r->id, $k, (string) $r->$k);
			}
		}
	}

	return $r;
}

// un camp din setarile temei (program, adresa, textele de pe Acasa), in limba paginii
function mi_param($params, string $nume, string $implicit = ''): string
{
	$sursa = (string) $params->get($nume, $implicit);
	// textele cunoscute (adresa, programul, numele asociatiei) au traducerea facuta de mana in dictionar
	if (($d = mi_t($sursa)) !== $sursa) {
		return $d;
	}

	return mi_tr('param', 0, $nume, $sursa);
}

// adresa paginii curente in alta limba (meniul e comun, deci se schimba doar prefixul /en/, /fr/...)
function mi_url(string $l): string
{
	$baza = Uri::base(true);
	$cale = Uri::getInstance()->getPath();
	$rest = (string) preg_replace('#^' . preg_quote($baza, '#') . '(/index\.php)?#', '', $cale);
	$rest = (string) preg_replace('#^/(' . implode('|', array_keys(mi_limbi())) . ')(?=/|$)#', '', $rest);
	$rest = trim($rest, '/');
	$query = Uri::getInstance()->getQuery();

	if ($l === 'ro') {
		$url = $rest === '' ? $baza . '/' : $baza . '/index.php/' . $rest;
	} else {
		$url = $baza . '/index.php/' . $l . '/' . $rest;
	}

	return $url . ($query ? '?' . $query : '');
}

// lunile si zilele in limba paginii
function mi_luni(bool $scurt = false, ?string $l = null): array
{
	$l ??= mi_limba();
	$lung = [
		'ro' => ['ianuarie', 'februarie', 'martie', 'aprilie', 'mai', 'iunie', 'iulie', 'august', 'septembrie', 'octombrie', 'noiembrie', 'decembrie'],
		'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
		'fr' => ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'],
		'de' => ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'],
		'es' => ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'],
	];
	$abrev = [
		'ro' => ['ian.', 'feb.', 'mar.', 'apr.', 'mai', 'iun.', 'iul.', 'aug.', 'sep.', 'oct.', 'nov.', 'dec.'],
		'en' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
		'fr' => ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'],
		'de' => ['Jan.', 'Feb.', 'März', 'Apr.', 'Mai', 'Juni', 'Juli', 'Aug.', 'Sept.', 'Okt.', 'Nov.', 'Dez.'],
		'es' => ['ene.', 'feb.', 'mar.', 'abr.', 'may.', 'jun.', 'jul.', 'ago.', 'sept.', 'oct.', 'nov.', 'dic.'],
	];

	return ($scurt ? $abrev : $lung)[$l] ?? $lung['ro'];
}

// o data scrisa intreg: "5 mai 2026", "5 May 2026", "5. Mai 2026", "5 de mayo de 2026"
function mi_data_lunga(DateTimeInterface $d, bool $doarLuna = false, ?string $l = null): string
{
	$l ??= mi_limba();
	$luna = mi_luni(false, $l)[(int) $d->format('n') - 1];
	$an   = $d->format('Y');
	if ($doarLuna) {
		return $l === 'es' ? $luna . ' de ' . $an : $luna . ' ' . $an;
	}
	$zi = $d->format('j');

	return match ($l) {
		'de'    => $zi . '. ' . $luna . ' ' . $an,
		'es'    => $zi . ' de ' . $luna . ' de ' . $an,
		default => $zi . ' ' . $luna . ' ' . $an,
	};
}

// zilele saptamanii, de la luni la duminica
function mi_zile(?string $l = null): array
{
	$l ??= mi_limba();

	return [
		'ro' => ['Luni', 'Marți', 'Miercuri', 'Joi', 'Vineri', 'Sâmbătă', 'Duminică'],
		'en' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
		'fr' => ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'],
		'de' => ['Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag'],
		'es' => ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'],
	][$l] ?? [];
}
