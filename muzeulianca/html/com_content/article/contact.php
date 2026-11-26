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
	  Contact: telefonul, e-mailul si adresa, apoi banda scurta „Înainte să ne scrieți”
	  (programul pe o linie, harta care se incarca la clic si preturile pe scurt), apoi
	  scrisoarea. Programul pe zile si conditiile biletelor raman doar pe Vizită și bilete.
	  Telefonul si e-mailul au buton de copiere, iar scrisoarea pregateste un e-mail in
	  programul de mail al vizitatorului (initScrisoare din template.js).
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
			<a class="link-arrow" href="#cum-ajungeti"><?php echo mi_t('Cum ajungeți'); ?> <svg width="16" height="16" aria-hidden="true"><use href="#i-arrow"/></svg></a>
		</div>
	</div>

	<?php
	/*
	  Banda „Înainte să ne scrieți” (DECIZII-FABLE, punctul 9): nimic scris de doua ori.
	  Programul = campul „Program” al temei, harta = partials/harta.php (aceeasi ca pe
	  Vizită și bilete), preturile = campul „Prețurile biletelor” (un rand „Categorie: preț”;
	  pe scurt aici, cu detaliile pe Vizită și bilete, la #bilete). Camp gol = randul lipseste.
	  Aceeasi banda e facuta si in copia statica (lane-tools/pasi/20-stiri.cjs).
	*/
	$traduceri = [
		'en' => ['Înainte să ne scrieți' => 'Before you write to us', 'Programul pe zile' => 'Opening hours by day', 'Detalii și bilete' => 'Details and tickets', 'Adulți' => 'Adults', 'Copii, elevi și studenți' => 'Children, pupils and students'],
		'fr' => ['Înainte să ne scrieți' => 'Avant de nous écrire', 'Programul pe zile' => 'Horaires jour par jour', 'Detalii și bilete' => 'Détails et billets', 'Adulți' => 'Adultes', 'Copii, elevi și studenți' => 'Enfants, élèves et étudiants'],
		'de' => ['Înainte să ne scrieți' => 'Bevor Sie uns schreiben', 'Programul pe zile' => 'Öffnungszeiten nach Tagen', 'Detalii și bilete' => 'Details und Tickets', 'Adulți' => 'Erwachsene', 'Copii, elevi și studenți' => 'Kinder, Schüler und Studierende'],
		'es' => ['Înainte să ne scrieți' => 'Antes de escribirnos', 'Programul pe zile' => 'Horario por días', 'Detalii și bilete' => 'Detalles y entradas', 'Adulți' => 'Adultos', 'Copii, elevi și studenți' => 'Niños, alumnos y estudiantes'],
	];
	$tt = static fn (string $ro): string => ($x = mi_t($ro)) !== $ro ? $x : ($traduceri[mi_limba()][$ro] ?? $ro);
	$pret = [];
	foreach (preg_split('/\R/u', (string) $params->get('preturi', '')) as $rand) {
		if (preg_match('/^\s*([^:]+):\s*([^()]+?)\s*(\(.*)?$/u', $rand, $m) && preg_match('/\d/', $m[2])) {
			$pret[] = $tt(trim($m[1])) . ' ' . trim($m[2]);
		}
	}
	$program = mi_param($params, 'program');
	?>
	<style>
		.ct-inainte{margin-bottom:clamp(40px,6vw,72px)}
		.ct-inainte__t{margin:0 0 8px;font:italic 700 calc(clamp(1.4rem,2.6vw,2rem)*var(--fs-scale))/1.2 var(--font-title)}
		.ct-inainte__grid{display:grid;gap:28px;grid-template-columns:minmax(0,1fr)}
		@media (min-width:900px){.ct-inainte__grid{grid-template-columns:minmax(0,1fr) minmax(0,1.5fr) minmax(0,1fr)}}
		.ct-inainte__col{display:flex;flex-direction:column;align-items:flex-start;gap:10px;padding-top:20px;border-top:1px solid var(--line-strong)}
		.ct-inainte__col .contact-line__ic{width:28px;height:28px;color:var(--accent)}
		.ct-inainte__val{margin:0;font:italic 700 calc(1.15rem*var(--fs-scale))/1.4 var(--font-title);color:var(--ink)}
		.ct-inainte .visit__map{width:100%;min-height:320px}
	</style>
	<section class="wrap ct-inainte" id="cum-ajungeti" aria-labelledby="ct-inainte-t">
		<h2 id="ct-inainte-t" class="ct-inainte__t"><?php echo $e($tt('Înainte să ne scrieți')); ?></h2>
		<div class="ct-inainte__grid">
			<?php if ($program) : ?>
				<div class="ct-inainte__col">
					<svg class="contact-line__ic" aria-hidden="true"><use href="#i-clock"/></svg>
					<p class="contact-line__label"><?php echo mi_t('Program'); ?></p>
					<p class="ct-inainte__val"><?php echo $e($program); ?></p>
					<?php if ($vizita) : ?><a class="link-arrow" href="<?php echo $e($vizita); ?>"><?php echo $e($tt('Programul pe zile')); ?> <svg width="16" height="16" aria-hidden="true"><use href="#i-arrow"/></svg></a><?php endif; ?>
				</div>
			<?php endif; ?>
			<div class="ct-inainte__col">
				<svg class="contact-line__ic" aria-hidden="true"><use href="#i-pin"/></svg>
				<p class="contact-line__label"><?php echo mi_t('Cum ajungeți'); ?></p>
				<?php require dirname(__DIR__, 3) . '/partials/harta.php'; ?>
			</div>
			<?php if ($pret || $vizita) : ?>
				<div class="ct-inainte__col">
					<svg class="contact-line__ic" aria-hidden="true"><use href="#i-ticket"/></svg>
					<p class="contact-line__label"><?php echo mi_t('Bilete'); ?></p>
					<?php if ($pret) : ?><p class="ct-inainte__val"><?php echo $e(implode(' · ', $pret)); ?></p><?php endif; ?>
					<?php if ($vizita) : ?><a class="btn" href="<?php echo $e($vizita); ?>#bilete"><?php echo $e($tt('Detalii și bilete')); ?> <svg width="16" height="16" aria-hidden="true"><use href="#i-arrow"/></svg></a><?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</section>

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
