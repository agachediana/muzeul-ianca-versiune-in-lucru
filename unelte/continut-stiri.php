<?php
/*
  Știri și Comunicate de presă (textele propuse de Cristian, de aprobat de director)
    - 3 știri scurte în categoria Știri (pagina „Gazeta muzeului”)
    - 3 comunicate de presă în categoria nouă „Comunicate de presă”
  Prima rulare le face pe toate NEPUBLICATE: nu se vede nimic pe site.
  În text, ce trebuie completat de muzeu e scris [DE COMPLETAT DE MUZEU: ...], pe galben.
  Diana le citește în Administrare > Conținut > Articole, completează sau șterge
  fiecare [DE COMPLETAT DE MUZEU: ...] și apoi rulează scriptul cu --publica.

  Folosire (din folderul Joomla, ca pagini-noi.php):
    php continut-stiri.php C:\xampp\htdocs\joomla             face articolele (nepublicate)
    php continut-stiri.php C:\xampp\htdocs\joomla --publica   publică ce e gata
    php continut-stiri.php C:\xampp\htdocs\joomla --publica obiectul-lunii-caruta-braileana
                                                              publică doar articolele numite
  La --publica: „[DE COMPLETAT DE MUZEU: data publicării]” devine data de azi; un articol
  în care a rămas alt [DE COMPLETAT ...] NU se publică (scriptul spune care și de ce).
  Pagina „Comunicate de presă” primește lista comunicatelor publicate doar dacă e goală.
  Se poate rula de mai multe ori: un articol care există deja nu se rescrie.

  Fișierul e generat din lane-tools/pasi/20-stiri-texte.js (node 20-stiri.cjs --php ...),
  aceleași texte ca în copia statică și în FINAL/continut/stiri.
*/

const _JEXEC = 1;
define('JPATH_BASE', rtrim($argv[1], '\\/'));
require_once JPATH_BASE . '/includes/defines.php';
require_once JPATH_BASE . '/includes/framework.php';

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Category;
use Joomla\CMS\Table\Content;
use Joomla\CMS\Table\Menu;
use Joomla\Database\DatabaseInterface;

$container = Factory::getContainer();
$container->alias('session', 'session.cli')
	->alias('JSession', 'session.cli')
	->alias(\Joomla\CMS\Session\Session::class, 'session.cli')
	->alias(\Joomla\Session\Session::class, 'session.cli')
	->alias(\Joomla\Session\SessionInterface::class, 'session.cli');
Factory::$application = $container->get(\Joomla\Console\Application::class);
$db    = $container->get(DatabaseInterface::class);
$one   = static fn (string $sql) => $db->setQuery($sql)->loadResult();
$user  = (int) $one('SELECT id FROM #__users ORDER BY id LIMIT 1');
$stage = (int) $one('SELECT id FROM #__workflow_stages WHERE `default` = 1 AND workflow_id = 1');
$now   = Factory::getDate()->toSql();

$publica = in_array('--publica', $argv, true);
$numite  = array_values(array_filter(array_slice($argv, 2), static fn ($a) => $a !== '--publica'));

// [alias, titlu, text, poza, text alternativ]
$stiri = [
	['obiectul-lunii-caruta-braileana', 'Obiectul lunii: căruța brăileană', '<p>În Depozitul de unelte al muzeului (Corpul D) sunt păstrate căruțe tradiționale pictate, cu motive specifice regiunii, alături de un car, pluguri și alte unelte din zona de câmpie a Brăilei. Căruța brăileană din colecție este obiectul lunii. A fost scanată 3D: în Galerii foto, la Scanări 3D, o puteți întoarce pe toate părțile, ca și cum ați fi lângă ea. La muzeu o găsiți de marți până duminică, între 10:00 și 14:00.</p>', 'images/muzeu/scanari-3d/19-caruta-braileana.jpg', 'Căruța brăileană, scanată 3D'],
	['31-de-obiecte-in-3d', '31 de obiecte pot fi întoarse pe toate părțile, în 3D', '<p>În Galerii foto, la Scanări 3D, sunt 31 de obiecte din colecțiile muzeului, scanate 3D. Fiecare poate fi întors pe toate părțile și privit din orice unghi. La fiecare colecție, tabul „Obiecte 3D” arată scanările obiectelor din inventarul ei: la Etnografie sunt 25. Scanările poartă mențiunea © INP, cimec și sunt publicate sub licența CC BY 4.0.</p>', 'images/muzeu/scanari-3d/11-galeata-mica-apa.jpg', 'Obiect din colecție, scanat 3D'],
	['site-ul-muzeului-mai-usor-de-folosit', 'Site-ul muzeului, mai ușor de folosit', '<p>Site-ul Muzeului Ianca se poate citi acum în cinci limbi: română, engleză, franceză, germană și spaniolă. Asistentul „Întreabă muzeul” răspunde pe loc la întrebări despre program, adresă, bilete, evenimente și colecții, doar din paginile site-ului. În panoul Accesibilitate găsiți un font ușor de citit și un mod dislexie. Fiecare dintre cele patru corpuri ale muzeului are acum pagina lui, cu textul, fotografiile și turul virtual.</p>', '', ''],
];
// [alias, titlu, text, descriere]
$comunicate = [
	['muzeul-ianca-are-un-site-nou', 'Muzeul Ianca are un site nou, în cinci limbi, cu tur virtual și obiecte 3D', '<p class="cp-sub"><strong>Vizitatorii pot afla programul, pot cumpăra bilete online și pot explora cele patru corpuri ale muzeului înainte de a veni la Ianca.</strong></p><p class="cp-data">Ianca, <mark class="de-completat">[DE COMPLETAT DE MUZEU: data publicării]</mark></p><p>Muzeul Ianca, din județul Brăila, lansează noul său site, care se poate citi în română, engleză, franceză, germană și spaniolă. Pe site se găsesc turul virtual 360° al muzeului, 31 de obiecte scanate 3D care pot fi întoarse pe toate părțile, catalogul colecțiilor, cu 222 de exponate, și arhiva evenimentelor muzeului, cu 30 de articole.</p><p>Fiecare dintre cele patru corpuri ale muzeului are acum pagina lui: Corpul A, cu Secția Artă și Expoziții Temporare; Corpul B, cu Biserica, Armata, Școala și Viața Satului; Corpul C, casa țărănească strămutată din satul Oprișenești; Corpul D, Depozitul de unelte. Fiecare pagină are textul, fotografiile și turul virtual al clădirii.</p><p>Pagina „Vizită și bilete” arată programul pe zile, traseul vizitei și harta, iar biletele se pot cumpăra online. Asistentul „Întreabă muzeul” răspunde pe loc la întrebări despre program, adresă, bilete, evenimente și colecții, folosind doar informațiile de pe site. Panoul Accesibilitate oferă, între altele, un font ușor de citit și un mod dislexie.</p><p>Adresa site-ului: <mark class="de-completat">[DE COMPLETAT DE MUZEU: adresa site-ului la lansare]</mark>.</p><h2>Despre Muzeul Ianca</h2><p>Muzeul Ianca, din strada Gării nr. 9, orașul Ianca, județul Brăila, a fost deschis la 1 decembrie 1999 de prof. Ion M. Bărbuceanu și este acreditat de Ministerul Culturii prin O.M.C.C.P.N. nr. 2465/03.11.2009.</p><p>Muzeul este administrat de Asociația cultural-istorică „Muzeul” Ianca, organizație neguvernamentală cu statut de utilitate publică din 2014.</p><h2>Contact pentru presă</h2><p>Telefon: <a href="tel:0723609033">0723 609 033</a><br>E-mail: <a href="mailto:iancamuzeul@yahoo.ro">iancamuzeul@yahoo.ro</a><br>Persoana de contact: <mark class="de-completat">[DE COMPLETAT DE MUZEU: numele persoanei de contact pentru presă]</mark><br>Program de vizitare: de marți până duminică, între 10:00 și 14:00; luni închis.</p>', 'Vizitatorii pot afla programul, pot cumpăra bilete online și pot explora cele patru corpuri ale muzeului înainte de a veni la Ianca.'],
	['muzeul-ianca-la-27-de-ani', 'Muzeul Ianca, la 27 de ani de la deschidere', '<p class="cp-sub"><strong>La 1 decembrie 1999, prof. Ion M. Bărbuceanu deschidea oficial muzeul din orașul Ianca.</strong></p><p class="cp-data">Ianca, <mark class="de-completat">[DE COMPLETAT DE MUZEU: data publicării]</mark></p><p>Pe 1 decembrie 2026 se împlinesc 27 de ani de la deschiderea oficială a Muzeului Ianca. Muzeul a fost deschis la 1 decembrie 1999 de prof. Ion M. Bărbuceanu, în prezența prof. univ. dr. Ionel Cândea, directorul Muzeului Brăilei „Carol I”, a comandorului Sandache Paul, directorul Muzeului Național al Aviației Române, și a unor personalități județene și locale.</p><p>Drumul muzeului a început în 1995, când Consiliul Local al orașului Ianca a aprobat deschiderea unui muzeu în localul Școlii nr. 1 (HCL 45/21 dec. 1995). În 1998, muzeul a primit clădirea din strada Gării nr. 9. În 2003, Ministerul Culturii și Cultelor a aprobat înființarea instituției culturale „Muzeul Ianca”, iar în 2009 muzeul a fost acreditat prin ordinul ministrului nr. 2465 din 3 noiembrie 2009.</p><p>În anii 2011 și 2012, o casă țărănească din satul Oprișenești a fost strămutată în curtea muzeului, cu sprijinul specialiștilor de la Secția Etnografie a Muzeului Brăilei „Carol I”. În 2014, Asociației cultural-istorice „Muzeul” Ianca, care administrează muzeul, i s-a recunoscut statutul de asociație de utilitate publică, prin Hotărârea nr. 613 din 23 iulie 2014.</p><p>Astăzi, muzeul are patru corpuri de clădire și păstrează obiecte de uz casnic, unelte, costume populare, documente de istorie locală și o colecție de istoria aviației. Coordonator și muzeograf voluntar, de la înființare până azi, este prof. Ion M. Bărbuceanu.</p><p><mark class="de-completat">[DE COMPLETAT DE MUZEU: ce se întâmplă la muzeu de 1 decembrie 2026, dacă muzeul pregătește ceva; altfel rândul se șterge]</mark></p><h2>Despre Muzeul Ianca</h2><p>Muzeul Ianca, din strada Gării nr. 9, orașul Ianca, județul Brăila, a fost deschis la 1 decembrie 1999 de prof. Ion M. Bărbuceanu și este acreditat de Ministerul Culturii prin O.M.C.C.P.N. nr. 2465/03.11.2009.</p><p>Muzeul este administrat de Asociația cultural-istorică „Muzeul” Ianca, organizație neguvernamentală cu statut de utilitate publică din 2014.</p><h2>Contact pentru presă</h2><p>Telefon: <a href="tel:0723609033">0723 609 033</a><br>E-mail: <a href="mailto:iancamuzeul@yahoo.ro">iancamuzeul@yahoo.ro</a><br>Persoana de contact: <mark class="de-completat">[DE COMPLETAT DE MUZEU: numele persoanei de contact pentru presă]</mark><br>Program de vizitare: de marți până duminică, între 10:00 și 14:00; luni închis.</p>', 'La 1 decembrie 1999, prof. Ion M. Bărbuceanu deschidea oficial muzeul din orașul Ianca.'],
	['din-arhiva-2019-muzeul-ianca-promotor-al-traditiei-locale', 'Din arhivă, 2019: proiectul „Muzeul Ianca, promotor al tradiției locale” și cei 20 de ani ai muzeului', '<p class="cp-sub"><strong>Text alcătuit din articolele publicate pe site în 2019. Datele sunt cele originale: nu anunță un eveniment nou.</strong></p><p class="cp-data">Ianca, <mark class="de-completat">[DE COMPLETAT DE MUZEU: data publicării]</mark></p><p>În 2019, anul în care împlinea 20 de ani de la înființare, Muzeul Ianca a desfășurat proiectul „Muzeul Ianca, promotor al tradiției locale”, gândit de prof. Ion M. Bărbuceanu și finanțat de Consiliul Județean Brăila, în parteneriat cu Secția Etnografie a Muzeului Brăilei „Carol I”.</p><p>Vineri, 9 august 2019, în cadrul proiectului a avut loc evenimentul „Vremuri de altădată”, la aniversarea a 20 de ani a muzeului. Partenerii proiectului au fost Parohia „Sf. Ioan Botezătorul” Ianca I, Liceul Teoretic „Constantin Angelescu”, Biblioteca comunală Mircea Vodă și Muzeul Brăilei „Carol I”.</p><p>La 1 noiembrie 2019, site-ul muzeului anunța încheierea proiectului, printr-o festivitate la care au luat parte reprezentanți ai Consiliului Județean Brăila, ai Muzeului Brăilei „Carol I”, ai Liceului Teoretic „C. Angelescu” Ianca și ai C. D. I. Brăila, elevi ai liceului și părinți ai acestora. Prof. Ion Bărbuceanu a mulțumit celor implicați în proiect prin plachete și medalii, prof. Maria Radu a susținut un recital de muzică populară, iar invitații au vizitat expoziția „Lucruri vechi la vremuri noi”.</p><p>Pe 15 noiembrie 2019, muzeul a găzduit lansarea cărții „Muzeul Ianca, promotor al tradiției locale”, de Ion M. Bărbuceanu și Brîndușa Ilie (Editura Lucas, Brăila), și a cărții „Pe trepte”, de Viorel Mortu.</p><p>Vineri, 29 noiembrie 2019, muzeul a fost sărbătorit pentru cei 20 de ani de la înființare, cu un mic spectacol susținut de actrița Vanesa Radu, solista de muzică populară Maria Radu și Viorica Vasile, elevă la Liceul Teoretic „Constantin Angelescu”. Vicepreședintele Consiliului Județean Brăila, domnul Epureanu Ionel, a înmânat diplome de recunoștință celor care au sprijinit muzeul de-a lungul timpului, începând cu fondatorul acestuia, prof. Ion M. Bărbuceanu.</p><p>Articolele originale, pe site:</p><ul><li><a href="index.php/stiri-si-evenimente/evenimente/vremuri-de-altadata-la-aniversarea-a-20-de-ani-a-muzeului">„Vremuri de altădată” la aniversarea a 20 de ani a muzeului (9 august 2019)</a></li><li><a href="index.php/stiri-si-evenimente/evenimente/muzeul-ianca-promotor-al-traditiei-locale">„Muzeul Ianca, promotor al tradiției locale” (1 noiembrie 2019)</a></li><li><a href="index.php/stiri-si-evenimente/evenimente/lansare-de-carte-la-muzeul-ianca">Lansare de carte la Muzeul Ianca (15 noiembrie 2019)</a></li><li><a href="index.php/stiri-si-evenimente/evenimente/muzeul-ianca-la-ceas-aniversar">Muzeul Ianca la ceas aniversar (29 noiembrie 2019)</a></li></ul><h2>Despre Muzeul Ianca</h2><p>Muzeul Ianca, din strada Gării nr. 9, orașul Ianca, județul Brăila, a fost deschis la 1 decembrie 1999 de prof. Ion M. Bărbuceanu și este acreditat de Ministerul Culturii prin O.M.C.C.P.N. nr. 2465/03.11.2009.</p><p>Muzeul este administrat de Asociația cultural-istorică „Muzeul” Ianca, organizație neguvernamentală cu statut de utilitate publică din 2014.</p><h2>Contact pentru presă</h2><p>Telefon: <a href="tel:0723609033">0723 609 033</a><br>E-mail: <a href="mailto:iancamuzeul@yahoo.ro">iancamuzeul@yahoo.ro</a><br>Persoana de contact: <mark class="de-completat">[DE COMPLETAT DE MUZEU: numele persoanei de contact pentru presă]</mark><br>Program de vizitare: de marți până duminică, între 10:00 și 14:00; luni închis.</p>', 'Text alcătuit din articolele publicate pe site în 2019. Datele sunt cele originale: nu anunță un eveniment nou.'],
];

// o categorie de articole, creata daca lipseste (ca in pagini-noi-2.php)
$categorie = static function (string $alias, string $titlu, string $descriere) use ($db, $one, $user): int {
	$id = (int) $one("SELECT id FROM #__categories WHERE extension = 'com_content' AND alias = " . $db->quote($alias));
	if ($id) {
		return $id;
	}
	$c = new Category($db);
	$c->setLocation(1, 'last-child');
	$c->bind([
		'title' => $titlu, 'alias' => $alias, 'extension' => 'com_content', 'published' => 1, 'access' => 1,
		'language' => '*', 'description' => $descriere, 'params' => '{"category_layout":"","image":"","image_alt":""}',
		'metadata' => '{"author":"","robots":""}', 'created_user_id' => $user,
	]);
	if (!$c->check() || !$c->store()) {
		exit('EROARE categorie ' . $titlu . ': ' . $c->getError() . "\n");
	}
	$c->rebuildPath($c->id);
	echo "categorie noua: $titlu (#{$c->id})\n";

	return (int) $c->id;
};

// un articol NEPUBLICAT, creat daca lipseste; daca exista deja nu se atinge (poate a fost corectat)
$articol = static function (int $cat, string $alias, string $titlu, string $text, string $img, string $alt, string $desc) use ($db, $one, $user, $stage, $now): int {
	$id = (int) $one('SELECT id FROM #__content WHERE catid = ' . $cat . ' AND alias = ' . $db->quote($alias));
	if ($id) {
		echo "exista deja #$id: $titlu (nu se schimba)\n";

		return $id;
	}
	$imgs = ($img && is_file(JPATH_BASE . '/' . $img)) ? ['image_intro' => $img, 'image_intro_alt' => $alt, 'image_fulltext' => $img, 'image_fulltext_alt' => $alt] : [];
	$t = new Content($db);
	$t->bind([
		'title' => $titlu, 'alias' => $alias, 'introtext' => $text, 'fulltext' => '', 'catid' => $cat, 'state' => 0,
		'access' => 1, 'language' => '*', 'images' => json_encode($imgs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
		'attribs' => '{}', 'created' => $now, 'created_by' => $user, 'publish_up' => $now, 'urls' => '{}', 'metadata' => '{}',
		'metakey' => '', 'metadesc' => $desc,
	]);
	if (!$t->check() || !$t->store()) {
		exit('EROARE ' . $titlu . ': ' . $t->getError() . "\n");
	}
	if (!$one("SELECT item_id FROM #__workflow_associations WHERE extension = 'com_content.article' AND item_id = " . (int) $t->id)) {
		$o = (object) ['item_id' => (int) $t->id, 'stage_id' => $stage, 'extension' => 'com_content.article'];
		$db->insertObject('#__workflow_associations', $o);
	}
	echo "creat (nepublicat) #{$t->id}: $titlu\n";

	return (int) $t->id;
};

$catStiri = (int) $one("SELECT id FROM #__categories WHERE extension = 'com_content' AND alias = 'stiri'");
if (!$catStiri) {
	exit("EROARE: nu gasesc categoria Știri (alias stiri)\n");
}
$catCom = $categorie('comunicate-presa', 'Comunicate de presă', '<p>Comunicatele de presă ale Muzeului Ianca, pentru jurnaliști.</p>');

$ids = [];
foreach ($stiri as $k => [$alias, $titlu, $text, $img, $alt]) {
	$ids[] = [$articol($catStiri, $alias, $titlu, $text, $img, $alt, ''), $alias, $k, false];
}
foreach ($comunicate as $k => [$alias, $titlu, $text, $desc]) {
	$ids[] = [$articol($catCom, $alias, $titlu, $text, '', '', $desc), $alias, $k, true];
}

if (!$publica) {
	echo "gata: articolele sunt nepublicate. Dupa aprobare: php continut-stiri.php <folder> --publica\n";
	exit;
}

// --publica: data de azi in locul datei de completat, apoi publicare daca nu mai e nimic de completat
$luni = ['ianuarie', 'februarie', 'martie', 'aprilie', 'mai', 'iunie', 'iulie', 'august', 'septembrie', 'octombrie', 'noiembrie', 'decembrie'];
$azi  = Factory::getDate('now', Factory::getApplication()->get('offset', 'Europe/Bucharest'));
$data = (int) $azi->format('j', true) . ' ' . $luni[(int) $azi->format('n', true) - 1] . ' ' . $azi->format('Y', true);
$publicate = [];
foreach ($ids as [$id, $alias, $k, $eCom]) {
	if ($numite && !in_array($alias, $numite, true)) {
		continue;
	}
	$t = new Content($db);
	$t->load($id);
	if ((int) $t->state === 1) {
		echo "deja publicat #$id: {$t->title}\n";
		if ($eCom) {
			$publicate[] = $t;
		}
		continue;
	}
	$text = preg_replace('#<mark class="de-completat">\[DE COMPLETAT DE MUZEU: data publicării\]</mark>|\[DE COMPLETAT DE MUZEU: data publicării\]#u', $data, $t->introtext . $t->fulltext);
	if (str_contains($text, '[DE COMPLETAT')) {
		preg_match_all('/\[DE COMPLETAT DE MUZEU: ([^\]]*)\]/u', $text, $m);
		echo "NU se publica #$id: {$t->title}: mai are de completat: " . implode('; ', $m[1]) . "\n";
		continue;
	}
	$t->introtext  = $text;
	$t->fulltext   = '';
	$t->state      = 1;
	// ordinea din gazeta: prima stire e cea mai noua (articolul principal, cu poza)
	$t->publish_up = Factory::getDate('now -' . $k . ' minutes')->toSql();
	if (!$t->store()) {
		exit('EROARE la publicare ' . $t->title . ': ' . $t->getError() . "\n");
	}
	echo "publicat #$id: {$t->title}\n";
	if ($eCom) {
		$publicate[] = $t;
	}
}

if ($publicate) {
	// un element de meniu ascuns pentru categoria comunicatelor, ca adresele sa fie index.php/comunicate/<alias>
	$m = (int) $one("SELECT id FROM #__menu WHERE client_id = 0 AND alias = 'comunicate' AND published >= 0");
	if (!$m) {
		$mm = new Menu($db);
		$mm->bind([
			'menutype' => 'altepagini', 'title' => 'Comunicate de presă (lista)', 'alias' => 'comunicate', 'type' => 'component',
			'link' => 'index.php?option=com_content&view=category&layout=blog&id=' . $catCom,
			'component_id' => (int) $one("SELECT extension_id FROM #__extensions WHERE element = 'com_content' AND type = 'component'"),
			'published' => 1, 'access' => 1, 'language' => '*', 'client_id' => 0, 'browserNav' => 0,
			'params' => $one('SELECT params FROM #__menu WHERE id = 104'), 'img' => '', 'template_style_id' => 0,
		]);
		$mm->setLocation(1, 'last-child');
		if (!$mm->check() || !$mm->store()) {
			exit('EROARE meniu comunicate: ' . $mm->getError() . "\n");
		}
		$mm->rebuildPath($mm->id);
		echo "meniu ascuns nou: Comunicate de presă (lista) (#{$mm->id})\n";
	}
	// pagina Comunicate de presă (Despre): lista, doar daca pagina e inca goala
	$pag = (int) $one("SELECT id FROM #__content WHERE alias = 'comunicate-de-presa' AND state = 1 ORDER BY id LIMIT 1");
	if ($pag) {
		$p = new Content($db);
		$p->load($pag);
		if (trim(strip_tags($p->introtext . $p->fulltext)) === '') {
			$li = '';
			foreach ($publicate as $c) {
				$li .= '<li><a href="index.php/comunicate/' . htmlspecialchars($c->alias, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($c->title, ENT_QUOTES, 'UTF-8') . '</a></li>';
			}
			$p->introtext = '<p>Comunicatele de presă ale Muzeului Ianca, pentru jurnaliști.</p><ul>' . $li . '</ul>'
				. '<p>Contact pentru presă: <a href="tel:0723609033">0723 609 033</a>, <a href="mailto:iancamuzeul@yahoo.ro">iancamuzeul@yahoo.ro</a></p>';
			$p->store();
			echo "pagina Comunicate de presă: lista cu " . count($publicate) . " comunicate\n";
		} else {
			echo "pagina Comunicate de presă are deja text: nu se schimba (legaturile se pun de mana)\n";
		}
	}
}
echo "gata\n";
