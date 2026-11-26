<?php
/*
  Limbile site-ului: română (limba principală), engleză, franceză, germană, spaniolă.

  Ce face:
    - publică cele 5 limbi de conținut, cu numele lor scrise în limba lor;
    - româna devine limba site-ului; adresele românești rămân la fel (fără /ro/),
      celelalte primesc /en/, /fr/, /de/, /es/ în față;
    - pornește filtrul de limbă al Joomla (fără redirecționare după limba
      browserului: vizitatorul alege singur din bara de sus);
    - face câte o pagină de acasă pentru fiecare limbă (meniul ascuns „Limbi”);
      restul meniului rămâne comun, cu titlurile traduse la afișare;
    - face tabelul #__muzeu_traduceri, unde se păstrează traducerile automate
      (vezi asistent/traduceri.php).
  Pachetele de limbă (ro-RO, fr-FR, de-DE, es-ES) trebuie instalate înainte.
  Se poate rula de mai multe ori.

  Folosire:
    php limbi.php C:\xampp\htdocs\joomla
*/

const _JEXEC = 1;
define('JPATH_BASE', rtrim($argv[1], '\\/'));
require_once JPATH_BASE . '/includes/defines.php';
require_once JPATH_BASE . '/includes/framework.php';

use Joomla\CMS\Factory;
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
$run = static fn (string $sql) => $db->setQuery($sql)->execute();

// limbile, in ordinea din bara de sus
$limbi = [
	'ro-RO' => ['sef' => 'ro', 'titlu' => 'Română', 'nativ' => 'Română', 'img' => 'ro_ro', 'acasa' => 'acasa-ro', 'nume' => 'Acasă'],
	'en-GB' => ['sef' => 'en', 'titlu' => 'English', 'nativ' => 'English', 'img' => 'en_gb', 'acasa' => 'home-en', 'nume' => 'Home'],
	'fr-FR' => ['sef' => 'fr', 'titlu' => 'Français', 'nativ' => 'Français', 'img' => 'fr_fr', 'acasa' => 'accueil-fr', 'nume' => 'Accueil'],
	'de-DE' => ['sef' => 'de', 'titlu' => 'Deutsch', 'nativ' => 'Deutsch', 'img' => 'de_de', 'acasa' => 'startseite-de', 'nume' => 'Startseite'],
	'es-ES' => ['sef' => 'es', 'titlu' => 'Español', 'nativ' => 'Español', 'img' => 'es_es', 'acasa' => 'inicio-es', 'nume' => 'Inicio'],
];

// 1. limbile de continut
$ord = 1;
foreach ($limbi as $cod => $l) {
	if (!$one('SELECT COUNT(*) FROM #__languages WHERE lang_code = ' . $db->quote($cod))) {
		exit("EROARE: lipseste limba $cod (instalati intai pachetul de limba)\n");
	}
	$run('UPDATE #__languages SET published = 1, access = 1, title = ' . $db->quote($l['titlu']) . ', title_native = ' . $db->quote($l['nativ'])
		. ', sef = ' . $db->quote($l['sef']) . ', image = ' . $db->quote($l['img']) . ', ordering = ' . $ord++ . ' WHERE lang_code = ' . $db->quote($cod));
}
echo "limbi publicate: " . implode(', ', array_keys($limbi)) . "\n";

// 2. romana e limba site-ului (administrarea ramane cum era)
$p = json_decode((string) $one("SELECT params FROM #__extensions WHERE element = 'com_languages' AND type = 'component'"), true) ?: [];
$p['site'] = 'ro-RO';
$run('UPDATE #__extensions SET params = ' . $db->quote(json_encode($p)) . " WHERE element = 'com_languages' AND type = 'component'");

// 3. filtrul de limba: romana fara prefix, fara redirectionare dupa browser, cu hreflang pentru Google
$filtru = [
	'detect_browser' => '0', 'automatic_change' => '1', 'item_associations' => '1', 'alternate_meta' => '1',
	'xdefault' => '1', 'xdefault_language' => 'ro-RO', 'remove_default_prefix' => '1', 'lang_cookie' => '1',
];
$run('UPDATE #__extensions SET enabled = 1, params = ' . $db->quote(json_encode($filtru)) . " WHERE element = 'languagefilter' AND folder = 'system'");
$run("UPDATE #__extensions SET enabled = 1 WHERE element = 'languagecode' AND folder = 'system'");
echo "filtrul de limba pornit\n";

// 4. cate o pagina de acasa pentru fiecare limba, in meniul ascuns "limbi"
if (!$one("SELECT COUNT(*) FROM #__menu_types WHERE menutype = 'limbi'")) {
	$run("INSERT INTO #__menu_types (asset_id, menutype, title, description, client_id) VALUES (0, 'limbi', 'Limbi (ascuns)', 'Paginile de acasă pentru fiecare limbă', 0)");
}
$acasa = $db->setQuery('SELECT * FROM #__menu WHERE id = 101')->loadAssoc();
foreach ($limbi as $cod => $l) {
	$id = (int) $one("SELECT id FROM #__menu WHERE client_id = 0 AND menutype = 'limbi' AND language = " . $db->quote($cod) . ' AND home = 1');
	if ($id) {
		continue;
	}
	$m = new Menu($db);
	$m->bind([
		'menutype' => 'limbi', 'title' => $l['nume'], 'alias' => $l['acasa'], 'type' => 'component', 'link' => $acasa['link'],
		'component_id' => (int) $acasa['component_id'], 'published' => 1, 'access' => 1, 'language' => $cod, 'client_id' => 0,
		'browserNav' => 0, 'params' => $acasa['params'], 'img' => '', 'template_style_id' => 0, 'home' => 1,
	]);
	$m->setLocation(1, 'last-child');
	if (!$m->check() || !$m->store()) {
		exit('EROARE acasa ' . $cod . ': ' . $m->getError() . "\n");
	}
	$m->rebuildPath($m->id);
	echo "acasa $cod: #{$m->id}\n";
}

// 5. tabelul traducerilor: cate un rand pentru fiecare text tradus
$run('CREATE TABLE IF NOT EXISTS #__muzeu_traduceri (
	id INT UNSIGNED NOT NULL AUTO_INCREMENT,
	tip VARCHAR(20) NOT NULL,
	item_id BIGINT NOT NULL,
	limba VARCHAR(7) NOT NULL,
	camp VARCHAR(60) NOT NULL,
	text MEDIUMTEXT NOT NULL,
	sursa_hash CHAR(32) NOT NULL,
	modificat DATETIME NOT NULL,
	PRIMARY KEY (id),
	UNIQUE KEY unic (tip, item_id, limba, camp),
	KEY limba (limba, tip)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
echo "tabelul #__muzeu_traduceri e gata\n";

// textele care nu stau in baza de date (inventare, descrieri de poze), notate de tema cand lipseste traducerea
$run('CREATE TABLE IF NOT EXISTS #__muzeu_texte (
	id BIGINT UNSIGNED NOT NULL,
	text TEXT NOT NULL,
	PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
echo "tabelul #__muzeu_texte e gata\n";
