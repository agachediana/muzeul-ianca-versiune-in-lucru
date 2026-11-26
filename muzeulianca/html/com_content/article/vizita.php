<?php
/*
  Pagina Vizită și bilete (aspect separat al articolului)

  Programul pe zile vine din setarile temei (tabul Vizită și tur). Pe pagina se
  vede daca muzeul e deschis acum si ziua de azi e marcata (vezi initVisit din
  template.js). Biletul are un cotor care se rupe cand apesi Bilete online.
  Textul articolului apare sub program; fiecare subtitlu (h3) din el devine o
  intrebare din lista de intrebari frecvente. Jos e harta, care se incarca la clic.
  Dupa program vine traseul vizitei (cladirile A-D). Preturile se vad pe site-ul de bilete,
  iar telefonul si formularul de mesaje sunt pe pagina Contact.
*/

defined('_JEXEC') or die;

require_once JPATH_THEMES . '/muzeulianca/partials/limba.php';

use Joomla\CMS\Factory;

/** @var \Joomla\Component\Content\Site\View\Article\HtmlView $this */

$app = Factory::getApplication();
// titlul paginii il pune fisierul asta, nu tema (vezi index.php)
$app->set('muzeulianca.ownHead', true);

$item    = $this->item;
// in alta limba decat romana: titlul si textul tradus automat, daca exista (partials/limba.php)
mi_articol($item);
$e       = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$params  = $app->getTemplate(true)->params;
$orar    = (require dirname(__DIR__, 3) . '/partials/orar.php')($params);
$parti   = (require dirname(__DIR__, 3) . '/partials/intrebari.php')((string) $item->text);
$telefon = (string) $params->get('telefon');
$email   = (string) $params->get('email');
$bilete  = (string) $params->get('bileteUrl');

if (!trim((string) $item->metadesc)) {
	$this->document->setDescription(trim(mi_t('Programul, biletele și adresa Muzeului Ianca. ') . mi_param($params, 'program') . ', ' . mi_param($params, 'adresa') . '.'));
}

// datele pentru starea "deschis acum", calculata in browser dupa ora Romaniei
$orarJs = array_map(static fn ($z) => ['zi' => $z['nume'], 'de' => $z['deschis'], 'la' => $z['inchis']], $orar);
?>
<article class="vz" data-vz>
	<header class="evp-head vz-head">
		<div class="wrap">
			<p class="eyebrow"><?php echo mi_t('Planificați vizita'); ?></p>
			<h1 class="evp-head__title"><span><?php echo $e($item->title); ?></span></h1>
			<div class="evp-head__meta">
				<p class="vz-status" data-status data-orar="<?php echo $e(json_encode($orarJs, JSON_UNESCAPED_UNICODE)); ?>">
					<span class="vz-status__dot" aria-hidden="true"></span>
					<span data-status-text><?php echo $e(mi_param($params, 'program')); ?></span>
				</p>
				<?php if (mi_param($params, 'adresa')) : ?><p class="evp-head__range"><?php echo $e(mi_param($params, 'adresa')); ?></p><?php endif; ?>
			</div>
		</div>
	</header>

	<section class="wrap vz-main" aria-label="<?php echo mi_t('Program și bilete'); ?>">
		<!-- programul pe zile, ziua de azi e marcata de o banda care aluneca pana la ea -->
		<div class="vz-week reveal">
			<h2 class="vz-h"><svg aria-hidden="true"><use href="#i-clock"/></svg><?php echo mi_t('Programul săptămânii'); ?></h2>
			<div class="vz-days" data-days>
			<span class="vz-days__mark" aria-hidden="true"></span>
			<ol>
				<?php foreach ($orar as $i => $z) : ?>
					<li class="vz-day<?php echo $z['deschis'] ? '' : ' is-closed'; ?>" data-day="<?php echo $i; ?>">
						<span class="vz-day__name"><?php echo $e($z['nume']); ?></span>
						<span class="vz-day__hours"><?php echo $z['deschis'] ? $e($z['deschis'] . ' – ' . $z['inchis']) : mi_t('Închis'); ?></span>
					</li>
				<?php endforeach; ?>
			</ol>
			</div>
		</div>

		<div class="vz-side">
			<!-- biletul: partea mare si cotorul, despartite de o linie perforata -->
			<?php if ($bilete) : ?>
				<div class="vz-ticket reveal" style="--d:1" data-ticket>
					<div class="vz-ticket__main">
						<p class="vz-ticket__kicker"><?php echo mi_t('Bilet de intrare'); ?></p>
						<p class="vz-ticket__name"><?php echo mi_t('Muzeul Ianca'); ?></p>
						<p class="vz-ticket__info"><?php echo $e(mi_param($params, 'program')); ?></p>
					</div>
					<div class="vz-ticket__stub">
						<svg class="vz-ticket__icon" aria-hidden="true"><use href="#i-ticket"/></svg>
						<a class="btn vz-ticket__btn" href="<?php echo $e($bilete); ?>" target="_blank" rel="noopener" data-ticket-link><?php echo mi_t('Bilete online'); ?> <svg><use href="#i-arrow"/></svg></a>
					</div>
				</div>
			<?php endif; ?>

			<?php
			/*
			  Post-it-ul de sub bilet: doar pentru grupurile mari, care suna inainte ca
			  muzeul sa se pregateasca (textul e in setarile temei, campul Grupuri)
			*/
			$grupuri = trim(mi_param($params, 'grupuri'));
			?>
			<?php if ($grupuri) : ?>
				<aside class="vz-postit reveal" style="--d:2" aria-labelledby="vz-postit-title">
					<span class="vz-postit__tape" aria-hidden="true"></span>
					<h2 id="vz-postit-title" class="vz-postit__title"><?php echo mi_t('Veniți cu un grup mare?'); ?></h2>
					<p class="vz-postit__text"><?php echo $e($grupuri); ?></p>
					<?php if ($telefon) : ?><a class="vz-postit__tel" href="tel:<?php echo $e(preg_replace('/[^\d+]/', '', $telefon)); ?>"><svg aria-hidden="true"><use href="#i-phone"/></svg><?php echo $e($telefon); ?></a><?php endif; ?>
				</aside>
			<?php endif; ?>
		</div>
	</section>

	<?php // sectiunea Bilete (#bilete): preturile si conditiile de vanzare, inainte de butonul spre Booktes (partials/bilete.php) ?>
	<?php require dirname(__DIR__, 3) . '/partials/bilete.php'; ?>

	<?php
	/*
	  Traseul vizitei: cele 4 cladiri, in ordinea in care le vezi (A -> D), legate de o
	  linie care se deseneaza cand derulezi (initTraseu din template.js). Fiecare oprire
	  spune ce gasesti acolo si duce la cladire si la turul ei virtual.
	  (Preturile nu mai sunt aici: se vad pe site-ul de bilete; contactul e pe pagina Contact.)
	*/
	$menu  = $app->getMenu();
	$adr   = static function (string $alias, string $sufix) use ($menu): string {
		foreach ($menu->getItems('alias', $alias) as $it) {
			if ($it->link !== '' && $it->type === 'component') {
				return \Joomla\CMS\Router\Route::_('index.php?Itemid=' . $it->id) . $sufix;
			}
		}

		return '';
	};
	$opriri = require dirname(__DIR__, 3) . '/partials/sectiuni.php';
	?>
	<section class="vz-route" aria-labelledby="vz-route-title" data-traseu>
		<div class="wrap">
			<p class="eyebrow"><?php echo mi_t('Traseul vizitei'); ?></p>
			<h2 id="vz-route-title" class="reveal"><?php echo mi_t('Patru clădiri, o singură poveste'); ?></h2>
			<p class="hand-note" aria-hidden="true"><?php echo mi_t('urmează firul, de la A la D'); ?></p>
			<ol class="vz-route__list">
				<svg class="vz-route__thread" aria-hidden="true" preserveAspectRatio="none" viewBox="0 0 10 100"><path d="M5 0 V100" pathLength="1"/></svg>
				<?php foreach ($opriri as $i => $o) : ?>
					<?php $corp = $adr('corpurile-muzeului', '#corp-' . strtolower($o['corp'])); $tur = trim((string) $params->get('tur' . ($i + 1))) !== '' ? $adr('tur-virtual', '#tour-' . $i) : ''; ?>
					<li class="vz-stop reveal" style="--d:<?php echo $i % 2; ?>">
						<span class="vz-stop__letter" aria-hidden="true"><?php echo $e($o['corp']); ?></span>
						<?php if (!empty($o['img'])) : ?><img class="vz-stop__img" src="<?php echo $e(\Joomla\CMS\Uri\Uri::root(true) . '/' . $o['img']); ?>" alt="" loading="lazy" width="360" height="240"><?php endif; ?>
						<div class="vz-stop__body">
							<p class="vz-stop__kicker"><?php echo mi_t('Corpul'); ?> <?php echo $e($o['corp']); ?></p>
							<h3 class="vz-stop__title"><?php echo $e($o['titlu']); ?></h3>
							<p class="vz-stop__text"><?php echo $e($o['text']); ?></p>
							<p class="vz-stop__links">
								<?php if ($corp) : ?><a class="link-arrow" href="<?php echo $e($corp); ?>"><?php echo mi_t('Vezi clădirea'); ?> <svg width="16" height="16" aria-hidden="true"><use href="#i-arrow"/></svg></a><?php endif; ?>
								<?php if ($tur) : ?><a class="link-arrow" href="<?php echo $e($tur); ?>"><svg width="16" height="16" aria-hidden="true"><use href="#i-360"/></svg> <?php echo mi_t('Tur virtual 360°'); ?></a><?php endif; ?>
							</p>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</section>

	<?php echo $item->event->beforeDisplayContent; ?>

	<?php if (trim(strip_tags($parti['inceput'], '<img><iframe>')) !== '') : ?>
		<section class="content vz-text">
			<div class="wrap"><div class="item-page__body"><?php echo $parti['inceput']; ?></div></div>
		</section>
	<?php endif; ?>

	<?php if ($parti['intrebari']) : ?>
		<section class="vz-faq" aria-labelledby="vz-faq-title">
			<div class="wrap">
				<p class="eyebrow"><?php echo mi_t('Întrebări frecvente'); ?></p>
				<h2 id="vz-faq-title" class="reveal"><?php echo mi_t('Înainte de vizită'); ?></h2>
				<div class="vz-faq__list">
					<?php foreach ($parti['intrebari'] as $k => $q) : ?>
						<details class="vz-q reveal" style="--d:<?php echo $k % 4; ?>">
							<summary><span><?php echo $e($q['q']); ?></span><svg aria-hidden="true"><use href="#i-plus"/></svg></summary>
							<div class="vz-q__a"><?php echo $q['a']; ?></div>
						</details>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php echo $item->event->afterDisplayContent; ?>

	<section class="section vz-map" id="harta" aria-label="<?php echo mi_t('Harta'); ?>">
		<div class="wrap">
			<?php require dirname(__DIR__, 3) . '/partials/harta.php'; ?>
		</div>
	</section>
</article>
