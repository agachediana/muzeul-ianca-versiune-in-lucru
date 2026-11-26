<?php
/*
  Serviciul modelului: singurul loc din site care vorbeste cu modelul muzeului
  (llama-server). Il folosesc asistentul (html/com_content/featured/asistent.php)
  si traducatorul (asistent/traduceri.php, din linia de comanda sau din cron).

  Ce face, ca restul site-ului sa nu-si bata capul:
    - adresa si cheia de acces (setarile temei, tabul Asistent: asistentUrl,
      asistentCheie; in linia de comanda si variabilele MODEL_URL, MODEL_CHEIE);
      cheia pleaca in antetul Authorization: Bearer, ca la llama-server --api-key;
    - limite de timp: 3 s pentru legatura, iar daca modelul tace 45 s, renunta;
    - „siguranta”: dupa 2 esecuri la rand nu mai incearca 60 de secunde, ca
      vizitatorii sa primeasca imediat raspunsul de rezerva, nu sa astepte degeaba;
    - verificarea starii (sanatate), pentru pagina de stare si pentru monitorizare.

  Nu depinde de Joomla: merge si din php-cli (traducatorul de pe server).
*/

defined('_JEXEC') || PHP_SAPI === 'cli' || exit;

final class MuzeuModel
{
	private const PRAG_ESECURI = 2;
	private const PAUZA        = 60;

	private string $url;
	private string $cheie;
	private string $stare;

	public function __construct(string $url, string $cheie = '', string $folderStare = '')
	{
		$this->url   = rtrim($url !== '' ? $url : 'http://127.0.0.1:8080', '/');
		$this->cheie = trim($cheie);
		$dir         = $folderStare !== '' ? $folderStare : sys_get_temp_dir();
		$this->stare = rtrim($dir, '\\/') . '/muzeu-model-' . substr(md5($this->url), 0, 8) . '.json';
	}

	// din setarile temei (Joomla); variabilele de mediu au intaietate (pentru teste si server)
	public static function dinSetari($params, string $folderStare = ''): self
	{
		return new self(
			(string) (getenv('MODEL_URL') ?: $params->get('asistentUrl', 'http://127.0.0.1:8080')),
			(string) (getenv('MODEL_CHEIE') ?: $params->get('asistentCheie', '')),
			$folderStare
		);
	}

	private function antete(): array
	{
		$h = ['Content-Type: application/json'];
		if ($this->cheie !== '') {
			$h[] = 'Authorization: Bearer ' . $this->cheie;
		}

		return $h;
	}

	/* ---- siguranta (circuit breaker) ---- */

	private function citesteStare(): array
	{
		$s = is_file($this->stare) ? json_decode((string) @file_get_contents($this->stare), true) : null;

		return is_array($s) ? $s + ['esecuri' => 0, 'ultim' => 0] : ['esecuri' => 0, 'ultim' => 0];
	}

	private function scrieStare(array $s): void
	{
		@file_put_contents($this->stare, json_encode($s), LOCK_EX);
	}

	// false = modelul a picat de curand de mai multe ori: nu-l mai incercam o vreme
	public function disponibil(): bool
	{
		$s = $this->citesteStare();

		return $s['esecuri'] < self::PRAG_ESECURI || time() - $s['ultim'] > self::PAUZA;
	}

	private function esec(): void
	{
		$s = $this->citesteStare();
		$this->scrieStare(['esecuri' => $s['esecuri'] + 1, 'ultim' => time()]);
	}

	private function succes(): void
	{
		if ($this->citesteStare()['esecuri'] > 0) {
			$this->scrieStare(['esecuri' => 0, 'ultim' => 0]);
		}
	}

	/* ---- cereri ---- */

	private function corp(array $mesaje, array $opt, bool $stream): string
	{
		return (string) json_encode([
			'messages'             => $mesaje,
			'stream'               => $stream,
			'temperature'          => $opt['temperature'] ?? 0.3,
			'max_tokens'           => $opt['max_tokens'] ?? 450,
			// fara „gandire” inainte de raspuns (ar scrie-o in engleza si ar intarzia raspunsul)
			'chat_template_kwargs' => ['enable_thinking' => false],
		], JSON_UNESCAPED_UNICODE);
	}

	/*
	  Raspunsul bucata cu bucata: $peBucata primeste fiecare bucata de text si poate
	  intoarce false ca sa opreasca (de exemplu cand vizitatorul a inchis pagina).
	  Intoarce ['ok' => a scris ceva, 'cod' => codul HTTP, 'text' => tot textul].
	*/
	public function flux(array $mesaje, callable $peBucata, array $opt = []): array
	{
		$rest  = '';
		$text  = '';
		$oprit = false;
		$ch    = curl_init($this->url . '/v1/chat/completions');
		curl_setopt_array($ch, [
			CURLOPT_POST            => true,
			CURLOPT_HTTPHEADER      => $this->antete(),
			CURLOPT_POSTFIELDS      => $this->corp($mesaje, $opt, true),
			CURLOPT_CONNECTTIMEOUT  => 3,
			CURLOPT_TIMEOUT         => (int) ($opt['timeout'] ?? 170),
			// daca nu vine nimic 45 de secunde (modelul blocat sau prea ocupat), renuntam
			CURLOPT_LOW_SPEED_LIMIT => 1,
			CURLOPT_LOW_SPEED_TIME  => 45,
			CURLOPT_WRITEFUNCTION   => static function ($ch, $bucata) use (&$rest, &$text, &$oprit, $peBucata) {
				$rest .= $bucata;
				while (($p = strpos($rest, "\n")) !== false) {
					$linie = trim(substr($rest, 0, $p));
					$rest  = substr($rest, $p + 1);
					if (strncmp($linie, 'data:', 5) !== 0) {
						continue;
					}
					$j = json_decode(trim(substr($linie, 5)), true);
					$t = (string) ($j['choices'][0]['delta']['content'] ?? '');
					if ($t !== '') {
						$text .= $t;
						if ($peBucata($t, $text) === false) {
							$oprit = true;

							return 0;
						}
					}
				}

				return strlen($bucata);
			},
		]);
		curl_exec($ch);
		$cod = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
		curl_close($ch);

		$ok = $text !== '';
		if ($ok || $oprit) {
			$this->succes();
		} else {
			$this->esec();
		}

		return ['ok' => $ok, 'cod' => $cod, 'text' => $text, 'oprit' => $oprit];
	}

	// raspunsul intreg odata (traducatorul); null daca nu a mers
	public function complet(array $mesaje, array $opt = []): ?array
	{
		$ch = curl_init($this->url . '/v1/chat/completions');
		curl_setopt_array($ch, [
			CURLOPT_POST           => true,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_HTTPHEADER     => $this->antete(),
			CURLOPT_POSTFIELDS     => $this->corp($mesaje, $opt, false),
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_TIMEOUT        => (int) ($opt['timeout'] ?? 900),
		]);
		$r   = curl_exec($ch);
		$cod = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
		curl_close($ch);
		if ($cod !== 200 || !$r) {
			$this->esec();

			return null;
		}
		$this->succes();
		$j = json_decode((string) $r, true);

		return is_array($j) ? $j : null;
	}

	// starea modelului, pentru pagina de stare si monitorizare (fara date despre server)
	public function sanatate(): array
	{
		$ch = curl_init($this->url . '/health');
		curl_setopt_array($ch, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_HTTPHEADER     => $this->antete(),
			CURLOPT_CONNECTTIMEOUT => 2,
			CURLOPT_TIMEOUT        => 4,
		]);
		$r   = curl_exec($ch);
		$cod = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
		curl_close($ch);
		$j = json_decode((string) $r, true);

		return [
			'model'   => $cod === 200 && ($j['status'] ?? '') === 'ok' ? 'ok' : ($cod === 503 ? 'se incarca' : 'indisponibil'),
			'pauza'   => !$this->disponibil(),
		];
	}
}
