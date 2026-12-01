<?php
/*
  Locurile exacte de pe site spre care asistentul poate trimite vizitatorul,
  fiecare cu adresa ei (pana la sectiunea din pagina) si eticheta butonului:
    - cele 4 cladiri (Corpurile muzeului, #corp-a ... #corp-d)
    - turul virtual al fiecarei cladiri (Tur virtual, #tour-0 ... #tour-3; turul porneste singur)
    - albumele foto, pe cladiri (Galerii foto, #gal-corp-A ...), cu descrierile pozelor
    - fiecare obiect din inventarul colectiilor (Etnografie, Arta), ca asistentul sa
      poata spune „da, avem ștergare” si sa duca vizitatorul la lista deja filtrata
      (?cauta=ștergar#inventar)
    - fiecare obiect scanat 3D (Galerii foto, #model-1 ...)
  Textele sunt in romana; in celelalte limbi se adauga si traducerea lor (mi_text),
  ca sa se gaseasca si „towel” sau „Handtuch”.

  Intoarce bucati in acelasi format ca cele din pagini:
    ['titlu', 'adresa', 'text', 'eticheta', 'tip' => 'loc' | 'inventar', 'colectie', 'obiect']
*/

defined('_JEXEC') or die;

require_once __DIR__ . '/limba.php';

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;

return static function ($params): array {
	$menu = Factory::getApplication()->getMenu();
	// adresa unei pagini din meniu (elementul cu legatura, nu titlul de grup cu acelasi alias)
	$link = static function (string $alias, string $sufix = '') use ($menu): string {
		foreach ($menu->getItems('alias', $alias) as $it) {
			if ($it->link !== '' && $it->type === 'component') {
				return Route::_('index.php?Itemid=' . $it->id) . $sufix;
			}
		}

		return '';
	};
	// textul in romana si, pe site-ul strain, si tradus (pentru cautare)
	$dublu = static fn (string $ro) => mi_limba() === 'ro' ? $ro : $ro . ' / ' . mi_text($ro);
	$img   = JPATH_ROOT . '/images/muzeu';
	$out   = [];

	// pozele unui folder cu descrierile lor, in aceeasi ordine ca pe pagina Galerii foto
	$poze = static function (string $folder) use ($img): array {
		$dir = $img . '/' . $folder;
		if (!is_dir($dir)) {
			return [];
		}
		$desc = [];
		if (is_file($dir . '/descrieri.txt')) {
			foreach (file($dir . '/descrieri.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $r) {
				if (str_contains($r, '=')) {
					[$f, $d] = explode('=', $r, 2);
					$desc[trim($f)] = trim($d);
				}
			}
		}
		$fisiere = glob($dir . '/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}', GLOB_BRACE) ?: [];
		natcasesort($fisiere);
		$r = [];
		foreach ($fisiere as $f) {
			$b   = basename($f);
			$n   = trim(preg_replace('/[\s._-]+/', ' ', preg_replace('/^\d+[\s._-]*/', '', pathinfo($b, PATHINFO_FILENAME))));
			$r[] = $desc[$b] ?? ($n !== '' ? mb_strtoupper(mb_substr($n, 0, 1)) . mb_substr($n, 1) : '');
		}

		return $r;
	};

	/*
	  paginile principale ale site-ului, ca locuri: la „ce povesti ale locului exista?”
	  sau „vreau sa vad evenimentele” butonul duce la pagina potrivita, nu la un articol oarecare.
	  Povestile vin cu titlurile lor, ca asistentul sa le poata numi.
	*/
	$titluri = static function (int $cat): array {
		$db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
		try {
			return $db->setQuery($db->getQuery(true)->select('title')->from('#__content')->where('catid = ' . $cat)->where('state = 1')->order('publish_up DESC'), 0, 20)->loadColumn() ?: [];
		} catch (\RuntimeException $e) {
			return [];
		}
	};
	$povesti = array_map('mi_titlu', $titluri(11));
	$pagini  = [
		['povesti-ale-locului', 'Povești ale locului', 'Povești ale locului: amintiri, scrisori, interviuri și filme cu oamenii care au făcut muzeul (profesori, aviatori, preoți, muzeografi, oameni ai locului).' . ($povesti ? ' Poveștile de pe site: ' . implode('; ', $povesti) . '.' : '')],
		['istoric', 'Istoric muzeu', 'Istoricul muzeului: repere de la 1833 până azi, din vitrinele școlii până la muzeul de acum.'],
		['evenimente', 'Evenimente', 'Evenimentele muzeului: lecții de istorie, școli de vară, expoziții, lansări de carte, sărbători ale comunității, cu fotografii.'],
		['stiri', 'Știri', 'Știrile muzeului: noutăți și anunțuri.'],
		['vizita', 'Vizită și bilete', 'Vizită și bilete: program, adresă, cum ajungeți la muzeu și cumpărarea biletelor online.'],
		['contact', 'Contact', 'Contact: telefonul și e-mailul muzeului, formularul de mesaje și harta.'],
		['oamenii-muzeului', 'Oamenii muzeului', 'Oamenii muzeului: cei care au întemeiat și îngrijesc muzeul.'],
		['asociatia', 'Asociația „Muzeul” Ianca', 'Asociația cultural-istorică „Muzeul” Ianca, organizația care administrează muzeul.'],
		['sustine-muzeul', 'Susține muzeul', 'Susține muzeul: cum puteți ajuta muzeul (donații, obiecte, voluntariat).'],
		// paginile noi (DECIZII-FABLE 1, 2, 4, 5); apar doar daca pagina exista in meniu
		// (acelasi text ca in asistent/test-fara-model/pagini-noi.js)
		['confidentialitate', 'Politica de confidențialitate', 'Politica de confidențialitate: ce date personale prelucrează site-ul și de ce, cookie-urile, mesajele trimise din formular, asistentul, cât timp se păstrează datele și drepturile dumneavoastră.'],
		['accesibilitate', 'Declarație de accesibilitate', 'Declarația de accesibilitate: cât de accesibil este site-ul, panoul Accesibilitate (mărimea textului, contrast ridicat, mod dislexie și altele), ce nu merge încă și cui scrieți dacă nu puteți folosi site-ul.'],
		['comunicate-de-presa', 'Comunicate de presă', 'Comunicate de presă: textele oficiale ale muzeului pentru jurnaliști.'],
		['muzeul-pe-scurt', 'Muzeul pe scurt', 'Muzeul pe scurt: albumul aniversar al muzeului, o carte de 52 de pagini de răsfoit pe site, filă cu filă, sau de descărcat ca PDF.'],
	];
	foreach ($pagini as [$alias, $nume, $text]) {
		if ($u = $link($alias)) {
			$out[] = ['tip' => 'loc', 'titlu' => 'Pagina ' . $nume, 'adresa' => $u, 'eticheta' => mi_t('Pagina') . ' · ' . mi_titlu($nume), 'text' => $dublu($text)];
		}
	}

	/*
	  sectiunea Bilete de pe Vizită și bilete (#bilete), din aceeasi sursa ca pagina
	  (partials/bilete-text.html): retur, cine vinde, nemulțumiri. Fara intrebarile pentru muzeu
	  (data-muzeu), care nu apar nici pe site. (la fel in asistent/test-fara-model/pagini-noi.js)
	*/
	$fb = __DIR__ . '/bilete-text.html';
	if (is_file($fb) && ($u = $link('vizita', '#bilete'))) {
		$linii = array_filter(array_map('trim', preg_split('/\R/u', (string) $params->get('preturi', ''))), static fn ($x) => str_contains($x, ':'));
		$h = (string) preg_replace('/<!--[\s\S]*?-->/', '', (string) file_get_contents($fb));
		$h = str_replace('{{PRETURI}}', implode('', array_map(static fn ($x) => '<p>' . $x . '</p>', $linii)), $h);
		$h = (string) preg_replace('/<(\w+)\b[^>]*\sdata-muzeu\b[^>]*>[\s\S]*?<\/\1>/', '', $h);
		$h = (string) preg_replace('/\{\{[^}]*\}\}/', '', $h);
		$h = (string) preg_replace('/<\/(td|th)>/', '; ', $h);
		$h = (string) preg_replace('/<[^>]+>/', ' ', (string) preg_replace('/<\/(p|li|tr|h[1-6]|caption|dt|dd)>/', "\u{1}", $h));
		$h = html_entity_decode($h, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$h = (string) preg_replace('/\s+/u', ' ', $h);
		$h = (string) preg_replace('/\s*;\s*\x{1}/u', "\u{1}", $h);
		$h = (string) preg_replace('/([^.!?:…\s])\s*\x{1}/u', '$1. ', $h);
		$h = (string) preg_replace('/\s*\x{1}/u', ' ', $h);
		$h = trim((string) preg_replace('/ ([.,;:])/', '$1', (string) preg_replace('/\s+/u', ' ', $h)));
		$h = (string) preg_replace('/^Proiect de text, în curs de aprobare de către muzeu\.\s*/u', '', $h);
		$out[] = ['tip' => 'loc', 'titlu' => 'Vizită și bilete · Bilete', 'adresa' => $u, 'eticheta' => mi_t('Vizită și bilete') . ' · ' . mi_t('Bilete'), 'text' => $dublu('Biletele muzeului. ' . $h)];
	}

	// cladirile si tururile lor
	foreach ((require __DIR__ . '/sectiuni.php') as $i => $s) {
		$c = $s['corp'];
		if ($u = $link('corpurile-muzeului', '#corp-' . strtolower($c))) {
			$out[] = [
				'tip' => 'loc', 'titlu' => 'Corpul ' . $c . ' · ' . $s['titlu'], 'adresa' => $u,
				'eticheta' => mi_t('Corpul') . ' ' . $c . ' · ' . mi_t($s['titlu']),
				'text' => "Corpul {$c} al muzeului (clădirea {$c}, zona {$c}): {$s['titlu']}. {$s['text']} Pe pagina Corpurile muzeului sunt fotografii și descrierea clădirii.",
			];
		}
		if (trim((string) $params->get('tur' . ($i + 1))) !== '' && ($u = $link('tur-virtual', '#tour-' . $i))) {
			$out[] = [
				'tip' => 'loc', 'titlu' => 'Tur virtual 360° · Corpul ' . $c, 'adresa' => $u,
				'eticheta' => mi_t('Tur virtual 360°') . ' · ' . mi_t('Corpul') . ' ' . $c,
				'text' => "Turul virtual 360° al Corpului {$c} ({$s['titlu']}): plimbare virtuală prin sălile clădirii {$c}, din orice loc; se deschide pe tot ecranul. Zona: {$s['titlu']}. {$s['text']}",
			];
		}
	}

	// albumele foto, cu descrierile pozelor (ca sa se gaseasca „avion”, „icoana”...)
	foreach ((require __DIR__ . '/albume.php') as $folder => $a) {
		$descrieri = array_filter($poze('albume/' . $folder));
		if (!$descrieri || !($u = $link('galerii-foto', '#gal-corp-' . $a['corp']))) {
			continue;
		}
		$out[] = [
			'tip' => 'loc', 'titlu' => 'Album foto: ' . $a['titlu'], 'adresa' => $u,
			'eticheta' => mi_t('Albumele foto') . ' · ' . mi_text($a['titlu']),
			'text' => "Album foto „{$a['titlu']}” (Corpul {$a['corp']}), " . count($descrieri) . ' fotografii: ' . $dublu(implode('; ', $descrieri)) . '.',
		];
	}

	// inventarul colectiilor: cate o bucata pe obiect
	foreach (['etnografie' => 'Etnografie', 'arta' => 'Artă'] as $alias => $nume) {
		$f = $img . '/galerii/' . $alias . '/inventar.txt';
		if (!is_file($f) || !($pagina = $link($alias))) {
			continue;
		}
		foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $obiect) {
			$obiect = trim($obiect);
			$out[]  = [
				'tip' => 'inventar', 'colectie' => $nume, 'obiect' => $obiect, 'titlu' => $obiect,
				'adresa' => $pagina, 'eticheta' => mi_t($nume),
				'text' => "Obiect din inventarul colecției {$nume} a muzeului: " . $dublu($obiect) . '.',
			];
		}
	}

	// obiectele scanate 3D, in ordinea de pe pagina (id-urile #model-1, #model-2...)
	foreach ($poze('scanari-3d') as $k => $nume) {
		if ($nume === '' || !($u = $link('galerii-foto', '#model-' . ($k + 1)))) {
			continue;
		}
		$out[] = [
			'tip' => 'loc', 'titlu' => 'Scanare 3D: ' . $nume, 'adresa' => $u,
			'eticheta' => mi_t('Scanări 3D') . ' · ' . mi_text($nume),
			'text' => 'Obiect scanat 3D, care se poate roti pe toate părțile pe pagina Galerii foto: ' . $dublu($nume) . '.',
		];
	}

	return $out;
};
