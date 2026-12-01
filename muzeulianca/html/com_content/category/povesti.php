<?php
/*
  Pagina Povești ale locului (aspect separat al categoriei)

  Articolele fara video sunt scrisori si amintiri: apar sus, ca o foaie de hartie,
  cu inceputul textului si semnatura. Cele cu video (un link cu clasa video-link
  in text) sunt interviuri si filme: apar ca poze polaroid, iar la clic pe poza
  videoclipul porneste intr-o fereastra peste pagina. Videoclipurile se incarca
  doar atunci, nu odata cu pagina. Fiecare poveste are si pagina ei.
*/

defined('_JEXEC') or die;

require_once JPATH_THEMES . '/muzeulianca/partials/limba.php';

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Database\DatabaseInterface;

/** @var \Joomla\Component\Content\Site\View\Category\HtmlView $this */

$app = Factory::getApplication();
$app->set('muzeulianca.ownHead', true);

$e    = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$size = require dirname(__DIR__, 3) . '/partials/img-size.php';
// varianta mica WebP a pozelor, pentru grile (vezi partials/mici.php)
$mic  = require dirname(__DIR__, 3) . '/partials/mici.php';
$db   = Factory::getContainer()->get(DatabaseInterface::class);

$active = $app->getMenu()->getActive();
$title  = mi_titlu($active && $active->title ? $active->title : $this->category->title);
// titlul din bara browserului l-a pus Joomla in romana
if (mi_limba() !== 'ro') {
	$this->document->setTitle($title . ' - ' . Factory::getApplication()->get('sitename'));
}

if (!trim((string) $this->category->metadesc)) {
	$this->document->setDescription(mi_t('Povești ale locului: amintiri, scrisori și interviuri cu oamenii care au făcut Muzeul Ianca.'));
}

// povestile publicate din categorie, in ordinea datei (cea mai noua prima)
$now   = Factory::getDate()->toSql();
$query = $db->getQuery(true)
	->select($db->quoteName(['id', 'title', 'alias', 'introtext', 'fulltext', 'images', 'catid', 'language']))
	->from($db->quoteName('#__content'))
	->where('catid = ' . (int) $this->category->id)
	->where('state = 1')
	->where('(publish_up IS NULL OR publish_up <= ' . $db->quote($now) . ')')
	->where('(publish_down IS NULL OR publish_down > ' . $db->quote($now) . ')')
	->whereIn('access', $app->getIdentity()->getAuthorisedViewLevels())
	->order('publish_up DESC');
try {
	$rows = $db->setQuery($query)->loadObjectList();
} catch (\RuntimeException $ex) {
	$rows = [];
}

$scrisori = [];
$video    = [];
foreach ($rows as $r) {
	mi_rand($r); // in limba paginii, daca e tradus
	$html   = $r->introtext . ' ' . $r->fulltext;
	$images = json_decode((string) $r->images);
	$img    = ($images->image_intro ?? '') ?: ($images->image_fulltext ?? '');
	$img    = $img ? HTMLHelper::_('cleanImageURL', $img)->url : '';
	$film   = preg_match('#<a[^>]+class="[^"]*video-link[^"]*"[^>]*href="([^"]+)"|<a[^>]+href="([^"]+)"[^>]*class="[^"]*video-link#i', $html, $m) ? ($m[1] ?: $m[2]) : '';
	// textul fara linkul catre video si fara citat, doar prezentarea
	$lead = trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('#<blockquote.*?</blockquote>|<p class="video-poveste">.*?</p>#s', '', $html))));
	$p    = (object) [
		'title' => $r->title,
		'link'  => Route::_(RouteHelper::getArticleRoute($r->id . ':' . $r->alias, $r->catid, $r->language)),
		'img'   => $img ? (preg_match('#^(https?:)?//#', $img) ? $img : Uri::root(true) . '/' . ltrim($img, '/')) : '',
		'lead'  => $lead,
		'film'  => html_entity_decode($film),
		// durata videoclipului, pusa in link de unelte/site-vechi/povesti.php (data-durata="4:16")
		'durata' => preg_match('#data-durata="(\d+:\d\d)"#', $html, $dm) ? $dm[1] : '',
		// subtitrarile in romana (fisier text static), daca exista: images/subtitrari/<alias>.ro.vtt
		'vtt'    => is_file(JPATH_ROOT . '/images/subtitrari/' . $r->alias . '.ro.vtt')
			? Uri::root(true) . '/images/subtitrari/' . $r->alias . '.ro.vtt?' . filemtime(JPATH_ROOT . '/images/subtitrari/' . $r->alias . '.ro.vtt') : '',
	];
	if ($film) {
		$video[] = $p;
		continue;
	}
	// la scrisori: primele randuri din citat si semnatura (ultimul rand din citat)
	preg_match_all('#<p>(.*?)</p>#s', preg_match('#<blockquote>(.*?)</blockquote>#s', $html, $q) ? $q[1] : $html, $par);
	$par        = array_map(static fn ($t) => trim(strip_tags($t)), $par[1]);
	$p->semnat  = count($par) > 1 && preg_match('/\d{4}$/', end($par)) ? array_pop($par) : '';
	$p->randuri = array_values(array_filter($par, static fn ($t) => $t !== ''));
	$scrisori[] = $p;
}
?>
<div class="pv">
	<header class="evp-head">
		<div class="wrap">
			<p class="eyebrow"><?php echo mi_t('Amintiri și mărturii'); ?></p>
			<h1 class="evp-head__title<?php echo mb_strlen($title) > 14 ? ' evp-head__title--long' : ''; ?>"><span><?php echo $e($title); ?></span></h1>
			<p class="hand-note" aria-hidden="true"><?php echo mi_t('oamenii locului își spun povestea'); ?></p>
			<div class="evp-head__meta">
				<?php if (trim(strip_tags((string) $this->category->description)) !== '') : ?>
					<div class="evp-head__lead"><?php echo $this->category->description; ?></div>
				<?php else : ?>
					<p class="evp-head__lead"><?php echo mi_t('Scrisori, interviuri și filme despre Muzeul Ianca și despre cei care l-au făcut: profesori, aviatori, preoți, muzeografi și oameni ai locului.'); ?></p>
				<?php endif; ?>
				<?php if ($rows) : ?><p class="evp-head__range"><?php echo count($rows); ?> <?php echo mi_t('povești ·'); ?> <?php echo count($video); ?> <?php echo mi_t('înregistrări video'); ?></p><?php endif; ?>
			</div>
		</div>
	</header>

	<div class="wrap">
		<?php if (!$rows) : ?>
			<p class="gz-empty"><?php echo mi_t('Primele povești sunt în pregătire.'); ?></p>
		<?php endif; ?>

		<?php foreach ($scrisori as $k => $s) : ?>
			<!--
			  o scrisoare, ca o foaie de hartie impaturita: se vad primele randuri si semnatura;
			  clic pe foaie o desface pe loc, cu tot textul (fara sa plece de pe pagina)
			-->
			<article class="pv-letter reveal">
				<div class="pv-letter__paper<?php echo count($s->randuri) > 2 ? ' is-folded' : ''; ?>" data-scrisoare-foaie>
					<p class="pv-letter__tag"><?php echo mi_t('Scrisoare'); ?></p>
					<h2 class="pv-letter__title"><?php echo $e($s->title); ?></h2>
					<?php if ($s->lead) : ?><p class="pv-letter__lead"><?php echo $e($s->lead); ?></p><?php endif; ?>
					<div class="pv-letter__body" id="scrisoare-<?php echo $k; ?>">
						<?php foreach ($s->randuri as $rand) : ?>
							<p class="pv-letter__text"><?php echo $e($rand); ?></p>
						<?php endforeach; ?>
					</div>
					<?php if ($s->semnat) : ?><p class="pv-letter__sign"><?php echo $e($s->semnat); ?></p><?php endif; ?>
					<?php if (count($s->randuri) > 2) : ?>
						<button type="button" class="pv-letter__unfold" aria-expanded="false" aria-controls="scrisoare-<?php echo $k; ?>" data-desfa="<?php echo mi_t('Desfă scrisoarea'); ?>" data-impatureste="<?php echo mi_t('Împăturește la loc'); ?>"><span><?php echo mi_t('Desfă scrisoarea'); ?></span> <svg width="16" height="16" aria-hidden="true"><use href="#i-plus"/></svg></button>
					<?php endif; ?>
				</div>
				<?php if ($s->img) : ?>
					<figure class="pv-letter__img develop"><img src="<?php echo $e($mic($s->img)); ?>"<?php echo $size($mic($s->img)); ?> alt="" loading="lazy"></figure>
				<?php endif; ?>
			</article>
		<?php endforeach; ?>

		<?php if ($video) : ?>
			<?php
			/*
			  Sala de proiectie: sus un ecran mare cu inregistrarea aleasa (poza, titlu,
			  prezentare, butonul de pornire), dedesubt lista tuturor inregistrarilor.
			  Clic in lista schimba ce e pe ecran; clic pe ecran porneste videoclipul chiar
			  acolo, iar la sfarsit se poate trece la urmatorul (vezi initCinema din template.js).
			  Fara JavaScript, lista duce la pagina fiecarei povesti.
			*/
			$prim = $video[0];
			?>
			<section class="pv-videos pv-cinema" aria-labelledby="pv-video" data-cinema>
				<div class="pv-videos__head">
					<h2 id="pv-video" class="pv-videos__title"><?php echo mi_t('Interviuri și filme'); ?></h2>
					<p class="hand-note" aria-hidden="true"><?php echo mi_t('alege o înregistrare și ascultă'); ?></p>
				</div>

				<div class="pv-stage" data-cinema-stage>
					<div class="pv-stage__screen">
						<button type="button" class="pv-stage__play" data-cinema-play aria-label="<?php echo mi_t('Pornește'); ?>: <?php echo $e($prim->title); ?>">
							<?php if ($prim->img) : ?><img src="<?php echo $e($mic($prim->img)); ?>"<?php echo $size($mic($prim->img)); ?> alt="" data-cinema-img><?php endif; ?>
							<span class="pv-card__btn" aria-hidden="true"><svg width="30" height="30"><use href="#i-play"/></svg></span>
						</button>
						<div class="pv-stage__nav">
							<button type="button" class="pv-stage__arrow pv-stage__arrow--prev" data-cinema-prev aria-label="<?php echo mi_t('Înregistrarea anterioară'); ?>"><svg aria-hidden="true"><use href="#i-arrow"/></svg></button>
							<span class="pv-stage__count" aria-hidden="true"><span data-cinema-nr>1</span> / <?php echo count($video); ?></span>
							<button type="button" class="pv-stage__arrow" data-cinema-next aria-label="<?php echo mi_t('Înregistrarea următoare'); ?>"><svg aria-hidden="true"><use href="#i-arrow"/></svg></button>
						</div>
					</div>
					<div class="pv-stage__info" aria-live="polite">
						<p class="pv-stage__kicker"><span class="pv-stage__rec" aria-hidden="true"></span><?php echo mi_t('Acum pe ecran'); ?><span data-cinema-time><?php echo $prim->durata ? ' · ' . $e($prim->durata) : ''; ?></span></p>
						<h3 class="pv-stage__title" data-cinema-title><?php echo $e($prim->title); ?></h3>
						<p class="pv-stage__text" data-cinema-text><?php echo $e(HTMLHelper::_('string.truncate', $prim->lead, 320, true, false)); ?></p>
						<p class="pv-stage__links">
							<button type="button" class="btn" data-cinema-play><svg aria-hidden="true"><use href="#i-play"/></svg> <?php echo mi_t('Pornește'); ?></button>
						</p>
						<p class="pv-stage__next" data-cinema-after hidden><button type="button" class="link-arrow" data-cinema-next><?php echo mi_t('Urmează la rând'); ?>: <span data-cinema-nexttitle></span> <svg width="16" height="16" aria-hidden="true"><use href="#i-arrow"/></svg></button></p>
					</div>
				</div>

				<ol class="pv-list" aria-label="<?php echo mi_t('Toate înregistrările'); ?>">
					<?php foreach ($video as $k => $v) : ?>
						<li class="pv-list__li reveal" style="--d:<?php echo $k % 4; ?>">
							<a class="pv-item" href="<?php echo $e($v->link); ?>"<?php echo $k === 0 ? ' aria-current="true"' : ''; ?>
								data-cinema-item data-video="<?php echo $e($v->film); ?>" data-title="<?php echo $e($v->title); ?>"
								data-text="<?php echo $e(HTMLHelper::_('string.truncate', $v->lead, 320, true, false)); ?>"
								data-img="<?php echo $e($v->img ? $mic($v->img) : ''); ?>" data-time="<?php echo $e($v->durata); ?>"<?php echo $v->vtt ? ' data-vtt="' . $e($v->vtt) . '"' : ''; ?>>
								<span class="pv-item__img">
									<?php if ($v->img) : ?><img src="<?php echo $e($mic($v->img)); ?>"<?php echo $size($mic($v->img)); ?> alt="" loading="lazy"><?php endif; ?>
									<span class="pv-item__now" aria-hidden="true"><span></span><span></span><span></span></span>
									<?php if ($v->durata) : ?><span class="pv-card__time"><span class="sr-only"><?php echo mi_t('Durata'); ?>: </span><?php echo $e($v->durata); ?></span><?php endif; ?>
								</span>
								<span class="pv-item__nr" aria-hidden="true"><?php echo str_pad((string) ($k + 1), 2, '0', STR_PAD_LEFT); ?></span>
								<span class="pv-item__title"><?php echo $e($v->title); ?></span>
							<?php if ($v->lead) : ?><span class="pv-item__text"><?php echo $e(HTMLHelper::_('string.truncate', $v->lead, 90, true, false)); ?></span><?php endif; ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ol>
			</section>
		<?php endif; ?>
	</div>
</div>
