<?php
/*
  Ghidul Panoului muzeului: omul scrie ce vrea sa faca, in cuvintele lui („adaug o expoziție
  pe 12 decembrie”, „modific știrea despre căruță”, „șterg anunțul cu programul de sărbători”),
  iar ghidul il duce la pasul potrivit, cu butoane.

  Acelasi rationament ca asistentul de pe site (html/com_content/featured/asistent.php), fara
  model de inteligenta artificiala, doar reguli si cautare:
    - ce vrea sa faca: adauga / modifica / sterge / ascunde / publica (cuvintele din intrebare)
    - despre ce: eveniment, stire, obiectul lunii, poveste, anunt
    - care articol: cautare BM25 in articolele panoului, pe aceleasi cuvinte ca la asistent
      (fara diacritice, primele 5 litere, fara cuvintele de legatura), titlul conteaza mai mult
  Nu sterge si nu schimba nimic singur: da doar butoanele (Șterge cere confirmare, ca in panou).

  Folosire (html/com_content/article/panou.php):
    $ghid = require __DIR__ . '/ghid-panou.php';
    $r = $ghid($intrebare, $articole, $tipuri);
      $articole: [['id' =>, 'title' =>, 'text' =>, 'state' =>, 'cat' => alias categorie], ...]
      $tipuri:   [['adauga-eveniment', 'Un eveniment', 'evenimente', ...], ...] (ca in panou)
    intoarce: ['actiune' => adauga|modifica|sterge|ascunde|publica|cauta,
               'tip' => alias categorie sau '', 'text' => raspunsul, 'gasite' => [id, ...], 'data' => '12 decembrie' sau '']
*/

defined('_JEXEC') or die;

return static function (string $intrebare, array $articole, array $tipuri): array {
	$fara = static function (string $s): string {
		$s = mb_strtolower($s);
		$s = class_exists('Normalizer') ? (string) preg_replace('/\p{Mn}+/u', '', Normalizer::normalize($s, Normalizer::FORM_D)) : strtr($s, ['ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't']);

		return ' ' . trim((string) preg_replace('/[^a-z0-9]+/', ' ', $s)) . ' ';
	};
	$q = $fara($intrebare);

	// ce vrea sa faca (ordinea conteaza: „șterg evenimentul adăugat ieri” e o stergere)
	$actiuni = [
		'sterge'   => '/ (sterg\w*|sterge\w*|elimin\w*|scot|scoate\w*|scoateti|scoatem|da jos|dau jos|dati jos|nu mai trebuie|la gunoi|la cos) /',
		'ascunde'  => '/ (ascun\w*|retrag\w*|nu se mai vada|sa nu se mai vada|sa nu mai apara|nu mai apara|ciorna) /',
		'modifica' => '/ (modific\w*|schimb\w*|corect\w*|editez|edita\w*|actualiz\w*|repar\w*|completez|greseal\w*|gresit\w*|altfel|inlocuiesc|inlocui\w*) /',
		'publica'  => '/ (public\w*|sa apara pe site|sa se vada pe site|pun pe site|puneti pe site) /',
		'adauga'   => '/ (adaug\w*|creez|creea\w*|scriu|scrie|pun|punem|nou|noua|noi|organizam|organizez|avem|vine|va avea loc|anunt ca|anuntam) /',
	];
	$actiune = 'cauta';
	foreach ($actiuni as $a => $re) {
		if (preg_match($re, $q)) {
			$actiune = $a;
			break;
		}
	}

	// despre ce
	$despre = [
		'obiectul-lunii'    => '/ (obiectul lunii|obiect\w*) /',
		'anunturi'          => '/ (anunt\w*|banda|inchis|inchidem|program special) /',
		'articole-istorice' => '/ (povest\w*|interviu\w*|amintir\w*|scrisoar\w*|marturi\w*) /',
		'stiri'             => '/ (stir\w*|veste|vesti|vestea|noutat\w*|gazeta) /',
		'evenimente'        => '/ (eveniment\w*|expozit\w*|lansar\w*|lectie|lectii|lectia|atelier\w*|sarbator\w*|serbar\w*|ziua|zilele|scoala de vara|noaptea muzeelor|concurs\w*|intalnir\w*|comemor\w*|vernisaj\w*|spectacol\w*|concert\w*|ceremoni\w*) /',
	];
	$tip = '';
	foreach ($despre as $cat => $re) {
		if (preg_match($re, $q)) {
			$tip = $cat;
			break;
		}
	}
	// „anunțăm că...” fara alt cuvant: un anunt
	if ($tip === '' && preg_match('/ anunt /', $q)) {
		$tip = 'anunturi';
	}

	// data din intrebare („pe 12 decembrie”, „12.12”), ca ghidul sa o aminteasca la pasul cu data
	$luni = ['ianuarie', 'februarie', 'martie', 'aprilie', 'mai', 'iunie', 'iulie', 'august', 'septembrie', 'octombrie', 'noiembrie', 'decembrie'];
	$data = '';
	if (preg_match('/ (\d{1,2}) (' . implode('|', $luni) . ')( \d{4})? /', $q, $m)) {
		$data = (int) $m[1] . ' ' . $m[2] . ($m[3] ?? '');
	} elseif (preg_match('/ (\d{1,2}) (\d{1,2})( \d{4})? /', $q, $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12 && (int) $m[1] <= 31) {
		$data = (int) $m[1] . ' ' . $luni[(int) $m[2] - 1] . (isset($m[3]) ? $m[3] : '');
	}

	// cuvintele pentru cautare: ca la asistent, fara cuvintele de legatura si fara cele ale actiunii
	static $stop = ['care', 'este', 'sunt', 'pentru', 'cand', 'unde', 'cum', 'cat', 'cate', 'din', 'despre', 'sau', 'iar', 'mai', 'foarte', 'acest', 'aceasta',
		'acesta', 'aceste', 'fost', 'fiind', 'avea', 'are', 'putem', 'poate', 'pot', 'vreau', 'vrem', 'imi', 'mie', 'voi', 'noi', 'dumneavoastra', 'muzeu', 'muzeul',
		'muzeului', 'ianca', 'site', 'siteul', 'pagina', 'panou', 'panoul', 'articol', 'articolul', 'cel', 'cea', 'cele', 'cei', 'lui', 'ei', 'lor', 'una', 'unul',
		'niste', 'acum', 'azi', 'ieri', 'maine', 'trebuie', 'doresc', 'dori', 'rog', 'va', 'pe', 'la', 'cu', 'de', 'in', 'si', 'ca', 'sa', 'se', 'nu', 'ce', 'il', 'o', 'un',
		'fac', 'faci', 'face', 'facem', 'aici', 'ajut', 'ajuta', 'ajutor', 'merge', 'functioneaza', 'folosesc', 'folosi', 'cum', 'unde'];
	$tulpini = static function (string $s) use ($fara, $stop): array {
		$r = [];
		foreach (preg_split('/\s+/', trim($fara($s)), -1, PREG_SPLIT_NO_EMPTY) as $w) {
			if ((strlen($w) >= 3 || ctype_digit($w)) && !in_array($w, $stop, true)) {
				$r[] = substr($w, 0, 5);
			}
		}

		return $r;
	};
	$deScos = ['sterg', 'stear', 'elimi', 'scot', 'scoat', 'ascun', 'retra', 'modif', 'schim', 'corec', 'edite', 'edita', 'actua', 'repar', 'compl', 'publi',
		'adaug', 'creez', 'creea', 'scriu', 'scrie', 'pun', 'nou', 'noua', 'ciorn', 'gresi', 'gresa', 'altfe', 'inloc', 'vine', 'avem', 'organ', 'anunt',
		'stire', 'stiri', 'event', 'eveni', 'poves', 'obiec', 'lunii'];
	$cuv = array_values(array_unique(array_diff($tulpini($intrebare), $deScos)));
	// „anunțul cu programul”: daca tipul e anunt, cuvantul anunt nu mai ajuta la cautare
	if ($tip !== '' && $tip !== 'anunturi') {
		$cuv = array_values(array_diff($cuv, ['anunt']));
	}

	// BM25 in articolele panoului (din categoria aleasa, daca s-a spus), titlul conteaza dublu
	$docs = $tit = [];
	foreach ($articole as $i => $a) {
		if ($tip !== '' && $a['cat'] !== $tip) {
			continue;
		}
		$docs[$i] = array_count_values($tulpini($a['title'] . ' ' . $a['title'] . ' ' . strip_tags($a['text'])));
		$tit[$i]  = array_flip($tulpini($a['title']));
	}
	$gasite = [];
	if ($cuv && $docs) {
		$N   = count($docs);
		$med = array_sum(array_map('array_sum', $docs)) / $N ?: 1;
		$scor = [];
		foreach ($docs as $i => $d) {
			$len = array_sum($d);
			$s   = 0;
			foreach ($cuv as $w) {
				$df = count(array_filter($docs, static fn ($x) => isset($x[$w])));
				if (!$df || !isset($d[$w])) {
					continue;
				}
				$idf = log(1 + ($N - $df + 0.5) / ($df + 0.5));
				$tf  = $d[$w];
				$s  += $idf * ($tf * 2.2) / ($tf + 1.2 * (0.25 + 0.75 * $len / $med)) + (isset($tit[$i][$w]) ? $idf : 0);
			}
			if ($s > 0) {
				$scor[$i] = $s;
			}
		}
		arsort($scor);
		$top = $scor ? reset($scor) : 0;
		foreach ($scor as $i => $s) {
			// cel putin jumatate din cuvintele cautate trebuie sa fie in articol (altfel e o potrivire intamplatoare)
			$are = count(array_filter($cuv, static fn ($w) => isset($docs[$i][$w])));
			// ca la asistent: doar ce e aproape de cel mai potrivit, cel mult 3
			if ($are * 2 >= count($cuv) && $s >= $top * 0.6 && count($gasite) < 3) {
				$gasite[] = (int) $articole[$i]['id'];
			}
		}
	}

	// comunicatele de presa si paginile fixe nu sunt in panou: spunem unde se gasesc
	if (preg_match('/ (comunicat\w*|pagina de contact|politica|confidentialitat\w*|meniu\w*|setar\w*|utilizator\w*|parola) /', $q)) {
		return ['actiune' => 'cauta', 'tip' => '', 'text' => 'Asta nu se face din panou, ci din administrarea completă Joomla (legătura e jos, la „Bine de știut”): comunicatele de presă sunt la Conținut › Articole, categoria „Comunicate de presă”; meniurile, setările și utilizatorii au paginile lor acolo.', 'gasite' => [], 'data' => $data];
	}
	// „modific obiectul lunii”, fara alt cuvant: ultimele din acel fel
	if (!$cuv && $tip !== '' && $actiune !== 'adauga') {
		foreach ($articole as $a) {
			if ($a['cat'] === $tip && count($gasite) < 3) {
				$gasite[] = (int) $a['id'];
			}
		}
	}

	$numeTip = [];
	foreach ($tipuri as [$alias, $nume, $cat]) {
		$numeTip[$cat] = mb_strtolower($nume);
	}
	$ce = $tip !== '' ? ($numeTip[$tip] ?? '') : '';

	// raspunsul, in cuvinte simple
	if ($actiune === 'adauga' && !$gasite || ($actiune === 'adauga' && $tip !== '')) {
		if ($tip === '') {
			$text = 'Ce adăugați? Alegeți mai jos, apoi completați pașii din pagina care se deschide.';
		} else {
			$text = 'Bine. Vă deschid formularul pentru ' . $ce . '. Completați pașii de sus în jos, apoi apăsați „Salvează”.'
				. ($data !== '' && $tip === 'evenimente' ? ' La pasul „Când are loc?” alegeți ziua: ' . $data . '.' : '');
		}

		return ['actiune' => 'adauga', 'tip' => $tip, 'text' => $text, 'gasite' => [], 'data' => $data];
	}
	if (!$gasite) {
		$text = $cuv
			? 'Nu am găsit ' . ($ce !== '' ? $ce . ' ' : 'un articol ') . 'care să se potrivească. Încercați cu un cuvânt din titlu (de exemplu „căruța” sau „Ziua Eroilor”)'
				. ($ce !== '' ? ', sau uitați-vă mai jos la cele adăugate recent.' : '.')
			: ($actiune === 'cauta'
				? 'Spuneți-mi ce vreți să faceți, de exemplu: „adaug o expoziție pe 12 decembrie”, „modific știrea despre căruță” sau „ascund evenimentul Stejari pentru eroi”.'
				: 'Despre ce articol e vorba? Scrieți un cuvânt din titlul lui, de exemplu „modific știrea despre căruță”.');

		return ['actiune' => $actiune, 'tip' => $tip, 'text' => $text, 'gasite' => [], 'data' => $data];
	}
	$cate = count($gasite) === 1 ? 'acesta' : 'acestea';
	$text = match ($actiune) {
		'sterge'   => 'Am găsit ' . $cate . '. Apăsați „Șterge” la cel potrivit (vă mai întreb o dată). Ce ștergeți ajunge la coș și se poate recupera.',
		'ascunde'  => 'Am găsit ' . $cate . '. „Ascunde” îl scoate de pe site, dar îl păstrează ca ciornă.',
		'publica'  => 'Am găsit ' . $cate . '. „Publică” îl pune pe site imediat.',
		'modifica' => 'Am găsit ' . $cate . '. Apăsați „Modifică” la cel potrivit: se deschide formularul, cu tot ce e scris acum.',
		default    => 'Am găsit ' . $cate . '. Ce faceți cu ' . (count($gasite) === 1 ? 'el' : 'ele') . '?',
	};

	return ['actiune' => $actiune, 'tip' => $tip, 'text' => $text, 'gasite' => $gasite, 'data' => $data];
};
