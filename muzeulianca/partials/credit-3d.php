<?php
/*
  Creditele scanarilor 3D

  Toate scanarile din colectia muzeului de pe Sketchfab (images/muzeu/scanari-3d/modele.txt)
  sunt facute si publicate de Institutul National al Patrimoniului (cimec), sub licenta
  Creative Commons Atribuire 4.0 (CC BY 4.0). Licenta cere: autorul, sursa si linkul licentei.
  Pozele de pe carduri sunt miniaturile facute de Sketchfab, micsorate.

  Intoarce o functie: pentru id-ul unui model da autorul, linkul modelului si licenta.
  Un model care nu e in colectie (de exemplu ales la Obiectul lunii) primeste doar
  linkul spre pagina lui de pe Sketchfab, unde se vede autorul.
*/

defined('_JEXEC') or die;

return static function (string $uid): array {
	static $ale = null;
	if ($ale === null) {
		$f   = JPATH_ROOT . '/images/muzeu/scanari-3d/modele.txt';
		$ale = is_file($f) ? array_flip(array_map(static fn ($r) => trim((string) strstr($r, '=') ?: '', '= '), file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))) : [];
	}
	$url = 'https://sketchfab.com/3d-models/' . $uid;
	if (isset($ale[$uid])) {
		return [
			'autor'   => 'Institutul Național al Patrimoniului (cimec)',
			'scurt'   => '© INP – cimec · CC BY 4.0',
			'url'     => $url,
			'licenta' => 'CC BY 4.0',
			'lic_url' => 'https://creativecommons.org/licenses/by/4.0/',
		];
	}

	return ['autor' => 'Sketchfab', 'scurt' => 'Sketchfab', 'url' => $url, 'licenta' => '', 'lic_url' => ''];
};
