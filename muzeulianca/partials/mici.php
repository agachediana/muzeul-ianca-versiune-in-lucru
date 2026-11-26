<?php
/*
  Varianta mica (WebP) a unei poze de pe site, pentru grile si carduri.

  Primeste adresa pozei (/joomla/images/...) si latimea dorita si intoarce adresa
  unei copii WebP de cel mult acea latime, din images/_mici/<latime>/...
  Copia se face singura prima data cand e ceruta (si se reface daca poza se schimba),
  asa ca merge si pentru pozele incarcate mai tarziu din administrare.
  Toate odata se pot pregati dinainte cu: php unelte/miniaturi.php C:\xampp\htdocs\joomla
  Pozele de pe alt site sau care nu se pot citi raman cum sunt.

  Se foloseste asa:
    $mic = require __DIR__ . '/mici.php';
    <img src="<?php echo $mic($url); ?>">          // 640 px, pentru grile
    <a href="<?php echo $mic($url, 1600); ?>">      // 1600 px, pentru poza marita
*/

defined('_JEXEC') or die;

use Joomla\CMS\Uri\Uri;

return static function (string $url, int $latime = 640): string {
	static $cache = [];
	$cheie = $latime . '|' . $url;
	if (isset($cache[$cheie])) {
		return $cache[$cheie];
	}
	$cache[$cheie] = $url;
	if ($url === '' || preg_match('#^(https?:)?//#', $url) || !function_exists('imagewebp')) {
		return $url;
	}

	// adresa pozei devine calea de pe disc (images/muzeu/...)
	$cale = strtok($url, '?#');
	$baza = Uri::root(true);
	if ($baza !== '' && str_starts_with($cale, $baza . '/')) {
		$cale = substr($cale, strlen($baza));
	}
	$rel = ltrim(rawurldecode($cale), '/');
	if (!str_starts_with($rel, 'images/') || str_starts_with($rel, 'images/_mici/') || !preg_match('/\.(jpe?g|png)$/i', $rel)) {
		return $url;
	}
	$sursa = JPATH_ROOT . '/' . $rel;
	if (!is_file($sursa) || !filesize($sursa)) {
		return $url;
	}

	$relMic = 'images/_mici/' . $latime . '/' . preg_replace('/\.(jpe?g|png)$/i', '.webp', substr($rel, 7));
	$tinta  = JPATH_ROOT . '/' . $relMic;

	if (!is_file($tinta) || filemtime($tinta) < filemtime($sursa)) {
		$info = @getimagesize($sursa);
		if (!$info) {
			return $url;
		}
		$img = $info[2] === IMAGETYPE_PNG ? @imagecreatefrompng($sursa) : @imagecreatefromjpeg($sursa);
		if (!$img) {
			return $url;
		}
		[$w, $h] = $info;
		if ($w > $latime) {
			$nouH = (int) round($h * $latime / $w);
			$mic  = imagecreatetruecolor($latime, $nouH);
			imagealphablending($mic, false);
			imagesavealpha($mic, true);
			imagecopyresampled($mic, $img, 0, 0, 0, 0, $latime, $nouH, $w, $h);
			imagedestroy($img);
			$img = $mic;
		}
		if (!is_dir(dirname($tinta))) {
			@mkdir(dirname($tinta), 0755, true);
		}
		$ok = @imagewebp($img, $tinta, $latime <= 800 ? 78 : 82);
		imagedestroy($img);
		if (!$ok) {
			return $url;
		}
	}

	// numele de fisier se codeaza pe bucati, ca spatiile si diacriticele sa mearga in adresa
	return $cache[$cheie] = $baza . '/' . implode('/', array_map('rawurlencode', explode('/', $relMic)));
};
