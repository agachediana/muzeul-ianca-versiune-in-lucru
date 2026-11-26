<?php
/*
  Ruleaza asistentul adevarat (muzeulianca/html/com_content/featured/asistent.php) fara
  Joomla si fara baza de date: Joomla e inlocuit cu cateva clase mici, iar continutul
  vine din date.json (vezi construieste-date.js). Folosit de test-fara-model.js.

  Folosire: php ruleaza.php   (intrebarea vine in variabila de mediu MUZEU_TEST, ca JSON:
            {"intrebare": "...", "istoric": ["intrebarea de dinainte"], "mod": "fara", "azi": "2026-11-26 11:00"})
  Scrie pe ecran raspunsul asistentului, eveniment cu eveniment (data: {...}).
*/

namespace Joomla\CMS {
	class Factory
	{
		public static $app;

		public static function getApplication()
		{
			return self::$app;
		}
	}
}

namespace Joomla\CMS\Session {
	class Session
	{
		public static function checkToken($metoda = 'post')
		{
			return true;
		}
	}
}

namespace {
	define('_JEXEC', 1);
	$aici   = __DIR__;
	$tema   = dirname($aici, 2) . '/muzeulianca';
	$cerere = json_decode((string) getenv('MUZEU_TEST'), true) ?: [];
	$date   = json_decode((string) file_get_contents($aici . '/date.json'), true);
	if (!$date) {
		fwrite(STDERR, "lipseste date.json: rulati intai construieste-date.js\n");
		exit(2);
	}
	$secret = 'cheie-de-proba';
	if (!empty($cerere['azi'])) {
		putenv('MUZEU_AZI=' . $cerere['azi']);
	}

	// arborele de fisiere pe care il asteapta asistentul: fisierele adevarate + inlocuitorii de mai jos
	$arbore = sys_get_temp_dir() . '/muzeu-test-' . substr(md5($aici), 0, 8);
	@mkdir($arbore . '/themes/muzeulianca/partials', 0777, true);
	@mkdir($arbore . '/themes/muzeulianca/html/com_content/featured', 0777, true);
	@mkdir($arbore . '/tmp', 0777, true);
	$p = $arbore . '/themes/muzeulianca/partials/';
	copy($tema . '/html/com_content/featured/asistent.php', $arbore . '/themes/muzeulianca/html/com_content/featured/asistent.php');
	copy($tema . '/partials/raspuns-fara-model.php', $p . 'raspuns-fara-model.php');
	copy($tema . '/partials/model.php', $p . 'model.php');
	file_put_contents($p . 'limba.php', '<?php // inlocuitor de proba: site-ul in romana' . "\n");
	file_put_contents($p . 'cunostinte-date.php', '<?php return static fn ($params) => $GLOBALS["MUZEU_DATE"]["date"];' . "\n");
	file_put_contents($p . 'asistent-locuri.php', '<?php return static fn ($params) => $GLOBALS["MUZEU_DATE"]["locuri"];' . "\n");
	$GLOBALS['MUZEU_DATE'] = $date;
	define('JPATH_THEMES', $arbore . '/themes');
	define('JPATH_ROOT', $arbore);

	// functiile de limba (partials/limba.php), pentru site-ul in romana
	function mi_t(string $ro): string { return $ro; }
	function mi_text(?string $ro): string { return (string) $ro; }
	function mi_titlu(?string $ro): string { return (string) $ro; }
	function mi_limba(): string { return 'ro'; }
	function mi_limbi(): array { return ['ro' => ['ro' => 'română']]; }
	function mi_param($params, string $nume, string $implicit = ''): string { return (string) $params->get($nume, $implicit); }

	final class TestSac
	{
		public function __construct(private array $a) {}
		public function get($k, $d = null) { return $this->a[$k] ?? $d; }
		public function getInt($k, $d = 0) { return (int) ($this->a[$k] ?? $d); }
		public function getString($k, $d = '') { return (string) ($this->a[$k] ?? $d); }
		public function getRaw($k, $d = '') { return $this->a[$k] ?? $d; }
		public function set($k, $v) { $this->a[$k] = $v; }
		public function close() {}
	}
	final class TestIntrare
	{
		public $server;
		public $post;
		public function getMethod() { return 'POST'; }
		public function getInt($k, $d = 0) { return 0; }
	}
	final class TestAplicatie
	{
		public $sablon;
		public $intrare;
		public $setari;
		public function getTemplate($x = false) { return $this->sablon; }
		public function getInput() { return $this->intrare; }
		public function get($k, $d = null) { return $this->setari[$k] ?? $d; }
		public function getSession() { return new TestSac([]); }
		public function close() { exit(0); }
	}

	$m = $date['date']['muzeu'];
	$app = new TestAplicatie();
	$app->setari = ['secret' => $secret, 'tmp_path' => $arbore . '/tmp'];
	$app->sablon = (object) ['params' => new TestSac([
		'asistentActiv' => 1,
		'asistentMod'   => $cerere['mod'] ?? 'fara',
		'asistentUrl'   => 'http://127.0.0.1:9',   // niciun model: testul e pentru raspunsul fara model
		'telefon'       => $m['telefon'],
		'program'       => $m['program'],
		'adresa'        => $m['adresa'],
		'preturi'       => $m['preturi'],
		'grupuri'       => $m['grupuri'],
		'email'         => $m['email'],
		'bileteUrl'     => $m['bilete'],
	])];
	$app->intrare = new TestIntrare();
	$app->intrare->server = new TestSac(['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_MUZEU_PROBA' => hash_hmac('sha256', 'proba', $secret)]);
	$app->intrare->post   = new TestSac([
		'proba'     => (int) ($cerere['proba'] ?? 1),
		'intrebare' => (string) ($cerere['intrebare'] ?? ''),
		'istoric'   => json_encode(array_map(static fn ($q) => ['rol' => 'user', 'text' => $q], (array) ($cerere['istoric'] ?? []))),
	]);
	\Joomla\CMS\Factory::$app = $app;

	require $arbore . '/themes/muzeulianca/html/com_content/featured/asistent.php';
}
