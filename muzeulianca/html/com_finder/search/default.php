<?php
/*
  Pagina Căutare (Smart Search din Joomla), in romana si in stilul muzeului

  Campul de cautare, cate rezultate s-au gasit si lista lor: titlul, tipul paginii
  (eveniment, poveste, obiect...) si un fragment din text. Cuvantul cautat apare
  evidentiat. Paginile noi intra in cautare singure cand sunt salvate in administrare.
*/

defined('_JEXEC') or die;

require_once JPATH_THEMES . '/muzeulianca/partials/limba.php';

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;

/** @var \Joomla\Component\Finder\Site\View\Search\HtmlView $this */

$app = Factory::getApplication();
$app->set('muzeulianca.ownHead', true);

$e     = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$q     = $this->query ? trim((string) $this->query->input) : '';
$total = (int) $this->total;
$cate  = static fn (int $n) => $n === 1 ? '1 rezultat' : $n . ($n % 100 >= 20 || ($n % 100 === 0 && $n) ? ' de' : '') . ' rezultate';

// cuvintele cautate, evidentiate in fragmente (fara sa conteze diacriticele)
$fara  = static fn ($s) => strtr(mb_strtolower($s), ['ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't']);
$mark  = static function (string $text) use ($q, $e, $fara): string {
	$out = $e($text);
	foreach (array_filter(preg_split('/\s+/u', $q), static fn ($w) => mb_strlen($w) > 2) as $w) {
		$out = preg_replace('/(' . preg_quote($e($w), '/') . ')/iu', '<mark>$1</mark>', $out);
	}

	return $out;
};
// tipul paginii, dupa categoria ei
$tip = static function ($r): string {
	$cat = mb_strtolower((string) ($r->category ?? ''));

	return match (true) {
		str_contains($cat, 'eveniment')     => 'Eveniment',
		str_contains($cat, 'istoric')       => 'Poveste',
		str_contains($cat, 'obiectul')      => 'Obiectul lunii',
		str_contains($cat, 'tiri')          => mi_t('Știre'),
		default                             => mi_t('Pagină'),
	};
};

$this->getDocument()->setTitle($q !== '' ? mi_t('Căutare: ') . $q . ' - Muzeul Ianca' : mi_t('Căutare - Muzeul Ianca'));
$this->getDocument()->setMetaData('robots', 'noindex, follow');
?>
<div class="srch">
	<header class="evp-head">
		<div class="wrap">
			<p class="eyebrow"><?php echo mi_t('Caută pe site'); ?></p>
			<h1 class="evp-head__title"><span><?php echo mi_t('Căutare'); ?></span></h1>
			<p class="hand-note" aria-hidden="true"><?php echo mi_t('obiecte, oameni, evenimente'); ?></p>

			<form class="srch__form" action="<?php echo $e(Route::_('index.php?option=com_finder&view=search')); ?>" method="get" role="search">
				<label class="sr-only" for="srch-q"><?php echo mi_t('Ce căutați?'); ?></label>
				<input id="srch-q" type="search" name="q" value="<?php echo $e($q); ?>" placeholder="<?php echo mi_t('de exemplu: aviație, ie, școala de vară'); ?>" autocomplete="off" required>
				<button class="btn" type="submit"><?php echo mi_t('Caută'); ?> <svg aria-hidden="true"><use href="#i-arrow"/></svg></button>
			</form>
			<?php if ($q !== '') : ?>
				<p class="evp-head__range" role="status"><?php echo $total ? $e($cate($total)) . ' pentru „' . $e($q) . '”' : 'Niciun rezultat pentru „' . $e($q) . '”'; ?></p>
			<?php endif; ?>
		</div>
	</header>

	<div class="wrap srch__body">
		<?php if ($q !== '' && !$total) : ?>
			<div class="srch__empty">
				<p><?php echo mi_t('Încercați cuvântul scris cu diacritice (de exemplu „aviație”, nu „aviatie”) sau un cuvânt mai scurt (de exemplu „școală” în loc de „școala de vară”).'); ?></p>
				<?php if (!empty($this->suggested)) : ?><p><?php echo mi_t('Poate ați vrut să căutați:'); ?> <a href="<?php echo $e(Route::_('index.php?option=com_finder&view=search&q=' . rawurlencode($this->suggested))); ?>"><?php echo $e($this->suggested); ?></a></p><?php endif; ?>
			</div>
		<?php elseif ($total) : ?>
			<ol class="srch__list" start="<?php echo (int) $this->pagination->limitstart + 1; ?>">
				<?php foreach ($this->results as $k => $r) : ?>
					<?php
					$url  = Route::_($r->route ?? $r->cleanURL ?? '');
					$text = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($r->description ?: ($r->summary ?? '')))));
					// fragmentul din jurul cuvantului cautat
					$poz  = $q !== '' ? mb_stripos($fara($text), $fara($q)) : false;
					$frag = $poz !== false && $poz > 80 ? '… ' . mb_substr($text, $poz - 60) : $text;
					?>
					<li class="srch__item reveal" style="--d:<?php echo $k % 4; ?>">
						<p class="srch__tip"><?php echo $e($tip($r)); ?></p>
						<h2 class="srch__title"><a href="<?php echo $e($url); ?>"><?php echo $mark((string) $r->title); ?></a></h2>
						<?php if ($frag !== '') : ?><p class="srch__text"><?php echo $mark(HTMLHelper::_('string.truncate', $frag, 240, true, false)); ?></p><?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
			<?php if ($this->pagination->pagesTotal > 1) : ?>
				<nav class="srch__pages" aria-label="<?php echo mi_t('Paginile cu rezultate'); ?>"><?php echo $this->pagination->getPagesLinks(); ?></nav>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</div>
