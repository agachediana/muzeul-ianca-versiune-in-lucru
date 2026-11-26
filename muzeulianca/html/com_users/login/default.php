<?php
/*
  Pagina de intrare (com_users, login) in stilul Panoului muzeului

  Aici te trimite Joomla dupa o incercare de intrare nereusita: aratam din nou
  formularul, cu mesajul in romana. Daca esti deja intrat, mergi direct in panou.
*/

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;

/** @var \Joomla\Component\Users\Site\View\Login\HtmlView $this */

$app = Factory::getApplication();
$e   = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

if (!$app->getIdentity()->guest && ($m = $app->getMenu()->getItems('alias', 'panou', true))) {
	$app->redirect(Route::_('index.php?Itemid=' . $m->id, false));
}

// ce s-a scris data trecuta (Joomla il pastreaza dupa o incercare gresita)
$date   = (array) $app->getUserState('users.login.form.data', []);
$nume   = $date['username'] ?? '';
$app->setUserState('users.login.form.data', []);

// mesajul in engleza al Joomla nu il mai aratam, il avem in romana in formular
$mesaje = $app->getMessageQueue(true);
$gresit = $nume !== '' || (bool) array_filter($mesaje, static fn ($m) => in_array($m['type'] ?? '', ['warning', 'error'], true));

require JPATH_THEMES . '/' . $app->getTemplate() . '/partials/panou-login.php';
