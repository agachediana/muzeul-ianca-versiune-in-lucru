<?php
/*
  Pregateste dinainte variantele WebP ale tuturor pozelor din images/
  (640 px pentru grile si 1600 px pentru poza marita), in images/_mici/.
  Fara el, fiecare varianta se face singura prima data cand e ceruta pe site,
  dar prima deschidere a unei galerii mari ar dura mai mult.
  Pozele neschimbate nu se refac. Se poate rula oricand.

  Folosire:
    php miniaturi.php C:\xampp\htdocs\joomla
*/

const _JEXEC = 1;
define('JPATH_BASE', rtrim($argv[1], '\\/'));
require_once JPATH_BASE . '/includes/defines.php';
require_once JPATH_BASE . '/includes/framework.php';

$mic = require JPATH_ROOT . '/templates/muzeulianca/partials/mici.php';

$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(JPATH_ROOT . '/images', FilesystemIterator::SKIP_DOTS));
$n  = 0;
$t0 = microtime(true);
foreach ($it as $f) {
	$rel = str_replace('\\', '/', substr($f->getPathname(), strlen(JPATH_ROOT) + 1));
	if (str_starts_with($rel, 'images/_mici/') || !preg_match('/\.(jpe?g|png)$/i', $rel)) {
		continue;
	}
	// adresa relativa la radacina site-ului, asa cum o primeste $mic pe site
	$url = '/' . $rel;
	$mic($url, 640);
	$mic($url, 1600);
	$n++;
}
printf("%d poze pregatite in %.1f s\n", $n, microtime(true) - $t0);
