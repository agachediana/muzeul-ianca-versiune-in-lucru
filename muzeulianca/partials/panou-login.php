<?php
/*
  Formularul de intrare in Panoul muzeului (folosit de pagina panoului si de
  pagina de intrare, unde ajungi si dupa o incercare gresita).
  Joomla cere numele de utilizator (nu adresa de e-mail) si parola.

  Variabile: $e si, optional, $gresit (true dupa o incercare nereusita) si $nume
  (numele de utilizator scris data trecuta).
*/

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;

$menuPanou = Factory::getApplication()->getMenu()->getItems('alias', 'panou', true);
$intoarce  = $menuPanou ? Route::_('index.php?Itemid=' . $menuPanou->id, false) : Route::_('index.php', false);
?>
<form class="pa-login" action="<?php echo $e(Route::_('index.php?option=com_users&task=user.login')); ?>" method="post">
	<h1>Intră în panou</h1>
	<p class="pm-help">Cu contul de administrator al site-ului sau cu un cont primit de la administrator.</p>
	<?php if (!empty($gresit)) : ?>
		<p class="pa-error" role="alert">Numele de utilizator sau parola nu sunt corecte. Atenție: se scrie <strong>numele de utilizator</strong>, nu adresa de e-mail.</p>
	<?php endif; ?>
	<div class="pm-field"><label for="pm-user">Nume de utilizator</label><input id="pm-user" type="text" name="username" value="<?php echo $e($nume ?? ''); ?>" autocomplete="username" required autofocus></div>
	<div class="pm-field"><label for="pm-pass">Parola</label><input id="pm-pass" type="password" name="password" autocomplete="current-password" required></div>
	<label class="pa-remember"><input type="checkbox" name="remember" value="yes"> Ține-mă minte pe acest calculator</label>
	<input type="hidden" name="return" value="<?php echo base64_encode(\Joomla\CMS\Uri\Uri::getInstance()->toString(['scheme', 'host', 'port']) . $intoarce); ?>">
	<?php echo HTMLHelper::_('form.token'); ?>
	<button class="btn" type="submit">Intră <svg aria-hidden="true"><use href="#i-arrow"/></svg></button>
	<p class="pm-help pa-login__note">Ați uitat parola? Administratorul site-ului o poate schimba din administrarea Joomla (Utilizatori), sau de pe calculatorul cu site-ul, cu comanda <code>php cli/joomla.php user:reset-password</code>.</p>
</form>
