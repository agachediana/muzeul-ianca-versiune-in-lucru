<?php
/*
  Raspunsul asistentului FARA model de inteligenta artificiala.

  Asistentul gaseste oricum singur, prin cautare, bucatile de pe site care se potrivesc
  cu intrebarea si butoanele spre locul exact (vezi html/com_content/featured/asistent.php).
  Modelul (Gemma) doar punea in cuvinte ce s-a gasit. Aici raspunsul se alcatuieste direct
  din ce s-a gasit, dupa reguli:
    - intrebari practice (program, o zi anume, adresa, telefon, e-mail, bilete, grupuri,
      evenimente): raspunsul vine din setarile site-ului, mereu la zi;
    - „exista / aveti …?”: obiectele potrivite din inventar, numarate si enumerate;
    - un loc de pe site (o cladire, un tur, un album, o scanare 3D): descrierea lui;
    - orice altceva: propozitiile cele mai potrivite din pagina gasita, citate ca atare;
    - nimic gasit: spune sincer si da telefonul muzeului.
  Nu inventeaza nimic: fiecare cuvant vine din site sau din frazele fixe de mai jos.
  Raspunde pe loc (fara asteptare) si nu are nevoie de niciun program pornit pe calculator.

  Folosire:
    $raspunde = require __DIR__ . '/raspuns-fara-model.php';
    $text = $raspunde([... vezi cheile mai jos ...]);

  Fisierul nu foloseste Joomla (doar functia de traducere primita), ca sa poata fi
  incercat si separat (asistent/test-fara-model.js).
*/

defined('_JEXEC') or die;

return static function (array $c): array {
	$t        = $c['t'];                 // functia de traducere a frazelor fixe (mi_t)
	// intrebarea: litere mici, fara diacritice, cate un spatiu intre cuvinte si la capete
	$qNorm    = ' ' . trim((string) preg_replace('/ +/', ' ', $c['qNorm'])) . ' ';
	// la fel, plus intrebarea de dinainte cand e o continuare („si duminica?”)
	$ctx      = ' ' . trim((string) preg_replace('/ +/', ' ', $c['qCtx'])) . ' ';
	$q        = $c['q'];                 // tulpinile cuvintelor din intrebare
	$cuvinte  = $c['cuvinte'];           // functia care scoate tulpinile dintr-un text
	$m        = $c['muzeu'];
	$telefon  = (string) $c['telefon'];
	$program  = (string) $c['program'];
	$surse    = array_values($c['surse']);   // butoanele: ['titlu', 'loc']
	$bucati   = $c['bucati'];            // ce s-a gasit, in ordinea potrivirii: ['titlu', 'text', 'loc', 'inventar']
	$grupe    = $c['grupe'];             // inventarul potrivit, pe colectii: ['Etnografie' => [['obiect' => ...], ...]]
	$exista   = (bool) $c['exista'];     // intrebare de felul „exista / aveti …?”
	$azi      = $c['azi'];               // DateTime, ora Romaniei
	$reparat  = $c['reparat'] ?? [];     // cuvinte scrise gresit si indreptate: ['stregar' => 'stergar']

	$are   = static fn (string $re, ?string $in = null): bool => (bool) preg_match('/ (' . $re . ')\w*/', $in ?? $ctx);
	$punct = static fn (string $s): string => str_ends_with(trim($s), '…') ? trim($s) : rtrim(trim($s), " .;,") . '.';
	// formula butonului, aceeasi ca in raspunsurile cu model (template.js o recunoaste)
	$buton = static function (?array $s) use ($t): string {
		return $s ? ' ' . $t('Te pot duce acolo: apasă') . ' «' . $s['titlu'] . '» ' . $t('mai jos.') : '';
	};
	$primulLoc    = null;
	$primaPagina  = null;
	foreach ($surse as $s) {
		$ePagina = str_starts_with($s['titlu'], $t('Pagina') . ' ·');
		if ($ePagina) {
			$primaPagina ??= $s;
		} elseif (!empty($s['loc'])) {
			$primulLoc ??= $s;
		}
	}
	$nota = '';
	if ($reparat) {
		$nota = ' (' . $t('Am căutat') . ' „' . implode('”, „', array_values($reparat)) . '”.)';
	}

	/* ---- cine esti, salut, multumesc ---- */
	if ($are('cine esti|ce esti|esti (un )?(robot|om|program|ai)|who are you|what are you|are you (a )?(robot|human|bot|ai)|qui es tu|wer bist du|quien eres', $qNorm)) {
		return ['text' => $t('Sunt asistentul site-ului Muzeului Ianca: un program care caută în paginile site-ului și vă arată ce a găsit. Nu sunt un om. Pot ajuta cu programul, biletele, colecțiile, evenimentele și istoria locului.'), 'butoane' => false];
	}
	if (preg_match('/^ (va |iti |ok |bine )?(multumesc|multumim|mersi|thanks|thank you|merci|danke|gracias)( mult| frumos| beaucoup| very much| schon)? $/', $qNorm)) {
		return ['text' => $t('Cu plăcere. Vă așteptăm la muzeu.'), 'butoane' => false];
	}
	if (preg_match('/^ (buna( ziua| seara| dimineata)?|salut(are)?|hello|hi|hey|good (morning|afternoon|evening)|bonjour|bonsoir|hallo|guten tag|hola|buenos dias|servus) $/', $qNorm)) {
		return ['text' => $t('Bună ziua. Întrebați-mă despre program, bilete, colecții, evenimente sau istoria muzeului.'), 'butoane' => false];
	}

	/* ---- intrebarile practice: din setarile site-ului ---- */
	$despreObiect = $exista && ($grupe || $are('obiect|scana|vechi|objet|objekt|objeto|old', $qNorm));
	$parti        = [];
	$cuPagina     = false;
	// un anume lucru despre bilete (retur, nemulțumiri, cine vinde, ce include): propozitia din sectiunea Bilete
	if (!$despreObiect && !empty($c['bilete'])) {
		$aspecte = [
			['retur|ramburs|banii inapoi|bani inapoi|refund|money back|rembours|erstatt|reembols|devoluc|devolver', 'retur'],
			['reclama|plang|nemultum|complain|plainte|beschwer|reklam|queja', 'nemul'],
			['vinde|vanzat|vanzator|sells|seller|vend|verkauf', 'vinde'],
			['include|inclus|inclu|enthalt', 'inclu'],
		];
		foreach ($aspecte as $k => [$re, $st]) {
			// „cine vinde” si „ce include” doar cand e vorba de bilete („ce include turul?” nu)
			if (!$are($re) || ($k >= 2 && !$are('bilet|ticket|billet|karte|entrada|eintritt|intrar'))) {
				continue;
			}
			$text  = (string) preg_replace('/\b(str|nr|art|lit|jud|prof|dr)\.\s+/iu', "$1.\u{1F}", (string) $c['bilete']);
			$gasit = array_values(array_filter(array_map(static fn ($p) => str_replace("\u{1F}", ' ', $p), preg_split('/(?<=[.!?])\s+(?=\p{Lu})/u', $text) ?: []), static fn ($p) => in_array($st, $cuvinte($p), true)));
			if ($gasit) {
				return ['text' => $t('Din pagina') . ' „' . $t('Vizită și bilete') . '”: ' . $punct(implode(' ', array_slice($gasit, 0, 2))) . $buton($primaPagina), 'butoane' => true];
			}
		}
	}
	if (!$despreObiect) {
		// o zi anume: „lunea e deschis?”, „si duminica?”, „azi e deschis?”
		$zile = [
			'lun(i|ea)|monday|lundi|montag|lunes'                   => 0,
			'mart(i|ea)|tuesday|mardi|dienstag|martes'              => 1,
			'miercur(i|ea)|wednesday|mercredi|mittwoch|miercoles'   => 2,
			'jo(i|ia)|thursday|jeudi|donnerstag|jueves'             => 3,
			'viner(i|ea)|friday|vendredi|freitag|viernes'           => 4,
			'sambat(a|ta)|saturday|samedi|samstag|sabado'           => 5,
			'duminic(a|ii)|sunday|dimanche|sonntag|domingo'         => 6,
		];
		$zi = null;
		foreach ($zile as $re => $i) {
			if (preg_match('/ (' . $re . ') /', $qNorm)) {
				$zi = $i;
				break;
			}
		}
		$w = ((int) $azi->format('N')) - 1;   // 0 = luni
		$cuvantZi = '';
		if ($zi === null && preg_match('/ (azi|astazi|acum|today|now|aujourd hui|heute|hoy) /', $qNorm)) {
			$zi = $w;
			$cuvantZi = $t('Azi');
		} elseif ($zi === null && preg_match('/ (maine|tomorrow|demain|morgen|manana) /', $qNorm)) {
			$zi = ($w + 1) % 7;
			$cuvantZi = $t('Mâine');
		}
		$deProgram = $are('progr|orar|deschi|inchi|ora|ore|open|close|hour|ouvert|ferme|horair|geoffn|geschloss|offnung|horario|abiert|cerrad');
		// „si duminica?” (continuare), „maine pot veni?”; nu si „ce vreme e maine?”
		if ($zi !== null && ($deProgram || !empty($c['continuare']) || $are('veni|vin|venim|vizit|trec|merg|visit|come', $qNorm)) && isset($m['orar'][$zi])) {
			$z    = $m['orar'][$zi];
			$nume = $cuvantZi !== '' ? $cuvantZi . ' (' . mb_strtolower($t($z['zi'])) . ')' : $t($z['zi']);
			$parti[] = $z['deschis']
				? $nume . ' ' . $t('muzeul este deschis între') . ' ' . $z['deschis'] . ' ' . $t('și') . ' ' . $z['inchis'] . '.'
				: $nume . ' ' . $t('muzeul este închis.');
			if ($program) {
				$parti[] = $t('Programul întreg') . ': ' . $punct($program);
			}
		} elseif ($program && $deProgram && !$are('eveniment|event|veranstalt', $qNorm)) {
			$parti[] = $t('Programul muzeului') . ': ' . $punct($program);
		}
		if (($adr = trim((string) ($m['adresa'] ?? ''))) && ($are('adres|address|adresse|direcc|ajung|locati|strad|parca') || (!$primulLoc && $are('unde (e|este|se afla|il gasesc|va gasesc)|where is|ou se trouve|wo ist|donde esta', $qNorm)))) {
			$parti[] = $t('Adresa') . ': ' . $punct($adr);
		}
		if ($are('pret|cost|bilet|tarif|intrar|price|ticket|prix|billet|preis|eintritt|precio|entrada|gratuit|free')) {
			$pret = trim((string) ($m['preturi'] ?? ''));
			$parti[] = $pret !== ''
				? $t('Prețurile biletelor') . ': ' . $punct((string) preg_replace('/\s*\R+\s*/u', '; ', $pret))
				: $t('Prețurile biletelor nu sunt publicate pe site; le aflați la telefon.');
			if (trim((string) ($m['bilete'] ?? '')) !== '') {
				$parti[] = $t('Biletele se pot cumpăra și online, din pagina Vizită și bilete.');
			}
			$cuPagina = true;
		}
		if ($are('grup|clas|elev|scolar|copii|group|class|school|pupil|groupe|eleve|gruppe|schul|grupo|alumn')) {
			$grup    = trim((string) ($m['grupuri'] ?? ''));
			$parti[] = $grup !== '' ? $punct($grup) : $t('Pentru grupuri și clase de elevi, sunați înainte la muzeu: stabilim împreună ziua și ora.');
			$cuTel   = true;
		}
		if (($mail = trim((string) ($m['email'] ?? ''))) && $are('mail|email|correo|courriel')) {
			$parti[] = $t('E-mail') . ': ' . $mail . '.';
		}
		if ($are('eveniment|urmeaz|event|upcoming|evenement|veranstalt|evento')) {
			$urm = array_slice(array_values(array_filter($c['evenimente'], static fn ($e) => $e['stare'] !== 'trecut')), 0, 5);
			$parti[] = $urm
				? $t('Evenimente care urmează') . ': ' . implode('; ', array_map(static fn ($e) => $e['titlu'] . ' (' . $e['data_text'] . ')', $urm)) . '.'
				: $t('Acum nu sunt anunțate evenimente viitoare. Cele de până acum sunt pe pagina Evenimente.');
			$cuPagina = true;
		}
		if ($telefon && (!empty($cuTel) || $are('telef|teleph|numar|contact|sun|phone|call|appel|anruf|llam'))) {
			$parti[] = $t('Telefon') . ': ' . $telefon . '.';
		}
	}
	if ($parti) {
		return ['text' => implode(' ', $parti) . ($cuPagina ? $buton($primaPagina) : ''), 'butoane' => true];
	}

	/* ---- „exista / aveti …?”: inventarul ---- */
	// doar cand si cautarea a ales inventarul ca loc potrivit (are buton spre el): la „ce povesti
	// exista?” un titlu de tablou cu „povesti” in el nu e raspunsul
	$cuInventar = (bool) array_filter($surse, static fn ($s) => str_starts_with($s['titlu'], $t('Inventarul colecției')));
	if ($grupe && $cuInventar) {
		$r = [];
		foreach ($grupe as $colectie => $obiecte) {
			// acelasi nume de mai multe ori in inventar („Ștergar” de 11 ori) apare o data, cu numarul
			$nume = [];
			foreach (array_count_values(array_map(static fn ($o) => $o['obiect'], $obiecte)) as $ob => $k) {
				$nume[] = $k > 1 ? $ob . ' (' . $k . ')' : $ob;
			}
			$n    = count($obiecte);
			$r[]  = $t('În inventarul colecției') . ' ' . $t($colectie) . ' '
				. ($n === 1 ? $t('este un obiect care se potrivește') : $t('sunt') . ' ' . $n . ' ' . $t('obiecte care se potrivesc'))
				. ': ' . implode('; ', array_slice($nume, 0, 8)) . (count($nume) > 8 ? ' ' . $t('și altele') : '') . '.';
		}
		$trei = '';
		foreach ($surse as $s) {
			if (str_starts_with($s['titlu'], $t('Scanări 3D'))) {
				$trei = ' ' . $t('Unul dintre ele se poate roti și în 3D.');
				break;
			}
		}

		return ['text' => $t('Da.') . ' ' . implode(' ', $r) . $trei . $nota . $buton($primulLoc ?? ($surse[0] ?? null)), 'butoane' => true];
	}

	/* ---- ce s-a gasit pe site ---- */
	// propozitiile unei bucati care se potrivesc cel mai bine cu intrebarea, in ordinea din text
	$citat = static function (string $text, int $cate = 2, int $lung = 420) use ($q, $cuvinte): string {
		// „prof. Ion M. Bărbuceanu” nu e sfarsit de propozitie: prescurtarile si initialele raman lipite
		$text = (string) preg_replace('/\b(prof|dr|ing|col|gen|lt|cpt|mr|pr|nr|str|jud|sf|av|arh|ec|conf|lect|univ|dl|dna|etc|cca|art|pag|vol|ed|sc|st|com|loc|mun|bd|tel)\.\s+/iu', "$1.\u{1F}", $text);
		$text = (string) preg_replace('/\b(\p{Lu})\.\s+(?=\p{Lu})/u', "$1.\u{1F}", $text);
		// dupa punct urmeaza litera mica: nu e sfarsit de propozitie („un O.N.G. de utilitate publică”)
		$text = (string) preg_replace('/\.\s+(?=\p{Ll})/u', ".\u{1F}", $text);
		$prop = array_map(static fn ($x) => str_replace("\u{1F}", ' ', $x), preg_split('/(?<=[.!?…])\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: []);
		$scor = [];
		foreach ($prop as $i => $p) {
			$scor[$i] = count(array_intersect($q, $cuvinte($p)));
		}
		arsort($scor);
		$alese = array_slice(array_keys(array_filter($scor)), 0, $cate);
		if (!$alese) {
			$alese = [0];
		}
		sort($alese);
		$r = '';
		foreach ($alese as $i) {
			$p = trim($prop[$i] ?? '');
			$r .= ($r === '' ? '' : ' ') . $p;
		}
		if (mb_strlen($r) > $lung) {
			$r = rtrim((string) preg_replace('/\s+\S*$/u', '', mb_substr($r, 0, $lung)), ' ,;:') . '…';
		}

		return $r;
	};

	// bucata din care se raspunde: cea a primului buton (cautarea a ales-o ca loc potrivit);
	// altfel, textul de pagina cel mai potrivit. Un loc fara buton nu a fost destul de potrivit.
	$prima = null;
	if ($surse) {
		foreach ($bucati as $b) {
			if ($b['eticheta'] === $surse[0]['titlu']) {
				$prima = $b;
				break;
			}
		}
	}
	$pagina = null;
	foreach ($bucati as $b) {
		if (empty($b['loc'])) {
			$pagina = $b;
			break;
		}
	}
	// o pagina intreaga a site-ului („Pagina · Oamenii muzeului”) are doar o descriere scurta:
	// daca textul unei pagini se potriveste cel putin la fel de bine, raspunsul vine din text
	if ($prima && !empty($prima['loc']) && str_starts_with($prima['titlu'], 'Pagina ') && $pagina && $pagina['scorAcum'] >= $prima['scorAcum']) {
		$prima = $pagina;
	}
	$prima ??= $pagina;
	if ($prima) {
		// un loc exact (cladire, tur, album, scanare 3D): descrierea lui
		if (!empty($prima['loc'])) {
			$text = $citat($prima['text'], 2, 480);

			return ['text' => ($exista ? $t('Da.') . ' ' : '') . $punct($text) . $nota . $buton($primulLoc ?? ($surse[0] ?? null)), 'butoane' => true];
		}
		// o pagina a site-ului: citat, cu titlul paginii. Doar daca pagina chiar e despre intrebare:
		// cel putin doua cuvinte din intrebare, sau cele mai multe dintre ele („capitala Frantei”
		// nu e „reparatii capitale”)
		// (cuvintele de intrebare, „cine”, „spune-mi”, nu se numara)
		$qSens  = array_values(array_diff($q, ['cine', 'spune', 'zice', 'arata', 'poves', 'stii', 'stiti', 'afla', 'vedea', 'vad', 'vezi', 'exist', 'aveti', 'gases', 'cauta', 'who', 'tell', 'show', 'see']));
		$gasite = count(array_intersect($qSens, $cuvinte($prima['titlu'] . ' ' . $prima['text'])));
		$text   = $gasite >= 2 || ($qSens && $gasite / count($qSens) >= 0.6) ? $citat($prima['text'], 3, 460) : '';
		// prima pagina nu e despre intrebare (la „interviurile au subtitrări?” iese un interviu, din titlu):
		// o alta pagina gasita, care chiar are cuvintele intrebarii (aici Declarația de accesibilitate)
		// (cuvintele se compara pe 6 litere: „transcrierea” nu e „transportul”, „interviu” nu e „interiorul”)
		$stopCuvinte = $cuvinte('', true);
		$sase = static function (string $s) use ($stopCuvinte): array {
			$n = trim(strtolower((string) preg_replace('/[^a-z0-9]+/i', ' ', class_exists('Normalizer') ? (string) preg_replace('/\p{Mn}+/u', '', (string) Normalizer::normalize(mb_strtolower($s), Normalizer::FORM_D)) : $s)));
			$r = [];
			foreach (preg_split('/ +/', $n, -1, PREG_SPLIT_NO_EMPTY) as $w) {
				if (strlen($w) >= 5 && !in_array($w, $stopCuvinte, true)) {
					$r[] = substr($w, 0, 6);
				}
			}

			return array_values(array_unique($r));
		};
		$q6 = $sase($qNorm);
		if ($text === '' && count($q6) >= 2) {
			foreach ($bucati as $bx) {
				if (!empty($bx['loc']) || $bx === $prima) {
					continue;
				}
				if (count(array_intersect($q6, $sase($bx['titlu'] . ' ' . $bx['text']))) >= 2) {
					$btX = null;
					foreach ($surse as $s) {
						if ($s['titlu'] === $bx['titlu']) {
							$btX = $s;
							break;
						}
					}

					return ['text' => $t('Din pagina') . ' „' . $bx['titlu'] . '”: ' . $punct($citat($bx['text'], 2, 460)) . $nota . $buton($btX), 'butoane' => $btX !== null];
				}
			}
		}
		if ($text === '') {
			$surse = [];
		}
		if ($text !== '') {
			$r = $t('Din pagina') . ' „' . $prima['titlu'] . '”: ' . $punct($text);
			// o a doua pagina, doar daca prima a dat putin
			$alta = null;
			foreach ($bucati as $b) {
				if (empty($b['loc']) && $b['titlu'] !== $prima['titlu']) {
					$alta = $b;
					break;
				}
			}
			if (mb_strlen($r) < 200 && $alta && count(array_intersect($qSens, $cuvinte($alta['text']))) >= min(2, count($qSens))) {
				$r .= ' ' . $t('Și din pagina') . ' „' . $alta['titlu'] . '”: ' . $punct($citat($alta['text'], 1, 240));
			}

			return ['text' => $r . $nota . $buton($surse[0] ?? null), 'butoane' => true];
		}
	}

	/* ---- nimic gasit ---- */
	if ($surse) {
		return ['text' => $t('Nu am un răspuns scurt, dar locurile de pe site care se potrivesc cu întrebarea sunt mai jos.'), 'butoane' => true];
	}

	return ['text' => $t('Nu am găsit pe site un răspuns la această întrebare. Muzeul vă răspunde la telefon') . ($telefon ? ' ' . $telefon : '') . ($program ? ' (' . $program . ')' : '') . '.', 'butoane' => false];
};
