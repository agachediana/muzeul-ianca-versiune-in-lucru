<?php
/*
  Traducerea automată a site-ului în engleză, franceză, germană și spaniolă,
  cu modelul muzeului (llama-server, pornit cu porneste-asistent.bat).

  Ce traduce: articolele publicate (titlu, text, descriere, textele pozelor),
  categoriile, titlurile din meniu și câteva texte din setările temei (program,
  textele de pe Acasă, prețuri și condiții). Traducerile se păstrează în tabelul
  #__muzeu_traduceri, împreună cu o amprentă a textului românesc: când textul
  românesc se schimbă, traducerea veche nu se mai arată și se face una nouă.

  Cu --mereu verifică din 30 în 30 de secunde dacă e ceva nou de tradus, deci un
  articol adăugat din Panoul muzeului apare tradus după câteva minute. Asistentul
  îl găsește în orice limbă (vezi partials/cunostinte-date.php).

  Folosire (din folderul site-ului sau cu calea lui):
    php asistent/traduceri.php C:\xampp\htdocs\joomla --mereu
    php asistent/traduceri.php C:\xampp\htdocs\joomla --o-data
  Adresa modelului si cheia de acces vin din setarile temei (tabul Asistent), ca pe site;
  variabilele MODEL_URL si MODEL_CHEIE le inlocuiesc (de exemplu pentru teste).
  Pe un server cu cPanel (ROMARG) se ruleaza ca sarcina programata (cron), cu --o-data,
  la 10-15 minute; legatura cu modelul trece prin partials/model.php al temei.
*/

$site = rtrim($argv[1] ?? '', '\\/');
if (!is_file($site . '/configuration.php')) {
	exit("folosire: php traduceri.php <folderul site-ului> [--mereu|--o-data]\n");
}
$mereu = in_array('--mereu', $argv, true);

// datele bazei de date, din configuration.php al site-ului
require $site . '/configuration.php';
$cfg = new JConfig();
$db  = new mysqli($cfg->host, $cfg->user, $cfg->password, $cfg->db);
$db->set_charset('utf8mb4');
$p   = $cfg->dbprefix;

// modelul, prin serviciul comun al temei (adresa si cheia din setarile temei, ca pe site)
require $site . '/templates/muzeulianca/partials/model.php';
$setari = json_decode((string) ($db->query("SELECT params FROM {$p}template_styles WHERE template = 'muzeulianca' AND client_id = 0 ORDER BY home DESC LIMIT 1")->fetch_assoc()['params'] ?? '{}'), true) ?: [];
$model  = new MuzeuModel(
	(string) (getenv('MODEL_URL') ?: ($setari['asistentUrl'] ?? '')),
	(string) (getenv('MODEL_CHEIE') ?: ($setari['asistentCheie'] ?? '')),
	rtrim((string) $cfg->tmp_path, '\\/')
);

$limbi = ['en' => 'English', 'fr' => 'French', 'de' => 'German', 'es' => 'Spanish'];
// --limbi=en,fr: doar unele limbi (doua ferestre in paralel merg de doua ori mai repede, vezi porneste-asistent.bat)
foreach ($argv as $a) {
	if (str_starts_with($a, '--limbi=')) {
		$limbi = array_intersect_key($limbi, array_flip(explode(',', substr($a, 8))));
	}
}

// un singur traducator odata pentru aceleasi limbi
$lacat = fopen(sys_get_temp_dir() . '/muzeu-traduceri-' . implode('-', array_keys($limbi)) . '.lock', 'c');
if (!flock($lacat, LOCK_EX | LOCK_NB)) {
	exit("traducerile pentru aceste limbi ruleaza deja in alta fereastra\n");
}
$jurnal = static fn (string $s) => print(date('H:i:s') . ' ' . $s . "\n");

// textele de tradus, cu cele vazute de toti vizitatorii la inceput
function texte(mysqli $db, string $p): array
{
	$t = [];
	// setarile temei afisate pe site
	$st = $db->query("SELECT params FROM {$p}template_styles WHERE template = 'muzeulianca' AND client_id = 0 ORDER BY home DESC LIMIT 1")->fetch_assoc();
	$par = json_decode($st['params'] ?? '{}', true) ?: [];
	foreach (['siteTagline', 'program', 'adresa', 'denumireOficiala', 'sediu', 'heroSub', 'heroWhy', 'heroCta1Text', 'heroCta2Text', 'preturi', 'grupuri', 'conditiiBilete'] as $k) {
		$t[] = ['param', 0, $k, (string) ($par[$k] ?? ''), false];
	}
	// titlurile din meniu (fara paginile interne ale panoului)
	$r = $db->query("SELECT id, title FROM {$p}menu WHERE client_id = 0 AND published = 1 AND menutype IN ('mainmenu', 'altepagini')
		AND alias NOT LIKE 'adauga-%' AND alias NOT IN ('panou', 'panou-intrare', 'cunostinte', 'asistent')");
	while ($m = $r->fetch_assoc()) {
		$t[] = ['meniu', (int) $m['id'], 'title', $m['title'], false];
	}
	// categoriile de articole
	$r = $db->query("SELECT id, title, description FROM {$p}categories WHERE extension = 'com_content' AND published = 1");
	while ($c = $r->fetch_assoc()) {
		$t[] = ['categorie', (int) $c['id'], 'title', $c['title'], false];
		$t[] = ['categorie', (int) $c['id'], 'description', (string) $c['description'], true];
	}
	// articolele publicate, cele modificate de curand primele
	$r = $db->query("SELECT id, title, introtext, `fulltext`, metadesc, images FROM {$p}content
		WHERE state = 1 AND alias NOT IN ('panoul-muzeului') ORDER BY modified DESC");
	while ($a = $r->fetch_assoc()) {
		$id = (int) $a['id'];
		$t[] = ['articol', $id, 'title', $a['title'], false];
		$t[] = ['articol', $id, 'metadesc', (string) $a['metadesc'], false];
		$img = json_decode((string) $a['images'], true) ?: [];
		foreach (['image_intro_alt', 'image_fulltext_alt', 'image_intro_caption', 'image_fulltext_caption'] as $k) {
			$t[] = ['articol', $id, $k, (string) ($img[$k] ?? ''), false];
		}
		$t[] = ['articol', $id, 'introtext', (string) $a['introtext'], true];
		$t[] = ['articol', $id, 'fulltext', (string) $a['fulltext'], true];
	}

	// textele din fisiere (inventare, descrieri de poze), notate de tema la afisare
	$r = @$db->query("SELECT id, text FROM {$p}muzeu_texte");
	while ($r && $x = $r->fetch_assoc()) {
		$t[] = ['text', (int) $x['id'], 'text', $x['text'], false];
	}

	$t = array_values(array_filter($t, static fn ($x) => trim(strip_tags($x[3])) !== '' || preg_match('/<img|<iframe/i', $x[3])));
	// intai textele scurte de pe tot site-ul (titluri, poze, inventare), apoi inceputurile articolelor, apoi restul textelor
	$rang = static fn ($x) => $x[2] === 'fulltext' ? 2 : ($x[4] ? 1 : 0);
	usort($t, static fn ($a, $b) => $rang($a) <=> $rang($b));

	return $t;
}

// o cerere la model; intoarce textul tradus sau null
function intreaba(MuzeuModel $model, string $limba, string $text, bool $html, float $temp = 0.2, string $ce = '', bool $strict = false): ?string
{
	$sistem = "You are a professional translator for the website of the Ianca Museum (in Romanian: Muzeul Ianca), a local museum of history and ethnography in the town of Ianca, Brăila County, Romania.\n"
		. "Translate the user's text from Romanian into {$limba}." . ($ce !== '' ? " The text is {$ce}." : '') . "\n"
		. ($strict ? "Important: a previous attempt left whole sentences in Romanian. Every sentence of your answer must be in {$limba}; only proper names stay as they are.\n" : '')
		. "Rules:\n"
		. "- Keep the meaning exactly. Do not add, explain or leave out anything.\n"
		. ($html ? "- The text is HTML. Keep every tag, attribute, URL and the order of elements exactly as they are; translate only the readable text and the alt and title attributes.\n" : '')
		. "- Keep names of people, places, schools and institutions as written (for example Ianca, Brăila, Ion M. Bărbuceanu). Translate common words around them.\n"
		. "- Keep text in curly braces, such as {emailcloak=off}, unchanged.\n"
		. "- Translate everything else, including traditional Romanian object, tool and costume names (for example ie, maramă, ștergar, scoarță, hârdău, satâr, prășitoare, vârtelniță, ploscă, ladă de zestre): write the {$limba} equivalent, and you may add the Romanian word in parentheses after it. brăilean / brăileană = from Brăila. Moș Crăciun = Santa Claus (Father Christmas).\n"
		. "- Meaning of traditional objects (translate the meaning, not a similar-looking word): ștergar = embroidered ritual towel; scoarță = woven wool wall rug; ie = embroidered peasant blouse; cămașă = peasant shirt; maramă = thin woven headscarf; fotă / catrință = woven wrap skirt; opinci = leather peasant sandals; hârdău = wooden tub; cofă = wooden water bucket; satâr = meat cleaver; prășitoare = hand hoe; plug = plough; grapă = harrow; vârtelniță = yarn swift; fus = spindle; furcă de tors = distaff; război de țesut = weaving loom; ladă de zestre = dowry chest; ploscă = wooden flask; căruță = horse cart; car = ox cart; icoană pe sticlă = icon painted on glass; candelă = oil lamp for icons.\n"
		. "- Museum glossary (Romanian = meaning): Muzeul Ianca = the Ianca Museum; Corpul A/B/C/D, corp = one of the four buildings of the museum (Building A...); Acasă = home page; Istoric = history; Câmpia Brăilei = the Brăila Plain; casa țărănească = peasant house; prof. = teacher; din 1999 = since 1999; Asociația „Muzeul” Ianca = the name of the association (keep „Muzeul” as it is).\n"
		. "- If the text is already in {$limba}, return it unchanged.\n"
		. "- Answer with the translation only: no quotes, no notes, no code fences.";
	$j = $model->complet(
		[['role' => 'system', 'content' => $sistem], ['role' => 'user', 'content' => $text]],
		// la textele scurte un raspuns lung inseamna ca modelul s-a blocat intr-o bucla: ne oprim repede
		['temperature' => $temp, 'max_tokens' => $html ? 3000 : min(3000, 120 + 3 * mb_strlen($text)), 'timeout' => 900]
	);
	if ($j === null) {
		return null;
	}
	if (($j['choices'][0]['finish_reason'] ?? '') === 'length') {
		return null;
	}
	$t = trim((string) ($j['choices'][0]['message']['content'] ?? ''));
	$t = preg_replace('/^```[a-z]*\s*|\s*```$/i', '', $t);

	return $t === '' ? null : $t;
}

// HTML-ul lung se traduce pe bucati, taiat intre elementele de bloc (paragrafe, titluri, liste)
function bucati_html(string $html, int $max = 1800): array
{
	$parti = preg_split('#(?<=</p>|</h[1-6]>|</ul>|</ol>|</figure>|</blockquote>|</table>|</div>|<hr>|<hr />|<br><br>)#i', $html, -1, PREG_SPLIT_NO_EMPTY);
	$r = [];
	$cur = '';
	foreach ($parti as $x) {
		if ($cur !== '' && strlen($cur) + strlen($x) > $max) {
			$r[] = $cur;
			$cur = '';
		}
		$cur .= $x;
	}
	if ($cur !== '') {
		$r[] = $cur;
	}

	return $r;
}

$etichete = static fn (string $s) => preg_match_all('#<[a-z/][^>]*>#i', $s);

// a ramas textul in romana? (modelul copiaza uneori paragrafe in loc sa le traduca)
// numaram cuvintele de legatura care exista doar in romana
function romana(string $t): bool
{
	$cuv = preg_split('/[^\p{L}]+/u', mb_strtolower(strip_tags($t)), -1, PREG_SPLIT_NO_EMPTY);
	if (count($cuv) < 6) {
		return false;
	}
	$semne = ['și', 'şi', 'în', 'din', 'cu', 'pentru', 'care', 'fost', 'sunt', 'lui', 'unei', 'unui', 'această', 'după', 'până', 'către', 'într', 'acestea', 'fiind', 'avea'];
	$n = count(array_filter($cuv, static fn ($w) => in_array($w, $semne, true)));

	return $n >= 3 && $n / count($cuv) > 0.03;
}

// macar un paragraf (sau rand de lista) ramas in romana, intr-un text lung
function romana_undeva(string $t): bool
{
	foreach (preg_split('#</p>|</li>|</h\d>|<br\s*/?>|\n#i', $t) as $bucata) {
		if (romana($bucata)) {
			return true;
		}
	}

	return false;
}

// mici corecturi dupa traducere (cuvinte pe care modelul le lasa in romana)
function corecteaza(string $t, string $limba): string
{
	return match ($limba) {
		'English' => preg_replace('/\b[Bb]răilean(a|ă)?\b/u', 'Brăila', $t),
		'German'  => preg_replace('/\bBrăileaner (\p{Lu}\p{Ll}+)/u', 'Brăila-$1', $t),
		default   => $t,
	};
}

function tradu(MuzeuModel $model, string $limba, string $text, bool $html, callable $etichete, string $ce = ''): ?string
{
	if (!$html) {
		$t = intreaba($model, $limba, $text, false, 0.2, $ce);
		if ($t !== null && romana($t)) {
			$t = intreaba($model, $limba, $text, false, 0.0, $ce, true);
		}
		// la titluri si texte scurte pastram doar primul rand (uneori modelul adauga explicatii)
		return $t === null ? null : corecteaza(str_contains($text, "\n") ? $t : trim(strtok($t, "\n")), $limba);
	}
	$out = '';
	foreach (bucati_html($text) as $b) {
		if (trim(strip_tags($b)) === '') {
			$out .= $b; // doar poze sau spatii: nu e nimic de tradus
			continue;
		}
		$t = intreaba($model, $limba, $b, true);
		// daca s-au pierdut etichete HTML, mai incercam o data, mai atent
		if ($t !== null && abs($etichete($t) - $etichete($b)) > 1) {
			$t2 = intreaba($model, $limba, $b, true, 0.0);
			if ($t2 !== null && abs($etichete($t2) - $etichete($b)) < abs($etichete($t) - $etichete($b))) {
				$t = $t2;
			}
		}
		// paragrafe ramase in romana: inca doua incercari, cu instructiunea mai stricta
		for ($i = 0; $t !== null && romana($t) && $i < 2; $i++) {
			$t = intreaba($model, $limba, $b, true, 0.0, '', true) ?? $t;
		}
		if ($t === null || romana($t)) {
			return null;
		}
		$out .= $t . "\n";
	}

	return corecteaza(trim($out), $limba);
}

// la pornire: traducerile vechi ramase in romana se sterg (se refac mai jos), iar celorlalte li se aplica micile corecturi
foreach ($limbi as $cod => $nume) {
	$res = $db->query("SELECT id, text FROM {$p}muzeu_traduceri WHERE limba = '" . $db->real_escape_string($cod) . "'");
	$sterse = 0;
	while ($r = $res->fetch_assoc()) {
		if (romana_undeva($r['text'])) {
			$db->query("DELETE FROM {$p}muzeu_traduceri WHERE id = " . (int) $r['id']);
			$sterse++;
		} elseif (($c = corecteaza($r['text'], $nume)) !== $r['text']) {
			$st = $db->prepare("UPDATE {$p}muzeu_traduceri SET text = ? WHERE id = ?");
			$st->bind_param('si', $c, $r['id']);
			$st->execute();
		}
	}
	if ($sterse) {
		$jurnal("$cod: $sterse traduceri ramase in romana, se refac");
	}
}

do {
	$facute = [];
	$res = $db->query("SELECT tip, item_id, limba, camp, sursa_hash FROM {$p}muzeu_traduceri");
	while ($r = $res->fetch_assoc()) {
		$facute[$r['tip'] . ':' . $r['item_id'] . ':' . $r['camp'] . ':' . $r['limba']] = $r['sursa_hash'];
	}
	$lucru = 0;
	foreach (texte($db, $p) as [$tip, $id, $camp, $text, $html]) {
		$hash = md5($text);
		foreach ($limbi as $cod => $nume) {
			if (($facute["$tip:$id:$camp:$cod"] ?? '') === $hash) {
				continue;
			}
			$t0 = microtime(true);
			// ce fel de text e, ca modelul sa aleaga cuvintele potrivite (la texte scurte conteaza mult)
			$ce = match (true) {
				$tip === 'meniu'             => 'a short menu label on the museum website',
				$camp === 'title'            => 'the title of a page or article on the museum website',
				str_contains($camp, '_alt')  => 'the description of a photo (alternative text)',
				$tip === 'param'             => 'a short text shown on the museum website',
				$tip === 'text'              => 'a short label from the museum collection (the name of an object or the description of a photo)',
				default                      => '',
			};
			$t  = tradu($model, $nume, $text, $html, $etichete, $ce);
			if ($t === null) {
				$jurnal("nu s-a putut traduce acum: $tip #$id $camp ($cod); se reincearca mai tarziu");
				continue;
			}
			$st = $db->prepare("INSERT INTO {$p}muzeu_traduceri (tip, item_id, limba, camp, text, sursa_hash, modificat) VALUES (?, ?, ?, ?, ?, ?, NOW())
				ON DUPLICATE KEY UPDATE text = VALUES(text), sursa_hash = VALUES(sursa_hash), modificat = NOW()");
			$st->bind_param('sissss', $tip, $id, $cod, $camp, $t, $hash);
			$st->execute();
			$lucru++;
			$jurnal(sprintf('%s #%d %s -> %s (%d s): %s', $tip, $id, $camp, $cod, microtime(true) - $t0, mb_substr(trim(strip_tags($t)), 0, 70)));
		}
	}
	if ($lucru) {
		$jurnal("$lucru traduceri noi");
		$anuntat = false;
	} elseif (empty($anuntat)) {
		// o singura data, cand totul e tradus (pana la urmatoarea modificare pe site)
		$jurnal('nimic de tradus: totul e la zi');
		$anuntat = true;
	}
	if ($mereu) {
		sleep(30);
		$db->ping();
	}
} while ($mereu);
