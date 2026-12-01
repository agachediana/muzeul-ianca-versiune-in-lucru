<?php
/*
  Pagina „Muzeul pe scurt” (aspect separat al articolului)

  Fiecare subtitlu de tip Titlu 2 (h2) din articol incepe o fila noua a cartii.
  Prima fila e coperta. Filele se rasfoiesc cu butoanele Înapoi / Înainte, cu
  sagetile sau cu degetul (media/js/carte.js); fara JavaScript sau cu „Oprește
  animațiile”, filele stau una sub alta. Butonul PDF apare doar daca fisierul
  media/templates/site/muzeulianca/pdf/muzeul-ianca-pe-scurt.pdf exista.
  Textul se schimba din articol, ca orice pagina: un h2 nou = o fila noua.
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
$e    = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$html = (string) $item->text;

$wa = $this->document->getWebAssetManager();
$wa->registerAndUseStyle('template.muzeulianca.carte', 'media/templates/site/muzeulianca/css/carte.css', ['version' => 'auto']);
$wa->registerAndUseScript('template.muzeulianca.carte', 'media/templates/site/muzeulianca/js/carte.js', ['version' => 'auto'], ['defer' => true]);

if (!trim((string) $item->metadesc)) {
	$this->document->setDescription('Muzeul Ianca pe scurt, în 12 file: cum a început, omul care l-a adunat, cele patru corpuri, aviația, colecțiile și vizita. Se poate descărca și ca PDF.');
}

// filele: textul dinainte de primul h2 (daca exista) ramane deasupra cartii
$parti  = preg_split('/(?=<h2[\s>])/i', $html);
$inainte = stripos(ltrim((string) $parti[0]), '<h2') === 0 ? '' : array_shift($parti);
$inainte = trim(strip_tags((string) $inainte, '<img>')) === '' ? '' : $inainte;
$parti  = array_values(array_filter($parti, static fn ($p) => trim($p) !== ''));
$n      = count($parti);

$pdfRel = 'media/templates/site/muzeulianca/pdf/muzeul-ianca-pe-scurt.pdf';
$pdfFis = JPATH_ROOT . '/' . $pdfRel;
$pdfMb  = is_file($pdfFis) ? number_format(filesize($pdfFis) / 1048576, 1, ',', '') . ' MB' : '';
?>
<header class="evp-head">
	<div class="wrap">
		<p class="eyebrow"><?php echo mi_t('Despre'); ?></p>
		<h1 class="evp-head__title"><span><?php echo $e($item->title); ?></span></h1>
		<p class="hand-note" aria-hidden="true">muzeul în <?php echo $n; ?> file</p>
	</div>
</header>
<div class="content">
	<div class="wrap">
		<?php // aceeasi structura ca pagina de pe muzeu.savingdog.win: cartea in article.item-page (latime 820px) ?>
		<article class="item-page">
			<div class="item-page__body">
				<?php echo $inainte; ?>
				<div class="carte" data-carte>
					<div class="carte__bar">
						<p>Muzeul Ianca în <?php echo $n; ?> file: povestea, corpurile, colecțiile și vizita. Cartea se poate citi aici<?php echo $pdfMb ? ' sau descărca' : ''; ?>.</p>
						<?php if ($pdfMb) : ?>
							<a class="carte__pdf" href="<?php echo $e(Uri::root(true) . '/' . $pdfRel); ?>" download type="application/pdf"><svg width="18" height="18" aria-hidden="true"><use href="#i-arrow"/></svg>Descarcă PDF (<?php echo $pdfMb; ?>)</a>
						<?php endif; ?>
					</div>
					<nav class="carte__cuprins" aria-labelledby="carte-cuprins-t">
						<h2 id="carte-cuprins-t">Cuprins</h2>
						<ol>
							<?php foreach ($parti as $k => $p) : ?>
								<?php preg_match('/<h2[^>]*>(.*?)<\/h2>/is', $p, $m); ?>
								<li><a href="#fila-<?php echo $k + 1; ?>"><?php echo $e(trim(strip_tags($m[1] ?? ''))); ?></a></li>
							<?php endforeach; ?>
						</ol>
					</nav>
					<div class="carte__file">
						<?php foreach ($parti as $k => $p) :
							$p = preg_replace('/<h2[^>]*>/i', '<h2 id="fila-' . ($k + 1) . '-t">', $p, 1);
							// coperta se incarca imediat (prima poza a paginii), restul la nevoie
							$p = $k === 0 ? preg_replace('/\sloading="lazy"/i', '', $p) : preg_replace('/<img(?![^>]*\sloading=)/i', '<img loading="lazy"', $p);
							?>
							<section class="carte__fila<?php echo $k === 0 ? ' carte__fila--coperta' : ''; ?>" id="fila-<?php echo $k + 1; ?>" aria-labelledby="fila-<?php echo $k + 1; ?>-t">
								<?php echo $p; ?>
								<?php if ($k === $n - 1) : ?><p class="carte__print">Din pagina „<?php echo $e($item->title); ?>” a site-ului Muzeului Ianca.</p><?php endif; ?>
								<p class="carte__nr" aria-hidden="true"><?php echo ($k + 1) . ' / ' . $n; ?></p>
							</section>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</article>
	</div>
</div>
