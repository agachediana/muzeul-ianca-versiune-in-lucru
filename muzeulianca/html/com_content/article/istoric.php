<?php
/*
  Pagina Istoric muzeu (aspect separat al articolului)

  Fiecare subtitlu de tip Titlu 3 (h3) din articol e un an sau o data, iar textul
  de sub el e reperul. Pe pagina apar ca o linie a timpului cusuta: firul se coase
  pe masura ce derulezi, iar fiecare an se aprinde cand ajungi la el
  (vezi initChrono din template.js). Ce urmeaza dupa primul subtitlu de tip
  Titlu 2 (h2), de exemplu Publicații, apare dedesubt ca text obisnuit.
*/

defined('_JEXEC') or die;

require_once JPATH_THEMES . '/muzeulianca/partials/limba.php';

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;

/** @var \Joomla\Component\Content\Site\View\Article\HtmlView $this */

$app = Factory::getApplication();
$app->set('muzeulianca.ownHead', true);

$item = $this->item;
// in alta limba decat romana: titlul si textul tradus automat, daca exista (partials/limba.php)
mi_articol($item);
$e    = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$html = (string) $item->text;

// linia timpului e pana la primul h2, restul e text obisnuit
$pos   = stripos($html, '<h2');
$linie = $pos === false ? $html : substr($html, 0, $pos);
$rest  = $pos === false ? '' : substr($html, $pos);
$parti = (require dirname(__DIR__, 3) . '/partials/intrebari.php')($linie);

if (!trim((string) $item->metadesc)) {
	$this->document->setDescription(mi_t('Istoria Muzeului Ianca, de la primele colecții din școlile orașului până la acreditarea din 2009 și proiectele de azi.'));
}
?>
<article class="chrono-page">
	<header class="evp-head">
		<div class="wrap">
			<p class="eyebrow"><?php echo mi_t('Despre muzeu'); ?></p>
			<h1 class="evp-head__title"><span><?php echo $e($item->title); ?></span></h1>
			<p class="hand-note" aria-hidden="true"><?php echo mi_t('din vitrinele școlii până la muzeul de azi'); ?></p>
			<?php if ($parti['intrebari']) : ?>
				<div class="evp-head__meta">
					<p class="evp-head__range"><?php echo count($parti['intrebari']); ?> <?php echo mi_t('de repere ·'); ?> <?php echo $e($parti['intrebari'][0]['q']); ?> – <?php echo $e(end($parti['intrebari'])['q']); ?></p>
					<?php // sageata spre Muzeul pe scurt (albumul aniversar ca o carte), in aceeasi fila, ca pe muzeu.savingdog.win ?>
					<?php // cartea e doar in romana, deci legatura apare doar pe site-ul romanesc ?>
					<?php if (mi_limba() === 'ro' && ($carte = $app->getMenu()->getItems('alias', 'muzeul-pe-scurt', true))) : ?>
						<p class="carte-link"><a class="link-arrow" href="<?php echo $e(\Joomla\CMS\Router\Route::_('index.php?Itemid=' . $carte->id)); ?>">Muzeul pe scurt: albumul aniversar, răsfoit filă cu filă<svg aria-hidden="true"><use href="#i-arrow"/></svg></a></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</header>


	<?php if (trim(strip_tags($parti['inceput'])) !== '') : ?>
		<div class="content vz-text"><div class="wrap"><div class="item-page__body"><?php echo $parti['inceput']; ?></div></div></div>
	<?php endif; ?>

	<?php if ($parti['intrebari']) : ?>
		<div class="wrap">
			<?php
			// firul timpului e o banda cusuta in cruce, care se coase pe masura ce derulezi
			// (se descopera de sus in jos dupa --p, ca linia de dinainte), iar la fiecare
			// reper inflorește un motiv mic; la sfarsit, o hora (partials/broderie.php)
			$broderie = require dirname(__DIR__, 3) . '/partials/broderie.php';
			$motive   = ['rozeta', 'romb', 'pom'];
			?>
			<div class="chrono" data-chrono>
			<span class="chrono__thread" aria-hidden="true"><span class="chrono__fill"></span></span>
			<span class="chrono__brod" aria-hidden="true"><?php echo $broderie('coloana', ['n' => count($parti['intrebari']) * 4, 'pas' => 7]); ?></span>
			<ol>
				<?php foreach ($parti['intrebari'] as $k => $r) : ?>
					<li class="chrono__item<?php echo $k % 2 ? ' chrono__item--r' : ''; ?>">
						<p class="chrono__year"><?php echo $e($r['q']); ?></p>
						<div class="chrono__text"><?php echo $r['a']; ?></div>
						<?php echo $broderie($motive[$k % 3], ['clasa' => 'chrono__motiv', 'pas' => 5]); ?>
					</li>
				<?php endforeach; ?>
			</ol>
			</div>
			<div class="brod-final"><?php echo $broderie('hora', ['n' => 8, 'clasa' => 'brod-hora', 'pas' => 6]); ?></div>
		</div>
	<?php endif; ?>

	<?php if (trim(strip_tags($rest)) !== '') : ?>
		<div class="content chrono-rest"><div class="wrap"><div class="stitch-sm" aria-hidden="true"></div><div class="item-page__body"><?php echo $rest; ?></div></div></div>
	<?php endif; ?>
</article>
