<?php
/*
  Cunostintele muzeului, ca fisier JSON (adresa: index.php/cunostinte)

  Tot ce stie site-ul, citit direct din baza de date la fiecare cerere (vezi
  partials/cunostinte-date.php). Il foloseste asistentul muzeului si il pot
  citi si alte programe (de exemplu pentru datele de antrenare).
*/

defined('_JEXEC') or die;

use Joomla\CMS\Factory;

/** @var \Joomla\Component\Content\Site\View\Featured\HtmlView $this */

$app  = Factory::getApplication();
$date = (require dirname(__DIR__, 3) . '/partials/cunostinte-date.php')($app->getTemplate(true)->params);

// raspunsul e JSON, nu pagina obisnuita: il trimitem si oprim restul randarii
$app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
$app->setHeader('X-Robots-Tag', 'noindex', true);
$app->setHeader('Access-Control-Allow-Origin', '*', true);
$app->sendHeaders();
while (ob_get_level()) {
	ob_end_clean();
}
echo json_encode($date, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
$app->close();
