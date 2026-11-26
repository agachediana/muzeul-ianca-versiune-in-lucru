<?php
/*
  Pagina de eroare a site-ului (de exemplu "Pagina nu există", 404)

  In stilul muzeului: logo-ul, un titlu mare cursiv, o nota de mana si linkuri
  spre paginile cele mai cautate, ca vizitatorul sa nu ramana blocat.
  Pentru alte erori (500 si altele) spune doar ca a aparut o problema.
*/

defined('_JEXEC') or die;

require_once JPATH_THEMES . '/muzeulianca/partials/limba.php';

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

/** @var Joomla\CMS\Document\ErrorDocument $this */

$app  = Factory::getApplication();
$e    = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$cod  = (int) $this->error->getCode();
$e404 = $cod === 404;
$home = mi_acasa();

$this->getWebAssetManager()->usePreset('template.muzeulianca');
$this->setMetaData('viewport', 'width=device-width, initial-scale=1');
$this->setMetaData('robots', 'noindex, nofollow');
$this->setTitle(($e404 ? mi_t('Pagina nu există') : mi_t('A apărut o problemă')) . ' - Muzeul Ianca');

// paginile spre care trimitem vizitatorul, doar cele care exista in meniu
$menu  = $app->getMenu();
$link  = static function (string $alias) use ($menu) {
	$m = $menu->getItems('alias', $alias, true);

	return $m ? Route::_('index.php?Itemid=' . $m->id) : '';
};
$pagini = array_filter([
	'Vizită și bilete'    => $link('vizita'),
	'Evenimente'          => $link('evenimente'),
	'Corpurile muzeului'  => $link('corpurile-muzeului'),
	'Galerii foto'        => $link('galerii-foto'),
	'Povești ale locului' => $link('povesti-ale-locului'),
	'Contact'             => $link('contact'),
]);
?>
<!DOCTYPE html>
<html lang="<?php echo mi_limbi()[mi_limba()]['tag']; ?>" class="no-js">
<head>
	<jdoc:include type="metas" />
	<jdoc:include type="styles" />
	<jdoc:include type="scripts" />
</head>
<body class="is-page error-page">
	<?php require __DIR__ . '/partials/icons.php'; ?>
	<main id="main" class="err">
		<div class="wrap">
			<a class="brand err__brand" href="<?php echo $e($home); ?>" aria-label="<?php echo mi_t('Muzeul Ianca — Acasă'); ?>"><span class="brand__mark"><?php require __DIR__ . '/partials/logo.php'; ?></span><span class="brand__name"><?php echo mi_t('Muzeul Ianca'); ?></span></a>
			<p class="eyebrow"><?php echo mi_t('Eroare') . ' ' . $cod; ?></p>
			<h1 class="evp-head__title"><span><?php echo $e404 ? mi_t('Pagina nu există') : mi_t('A apărut o problemă'); ?></span></h1>
			<p class="hand-note is-in"><?php echo $e404 ? mi_t('poate s-a mutat în altă vitrină') : mi_t('încercați din nou peste câteva minute'); ?></p>
			<p class="err__text"><?php echo $e404
				? mi_t('Pagina căutată nu se află la această adresă. Poate a fost mutată după ce am refăcut site-ul. Încercați una dintre paginile de mai jos sau întoarceți-vă pe prima pagină.')
				: mi_t('Pagina nu a putut fi afișată acum. Dacă problema continuă, ne găsiți la 0723 609 033 sau la iancamuzeul@yahoo.ro.'); ?></p>
			<a class="btn" href="<?php echo $e($home); ?>"><?php echo mi_t('Înapoi pe prima pagină'); ?> <svg aria-hidden="true"><use href="#i-arrow"/></svg></a>
			<?php if ($pagini) : ?>
				<ul class="err__links">
					<?php foreach ($pagini as $nume => $url) : ?>
						<li><a class="link-arrow" href="<?php echo $e($url); ?>"><?php echo $e(mi_t($nume)); ?> <svg width="16" height="16" aria-hidden="true"><use href="#i-arrow"/></svg></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</main>
</body>
</html>
