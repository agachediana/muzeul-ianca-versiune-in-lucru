<?php
/*
  Paginile din a doua evaluare:
    - categoria "Obiectul lunii" si primul obiect (Căruța brăileană), cu texte
      luate doar din ce scrie deja pe site; pe Acasa apare cel mai nou obiect
    - pagina "Visit the museum" in engleza, in meniul ascuns (linkul "English"
      e in bara de sus)
  Se poate rula de mai multe ori: ce exista deja se actualizeaza, nu se dubleaza.

  Folosire:
    php pagini-noi-2.php C:\xampp\htdocs\joomla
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

// o categorie de articole, creata daca lipseste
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

// un articol, creat sau actualizat dupa alias
$articol = static function (int $cat, string $alias, string $titlu, string $text, string $img = '', array $attribs = []) use ($db, $one, $user, $stage, $now): int {
	$id = (int) $one('SELECT id FROM #__content WHERE catid = ' . $cat . ' AND alias = ' . $db->quote($alias));
	$t  = new Content($db);
	if ($id) {
		$t->load($id);
	}
	$imgs = $img ? ['image_intro' => $img, 'image_intro_alt' => $titlu, 'image_fulltext' => $img, 'image_fulltext_alt' => $titlu] : [];
	$t->bind([
		'title' => $titlu, 'alias' => $alias, 'introtext' => $text, 'fulltext' => '', 'catid' => $cat, 'state' => 1,
		'access' => 1, 'language' => '*', 'images' => json_encode($imgs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
		'attribs' => json_encode($attribs),
	] + ($id ? [] : ['created' => $now, 'created_by' => $user, 'publish_up' => $now, 'urls' => '{}', 'metadata' => '{}', 'metakey' => '', 'metadesc' => '']));
	if (!$t->check() || !$t->store()) {
		exit('EROARE ' . $titlu . ': ' . $t->getError() . "\n");
	}
	// fiecare articol are nevoie de legatura cu fluxul de lucru Joomla (altfel nu apare corect in administrare)
	if (!$one("SELECT item_id FROM #__workflow_associations WHERE extension = 'com_content.article' AND item_id = " . (int) $t->id)) {
		$o = (object) ['item_id' => (int) $t->id, 'stage_id' => $stage, 'extension' => 'com_content.article'];
		$db->insertObject('#__workflow_associations', $o);
	}
	echo ($id ? 'actualizat' : 'creat') . " #{$t->id}: $titlu\n";

	return (int) $t->id;
};

// un element de meniu, creat daca lipseste
$meniu = static function (string $menutype, string $alias, string $titlu, string $link, int $parent = 1) use ($db, $one): int {
	$id = (int) $one("SELECT id FROM #__menu WHERE client_id = 0 AND alias = " . $db->quote($alias) . ' AND published >= 0');
	if ($id) {
		$db->setQuery('UPDATE #__menu SET link = ' . $db->quote($link) . ' WHERE id = ' . $id)->execute();

		return $id;
	}
	$m = new Menu($db);
	$m->bind([
		'menutype' => $menutype, 'title' => $titlu, 'alias' => $alias, 'type' => 'component', 'link' => $link,
		'component_id' => (int) $one("SELECT extension_id FROM #__extensions WHERE element = 'com_content' AND type = 'component'"),
		'published' => 1, 'access' => 1, 'language' => '*', 'client_id' => 0, 'browserNav' => 0,
		'params' => $one('SELECT params FROM #__menu WHERE id = 104'), 'img' => '', 'template_style_id' => 0,
	]);
	$m->setLocation($parent, 'last-child');
	if (!$m->check() || !$m->store()) {
		exit('EROARE meniu ' . $titlu . ': ' . $m->getError() . "\n");
	}
	$m->rebuildPath($m->id);
	echo "meniu nou: $titlu (#{$m->id})\n";

	return (int) $m->id;
};

/*
  Obiectul lunii: cate un articol pe luna, cu o poza buna si un text scurt.
  Primul e Căruța brăileană, cu ce scrie deja pe site despre Depozitul de unelte.
*/
$ol = $categorie('obiectul-lunii', 'Obiectul lunii', '<p>În fiecare lună, un obiect din colecțiile muzeului, cu fotografia și povestea lui.</p>');
$articol($ol, 'caruta-braileana', 'Căruța brăileană',
	'<p>În Depozitul de unelte al muzeului (Corpul D) sunt păstrate căruțe tradiționale pictate, cu motive specifice regiunii.</p>'
	. '<p>Căruța brăileană din colecție a fost scanată 3D: în Galerii foto, la Scanări 3D, o puteți întoarce pe toate părțile, ca și cum ați fi lângă ea.</p>',
	'images/muzeu/scanari-3d/19-caruta-braileana.jpg');
$meniu('altepagini', 'obiectul-lunii', 'Obiectul lunii', 'index.php?option=com_content&view=category&layout=blog&id=' . $ol);

/*
  Visit the museum: o singura pagina in engleza, pentru turisti si pentru
  cei plecati din Ianca. Programul, adresa si contactul sunt cele din setarile temei.
*/
$en = '<p>The Ianca Museum is a local history museum in Ianca, Brăila County, on the Brăila Plain, in south-eastern Romania. '
	. 'It was opened on 1 December 1999 by Professor Ion M. Bărbuceanu and is accredited by the Romanian Ministry of Culture '
	. '(Order no. 2465 of 3 November 2009). It is run by the „Muzeul” Ianca Cultural-Historical Association.</p>'
	. '<h2>What you can see</h2>'
	. '<ul><li><strong>Building A:</strong> the art section, the library and the exhibition dedicated to the Great Union of 1918.</li>'
	. '<li><strong>Building B:</strong> the church, the army, the school and village life: everyday objects, tools, folk costumes and rugs, and the aviation history of the Ianca airfield.</li>'
	. '<li><strong>Building C:</strong> a traditional peasant house, moved to the museum courtyard from the village of Oprișenești.</li>'
	. '<li><strong>Building D:</strong> the tool shed, with traditional painted carts.</li></ul>'
	. '<h2>Opening hours</h2><p>Tuesday to Sunday, 10:00 to 14:00. Closed on Mondays.</p>'
	. '<h2>Address</h2><p>Str. Gării nr. 9, Ianca, Brăila County, Romania.</p>'
	. '<h2>Contact and tickets</h2><p>Phone: <a href="tel:+40723609033">+40 723 609 033</a><br>E-mail: <a href="mailto:iancamuzeul@yahoo.ro">iancamuzeul@yahoo.ro</a><br>'
	. 'Tickets can be bought online at <a href="https://muzeul-ianca.booktes.com/" target="_blank" rel="noopener">muzeul-ianca.booktes.com</a>. '
	. 'For groups and school visits, please call or write to us before you come.</p>'
	. '<h2>Virtual tour</h2><p>You can also walk through the museum online, in the 360° virtual tour, and turn 31 objects around in 3D in the photo galleries.</p>'
	. '<p>The rest of the website is in Romanian.</p>';
$visit = $articol(2, 'visit-the-museum', 'Visit the museum', '{emailcloak=off}' . $en, 'images/muzeu/hero-muzeu.jpg', ['muzeulianca_lang' => 'en']);
$meniu('altepagini', 'visit', 'Visit the museum', 'index.php?option=com_content&view=article&id=' . $visit);
/*
  Pagina Căutare (Smart Search din Joomla), in meniul ascuns; campul de cautare
  e in antet. Dupa ce se adauga multe pagini noi, indexul se reface cu:
    php cli/joomla.php finder:index
  (articolele salvate din administrare intra singure in index)
*/
$cautId = (int) $one("SELECT id FROM #__menu WHERE client_id = 0 AND alias = 'cautare' AND published >= 0");
if (!$cautId) {
	$m = new Menu($db);
	$m->bind([
		'menutype' => 'altepagini', 'title' => 'Căutare', 'alias' => 'cautare', 'type' => 'component',
		'link' => 'index.php?option=com_finder&view=search',
		'component_id' => (int) $one("SELECT extension_id FROM #__extensions WHERE element = 'com_finder' AND type = 'component'"),
		'published' => 1, 'access' => 1, 'language' => '*', 'client_id' => 0, 'browserNav' => 0,
		'params' => '{"show_date_filters":"0","show_advanced":"0","expand_advanced":"0","show_taxonomy":"0","show_suggested_query":"1","show_explained_query":"0","show_autosuggest":"1","sort_order":"relevance","show_description":"1","description_length":"220","show_url":"0","show_date":"0","list_limit":"20","show_page_heading":"0"}',
		'img' => '', 'template_style_id' => 0,
	]);
	$m->setLocation(1, 'last-child');
	if (!$m->check() || !$m->store()) {
		exit('EROARE meniu Căutare: ' . $m->getError() . "\n");
	}
	$m->rebuildPath($m->id);
	echo "meniu nou: Căutare (#{$m->id})\n";
}
/*
  Panoul muzeului: o pagina de unde muzeul adauga si modifica direct pe site
  evenimente, stiri, povesti, obiectul lunii si anunturi, fara sa intre in
  administrarea Joomla. Formularele cer contul de administrator (sau orice cont
  cu drept de a crea articole). Ce se salveaza apare imediat pe site.
*/
$panouArt = $articol(2, 'panoul-muzeului', 'Panoul muzeului', '<p>Pagina de lucru a muzeului.</p>', '', ['article_layout' => 'muzeulianca:panou']);
$panou    = $meniu('altepagini', 'panou', 'Panoul muzeului', 'index.php?option=com_content&view=article&layout=muzeulianca:panou&id=' . $panouArt);
$db->setQuery('UPDATE #__menu SET params = JSON_SET(params, "$.robots", "noindex, nofollow") WHERE id = ' . $panou)->execute();

$categorii = [
	'adauga-eveniment' => ['Adaugă un eveniment', 'evenimente'],
	'adauga-stire'     => ['Adaugă o știre', 'stiri'],
	'adauga-poveste'   => ['Adaugă o poveste', 'articole-istorice'],
	'adauga-obiect'    => ['Adaugă obiectul lunii', 'obiectul-lunii'],
	'adauga-anunt'     => ['Adaugă un anunț', 'anunturi'],
];
$comContent = (int) $one("SELECT extension_id FROM #__extensions WHERE element = 'com_content' AND type = 'component'");
foreach ($categorii as $alias => [$titlu, $catAlias]) {
	$catId = (int) $one("SELECT id FROM #__categories WHERE extension = 'com_content' AND alias = " . $db->quote($catAlias));
	if (!$catId) {
		continue;
	}
	// formularul cu categoria deja aleasa; dupa salvare sau renuntare te intoarce in panou
	$p = json_encode([
		'enable_category' => '0', 'catid' => (string) $catId, 'redirect_menuitem' => (string) $panou,
		'custom_cancel_redirect' => '1', 'cancel_redirect_menuitem' => (string) $panou,
		'robots' => 'noindex, nofollow', 'show_page_heading' => '0', 'menu_show' => 0,
	]);
	$id = (int) $one("SELECT id FROM #__menu WHERE client_id = 0 AND alias = " . $db->quote($alias) . ' AND published >= 0');
	if (!$id) {
		$m = new Menu($db);
		$m->bind([
			'menutype' => 'altepagini', 'title' => $titlu, 'alias' => $alias, 'type' => 'component',
			'link' => 'index.php?option=com_content&view=form&layout=edit', 'component_id' => $comContent,
			'published' => 1, 'access' => 2, 'language' => '*', 'client_id' => 0, 'browserNav' => 0,
			'params' => $p, 'img' => '', 'template_style_id' => 0,
		]);
		$m->setLocation(1, 'last-child');
		if (!$m->check() || !$m->store()) {
			exit('EROARE meniu ' . $titlu . ': ' . $m->getError() . "\n");
		}
		$m->rebuildPath($m->id);
		echo "meniu nou: $titlu (#{$m->id})\n";
	} else {
		$db->setQuery('UPDATE #__menu SET params = ' . $db->quote($p) . ', access = 2 WHERE id = ' . $id)->execute();
	}
}

/*
  Cunostintele muzeului, pentru asistentul de mai tarziu: toate paginile publice,
  evenimentele, programul si contactul, intr-un singur fisier JSON citit direct
  din baza de date (deci mereu la zi). Adresa: index.php/cunostinte
*/
$meniu('altepagini', 'cunostinte', 'Cunoștințele muzeului (JSON)', 'index.php?option=com_content&view=featured&layout=muzeulianca:cunostinte');
// asistentul „Întreabă muzeul”: primeste intrebarea si raspunde cu modelul muzeului (index.php/asistent)
$meniu('altepagini', 'asistent', 'Asistentul muzeului', 'index.php?option=com_content&view=featured&layout=muzeulianca:asistent');
/*
  Intrarea in panou (pagina de login a Joomla, cu aspectul panoului): aici
  te trimite Joomla dupa o incercare gresita, iar dupa intrare mergi in panou
*/
$intrare = (int) $one("SELECT id FROM #__menu WHERE client_id = 0 AND alias = 'panou-intrare' AND published >= 0");
$pIntrare = json_encode(['login_redirect_url' => 'index.php?Itemid=' . $panou, 'logout_redirect_url' => 'index.php?Itemid=' . $panou,
	'logindescription_show' => '0', 'loginredirectchoice' => '1', 'logoutredirectchoice' => '1', 'robots' => 'noindex, nofollow', 'menu_show' => 0]);
if (!$intrare) {
	$m = new Menu($db);
	$m->bind([
		'menutype' => 'altepagini', 'title' => 'Intrare în panou', 'alias' => 'panou-intrare', 'type' => 'component',
		'link' => 'index.php?option=com_users&view=login',
		'component_id' => (int) $one("SELECT extension_id FROM #__extensions WHERE element = 'com_users' AND type = 'component'"),
		'published' => 1, 'access' => 1, 'language' => '*', 'client_id' => 0, 'browserNav' => 0,
		'params' => $pIntrare, 'img' => '', 'template_style_id' => 0,
	]);
	$m->setLocation(1, 'last-child');
	if (!$m->check() || !$m->store()) {
		exit('EROARE meniu Intrare: ' . $m->getError() . "\n");
	}
	$m->rebuildPath($m->id);
	echo "meniu nou: Intrare în panou (#{$m->id})\n";
} else {
	$db->setQuery('UPDATE #__menu SET params = ' . $db->quote($pIntrare) . ' WHERE id = ' . $intrare)->execute();
}

/*
  Obiectul lunii nu are pagina lui: pe Acasa, poza duce direct la scanarea 3D
  a obiectului, daca exista. Scanarea se alege in formular, din lista celor
  31 de obiecte scanate (campul "Scanarea 3D", doar la categoria Obiectul lunii).
  Lista e facuta din images/muzeu/scanari-3d/modele.txt si descrieri.txt.
*/
$dir3d   = JPATH_BASE . '/images/muzeu/scanari-3d';
$nume3d  = [];
foreach (is_file("$dir3d/descrieri.txt") ? file("$dir3d/descrieri.txt", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $r) {
	if (str_contains($r, '=')) {
		[$k, $v] = explode('=', $r, 2);
		$nume3d[trim($k)] = trim($v);
	}
}
$optiuni = ['options0' => ['name' => '(fără scanare 3D)', 'value' => '']];
$modelCaruta = '';
foreach (is_file("$dir3d/modele.txt") ? file("$dir3d/modele.txt", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $i => $r) {
	[$poza, $uid] = array_map('trim', explode('=', $r, 2));
	$optiuni['options' . ($i + 1)] = ['name' => $nume3d[$poza] ?? $poza, 'value' => $uid];
	if (str_contains($poza, 'caruta-braileana')) {
		$modelCaruta = $uid;
	}
}
$camp3d = (int) $one("SELECT id FROM #__fields WHERE context = 'com_content.article' AND name = 'model-3d'");
$fp     = json_encode(['options' => $optiuni], JSON_UNESCAPED_UNICODE);
if (!$camp3d) {
	$f = (object) [
		'context' => 'com_content.article', 'title' => 'Scanarea 3D', 'name' => 'model-3d', 'label' => 'Scanarea 3D', 'default_value' => '',
		'type' => 'list', 'note' => 'Obiectul lunii', 'description' => 'Obiectul scanat 3D care se deschide cand se apasa pe poza obiectului lunii.',
		'state' => 1, 'required' => 0, 'only_use_in_subform' => 0, 'ordering' => 4,
		'params' => '{"display":"0","showlabel":"1","searchindex":"0","display_readonly":"2"}', 'fieldparams' => $fp,
		'language' => '*', 'created_time' => $now, 'created_user_id' => $user, 'modified_time' => $now, 'modified_by' => $user, 'access' => 1,
	];
	$db->insertObject('#__fields', $f, 'id');
	$camp3d = (int) $f->id;
	echo "camp nou: Scanarea 3D (#$camp3d)\n";
} else {
	$db->setQuery('UPDATE #__fields SET fieldparams = ' . $db->quote($fp) . ' WHERE id = ' . $camp3d)->execute();
}
// campul nu e legat de o categorie: la un articol nou, Joomla nu stie inca categoria cand face
// formularul. Formularul din panou il arata oricum doar la Obiectul lunii.
$db->setQuery('DELETE FROM #__fields_categories WHERE field_id = ' . $camp3d)->execute();
// Căruța brăileană are scanarea ei
$caruta = (int) $one("SELECT id FROM #__content WHERE alias = 'caruta-braileana' AND catid = $ol");
if ($caruta && $modelCaruta && !$one("SELECT value FROM #__fields_values WHERE field_id = $camp3d AND item_id = '$caruta'")) {
	$v = (object) ['field_id' => $camp3d, 'item_id' => (string) $caruta, 'value' => $modelCaruta];
	$db->insertObject('#__fields_values', $v);
	echo "Căruța brăileană: legată de scanarea 3D\n";
}
// fara pagina separata pentru obiectele lunii: elementul de meniu se opreste (nu se sterge)
$db->setQuery("UPDATE #__menu SET published = 0 WHERE client_id = 0 AND alias = 'obiectul-lunii'")->execute();

echo "gata\n";
