<?php
/*
  Tot ce stie site-ul, citit direct din baza de date la fiecare cerere (deci mereu
  la zi: un eveniment adaugat din Panoul muzeului apare imediat ce e salvat):
    - muzeul: nume, adresa, program pe zile, telefon, e-mail, bilete, retele
    - evenimentele: viitoare, in desfasurare si trecute, cu datele lor
    - paginile: fiecare articol publicat (titlu, categorie, adresa, text simplu)
  Doar informatii publice; paginile nepublicate sau cu acces restrans nu apar.

  Folosit de pagina JSON (index.php/cunostinte) si de asistent (index.php/asistent).
  Intoarce o functie: $date = (require 'cunostinte-date.php')($params);
*/

defined('_JEXEC') or die;

require_once JPATH_THEMES . '/muzeulianca/partials/limba.php';

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Database\DatabaseInterface;

return static function ($params): array {
	$db   = Factory::getContainer()->get(DatabaseInterface::class);
	$root = rtrim(Uri::root(), '/');
	$abs  = static fn (string $url) => preg_match('#^https?://#', $url) ? $url : $root . '/' . ltrim(preg_replace('#^' . preg_quote(Uri::root(true), '#') . '#', '', $url), '/');
	$text = static fn ($html) => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('#<(br|/p|/li|/h\d)[^>]*>#i', ' $0', preg_replace('/\{[a-z]+=[a-z]+\}/i', '', (string) $html))), ENT_QUOTES, 'UTF-8')));

	// muzeul
	$orar  = array_map(static fn ($z) => ['zi' => $z['zi'], 'deschis' => $z['deschis'], 'inchis' => $z['inchis']], (require __DIR__ . '/orar.php')($params));
	$muzeu = [
		'nume'        => trim((string) $params->get('heroName', 'Muzeul Ianca')) ?: 'Muzeul Ianca',
		'asociatia'   => mi_param($params, 'denumireOficiala'),
		'adresa'      => mi_param($params, 'adresa'),
		'program'     => mi_param($params, 'program'),
		'orar'        => $orar,
		'telefon'     => (string) $params->get('telefon', ''),
		'email'       => (string) $params->get('email', ''),
		'bilete'      => (string) $params->get('bileteUrl', ''),
		'preturi'     => trim((string) $params->get('preturi', '')),
		'grupuri'     => trim((string) $params->get('grupuri', '')),
		'facebook'    => (string) $params->get('facebook', ''),
		'youtube'     => (string) $params->get('youtube', ''),
		'site'        => $root . '/',
		'acreditare'  => 'Acreditat de Ministerul Culturii: O.M.C.C.P.N. nr. 2465/03.11.2009',
	];

	// evenimentele, cu starea lor (viitor, acum, trecut), din acelasi loc ca pagina Evenimente
	$loadEvents = require __DIR__ . '/events-data.php';
	$ev         = $loadEvents((string) $params->get('evenimenteCategorie', 'evenimente'));
	$evenimente = array_map(static fn ($it) => [
		'titlu'     => $it->title,
		'stare'     => $it->status,
		'data'      => $it->start->format($it->monthOnly ? 'Y-m' : ($it->hasTime ? 'Y-m-d H:i' : 'Y-m-d')),
		'sfarsit'   => isset($it->end) && $it->end != $it->start ? $it->end->format('Y-m-d') : null,
		'data_text' => $it->dateLong,
		'adresa'    => $abs($it->link),
	], $ev['all']);

	// paginile publicate si publice
	$now = Factory::getDate()->toSql();
	$q   = $db->getQuery(true)
		->select('a.id, a.title, a.alias, a.introtext, a.fulltext, a.catid, a.language, a.publish_up, a.modified, c.title AS categorie')
		->from('#__content AS a')
		->join('INNER', '#__categories AS c ON c.id = a.catid')
		->where('a.state = 1')
		->where('c.published = 1')
		->where('a.access = 1')
		->where('(a.publish_up IS NULL OR a.publish_up <= ' . $db->quote($now) . ')')
		->where('(a.publish_down IS NULL OR a.publish_down > ' . $db->quote($now) . ')')
		->where("a.alias NOT IN ('panoul-muzeului')")
		->order('a.catid, a.publish_up DESC');
	$pagini = [];
	foreach ($db->setQuery($q)->loadObjectList() ?: [] as $r) {
		// in limba paginii (index.php/en/cunostinte...), cu romana unde nu e tradus inca
		mi_rand($r);
		$pagini[] = [
			'titlu'      => $r->title,
			'categorie'  => $r->categorie,
			// obiectul lunii nu are pagina lui, se vede pe Acasa
			'adresa'     => $r->categorie === 'Obiectul lunii' ? $root . '/' : $abs(Route::_(RouteHelper::getArticleRoute($r->id . ':' . $r->alias, $r->catid, $r->language))),
			'actualizat' => $r->modified,
			'text'       => $text($r->introtext . ' ' . $r->fulltext),
		];
	}

	return [
		'despre'     => 'Informațiile publice ale site-ului Muzeului Ianca, citite direct din baza de date. Folosite de asistentul muzeului.',
		'generat'    => Factory::getDate()->format('c'),
		'muzeu'      => $muzeu,
		'evenimente' => $evenimente,
		'pagini'     => $pagini,
	];
};
