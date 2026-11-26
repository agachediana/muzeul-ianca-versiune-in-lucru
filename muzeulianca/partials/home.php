<?php
/*
  Continutul paginii de Acasa

  Bannerul cu felinarul, anunturile, evenimentele, despre muzeu si scurtul
  istoric, corpurile muzeului si vizita. Orice sectiune se poate inlocui cu
  un modul pus in pozitia ei: home-anunturi, home-prezentare, home-sectiuni,
  home-evenimente, home-istoric, home-vizita.

  Fisierul e inclus din index.php, de unde vin $this, $app, $params, $e,
  $telefon, $telLink si $bilete.
*/

defined('_JEXEC') or die;

require_once JPATH_THEMES . '/muzeulianca/partials/limba.php';

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

$img = static function ($path) {
	if (!$path) {
		return '';
	}
	$url = HTMLHelper::_('cleanImageURL', $path)->url;

	return preg_match('#^(https?:)?//#', $url) ? $url : Uri::root(true) . '/' . ltrim($url, '/');
};
// width si height pentru poze (vezi partials/img-size.php)
$size = require __DIR__ . '/img-size.php';
// varianta mica WebP a pozelor, pentru grile (vezi partials/mici.php)
$mic  = require __DIR__ . '/mici.php';


/*
  Textele fixe de pe Acasa, se pot schimba direct aici
*/
// cardurile duc la pagina Corpurile muzeului (elementul de meniu cu acest alias)
$corpuri     = $app->getMenu()->getItems('alias', 'corpurile-muzeului', true);
$corpuriLink = $corpuri ? Route::_('index.php?Itemid=' . $corpuri->id) : '#';

// corpurile muzeului (partials/sectiuni.php), toate duc la pagina Corpurile muzeului
$sectiuni = array_map(static fn ($s) => $s + ['link' => $corpuriLink], require __DIR__ . '/sectiuni.php');

$repere = [
	['an' => '1995', 'titlu' => mi_t('Primul pas'),          'text' => mi_t('Consiliul Local aprobă deschiderea unui muzeu în localul Școlii nr. 1.')],
	['an' => '1998', 'titlu' => mi_t('O casă a muzeului'),   'text' => mi_t('Muzeul primește clădirea din strada Gării nr. 9.')],
	['an' => '1999', 'titlu' => mi_t('Deschiderea'),         'text' => mi_t('La 1 decembrie, prof. Ion M. Bărbuceanu deschide oficial muzeul.')],
	['an' => '2003', 'titlu' => mi_t('Instituție culturală'), 'text' => mi_t('Ministerul Culturii aprobă înființarea „Muzeului Ianca”.')],
	['an' => '2009', 'titlu' => mi_t('Acreditarea'), 'text' => mi_t('Ordinul ministrului culturii nr. 2465 din 3 noiembrie 2009.')],
	['an' => '2012', 'titlu' => mi_t('Casa țărănească'),     'text' => mi_t('O casă din Oprișenești este strămutată în curtea muzeului.')],
	['an' => mi_t('Prezent'), 'titlu' => '', 'text' => ''],
];

$aniActivitate = (int) date('Y') - 1999 - ((int) date('md') < 1201 ? 1 : 0);

/*
  Articolele dintr-o categorie, dupa alias (folosit pentru anunturi).
  Data se ia din campul data-eveniment, iar daca lipseste, din data publicarii.
*/
$loadArticles = static function (string $alias, int $limit) use ($app) {
	$db    = Factory::getContainer()->get(DatabaseInterface::class);
	$now   = Factory::getDate()->toSql();
	$query = $db->getQuery(true);

	$query->select($db->quoteName(['a.id', 'a.title', 'a.alias', 'a.introtext', 'a.images', 'a.catid', 'a.language', 'a.publish_up', 'a.featured']))
		->select($db->quoteName('fv.value', 'event_date'))
		->from($db->quoteName('#__content', 'a'))
		->join('INNER', $db->quoteName('#__categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('a.catid'))
		->join(
			'LEFT',
			$db->quoteName('#__fields', 'f'),
			$db->quoteName('f.name') . ' = ' . $db->quote('data-eveniment')
			. ' AND ' . $db->quoteName('f.context') . ' = ' . $db->quote('com_content.article')
			. ' AND ' . $db->quoteName('f.state') . ' = 1'
		)
		->join(
			'LEFT',
			$db->quoteName('#__fields_values', 'fv'),
			$db->quoteName('fv.field_id') . ' = ' . $db->quoteName('f.id')
			. ' AND ' . $db->quoteName('fv.item_id') . ' = ' . $query->castAs('CHAR', $db->quoteName('a.id'))
		)
		->where($db->quoteName('c.alias') . ' = :alias')
		->where($db->quoteName('c.published') . ' = 1')
		->where($db->quoteName('a.state') . ' = 1')
		->where('(' . $db->quoteName('a.publish_up') . ' IS NULL OR ' . $db->quoteName('a.publish_up') . ' <= :now1)')
		->where('(' . $db->quoteName('a.publish_down') . ' IS NULL OR ' . $db->quoteName('a.publish_down') . ' > :now2)')
		->whereIn($db->quoteName('a.access'), $app->getIdentity()->getAuthorisedViewLevels())
		->bind(':alias', $alias)
		->bind(':now1', $now)
		->bind(':now2', $now)
		->order($db->quoteName('a.publish_up') . ' DESC')
		->setLimit($limit);

	if ($app->getLanguageFilter()) {
		$query->whereIn($db->quoteName('a.language'), [$app->getLanguage()->getTag(), '*'], ParameterType::STRING);
	}

	try {
		return $db->setQuery($query)->loadObjectList();
	} catch (\RuntimeException $ex) {
		return [];
	}
};

// evenimentele viitoare, in desfasurare si realizate (vezi partials/events-data.php)
$loadEvents = require __DIR__ . '/events-data.php';
$evData    = $loadEvents((string) $params->get('evenimenteCategorie', 'evenimente'));
$upcoming  = array_slice(array_merge($evData['acum'], $evData['viitor']), 0, 4);
$past      = array_slice($evData['trecut'], 0, 6);

$anunturi = $loadArticles((string) $params->get('anunturiCategorie', 'anunturi'), 6);
$anunturi = array_map(static function ($row) {
	$row->title = mi_tr('articol', (int) $row->id, 'title', $row->title);
	$row->link = Route::_(RouteHelper::getArticleRoute($row->id . ':' . $row->alias, $row->catid, $row->language));

	return $row;
}, $anunturi);

// linkuri spre pagini din meniu dupa alias, goale daca pagina nu exista
$menuLink = static function (string $alias) use ($app) {
	$item = $app->getMenu()->getItems('alias', $alias, true);

	return $item ? Route::_('index.php?Itemid=' . $item->id) : '';
};
$evenimenteUrl = $params->get('evenimenteUrl', '') ?: $menuLink('evenimente');
$istoricUrl    = $menuLink('istoric');
// Despre muzeu duce la pagina asociatiei (scurtul istoric duce la Istoric muzeu)
$asociatieUrl  = $menuLink('asociatia');


$renderEvent = static function ($ev, bool $featured, int $delay) use ($e, $size, $mic) {
	$zi   = $ev->badgeTop;
	$luna = $ev->monthOnly ? $ev->badgeBottom : explode(' ', $ev->badgeBottom)[0];
	$lung = $ev->dateLong;
	ob_start(); ?>
	<article class="event<?php echo $featured ? ' event--featured' : ''; ?><?php echo $ev->image ? '' : ' event--noimg'; ?> reveal" style="--d:<?php echo $delay; ?>">
		<div class="event__media">
			<?php if ($ev->image) : ?><img src="<?php echo $e($mic($ev->image)); ?>"<?php echo $size($mic($ev->image)); ?> alt="" loading="lazy"><?php endif; ?>
			<div class="event__date"><strong><?php echo $zi; ?></strong><span><?php echo $e($luna); ?></span></div>
		</div>
		<div class="event__body">
			<div class="event__meta">
				<span><svg><use href="#i-cal"/></svg><?php echo $e($lung); ?></span>
				<?php if ($ev->hasTime) : ?><span><svg><use href="#i-clock"/></svg><?php echo $ev->date->format('H:i'); ?></span><?php endif; ?>
			</div>
			<h3><a href="<?php echo $e($ev->link); ?>"><?php echo $e($ev->title); ?></a></h3>
			<?php if ($ev->teaser) : ?><p><?php echo $e($ev->teaser); ?></p><?php endif; ?>
			<?php if ($featured) : ?>
				<div class="countdown" data-countdown="<?php echo $ev->date->format(DATE_ATOM); ?>" aria-label="<?php echo mi_t('Timp rămas până la eveniment'); ?>">
					<div><strong data-d>0</strong><span>zile</span></div>
					<div><strong data-h>00</strong><span>ore</span></div>
					<div><strong data-m>00</strong><span>min</span></div>
					<div><strong data-s>00</strong><span>sec</span></div>
				</div>
			<?php endif; ?>
			<a class="link-arrow" href="<?php echo $e($ev->link); ?>"><?php echo mi_t('Detalii'); ?> <svg width="16" height="16"><use href="#i-arrow"/></svg></a>
		</div>
	</article>
	<?php return ob_get_clean();
};

?>

<!-- bannerul cu fotografia si felinarul -->
<?php $hero = $img($params->get('heroImage', 'images/muzeu/hero-muzeu.jpg')); ?>
<section class="hero" aria-label="<?php echo mi_t('Bun venit'); ?>">
	<div class="hero__media" aria-hidden="true">
		<?php // poza din banner e prima care se vede: pe telefon varianta WebP de 640 px, pe calculator cea de 1600 px ?>
		<img class="hero__img hero__img--bw" src="<?php echo $e($mic($hero, 1600)); ?>" srcset="<?php echo $e($mic($hero, 640)); ?> 640w, <?php echo $e($mic($hero, 1080)); ?> 1080w, <?php echo $e($mic($hero, 1600)); ?> 1600w" sizes="100vw"<?php echo $size($hero); ?> alt="" fetchpriority="high">
		<!-- lumina: aceeasi fotografie, color, vazuta printr-un cerc cu margine moale -->
		<div class="hero__spot"><img src="<?php echo $e($mic($hero, 1600)); ?>" srcset="<?php echo $e($mic($hero, 640)); ?> 640w, <?php echo $e($mic($hero, 1080)); ?> 1080w, <?php echo $e($mic($hero, 1600)); ?> 1600w" sizes="100vw"<?php echo $size($mic($hero, 1600)); ?> alt=""></div>
		<div class="hero__glow"></div>
	</div>
	<div class="hero__lantern" aria-hidden="true">
		<svg viewBox="0 0 34 58">
			<circle cx="17" cy="4" r="3" fill="none" stroke="#e3d5bc" stroke-width="1.4"/>
			<path d="M11 12h12l-3-5h-6z" fill="#3a2a22" stroke="#e3d5bc" stroke-width="1.2" stroke-linejoin="round"/>
			<rect x="8.5" y="12" width="17" height="30" rx="2" fill="rgba(255,196,110,.22)" stroke="#e3d5bc" stroke-width="1.3"/>
			<path d="M12.5 12v30M21.5 12v30" stroke="#e3d5bc" stroke-width=".9" opacity=".7"/>
			<g class="flame">
				<path d="M17 27c3 3.6 4.2 6.6 0 12-4.2-5.4-3-8.4 0-12z" fill="#ffb347"/>
				<path d="M17 31c1.5 2 2 3.6 0 6.4-2-2.8-1.5-4.4 0-6.4z" fill="#fff1c1"/>
			</g>
			<rect x="7" y="42" width="20" height="4" rx="1" fill="#3a2a22" stroke="#e3d5bc" stroke-width="1.2"/>
			<rect x="10" y="46" width="14" height="3" rx="1" fill="#3a2a22" stroke="#e3d5bc" stroke-width="1"/>
		</svg>
	</div>
	<div class="hero__content wrap">
		<h1 class="hero__title"><span class="hero__line"><?php echo $e(trim((string) $params->get('heroName', 'Muzeul Ianca'))); ?></span></h1>
		<p class="hero__sub"><?php echo $e(mi_param($params, 'heroSub', 'Câmpia Brăilei · din 1999')); ?></p>
		<?php // de ce merita drumul pana la Ianca, intr-o propozitie (se schimba din setarile temei, campul "De ce merită drumul") ?>
		<?php if ($why = trim((string) mi_tr('param', 0, 'heroWhy', (string) $params->get('heroWhy', mi_t('Aviație, școala de altădată, o casă țărănească strămutată și căruțe pictate: povestea Câmpiei Brăilei, adunată de oamenii locului într-o singură curte.'))))) : ?>
			<p class="hero__why"><?php echo $e($why); ?></p>
		<?php endif; ?>
		<?php
		// linkurile interne (index.php?...) trec prin router; al doilea buton duce implicit la pagina Tur virtual
		$ctaUrl = static fn ($url) => str_starts_with((string) $url, 'index.php') ? Route::_($url) : (string) $url;
		$cta1   = $ctaUrl($params->get('heroCta1Url', '#vizita'));
		$cta2   = $ctaUrl($params->get('heroCta2Url', '')) ?: $menuLink('tur-virtual');
		?>
		<div class="hero__ctas">
			<?php if ($params->get('heroCta1Text')) : ?>
				<a class="btn" href="<?php echo $e($cta1); ?>"><?php echo $e(mi_param($params, 'heroCta1Text')); ?> <svg><use href="#i-arrow"/></svg></a>
			<?php endif; ?>
			<?php if ($params->get('heroCta2Text') && $cta2) : ?>
				<a class="link-arrow" href="<?php echo $e($cta2); ?>"><?php echo $e(mi_param($params, 'heroCta2Text')); ?> <svg width="16" height="16"><use href="#i-arrow"/></svg></a>
			<?php endif; ?>
		</div>
	</div>
	<div class="hero__scroll" aria-hidden="true">
		<span><?php echo mi_t('Descoperă'); ?></span>
		<svg class="hero__scroll-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v15M6 13l6 6 6-6"/></svg>
	</div>
</section>

<!-- anunturi -->
<?php if ($this->countModules('home-anunturi')) : ?>
	<jdoc:include type="modules" name="home-anunturi" style="none" />
<?php elseif ($anunturi) : ?>
	<section class="notice" aria-label="<?php echo mi_t('Anunțuri'); ?>">
		<div class="wrap">
			<span class="notice__label"><?php echo mi_t('Anunțuri'); ?></span>
			<div class="notice__track">
				<div class="notice__rail">
					<?php foreach ($anunturi as $a) : ?><a href="<?php echo $e($a->link); ?>"><?php echo $e($a->title); ?></a><?php endforeach; ?>
					<span aria-hidden="true" style="display:contents">
						<?php foreach ($anunturi as $a) : ?><a href="<?php echo $e($a->link); ?>" tabindex="-1"><?php echo $e($a->title); ?></a><?php endforeach; ?>
					</span>
				</div>
			</div>
		</div>
	</section>
<?php endif; ?>

<!-- evenimente, primele pe pagina -->
<?php if ($this->countModules('home-evenimente')) : ?>
	<jdoc:include type="modules" name="home-evenimente" style="none" />
<?php else : ?>
	<section class="section events-section" id="evenimente">
		<div class="wrap">
			<div class="section__head">
				<h2 class="reveal"><?php echo mi_t('Evenimente'); ?></h2>
				<?php if ($evenimenteUrl) : ?><a class="link-arrow reveal" style="--d:1" href="<?php echo $e($evenimenteUrl); ?>"><?php echo mi_t('Toate evenimentele'); ?> <svg width="16" height="16"><use href="#i-arrow"/></svg></a><?php endif; ?>
			</div>

			<?php if ($upcoming) : ?>
				<h3 class="ev-label reveal"><?php echo mi_t('Urmează'); ?></h3>
				<div class="events events--upcoming">
					<?php foreach ($upcoming as $i => $ev) { echo $renderEvent($ev, $i === 0, $i); } ?>
				</div>
			<?php endif; ?>

			<?php if ($past) : ?>
				<?php $lead = $past[0]; $side = array_slice($past, 1, 3); ?>
				<?php if ($upcoming) : ?><h3 class="ev-label reveal"><?php echo mi_t('Au avut loc'); ?></h3><?php endif; ?>
				<div class="ev-mag">
					<a class="ev-lead reveal" href="<?php echo $e($lead->link); ?>">
						<span class="ev-lead__img<?php echo $lead->image ? '' : ' ev-noimg'; ?>"><?php if ($lead->image) : ?><img src="<?php echo $e($mic($lead->image)); ?>"<?php echo $size($mic($lead->image)); ?> alt="" loading="lazy"><?php endif; ?></span>
						<span class="ev-date"><strong><?php echo $e($lead->badgeTop); ?></strong><span><?php echo $e($lead->badgeBottom); ?></span></span>
						<span class="ev-lead__body">
							<span class="ev-lead__title"><?php echo $e($lead->title); ?></span>
							<?php if ($lead->teaser) : ?><span class="ev-lead__teaser"><?php echo $e($lead->teaser); ?></span><?php endif; ?>
							<span class="ev-more"><?php echo mi_t('Citește'); ?> <svg><use href="#i-arrow"/></svg></span>
						</span>
					</a>
					<?php if ($side) : ?>
						<ul class="ev-side">
							<?php foreach ($side as $i => $ev) : ?>
								<li class="reveal" style="--d:<?php echo $i + 1; ?>">
									<a class="ev-card" href="<?php echo $e($ev->link); ?>">
										<span class="ev-card__img<?php echo $ev->image ? '' : ' ev-noimg'; ?>"><?php if ($ev->image) : ?><img src="<?php echo $e($mic($ev->image)); ?>"<?php echo $size($mic($ev->image)); ?> alt="" loading="lazy"><?php endif; ?></span>
										<span class="ev-card__body">
											<time class="ev-card__date" datetime="<?php echo $ev->date->format($ev->monthOnly ? 'Y-m' : 'Y-m-d'); ?>"><?php echo $e($ev->dateLong); ?></time>
											<span class="ev-card__title"><?php echo $e($ev->title); ?></span>
										</span>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if (!$upcoming && !$past) : ?>
				<p class="ev-empty"><?php echo mi_t('Momentan nu sunt evenimente publicate.'); ?></p>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<div class="stitch" aria-hidden="true"></div>

<?php
/*
  Colectiile: catalogul si albumele foto, cu numarul de obiecte sau poze si
  prima poza din fiecare folder ca imagine a cardului
*/
$folderPoze = static function (string $f): array {
	$l = glob(JPATH_ROOT . '/images/muzeu/' . $f . '/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [];
	natcasesort($l);

	return array_values($l);
};
$randuri    = static fn (string $f) => is_file(JPATH_ROOT . '/images/muzeu/' . $f) ? count(file(JPATH_ROOT . '/images/muzeu/' . $f, FILE_SKIP_EMPTY_LINES)) : 0;
$albumePoze = array_merge(...array_map($folderPoze, array_map(static fn ($d) => 'albume/' . basename($d), glob(JPATH_ROOT . '/images/muzeu/albume/*', GLOB_ONLYDIR) ?: [])) ?: [[]]);
$colectii   = array_values(array_filter([
	['titlu' => mi_t('Etnografie'), 'nota' => mi_t('ștergare, scoarțe, unelte'), 'nr' => $randuri('galerii/etnografie/inventar.txt'), 'ce' => mi_t('obiecte'), 'poze' => $folderPoze('galerii/etnografie'), 'link' => $menuLink('etnografie')],
	['titlu' => mi_t('Artă'), 'nota' => mi_t('tablourile Georgetei Crainic'), 'nr' => $randuri('galerii/arta/inventar.txt'), 'ce' => mi_t('obiecte'), 'poze' => $folderPoze('galerii/arta'), 'link' => $menuLink('arta')],
	['titlu' => mi_t('Albumele foto'), 'nota' => mi_t('sală cu sală, pe corpuri'), 'nr' => count($albumePoze), 'ce' => mi_t('fotografii'), 'poze' => $albumePoze, 'link' => $menuLink('galerii-foto')],
	['titlu' => mi_t('Scanări 3D'), 'nota' => mi_t('obiecte de întors pe toate părțile'), 'nr' => count($folderPoze('scanari-3d')), 'ce' => mi_t('obiecte'), 'poze' => $folderPoze('scanari-3d'), 'link' => $menuLink('galerii-foto')],
], static fn ($c) => $c['nr'] > 0 && $c['link']));
$fisierUrl = static fn (string $f) => Uri::root(true) . '/' . str_replace('%2F', '/', rawurlencode(ltrim(str_replace([JPATH_ROOT, '\\'], ['', '/'], $f), '/')));
?>
<?php if ($colectii) : ?>
	<!-- colectiile muzeului: carduri care se inclina usor dupa mouse -->
	<section class="section collections" aria-labelledby="colectii-titlu">
		<div class="wrap">
			<div class="section__head">
				<div>
					<p class="eyebrow"><?php echo mi_t('Colecțiile'); ?></p>
					<h2 id="colectii-titlu" class="split"><?php echo mi_t('Ce păstrează muzeul'); ?></h2>
				</div>
				<p class="hand-note reveal" style="--d:2"><?php echo mi_t('obiecte strânse din casă în casă'); ?></p>
			</div>
			<div class="coll-grid">
				<?php foreach ($colectii as $k => $c) : ?>
					<?php $coperta = $c['poze'][(int) floor(count($c['poze']) / 3)] ?? ($c['poze'][0] ?? ''); ?>
					<a class="coll reveal" style="--d:<?php echo $k; ?>" href="<?php echo $e($c['link']); ?>" data-tilt>
						<span class="coll__img develop"><?php if ($coperta) : ?><img src="<?php echo $e($mic($fisierUrl($coperta))); ?>"<?php echo $size($mic($fisierUrl($coperta))); ?> alt="" loading="lazy"><?php endif; ?></span>
						<span class="coll__body">
							<span class="coll__nr"><span data-count="<?php echo $c['nr']; ?>"><?php echo $c['nr']; ?></span> <?php echo $e($c['ce']); ?></span>
							<span class="coll__title"><?php echo $e($c['titlu']); ?></span>
							<span class="coll__note"><?php echo $e($c['nota']); ?></span>
							<span class="coll__more"><?php echo mi_t('Vedeți colecția'); ?> <svg><use href="#i-arrow"/></svg></span>
						</span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
/*
  Obiectul lunii: cel mai nou articol din categoria "Obiectul lunii".
  Muzeul adauga unul pe luna (o poza buna si un text scurt), iar aici apare singur.
  Nu are pagina lui: daca obiectul are scanare 3D (campul "Scanarea 3D" din
  formular), poza si butonul deschid direct obiectul in 3D, pe tot ecranul.
  Fara scanare, ramane doar poza cu textul. Fara articole, sectiunea nu apare.
*/
$obiect = $loadArticles('obiectul-lunii', 1)[0] ?? null;
if ($obiect) {
	// titlul si textul obiectului in limba paginii (traduse automat, partials/limba.php)
	$obiect->title     = mi_tr('articol', (int) $obiect->id, 'title', $obiect->title);
	$obiect->introtext = mi_tr('articol', (int) $obiect->id, 'introtext', (string) $obiect->introtext);
}
if ($obiect) :
	$oImg   = json_decode((string) $obiect->images);
	$oImg   = $img(($oImg->image_intro ?? '') ?: ($oImg->image_fulltext ?? ''));
	$oText  = trim(preg_replace('/\s+/', ' ', strip_tags((string) $obiect->introtext)));
	$luni   = ['ianuarie', 'februarie', 'martie', 'aprilie', 'mai', 'iunie', 'iulie', 'august', 'septembrie', 'octombrie', 'noiembrie', 'decembrie'];
	$oLuna  = Factory::getDate($obiect->publish_up ?: 'now');
	// scanarea 3D aleasa in formular (id-ul modelului Sketchfab)
	$dbo    = Factory::getContainer()->get(DatabaseInterface::class);
	$model  = (string) $dbo->setQuery("SELECT v.value FROM #__fields_values v JOIN #__fields f ON f.id = v.field_id WHERE f.name = 'model-3d' AND f.state = 1 AND v.item_id = " . $dbo->quote((string) $obiect->id))->loadResult();
	$model  = preg_match('/^[0-9a-f]{32}$/', $model) ? $model : '';
	// cine a facut scanarea (licenta CC BY cere autorul), vezi partials/credit-3d.php
	$cr     = $model ? (require __DIR__ . '/credit-3d.php')($model) : null;
	$crAttr = $cr ? ' data-credit="' . $e($cr['autor']) . '" data-credit-url="' . $e($cr['url']) . '" data-credit-lic="' . $e($cr['licenta']) . '"' : '';
	?>
	<section class="section obj-month" aria-labelledby="obiect-titlu">
		<div class="wrap obj-month__grid">
			<?php if ($oImg && $model) : ?>
				<button type="button" class="obj-month__img obj-month__img--3d reveal" data-model="<?php echo $e($model); ?>" data-model-title="<?php echo $e($obiect->title); ?>"<?php echo $crAttr; ?> aria-label="<?php echo mi_t('Rotește în 3D'); ?>: <?php echo $e($obiect->title); ?>">
					<span class="gal-3d__img"><img src="<?php echo $e($mic($oImg)); ?>"<?php echo $size($mic($oImg)); ?> alt="" loading="lazy"><span class="gal-3d__copy" aria-hidden="true"><?php echo mi_t('Scanare 3D'); ?>: <?php echo $e($cr['scurt']); ?></span></span>
					<span class="obj-month__badge" aria-hidden="true"><svg><use href="#i-360"/></svg>3D</span>
				</button>
			<?php elseif ($oImg) : ?>
				<span class="obj-month__img reveal"><img src="<?php echo $e($mic($oImg)); ?>"<?php echo $size($mic($oImg)); ?> alt="<?php echo $e($obiect->title); ?>" loading="lazy"></span>
			<?php endif; ?>
			<div class="obj-month__body">
				<p class="eyebrow"><?php echo mi_t('Obiectul lunii ·'); ?> <?php echo $e($luni[(int) $oLuna->format('n') - 1] . ' ' . $oLuna->format('Y')); ?></p>
				<h2 id="obiect-titlu" class="split"><?php echo $e($obiect->title); ?></h2>
				<p class="hand-note"><?php echo mi_t('un obiect, o poveste, în fiecare lună'); ?></p>
				<div class="obj-month__text reveal" style="--d:1"><?php echo nl2br($e($oText)); ?></div>
				<?php if ($model) : ?>
					<p class="obj-month__links reveal" style="--d:2">
						<button type="button" class="btn" data-model="<?php echo $e($model); ?>" data-model-title="<?php echo $e($obiect->title); ?>"<?php echo $crAttr; ?>><svg aria-hidden="true"><use href="#i-360"/></svg> <?php echo mi_t('Rotește obiectul în 3D'); ?></button>
					</p>
				<?php endif; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<!--
  despre muzeu, impreuna cu cifrele muzeului: poza se dezvaluie de sus in jos,
  sigiliul "din 1999" se roteste incet, titlul urca pe cuvinte, nota de mana se
  scrie, broderia se coase, iar cifrele cresc cand apar pe ecran
-->
<?php if ($this->countModules('home-prezentare')) : ?>
	<jdoc:include type="modules" name="home-prezentare" style="none" />
<?php else : ?>
	<section class="section about-section" id="despre">
		<div class="wrap">
			<div class="intro">
				<div class="intro__media reveal">
					<figure class="reveal-img"><img src="<?php echo $e($mic($img('images/muzeu/prezentare.jpg'))); ?>"<?php echo $size($mic($img('images/muzeu/prezentare.jpg'))); ?> alt="<?php echo mi_t('Instrumente muzicale vechi și costum popular în secția de etnografie'); ?>" loading="lazy"></figure>
					<svg class="intro__seal" viewBox="0 0 120 120" aria-hidden="true">
						<defs><path id="seal-path" d="M60 60m-46 0a46 46 0 1 1 92 0a46 46 0 1 1-92 0"/></defs>
						<circle cx="60" cy="60" r="58" />
						<text><textPath href="#seal-path">Muzeul Ianca · deschis în 1999 · Câmpia Brăilei ·</textPath></text>
						<text class="intro__seal-year" x="60" y="68" text-anchor="middle">1999</text>
					</svg>
				</div>
				<div class="intro__text">
					<p class="eyebrow"><?php echo mi_t('Muzeul în cifre'); ?></p>
					<h2 class="split"><?php echo mi_t('Despre muzeu'); ?></h2>
					<p class="hand-note"><?php echo mi_t('adunat cu răbdare, casă cu casă'); ?></p>
					<div class="stitch-sm" aria-hidden="true"></div>
					<p class="lead reveal" style="--d:1"><?php echo mi_t('Deschis la 1 decembrie 1999 de prof. Ion M. Bărbuceanu, muzeul păstrează obiecte de uz casnic, unelte, costume populare, documente de istorie locală și o colecție de istoria aviației.'); ?></p>
					<?php
					/*
					  Locul pentru „Fondul Bărbuceanu” (DECIZII-FABLE, punctul 8): ascuns pana il
					  completeaza muzeul. Nu apare nimic cat timp campul temei „Fondul Bărbuceanu”
					  (Pagina de acasă) e gol sau mai contine „[DE COMPLETAT”. Textul propus, de
					  completat de director:
					    La temelia muzeului stă [denumirea exactă a fondului], [ce cuprinde, în
					    câteva cuvinte], adunat de prof. Ion M. Bărbuceanu.
					  Intrebarile pentru director: FINAL/continut/stiri/INTREBARI-DIRECTOR.md.
					*/
					$fond = trim(mi_param($params, 'fondBarbuceanu'));
					if ($fond !== '' && !str_contains($fond, '[DE COMPLETAT')) : ?>
						<p class="reveal" style="--d:1"><?php echo $e($fond); ?></p>
					<?php endif; ?>
					<dl class="about-figs">
						<div class="figure reveal" style="--d:2"><dt><?php echo mi_t('ani de activitate'); ?></dt><dd data-count="<?php echo $aniActivitate; ?>"><?php echo $aniActivitate; ?></dd></div>
						<div class="figure reveal" style="--d:3"><dt><?php echo mi_t('corpuri de clădire'); ?></dt><dd data-count="4">4</dd></div>
						<?php
						// exponatele din catalogul selectiv: cate un rand in fiecare inventar.txt (Etnografie, Artă, Științe)
						$exponate = 0;
						foreach (glob(JPATH_ROOT . '/images/muzeu/galerii/*/inventar.txt') ?: [] as $inv) {
							$exponate += count(array_filter(file($inv, FILE_IGNORE_NEW_LINES), static fn ($r) => trim($r) !== ''));
						}
						?>
						<div class="figure reveal" style="--d:4"><dt><?php echo mi_t('exponate în catalog'); ?></dt><dd data-count="<?php echo $exponate; ?>"><?php echo $exponate; ?></dd></div>
						<div class="figure reveal" style="--d:5"><dt><?php echo mi_t('evenimente în arhivă'); ?></dt><dd data-count="<?php echo count($evData['all']); ?>"><?php echo count($evData['all']); ?></dd></div>
					</dl>
					<?php if ($asociatieUrl) : ?><a class="link-arrow reveal" style="--d:6" href="<?php echo $e($asociatieUrl); ?>"><?php echo mi_t('Asociația „Muzeul” Ianca'); ?> <svg width="16" height="16"><use href="#i-arrow"/></svg></a><?php endif; ?>
				</div>
			</div>
		</div>
	</section>
<?php endif; ?>

<!-- scurt istoric, pe fundal burgundy, imediat dupa despre muzeu -->
<?php if ($this->countModules('home-istoric')) : ?>
	<jdoc:include type="modules" name="home-istoric" style="none" />
<?php else : ?>
	<section class="section section--dark history-section" id="istoric">
		<div class="wrap">
			<div class="section__head">
				<h2 class="reveal"><?php echo mi_t('Scurt istoric'); ?></h2>
				<?php if ($istoricUrl) : ?><a class="link-arrow reveal" style="--d:1" href="<?php echo $e($istoricUrl); ?>"><?php echo mi_t('Toată cronologia'); ?> <svg width="16" height="16"><use href="#i-arrow"/></svg></a><?php endif; ?>
			</div>
			<div class="timeline">
				<div class="timeline__line" aria-hidden="true"><span></span></div>
				<ol class="timeline__list">
					<?php foreach ($repere as $r) : ?>
						<li class="tl<?php echo $r['titlu'] === '' ? ' tl--now' : ''; ?>">
							<span class="tl__year"><?php echo $e($r['an']); ?></span>
							<?php if ($r['titlu'] !== '') : ?><h3><?php echo $e($r['titlu']); ?></h3><?php endif; ?>
							<?php if ($r['text'] !== '') : ?><p><?php echo $e($r['text']); ?></p><?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
		</div>
	</section>
<?php endif; ?>

<div class="stitch" aria-hidden="true"></div>

<!-- corpurile muzeului, panouri care se deschid la hover -->
<?php if ($this->countModules('home-sectiuni')) : ?>
	<jdoc:include type="modules" name="home-sectiuni" style="none" />
<?php else : ?>
	<section class="section halls-section" id="sectiuni">
		<div class="wrap">
			<div class="section__head">
				<h2 class="reveal"><?php echo mi_t('Secțiunile muzeului'); ?></h2>
			</div>
			<div class="halls reveal" style="--d:1">
				<?php foreach ($sectiuni as $i => $s) : ?>
					<a class="hall" href="<?php echo $e($s['link']); ?>">
						<span class="hall__img"><img src="<?php echo $e($mic($img($s['img']))); ?>"<?php echo $size($mic($img($s['img']))); ?> alt="" loading="lazy"></span>
						<span class="hall__body">
							<span class="hall__title"><?php echo $e($s['titlu']); ?></span>
							<span class="hall__text"><?php echo $e($s['text']); ?></span>
							<span class="hall__more"><?php echo mi_t('Descoperă'); ?> <svg><use href="#i-arrow"/></svg></span>
						</span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ($turUrl = $menuLink('tur-virtual')) : ?>
	<!-- banda turului virtual: cele patru corpuri, ca niste usi care se deschid la hover -->
	<section class="tour-band" aria-labelledby="tur-titlu">
		<div class="wrap tour-band__grid">
			<div class="tour-band__text">
				<p class="eyebrow"><?php echo mi_t('Tur virtual 360°'); ?></p>
				<h2 id="tur-titlu" class="split"><?php echo mi_t('Intrați în muzeu de oriunde'); ?></h2>
				<p class="hand-note"><?php echo mi_t('patru corpuri, patru plimbări'); ?></p>
				<a class="btn btn--ghost" href="<?php echo $e($turUrl); ?>"><?php echo mi_t('Pornește turul'); ?> <svg><use href="#i-arrow"/></svg></a>
			</div>
			<ul class="tour-band__doors">
				<?php foreach ($sectiuni as $i => $s) : ?>
					<li class="door reveal" style="--d:<?php echo $i; ?>">
						<a href="<?php echo $e($turUrl); ?>#tour-<?php echo $i; ?>-acasa">
							<span class="door__img"><img src="<?php echo $e($mic($img($s['img']))); ?>"<?php echo $size($mic($img($s['img']))); ?> alt="" loading="lazy"></span>
							<span class="door__leaf" aria-hidden="true"></span>
							<span class="door__letter"><small><?php echo mi_t('Corpul'); ?></small><?php echo $e($s['corp']); ?></span>
							<span class="door__name"><?php echo $e($s['titlu']); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
<?php endif; ?>

<!-- vizita si contact -->
<?php if ($this->countModules('home-vizita')) : ?>
	<jdoc:include type="modules" name="home-vizita" style="none" />
<?php else : ?>
	<section class="section" id="vizita">
		<div class="wrap visit">
			<div class="visit__card reveal">
				<h2><?php echo mi_t('Vizitează muzeul'); ?></h2>
				<?php $orarJs = array_map(static fn ($z) => ['zi' => $z['nume'], 'de' => $z['deschis'], 'la' => $z['inchis']], (require __DIR__ . '/orar.php')($params)); ?>
				<p class="vz-status vz-status--small" data-status data-orar="<?php echo $e(json_encode($orarJs, JSON_UNESCAPED_UNICODE)); ?>"><span class="vz-status__dot" aria-hidden="true"></span><span data-status-text><?php echo $e(mi_param($params, 'program')); ?></span></p>
				<div class="visit__rows">
					<div class="visit__row"><svg><use href="#i-clock"/></svg><div><strong><?php echo mi_t('Program'); ?></strong><?php echo $e(mi_param($params, 'program')); ?></div></div>
					<div class="visit__row"><svg><use href="#i-pin"/></svg><div><strong><?php echo mi_t('Adresă'); ?></strong><?php echo $e(mi_param($params, 'adresa')); ?></div></div>
					<div class="visit__row"><svg><use href="#i-phone"/></svg><div><strong><?php echo mi_t('Telefon'); ?></strong><a href="<?php echo $e($telLink); ?>"><?php echo $e($telefon); ?></a></div></div>
				</div>
				<?php if ($bilete) : ?><a class="btn" href="<?php echo $e($bilete); ?>" target="_blank" rel="noopener"><?php echo mi_t('Cumpără bilete'); ?> <svg><use href="#i-arrow"/></svg></a><?php endif; ?>
			</div>
			<?php require __DIR__ . '/harta.php'; ?>
		</div>
	</section>
<?php endif; ?>
