<?php
/*
  Pune textele legale in site-ul Joomla (proiecte, de aprobat de muzeu):
    - Politica de confidentialitate (alias confidentialitate): actualizeaza articolul care exista,
      sau il creeaza daca lipseste
    - Declaratie de accesibilitate (alias accesibilitate) si Termeni de utilizare (alias termeni-utilizare):
      le creeaza sau le actualizeaza
  Fiecare pagina are un element in meniul ascuns "altepagini"; legaturile din subsol si din panoul
  Accesibilitate apar singure (index.php al temei le cauta dupa alias).
  Textele vin din unelte/continut-legal/*.html (aceleasi ca in copia statica). Intrebarile pentru muzeu
  (data-muzeu, [DE COMPLETAT DE MUZEU: ...]) NU se pun pe site.
  Se poate rula de mai multe ori: a doua oara doar inlocuieste textul cu cel din fisiere.

  Folosire (din folderul site-github):
    php unelte/continut-legal.php C:\xampp\htdocs\joomla            face schimbarile
    php unelte/continut-legal.php C:\xampp\htdocs\joomla --proba    arata doar ce ar face, fara sa schimbe nimic
*/

const _JEXEC = 1;
define('JPATH_BASE', rtrim($argv[1] ?? '', '\\/'));
if (!is_file(JPATH_BASE . '/includes/defines.php')) {
	exit("Folosire: php unelte/continut-legal.php <folderul site-ului Joomla> [--proba]\n");
}
$proba = in_array('--proba', $argv, true);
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

$pagini = [
	'confidentialitate' => 'Politica de confidențialitate',
	'accesibilitate'    => 'Declarație de accesibilitate',
	'termeni-utilizare' => 'Termeni de utilizare',
];

// legatura spre o pagina a site-ului, dupa aliasul din meniu (Joomla o face adresa frumoasa la afisare)
$link = static function (string $alias) use ($one, $db): string {
	$id = (int) $one('SELECT id FROM #__menu WHERE client_id = 0 AND published = 1 AND alias = ' . $db->quote($alias) . ' ORDER BY id LIMIT 1');

	return $id ? 'index.php?Itemid=' . $id : '#';
};

// textul pentru site: varianta Joomla, fara comentarii si fara intrebarile pentru muzeu
$text = static function (string $alias) use ($link): string {
	$h = (string) file_get_contents(__DIR__ . '/continut-legal/' . $alias . '.html');
	$h = preg_replace('#<!--doar-static-->.*?<!--/doar-static-->#su', '', $h);
	$h = preg_replace('#<!--/?doar-joomla-->#u', '', $h);
	$h = preg_replace('#<!--.*?-->#su', '', $h);
	$h = preg_replace('#<(p|li|span|tr|div)\b[^>]*\sdata-muzeu\b[^>]*>.*?</\1>#su', '', $h);
	$h = preg_replace_callback('#\{\{link:([a-z-]+)\}\}#', static fn ($m) => $link($m[1]), $h);
	if (preg_match('/data-muzeu|DE COMPLETAT|\{\{/u', $h)) {
		exit("EROARE: in $alias.html a ramas un loc de completat\n");
	}

	return '<div class="mi-legal">' . "\n" . trim(preg_replace('/\n{2,}/', "\n", $h)) . "\n</div>";
};

$userId = (int) $one('SELECT id FROM #__users ORDER BY id LIMIT 1');
$stage  = (int) $one('SELECT id FROM #__workflow_stages WHERE `default` = 1 AND workflow_id = 1');
$compId = (int) $one("SELECT extension_id FROM #__extensions WHERE element = 'com_content' AND type = 'component'");

// meniul ascuns "altepagini" (pagini care nu apar in meniul de sus)
if (!$one("SELECT id FROM #__menu_types WHERE menutype = 'altepagini'")) {
	echo "meniu ascuns nou: altepagini\n";
	if (!$proba) {
		$tip = (object) ['asset_id' => 0, 'menutype' => 'altepagini', 'title' => 'Alte pagini', 'description' => 'Pagini legate din subsol', 'client_id' => 0];
		$db->insertObject('#__menu_types', $tip);
	}
}

// intai elementele de meniu (ca legaturile dintre pagini sa aiba unde duce), apoi textele
$articole = [];
foreach ($pagini as $alias => $titlu) {
	$id = (int) $one('SELECT id FROM #__content WHERE alias = ' . $db->quote($alias) . ' AND state >= 0 ORDER BY id LIMIT 1');
	if (!$id) {
		echo "pagina noua: $titlu\n";
		if (!$proba) {
			$t = new Content($db);
			$t->bind([
				'title' => $titlu, 'alias' => $alias, 'introtext' => '', 'fulltext' => '', 'catid' => 2, 'state' => 1,
				'access' => 1, 'language' => '*', 'created' => Factory::getDate()->toSql(), 'created_by' => $userId,
				'publish_up' => Factory::getDate()->toSql(), 'images' => '{}', 'urls' => '{}', 'attribs' => '{}',
				'metadata' => '{}', 'metakey' => '', 'metadesc' => '',
			]);
			if (!$t->check() || !$t->store()) {
				exit('EROARE pagina: ' . $t->getError() . "\n");
			}
			$id = (int) $t->id;
		}
	}
	// legatura cu fluxul de lucru (fara ea articolul nu se poate edita din administrare);
	// insertObject cere o variabila, nu un obiect facut pe loc (Joomla 6)
	if ($id && !$proba && !$one('SELECT item_id FROM #__workflow_associations WHERE extension = ' . $db->quote('com_content.article') . ' AND item_id = ' . $id)) {
		$asoc = (object) ['item_id' => $id, 'stage_id' => $stage, 'extension' => 'com_content.article'];
		$db->insertObject('#__workflow_associations', $asoc);
	}
	$articole[$alias] = $id;

	if ($id && !$one('SELECT id FROM #__menu WHERE client_id = 0 AND alias = ' . $db->quote($alias))) {
		echo "meniu nou (ascuns): $titlu\n";
		if (!$proba) {
			$m = new Menu($db);
			$m->bind([
				'menutype' => 'altepagini', 'title' => $titlu, 'alias' => $alias, 'type' => 'component',
				'link' => 'index.php?option=com_content&view=article&id=' . $id, 'component_id' => $compId,
				'published' => 1, 'access' => 1, 'language' => '*', 'client_id' => 0, 'browserNav' => 0,
				'params' => (string) $one('SELECT params FROM #__menu WHERE id = 104'), 'img' => '', 'template_style_id' => 0,
			]);
			$m->setLocation(1, 'last-child');
			if (!$m->check() || !$m->store()) {
				exit('EROARE meniu: ' . $m->getError() . "\n");
			}
			$m->rebuildPath($m->id);
		}
	}
}

foreach ($pagini as $alias => $titlu) {
	$html = $text($alias);
	if (!$articole[$alias]) {
		echo "$titlu: " . strlen($html) . " octeti de text (proba, pagina nu exista inca)\n";
		continue;
	}
	$vechi = (string) $one('SELECT introtext FROM #__content WHERE id = ' . $articole[$alias]);
	if ($vechi === $html) {
		echo "$titlu: textul e deja la zi\n";
		continue;
	}
	echo "$titlu (#{$articole[$alias]}): textul " . ($vechi === '' ? 'pus' : 'inlocuit') . ', ' . strlen($html) . " octeti\n";
	if (!$proba) {
		$db->setQuery('UPDATE #__content SET introtext = ' . $db->quote($html) . ", `fulltext` = '', title = " . $db->quote($titlu)
			. ', modified = ' . $db->quote(Factory::getDate()->toSql()) . ' WHERE id = ' . $articole[$alias])->execute();
	}
}

echo $proba ? "PROBA: nimic nu s-a schimbat.\n" : "Gata. Paginile: Politica de confidențialitate, Declarație de accesibilitate, Termeni de utilizare (legate din subsol).\n";
