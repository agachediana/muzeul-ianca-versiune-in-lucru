<?php
/*
  Pagina Contact (aspect separat al articolului)

  Cardurile cu telefonul, e-mailul, adresa, programul (cu "deschis acum") si
  biletele vin din setarile temei. Fiecare card se inclina putin dupa mouse.
  Textul articolului, daca exista, apare dedesubt, apoi harta (se incarca la clic).
*/

defined('_JEXEC') or die;

require_once JPATH_THEMES . '/muzeulianca/partials/limba.php';

use Joomla\CMS\Factory;

/** @var \Joomla\Component\Content\Site\View\Article\HtmlView $this */

$app = Factory::getApplication();
$app->set('muzeulianca.ownHead', true);

$item    = $this->item;
// in alta limba decat romana: titlul si textul tradus automat, daca exista (partials/limba.php)
mi_articol($item);
$e       = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$params  = $app->getTemplate(true)->params;
$telefon = (string) $params->get('telefon');
$email   = (string) $params->get('email');
$bilete  = (string) $params->get('bileteUrl');
$text    = trim(strip_tags((string) $item->text, '<img><iframe>')) !== '' ? (string) $item->text : '';
$orarJs  = array_map(static fn ($z) => ['zi' => $z['nume'], 'de' => $z['deschis'], 'la' => $z['inchis']], (require dirname(__DIR__, 3) . '/partials/orar.php')($params));

if (!trim((string) $item->metadesc)) {
	$this->document->setDescription(mi_t('Contactul Muzeului Ianca: telefon, e-mail, adresă, program și bilete. ') . mi_param($params, 'adresa') . '.');
}
?>
<article class="contact-page">
	<header class="evp-head">
		<div class="wrap">
			<p class="eyebrow"><?php echo mi_t('Scrie-ne sau sună-ne'); ?></p>
			<h1 class="evp-head__title"><span><?php echo $e($item->title); ?></span></h1>
			<p class="hand-note" aria-hidden="true"><?php echo mi_t('răspundem cu drag oricărei întrebări'); ?></p>
		</div>
	</header>

	<?php
	/*
	  Contact: doar ce tine de a lua legatura cu muzeul (programul, biletele si harta
	  sunt pe pagina Vizită și bilete). Telefonul si e-mailul au buton de copiere, iar
	  scrisoarea de dedesubt pregateste un e-mail in programul de mail al vizitatorului
	  (initScrisoare din template.js): site-ul nu trimite si nu pastreaza nimic.
	*/
	$vizita = '';
	foreach ($app->getMenu()->getItems('alias', 'vizita') as $it) {
		$vizita = \Joomla\CMS\Router\Route::_('index.php?Itemid=' . $it->id);
	}
	?>
	<div class="wrap contact-duo">
		<?php if ($telefon) : ?>
			<div class="contact-line reveal">
				<svg class="contact-line__ic" aria-hidden="true"><use href="#i-phone"/></svg>
				<p class="contact-line__label"><?php echo mi_t('Telefon'); ?> <span><?php echo mi_t('pentru vizite, grupuri și școli'); ?></span></p>
				<a class="contact-line__value" href="tel:<?php echo $e(preg_replace('/[^\d+]/', '', $telefon)); ?>"><?php echo $e($telefon); ?></a>
				<button type="button" class="contact-line__copy" data-copy="<?php echo $e($telefon); ?>" data-copied="<?php echo mi_t('Copiat'); ?>"><svg aria-hidden="true"><use href="#i-copy"/></svg><span><?php echo mi_t('Copiază'); ?></span></button>
			</div>
		<?php endif; ?>
		<?php if ($email) : ?>
			<div class="contact-line reveal" style="--d:1">
				<svg class="contact-line__ic" aria-hidden="true"><use href="#i-mail"/></svg>
				<p class="contact-line__label">E-mail <span><?php echo mi_t('răspundem în câteva zile'); ?></span></p>
				<a class="contact-line__value" href="mailto:<?php echo $e($email); ?>"><?php echo $e($email); ?></a>
				<button type="button" class="contact-line__copy" data-copy="<?php echo $e($email); ?>" data-copied="<?php echo mi_t('Copiat'); ?>"><svg aria-hidden="true"><use href="#i-copy"/></svg><span><?php echo mi_t('Copiază'); ?></span></button>
			</div>
		<?php endif; ?>
		<div class="contact-line reveal" style="--d:2">
			<svg class="contact-line__ic" aria-hidden="true"><use href="#i-pin"/></svg>
			<p class="contact-line__label"><?php echo mi_t('Adresă'); ?></p>
			<p class="contact-line__value contact-line__value--sm"><?php echo $e(mi_param($params, 'adresa')); ?></p>
			<?php if ($vizita) : ?><a class="link-arrow" href="<?php echo $e($vizita); ?>#harta"><?php echo mi_t('Cum ajungeți'); ?> <svg width="16" height="16" aria-hidden="true"><use href="#i-arrow"/></svg></a><?php endif; ?>
		</div>
	</div>

	<?php if ($email) : ?>
		<!-- scrisoarea: se completeaza aici si se deschide gata scrisa in programul de e-mail -->
		<section class="wrap contact-letter reveal" aria-labelledby="scrisoare-titlu">
			<form class="letter" data-scrisoare data-email="<?php echo $e($email); ?>">
				<span class="letter__stamp" aria-hidden="true"><span class="brand__mark"><?php require dirname(__DIR__, 3) . '/partials/logo.php'; ?></span></span>
				<h2 id="scrisoare-titlu" class="letter__title"><?php echo mi_t('Scrie-ne o scrisoare'); ?></h2>
				<p class="letter__hint"><?php echo mi_t('Scrisoarea se deschide gata scrisă în programul tău de e-mail; de acolo o trimiți tu.'); ?></p>
				<fieldset class="letter__topics">
					<legend><?php echo mi_t('Despre ce ne scrieți?'); ?></legend>
					<?php foreach (['Vizită cu un grup', 'Donație sau obiect pentru muzeu', 'Voluntariat', 'O întrebare'] as $k => $sub) : ?>
						<label class="letter__chip"><input type="radio" name="subiect" value="<?php echo mi_t($sub); ?>"<?php echo $k === 3 ? ' checked' : ''; ?>><span><?php echo mi_t($sub); ?></span></label>
					<?php endforeach; ?>
				</fieldset>
				<label class="letter__field"><span><?php echo mi_t('Numele dumneavoastră'); ?></span><input type="text" name="nume" autocomplete="name" required></label>
				<label class="letter__field"><span><?php echo mi_t('Mesajul'); ?></span><textarea name="mesaj" rows="5" required></textarea></label>
				<p class="letter__sign"><?php echo mi_t('Cu drag,'); ?> <span data-semnatura>…</span></p>
				<button type="submit" class="btn"><svg aria-hidden="true"><use href="#i-mail"/></svg> <?php echo mi_t('Deschide e-mailul'); ?></button>
			</form>
		</section>
	<?php endif; ?>

	<?php if ($text) : ?>
		<div class="content vz-text"><div class="wrap"><div class="item-page__body"><?php echo $text; ?></div></div></div>
	<?php endif; ?>
</article>
