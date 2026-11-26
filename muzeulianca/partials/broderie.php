<?php
/*
  Broderii in cusatura in cruce, desenate din puncte (ca pe ie)

  Fiecare motiv e un desen mic pe un caroiaj: R = punct rosu, N = punct negru,
  . = gol. Fiecare punct devine un „x” (doua linii in cruce) in SVG. Cand motivul
  intra pe ecran, punctele se cos pe rand, de sus in jos (vezi .broderie in
  template.css: fiecare punct are --i, numarul lui de ordine).

  Motivele sunt desenate pentru acest site (romb, pomul vietii, rozeta, chenar,
  si o hora de femei si barbati in port popular), dupa modelele obisnuite ale
  cusaturilor romanesti, nu copiate de undeva.

  Folosire:
    $broderie = require JPATH_THEMES . '/muzeulianca/partials/broderie.php';
    echo $broderie('hora', ['n' => 6, 'clasa' => 'ceva']);
*/

defined('_JEXEC') or die;

$M = [
	'femeie' => [
		'.....NNN.....',
		'....NNNNN....',
		'....NRRRN....',
		'.....RRR.....',
		'......R......',
		'....RRRRR....',
		'RRRRRNRNRRRRR',
		'....RRRRR....',
		'....RNRNR....',
		'...RRRRRRR...',
		'...RNRNRNR...',
		'..RRRRRRRRR..',
		'..NRNRNRNRN..',
		'..RRRRRRRRR..',
		'....R...R....',
		'....N...N....',
	],
	'barbat' => [
		'....NNNNN....',
		'...NNNNNNN...',
		'.....RRR.....',
		'.....RRR.....',
		'......R......',
		'....NRRRN....',
		'NNNNNRNRNNNNN',
		'....NRRRN....',
		'....RNRNR....',
		'....NNNNN....',
		'....N...N....',
		'....R...R....',
		'....N...N....',
		'....R...R....',
		'....N...N....',
		'...NN...NN...',
	],
	'romb' => [
		'....R....',
		'...RNR...',
		'..RN.NR..',
		'.RN.R.NR.',
		'RN.RNR.NR',
		'.RN.R.NR.',
		'..RN.NR..',
		'...RNR...',
		'....R....',
	],
	'pom' => [
		'....R....',
		'...RRR...',
		'.R..N..R.',
		'RRR.N.RRR',
		'.N..N..N.',
		'..N.N.N..',
		'R..NNN..R',
		'RR..N..RR',
		'.NN.N.NN.',
		'...NNN...',
		'....N....',
		'..RRRRR..',
		'.RNRNRNR.',
	],
	'rozeta' => [
		'...R.R...',
		'..RNRNR..',
		'.RN.N.NR.',
		'RN.RRR.NR',
		'.RNRNRNR.',
		'RN.RRR.NR',
		'.RN.N.NR.',
		'..RNRNR..',
		'...R.R...',
	],
	'chenar' => [
		'R...R...',
		'.N.N.N.N',
		'..R...R.',
		'.N.N.N.N',
		'R...R...',
	],
];

/*
  $fel: 'hora' (femei si barbati de mana, n figuri), 'chenar' (banda repetata, n ori)
  sau numele unui motiv; $o: n, clasa, pas (marimea unui punct in px, implicit 8)
*/
return static function (string $fel, array $o = []) use ($M): string {
	$n   = max(1, (int) ($o['n'] ?? 1));
	$pas = (int) ($o['pas'] ?? 8);
	// caroiajul final: motivele puse unul langa altul
	if ($fel === 'hora') {
		$rand = [];
		for ($k = 0; $k < $n; $k++) {
			$fig = $M[$k % 2 ? 'barbat' : 'femeie'];
			foreach ($fig as $y => $r) {
				// mainile se ating: figurile se lipesc fara spatiu
				$rand[$y] = ($rand[$y] ?? '') . $r;
			}
		}
		$harta = $rand;
	} elseif ($fel === 'chenar') {
		$harta = array_map(static fn ($r) => str_repeat($r, $n), $M['chenar']);
	} elseif ($fel === 'coloana') {
		// chenarul intors pe verticala, repetat in jos (firul de la Istoric)
		$col   = [];
		$ch    = $M['chenar'];
		for ($c = 0, $L = strlen($ch[0]); $c < $L; $c++) {
			$col[] = implode('', array_map(static fn ($r) => $r[$c], $ch));
		}
		$harta = array_merge(...array_fill(0, $n, $col));
	} else {
		$harta = $M[$fel] ?? $M['romb'];
	}
	$h = count($harta);
	$w = max(array_map('strlen', $harta));
	$x = ['R' => '', 'N' => ''];
	$i = 0;
	// punctele se cos de sus in jos, rand cu rand
	foreach ($harta as $y => $r) {
		for ($c = 0, $L = strlen($r); $c < $L; $c++) {
			$ch = $r[$c];
			if (!isset($x[$ch])) {
				continue;
			}
			$a  = $c * $pas + 1.5;
			$b  = $y * $pas + 1.5;
			$s  = $pas - 3;
			$x[$ch] .= '<path style="--i:' . $i++ . '" d="M' . $a . ' ' . $b . 'l' . $s . ' ' . $s . 'M' . ($a + $s) . ' ' . $b . 'l-' . $s . ' ' . $s . '"/>';
		}
	}

	return '<svg class="broderie broderie--' . htmlspecialchars($fel) . (isset($o['clasa']) ? ' ' . htmlspecialchars($o['clasa']) : '') . '" viewBox="0 0 ' . ($w * $pas) . ' ' . ($h * $pas) . '" width="' . ($w * $pas) . '" height="' . ($h * $pas) . '" aria-hidden="true" focusable="false" style="--n:' . $i . '">'
		. '<g class="broderie__r">' . $x['R'] . '</g><g class="broderie__n">' . $x['N'] . '</g></svg>';
};
