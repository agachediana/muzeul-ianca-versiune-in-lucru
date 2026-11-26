<?php
/*
  Pagina „Muzeul pe scurt” (cartea muzeului, 12 file + PDF):
    - creeaza articolul „Muzeul pe scurt” (alias muzeul-pe-scurt), in aceeasi categorie
      ca Amplasament, cu textul din unelte/continut-carte.html (fiecare h2 = o fila)
    - ii da aspectul temei „carte” (html/com_content/article/carte.php)
    - il pune in meniu sub Despre, dupa Istoric muzeu
    - pune fisierele cartii in media/templates/site/muzeulianca/ (css/carte.css,
      js/carte.js, pdf/muzeul-ianca-pe-scurt.pdf), daca lipsesc sau sunt mai vechi
  Se poate rula de mai multe ori, ce exista deja nu se mai creeaza. Textul unui
  articol existent NU se rescrie (Diana îl poate schimba din administrare);
  cu --text-nou se pune din nou textul din continut-carte.html.

  Folosire:
    php continut-carte.php C:\xampp\htdocs\joomla
    php continut-carte.php C:\xampp\htdocs\joomla --text-nou
*/

const _JEXEC = 1;
define('JPATH_BASE', rtrim($argv[1], '\\/'));
require_once JPATH_BASE . '/includes/defines.php';
require_once JPATH_BASE . '/includes/framework.php';

use Joomla\CMS\Factory;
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
$db  = $container->get(DatabaseInterface::class);
$one = static fn (string $sql) => $db->setQuery($sql)->loadResult();

$text = file_get_contents(__DIR__ . '/continut-carte.html');
if ($text === false || substr_count($text, '<h2') < 2) {
	exit("EROARE: lipseste unelte/continut-carte.html\n");
}
$textNou = in_array('--text-nou', $argv, true);

// articolul, in categoria paginii Amplasament
$catid = (int) $one("SELECT catid FROM #__content WHERE alias = 'amplasament' LIMIT 1") ?: 2;
$id    = (int) $one("SELECT id FROM #__content WHERE alias = 'muzeul-pe-scurt' AND catid = $catid");
if (!$id) {
	$t = new Content($db);
	$t->bind([
		'title' => 'Muzeul pe scurt', 'alias' => 'muzeul-pe-scurt', 'introtext' => $text, 'fulltext' => '', 'catid' => $catid, 'state' => 1,
		'access' => 1, 'language' => '*', 'created' => Factory::getDate()->toSql(),
		'created_by' => (int) $one('SELECT id FROM #__users ORDER BY id LIMIT 1'), 'publish_up' => Factory::getDate()->toSql(),
		'images' => '{}', 'urls' => '{}', 'attribs' => json_encode(['article_layout' => 'muzeulianca:carte']), 'metadata' => '{}', 'metakey' => '',
		'metadesc' => 'Muzeul Ianca pe scurt, în 12 file: cum a început, omul care l-a adunat, cele patru corpuri, aviația, colecțiile și vizita. Se poate descărca și ca PDF.',
	]);
	if (!$t->check() || !$t->store()) {
		exit('EROARE pagina: ' . $t->getError() . "\n");
	}
	$id = (int) $t->id;
	$o  = (object) ['item_id' => $id, 'stage_id' => (int) $one('SELECT id FROM #__workflow_stages WHERE `default` = 1 AND workflow_id = 1'), 'extension' => 'com_content.article'];
	$db->insertObject('#__workflow_associations', $o);
	echo "pagina noua: Muzeul pe scurt (#$id)\n";
} elseif ($textNou) {
	$db->setQuery('UPDATE #__content SET introtext = ' . $db->quote($text) . ", `fulltext` = '' WHERE id = $id")->execute();
	echo "pagina #$id: textul pus din nou din continut-carte.html\n";
}

// aspectul carte, in setarile articolului
$attribs = json_decode((string) $one("SELECT attribs FROM #__content WHERE id = $id"), true) ?: [];
$attribs['article_layout'] = 'muzeulianca:carte';
$db->setQuery('UPDATE #__content SET attribs = ' . $db->quote(json_encode($attribs)) . " WHERE id = $id")->execute();
echo "pagina #$id: aspectul carte\n";

// meniul: sub Despre, dupa Istoric muzeu
$link = "index.php?option=com_content&view=article&layout=muzeulianca:carte&id=$id";
if (!$one("SELECT id FROM #__menu WHERE client_id = 0 AND alias = 'muzeul-pe-scurt' AND menutype = 'mainmenu'")) {
	$istoric = (int) $one("SELECT id FROM #__menu WHERE client_id = 0 AND alias = 'istoric' AND menutype = 'mainmenu' AND published = 1 LIMIT 1");
	$m = new Menu($db);
	$m->bind([
		'menutype' => 'mainmenu', 'title' => 'Muzeul pe scurt', 'alias' => 'muzeul-pe-scurt', 'type' => 'component', 'link' => $link,
		'component_id' => (int) $one("SELECT extension_id FROM #__extensions WHERE element = 'com_content' AND type = 'component'"),
		'published' => 1, 'access' => 1, 'language' => '*', 'client_id' => 0, 'browserNav' => 0,
		'params' => $one('SELECT params FROM #__menu WHERE id = 104'), 'img' => '', 'template_style_id' => 0,
	]);
	if ($istoric) {
		$m->setLocation($istoric, 'after');
	} else {
		$m->setLocation((int) $one("SELECT id FROM #__menu WHERE client_id = 0 AND alias = 'despre' AND menutype = 'mainmenu' LIMIT 1") ?: 1, 'last-child');
	}
	if (!$m->check() || !$m->store()) {
		exit('EROARE meniu: ' . $m->getError() . "\n");
	}
	$m->rebuildPath($m->id);
	echo "meniu nou: Muzeul pe scurt (#{$m->id})\n";
} else {
	$db->setQuery('UPDATE #__menu SET link = ' . $db->quote($link) . " WHERE client_id = 0 AND alias = 'muzeul-pe-scurt' AND menutype = 'mainmenu'")->execute();
}

// fisierele cartii, din copia temei de langa acest folder (muzeulianca/media)
$din = dirname(__DIR__) . '/muzeulianca/media';
$in  = JPATH_BASE . '/media/templates/site/muzeulianca';
foreach (['css/carte.css', 'js/carte.js', 'pdf/muzeul-ianca-pe-scurt.pdf'] as $f) {
	if (!is_file("$din/$f")) {
		echo "lipseste $din/$f (se pune odata cu tema)\n";
		continue;
	}
	if (!is_file("$in/$f") || filemtime("$in/$f") < filemtime("$din/$f") || filesize("$in/$f") !== filesize("$din/$f")) {
		if (!is_dir(dirname("$in/$f"))) {
			mkdir(dirname("$in/$f"), 0755, true);
		}
		copy("$din/$f", "$in/$f");
		echo "fisier pus: media/templates/site/muzeulianca/$f\n";
	}
}
