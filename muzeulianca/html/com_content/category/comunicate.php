<?php
/*
  Despre > Comunicate de presa (elementul de meniu e categoria „Comunicate de presă”)

  Elementul de meniu arata categoria comunicatelor, ca fiecare comunicat sa aiba adresa
  despre/comunicate-de-presa/<alias> si firul de navigare Despre > Comunicate de presă,
  ca pe muzeu.savingdog.win. Pagina insa arata textul articolului „Comunicate de presă”
  (alias comunicate-de-presa): lista comunicatelor, cu PDF-urile, scrisa in articol si
  tradusa ca orice articol. Aspectul e acelasi ca la un articol obisnuit.
*/

defined('_JEXEC') or die;

require_once JPATH_THEMES . '/muzeulianca/partials/limba.php';

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\Database\DatabaseInterface;

$app = Factory::getApplication();
// titlul paginii il pune fisierul asta, nu tema (vezi index.php)
$app->set('muzeulianca.ownHead', true);

$db   = Factory::getContainer()->get(DatabaseInterface::class);
$item = $db->setQuery(
	'SELECT id, title, alias, introtext, `fulltext`, metadesc FROM #__content'
	. ' WHERE alias = ' . $db->quote('comunicate-de-presa') . ' AND state = 1 ORDER BY id LIMIT 1'
)->loadObject();

if (!$item) {
	$item = (object) ['id' => 0, 'title' => $this->category->title, 'introtext' => '', 'fulltext' => '', 'metadesc' => ''];
}
$item->text = HTMLHelper::_('content.prepare', $item->introtext . ($item->fulltext !== '' ? ' ' . $item->fulltext : ''), '', 'com_content.article');
// in alta limba decat romana: titlul si textul tradus automat, daca exista
mi_articol($item);

$this->document->setTitle($item->title . ' - ' . $app->get('sitename'));
if (trim((string) $item->metadesc) !== '') {
	$this->document->setDescription($item->metadesc);
}

// deasupra titlului: elementul de meniu parinte (Despre)
$active  = $app->getMenu()->getActive();
$parinte = $active && $active->parent_id > 1 ? $app->getMenu()->getItem($active->parent_id) : null;
$eyebrow = mi_titlu($parinte ? $parinte->title : 'Muzeul Ianca');
$title   = (string) $item->title;
?>
<header class="evp-head">
	<div class="wrap">
		<p class="eyebrow"><?php echo $this->escape($eyebrow); ?></p>
		<h1 class="evp-head__title<?php echo mb_strlen($title) > 14 ? ' evp-head__title--long' : ''; ?>"><span><?php echo $this->escape($title); ?></span></h1>
	</div>
</header>
<div class="content">
	<div class="wrap">
		<article class="item-page">
			<div class="item-page__body">
				<?php echo $item->text; ?>
			</div>
		</article>
	</div>
</div>
