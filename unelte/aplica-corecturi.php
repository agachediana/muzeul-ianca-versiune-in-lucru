<?php
/*
  Aplica corecturile de text (diacritice, ghilimele, majuscule, abrevieri, date, greseli
  sigure de scriere) din corecturi.json in articolele publicate din Joomla.
    - fiecare rand din corecturi.json are: adresa (pagina), camp (text sau titlu),
      vechi (textul exact de pe pagina), nou, regula, sigur
    - schimba doar textul dintre etichete (niciodata adrese, atribute, scripturi),
      in introtext si fulltext; la "titlu" schimba titlul articolului
    - randurile "de confirmat" (sigur = false) sunt sarite
    - FARA aplica=1 nu scrie nimic: doar arata ce ar schimba si ce nu gaseste
    - cu aplica=1 scrie, dar intai salveaza textele vechi in
      unelte/corecturi-inainte-<data>.json (de acolo se pot pune inapoi)
  Se poate rula de mai multe ori: ce e deja corectat apare ca "deja corectat".

  Folosire:
    php aplica-corecturi.php C:\xampp\htdocs\joomla             (doar arata, nu scrie)
    php aplica-corecturi.php C:\xampp\htdocs\joomla aplica=1    (scrie in baza de date)
*/

const _JEXEC = 1;
define('JPATH_BASE', rtrim($argv[1], '\\/'));
require_once JPATH_BASE . '/includes/defines.php';
require_once JPATH_BASE . '/includes/framework.php';

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

$container = Factory::getContainer();
$container->alias('session', 'session.cli')
	->alias('JSession', 'session.cli')
	->alias(\Joomla\CMS\Session\Session::class, 'session.cli')
	->alias(\Joomla\Session\Session::class, 'session.cli')
	->alias(\Joomla\Session\SessionInterface::class, 'session.cli');
Factory::$application = $container->get(\Joomla\Console\Application::class);
$db = $container->get(DatabaseInterface::class);

$aplica = (bool) array_intersect(array_slice($argv, 2), ['aplica=1', '?aplica=1', '--aplica']);
$fisier = __DIR__ . '/corecturi.json';
$randuri = json_decode((string) @file_get_contents($fisier), true);
if (!is_array($randuri)) {
	exit("EROARE: nu pot citi $fisier\n");
}
echo $aplica ? "MOD: SCRIE in baza de date\n\n" : "MOD: doar arata (nimic nu se scrie; pentru scriere adaugati aplica=1)\n\n";

// textul vechi poate fi scris in HTML cu &quot; &nbsp; &amp; sau rupt pe rand nou: le acceptam pe toate
$tipar = static function (string $vechi): string {
	$alt = ['"' => '(?:"|&quot;|&#34;)', "'" => "(?:'|&\\#0?39;|&apos;)", '&' => '(?:&|&amp;)', '<' => '(?:<|&lt;)', '>' => '(?:>|&gt;)'];
	$cuvinte = preg_split('/\s+/u', trim($vechi));
	$p = array_map(static function ($c) use ($alt) {
		$o = '';
		foreach (preg_split('//u', $c, -1, PREG_SPLIT_NO_EMPTY) as $ch) {
			$o .= $alt[$ch] ?? preg_quote($ch, '/');
		}
		return $o;
	}, $cuvinte);
	return '/' . implode('(?:\s|&nbsp;|\x{00A0})+', $p) . '/u';
};

// inlocuieste doar in textul dintre etichete; intoarce [html nou, cate inlocuiri]
$inText = static function (string $html, string $vechi, string $nou) use ($tipar): array {
	$parti = preg_split('/(<script[\s\S]*?<\/script>|<style[\s\S]*?<\/style>|<!--[\s\S]*?-->|<[^>]+>)/i', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
	$re = $tipar($vechi);
	$n = 0;
	for ($i = 0; $i < count($parti); $i += 2) {
		if ($parti[$i] === '') {
			continue;
		}
		$parti[$i] = preg_replace_callback($re, static function () use (&$n, $nou) {
			$n++;
			return htmlspecialchars($nou, ENT_NOQUOTES, 'UTF-8', false);
		}, $parti[$i]);
	}
	return [implode('', $parti), $n];
};

$articole = [];   // id => randul din baza de date, modificat pe loc
$inainte  = [];   // id => textele dinainte, pentru copia de siguranta
$cauta = static function (string $adresa) use ($db, &$articole, &$inainte): array {
	$alias = basename(preg_replace('#^index\.php/?#', '', $adresa));
	if ($alias === '') {
		return [];
	}
	$rows = $db->setQuery('SELECT id, title, introtext, `fulltext` FROM #__content WHERE state = 1 AND alias = ' . $db->quote($alias))->loadAssocList();
	$ids = [];
	foreach ($rows as $r) {
		$id = (int) $r['id'];
		if (!isset($articole[$id])) {
			$articole[$id] = $r;
			$inainte[$id]  = $r;
		}
		$ids[] = $id;
	}
	return $ids;
};

$facute = $deja = $sarite = 0;
$negasite = [];
foreach ($randuri as $r) {
	$vechi = (string) ($r['vechi'] ?? '');
	$nou   = (string) ($r['nou'] ?? '');
	$camp  = ($r['camp'] ?? 'text') === 'titlu' ? 'titlu' : 'text';
	if ($vechi === '' || $vechi === $nou) {
		continue;
	}
	if (isset($r['sigur']) && !$r['sigur']) {
		$sarite++;
		echo "SARIT (de confirmat): {$r['pagina']}: \"$vechi\"\n";
		continue;
	}
	$ids = $cauta((string) ($r['adresa'] ?? ''));
	if (!$ids) {
		$negasite[] = "{$r['pagina']} ({$r['adresa']}): articolul nu e gasit (alias necunoscut sau nepublicat)";
		continue;
	}
	$n = 0;
	foreach ($ids as $id) {
		if ($camp === 'titlu') {
			$c = substr_count($articole[$id]['title'], $vechi);
			$articole[$id]['title'] = str_replace($vechi, $nou, $articole[$id]['title']);
			$n += $c;
			continue;
		}
		foreach (['introtext', 'fulltext'] as $col) {
			[$h, $c] = $inText((string) $articole[$id][$col], $vechi, $nou);
			$articole[$id][$col] = $h;
			$n += $c;
		}
	}
	if ($n) {
		$facute++;
		echo ($aplica ? 'SCHIMB' : 'AR SCHIMBA') . " #" . implode(',', $ids) . " {$r['pagina']}" . ($camp === 'titlu' ? ' (titlul)' : '') . ": \"$vechi\" -> \"$nou\"" . ($n > 1 ? " ($n locuri)" : '') . "\n";
		continue;
	}
	$gasitNou = false;
	foreach ($ids as $id) {
		$sursa = $camp === 'titlu' ? $articole[$id]['title'] : $articole[$id]['introtext'] . $articole[$id]['fulltext'];
		$gasitNou = $gasitNou || ($camp === 'titlu' ? str_contains($sursa, $nou) : $inText($sursa, $nou, $nou)[1] > 0);
	}
	if ($gasitNou) {
		$deja++;
	} else {
		$negasite[] = "{$r['pagina']} ({$r['adresa']}): \"$vechi\" nu apare in text (poate e impartit de o eticheta: corectati de mana)";
	}
}

$schimbate = array_filter(array_keys($articole), static fn ($id) => $articole[$id] !== $inainte[$id]);
if ($aplica && $schimbate) {
	$copie = __DIR__ . '/corecturi-inainte-' . date('Ymd-His') . '.json';
	file_put_contents($copie, json_encode(array_values(array_intersect_key($inainte, array_flip($schimbate))), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
	echo "\ncopia textelor dinainte: $copie\n";
	foreach ($schimbate as $id) {
		$a = $articole[$id];
		$db->setQuery('UPDATE #__content SET title = ' . $db->quote($a['title']) . ', introtext = ' . $db->quote($a['introtext'])
			. ', `fulltext` = ' . $db->quote($a['fulltext']) . ', modified = ' . $db->quote(Factory::getDate()->toSql()) . " WHERE id = $id")->execute();
	}
}

echo "\n$facute corecturi " . ($aplica ? 'aplicate' : 'de aplicat') . ' in ' . count($schimbate) . " articole · $deja deja corectate · $sarite de confirmat (sarite) · " . count($negasite) . " negasite\n";
if ($negasite) {
	echo "\nNEGASITE (de facut de mana, dupa CORECTURI.md):\n  " . implode("\n  ", $negasite) . "\n";
}
if (!$aplica && $facute) {
	echo "\nNimic nu s-a scris. Pentru a scrie: php aplica-corecturi.php " . JPATH_BASE . " aplica=1\n";
}
