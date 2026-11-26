<?php
/*
  Panoul muzeului ca aplicatie separata de site

  Paginile panoului (intrarea, pagina principala, formularele de articol) nu
  folosesc aspectul site-ului: fara meniu, subsol, ghid audio sau asistent.
  Au bara lor de sus (Panoul muzeului, Vezi site-ul, Ieșire) si fundal simplu.
  Adresa de intrare e /panou (folderul panou din radacina site-ului).

  Fisierul e inclus din index.php, de unde vin $this, $app, $e, $homeUrl si $menu.
*/

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;

$user    = $app->getIdentity();
$panouId = ($m = $menu->getItems('alias', 'panou', true)) ? $m->id : 0;
$this->setMetaData('robots', 'noindex, nofollow');

/*
  Mesajele Joomla (in engleza, site-ul are doar limba engleza instalata),
  spuse pe intelesul oricui, in romana
*/
$traduceri = [
	'/^Article (saved|submitted)\.?$/i'                  => 'Gata! S-a salvat. Dacă ați ales „Da, publică acum”, se vede deja pe site.',
	'/^Item saved\.?$/i'                                 => 'Gata! S-a salvat.',
	'/^Field required: (.+)$/i'                          => 'Lipsește ceva: completați câmpul „$1”.',
	'/^Invalid field: (.+)$/i'                           => 'Câmpul „$1” nu e completat corect.',
	'/same alias/i'                                      => 'Există deja un articol cu același titlu în această secțiune. Schimbați puțin titlul (de exemplu adăugați anul).',
	'/^(Create record|Edit) not permitted\.?$/i'         => 'Contul dumneavoastră nu are voie să facă asta. Cereți ajutorul administratorului site-ului.',
	'/permission to access this/i'                       => 'Contul dumneavoastră nu are acces aici. Cereți ajutorul administratorului site-ului.',
	'/^Please login first/i'                             => 'Intrați mai întâi în panou, cu numele de utilizator și parola.',
	'/^Save failed with the following error: (.+)$/i'    => 'Nu s-a putut salva. Încercați din nou; dacă tot nu merge, trimiteți administratorului acest mesaj: $1',
	'/You have been logged out|logout/i'                 => 'Ați ieșit din panou.',
];
$cheiTitluri = ['Category' => 'Categoria', 'Title' => 'Titlul', 'Data evenimentului' => 'Data evenimentului'];
$mesaje = $app->getMessageQueue(true);
foreach ($mesaje as $m) {
	$text = (string) ($m['message'] ?? '');
	foreach ($traduceri as $model => $ro) {
		if (preg_match($model, $text)) {
			$text = preg_replace($model, $ro, $text);
			$text = strtr($text, $cheiTitluri);
			break;
		}
	}
	$app->enqueueMessage($text, $m['type'] ?? 'message');
}
$this->setMetaData('viewport', 'width=device-width, initial-scale=1');
?>
<!DOCTYPE html>
<html lang="ro-RO" class="pa-html">
<head>
	<jdoc:include type="metas" />
	<jdoc:include type="styles" />
	<jdoc:include type="scripts" />
</head>
<body class="pa-body">
	<?php require __DIR__ . '/icons.php'; ?>
	<header class="pa-bar">
		<a class="pa-bar__brand" href="<?php echo $e($panouId ? Route::_('index.php?Itemid=' . $panouId) : $homeUrl); ?>">
			<span class="pa-bar__mark" aria-hidden="true"><?php require __DIR__ . '/logo.php'; ?></span>
			<span><strong>Panoul muzeului</strong><small>Muzeul Ianca</small></span>
		</a>
		<nav class="pa-bar__links" aria-label="Panou">
			<a href="<?php echo $e($homeUrl); ?>" target="_blank" rel="noopener">Vezi site-ul <svg aria-hidden="true"><use href="#i-arrow"/></svg></a>
			<?php if (!$user->guest) : ?>
				<span class="pa-bar__user"><?php echo $e($user->name); ?></span>
				<form action="<?php echo $e(Route::_('index.php?option=com_users&task=user.logout')); ?>" method="post">
					<input type="hidden" name="return" value="<?php echo base64_encode(\Joomla\CMS\Uri\Uri::getInstance()->toString(['scheme', 'host', 'port']) . ($panouId ? Route::_('index.php?Itemid=' . $panouId, false) : $homeUrl)); ?>">
					<?php echo HTMLHelper::_('form.token'); ?>
					<button type="submit">Ieșire</button>
				</form>
			<?php endif; ?>
		</nav>
	</header>
	<main id="main" class="pa-main">
		<jdoc:include type="message" />
		<jdoc:include type="component" />
	</main>
</body>
</html>
