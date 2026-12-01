<?php
/*
  Pagina „Muzeul pe scurt” (Despre > Muzeul pe scurt): albumul aniversar al muzeului (PDF)
  ca o carte care se rasfoieste (js/album.js, css/album.css; pdf.js in js/vendor/pdfjs).
  La ea duce si sageata din antetul paginii Istoric muzeu, in aceeasi fila, ca pe muzeu.savingdog.win.

  Pe ecran lat cartea e deschisa, cu doua pagini fata in fata; foaia se intoarce cu un clic,
  cu sagetile sau trasa cu mouse-ul / degetul. Pe telefon, o pagina pe rand. Textul articolului
  (cele 12 file scrise de Cristian) ramane in baza de date, dar pagina arata albumul.
  Totul e static (PHP + fisiere), merge pe orice gazduire, fara alt program.
*/

defined('_JEXEC') or die;

require_once JPATH_THEMES . '/muzeulianca/partials/limba.php';

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;

/** @var \Joomla\Component\Content\Site\View\Article\HtmlView $this */

$app = Factory::getApplication();
$app->set('muzeulianca.ownHead', true);

$item = $this->item;
mi_articol($item);
$e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$this->document->setDescription(mi_t('Albumul aniversar al Muzeului Ianca, de răsfoit pe site filă cu filă sau de descărcat.'));

$albumRel = 'media/templates/site/muzeulianca/pdf/album-aniversar-2025.pdf';
$areAlbum = is_file(JPATH_ROOT . '/' . $albumRel);
if ($areAlbum) {
	$wa = $this->document->getWebAssetManager();
	// versiunea = data fisierului, ca o schimbare sa ajunga imediat la vizitatori (fara cache vechi)
	$ver = static fn (string $f) => (string) @filemtime(JPATH_ROOT . '/media/templates/site/muzeulianca/' . $f);
	$wa->registerAndUseStyle('template.muzeulianca.album', 'media/templates/site/muzeulianca/css/album.css', ['version' => $ver('css/album.css')]);
	$wa->registerAndUseScript('template.muzeulianca.album', 'media/templates/site/muzeulianca/js/album.js', ['version' => $ver('js/album.js')], ['defer' => true]);
	$albumUrl = Uri::root(true) . '/' . $albumRel;
	$albumMb  = number_format(filesize(JPATH_ROOT . '/' . $albumRel) / 1048576, 1, ',', '');
}
$sageata = '<svg aria-hidden="true"><use href="#i-arrow"/></svg>';
?>
<article class="album-page">
	<header class="evp-head">
		<div class="wrap">
			<p class="eyebrow"><?php echo mi_t('Despre'); ?></p>
			<h1 class="evp-head__title evp-head__title--long"><span><?php echo $e($item->title); ?></span></h1>
			<p class="hand-note" aria-hidden="true"><?php echo mi_t('albumul aniversar, filă cu filă'); ?></p>
		</div>
	</header>

	<?php if ($areAlbum) : ?>
		<section class="album" data-album data-pdf="<?php echo $e($albumUrl); ?>" data-pdfjs="<?php echo $e(Uri::root(true) . '/media/templates/site/muzeulianca/js/vendor/pdfjs/'); ?>" data-pagini="52" aria-label="<?php echo $e(mi_t('Albumul aniversar al muzeului')); ?>">
			<div class="wrap">
				<div class="album__scena">
					<div class="album__masa">
						<div class="album__carte" tabindex="0" role="img" aria-roledescription="carte" aria-label="<?php echo $e(mi_t('Albumul aniversar al muzeului')); ?>"></div>
						<p class="album__stare" role="status"><noscript><?php echo mi_t('Albumul se poate citi ca PDF, cu legătura de mai jos.'); ?></noscript></p>
					</div>
					<div class="album__bara">
						<button type="button" class="album__btn album__btn--inapoi" data-album-inapoi disabled><?php echo $sageata; ?><span><?php echo mi_t('Înapoi'); ?></span></button>
						<span class="album__nr" data-album-nr aria-live="polite"></span>
						<button type="button" class="album__btn" data-album-inainte disabled><span><?php echo mi_t('Înainte'); ?></span><?php echo $sageata; ?></button>
						<button type="button" class="album__btn album__btn--sec" data-album-singur aria-pressed="false"><span class="album__play" aria-hidden="true"></span><span><?php echo mi_t('Răsfoiește singur'); ?></span></button>
						<button type="button" class="album__btn album__btn--sec" data-album-mare><span><?php echo mi_t('Ecran complet'); ?></span></button>
					</div>
					<div class="album__progres" aria-hidden="true"><span data-album-progres></span></div>
					<div class="album__timp" aria-hidden="true"><span data-album-timp></span></div>
				</div>
				<p class="album__sfat"><?php echo mi_t('Trageți de colțul paginii, apăsați pe marginea ei sau folosiți săgețile tastaturii.'); ?></p>
				<div class="album__miniaturi" aria-label="<?php echo $e(mi_t('Paginile albumului')); ?>"></div>
				<p class="album__jos-text"><a href="<?php echo $e($albumUrl); ?>" download type="application/pdf"><?php echo mi_t('Descarcă albumul (PDF'); ?>, <?php echo $albumMb; ?> MB)</a><?php echo mi_limba() !== 'ro' ? ' · ' . mi_t('albumul este în limba română') : ''; ?></p>
			</div>
		</section>
	<?php endif; ?>
</article>
