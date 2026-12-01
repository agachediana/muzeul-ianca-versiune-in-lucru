<?php
/*
  Pagina Știri, ca prima pagina a unui ziar: "Gazeta muzeului"

  Sus e frontispiciul ziarului, cu numarul (cate stiri sunt) si luna ultimei stiri.
  Cea mai noua stire e articolul principal, cu poza si textul pe doua coloane.
  Urmatoarele sase stau pe coloane despartite de linii, ca in ziar, iar restul
  apar jos, in arhiva pe luni. Randurile apar pe rand cand derulezi, ca la tipar.
  Stirile sunt articolele din categoria Știri (cea legata de elementul de meniu).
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

$e      = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$size   = require dirname(__DIR__, 3) . '/partials/img-size.php';
// varianta mica WebP a pozelor, pentru grile (vezi partials/mici.php)
$mic  = require dirname(__DIR__, 3) . '/partials/mici.php';
$params = $app->getTemplate(true)->params;
$db     = Factory::getContainer()->get(DatabaseInterface::class);
$tz     = new DateTimeZone($app->get('offset', 'Europe/Bucharest'));
$luni   = mi_luni(); // lunile in limba paginii

$active = $app->getMenu()->getActive();
$title  = mi_titlu($active && $active->title ? $active->title : $this->category->title);
// titlul din bara browserului l-a pus Joomla in romana
if (mi_limba() !== 'ro') {
	$this->document->setTitle($title . ' - ' . Factory::getApplication()->get('sitename'));
}

if (!trim((string) $this->category->metadesc)) {
	$this->document->setDescription(mi_t('Știrile Muzeului Ianca: noutăți, anunțuri și povești din viața muzeului.'));
}

// stirile publicate din categorie, cele mai noi primele
$now   = Factory::getDate()->toSql();
$query = $db->getQuery(true)
	->select($db->quoteName(['id', 'title', 'alias', 'introtext', 'fulltext', 'images', 'catid', 'language', 'publish_up']))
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

/*
  Cat timp categoria Știri are mai putin de 3 articole, gazeta se completeaza cu
  ultimele evenimente ale muzeului, ca pagina sa nu para goala. Evenimentele
  au eticheta "Eveniment"; dispar de aici singure cand se strang destule stiri.
*/
if (count($rows) < 3) {
	$evCat = (int) $db->setQuery("SELECT id FROM #__categories WHERE extension = 'com_content' AND published = 1 AND alias = "
		. $db->quote((string) $params->get('evenimenteCategorie', 'evenimente')))->loadResult();
	if ($evCat) {
		// interogare noua (cea de mai sus are deja parametri legati)
		$query = $db->getQuery(true)
			->select($db->quoteName(['id', 'title', 'alias', 'introtext', 'fulltext', 'images', 'catid', 'language', 'publish_up']))
			->from($db->quoteName('#__content'))
			->order('publish_up DESC')
			->where('catid = ' . $evCat)
			->where('state = 1')
			->where('(publish_up IS NULL OR publish_up <= ' . $db->quote($now) . ')')
			->where('(publish_down IS NULL OR publish_down > ' . $db->quote($now) . ')')
			->whereIn('access', $app->getIdentity()->getAuthorisedViewLevels());
		try {
			foreach ($db->setQuery($query, 0, 12 - count($rows))->loadObjectList() as $r) {
				$r->eveniment = true;
				$rows[] = $r;
			}
		} catch (\RuntimeException $ex) {
		}
	}
}

$stiri = array_map(static function ($r) use ($tz, $luni) {
	mi_rand($r); // in limba paginii, daca e tradus
	$d      = (new DateTime($r->publish_up ?: 'now', new DateTimeZone('UTC')))->setTimezone($tz);
	$images = json_decode((string) $r->images);
	$img    = ($images->image_intro ?? '') ?: ($images->image_fulltext ?? '');
	$img    = $img ? HTMLHelper::_('cleanImageURL', $img)->url : '';
	// stirile propuse (cu nota „Text propus, în curs de aprobare”, cp-nota) n-au inca o data aprobata:
	// in lista nota apare o singura data, deasupra, iar rezumatul incepe cu textul stirii (ca pe muzeu.savingdog.win)
	$corp    = $r->introtext . ' ' . $r->fulltext;
	$propusa = str_contains($corp, 'class="cp-nota"');
	$corp    = preg_replace('#<p class="cp-nota">.*?</p>|<p><a class="link-arrow"[^>]*>.*?</a></p>#su', '', $corp);
	$text    = trim(preg_replace('/\s+/', ' ', strip_tags($corp)));

	return (object) [
		'title' => $r->title,
		'link'  => Route::_(RouteHelper::getArticleRoute($r->id . ':' . $r->alias, $r->catid, $r->language)),
		'img'   => $img ? (preg_match('#^(https?:)?//#', $img) ? $img : Uri::root(true) . '/' . ltrim($img, '/')) : '',
		'alt'   => mi_tr('articol', (int) $r->id, 'image_intro_alt', ($images->image_intro_alt ?? '') ?: ''),
		'text'  => $text,
		'date'  => $d,
		'zi'    => $d->format('j') . ' ' . $luni[(int) $d->format('n') - 1] . ' ' . $d->format('Y'),
		'luna'  => $luni[(int) $d->format('n') - 1] . ' ' . $d->format('Y'),
		'tip'   => empty($r->eveniment) ? '' : mi_t('Eveniment'),
		'propusa' => $propusa,
	];
}, $rows);

$lead  = $stiri[0] ?? null;
// toate celelalte stiri pe coloane, fara sectiunea „Numere mai vechi” (gazeta nu are editii)
$coloane = array_slice($stiri, 1);
$arhiva  = [];
?>
<div class="gz" data-gazeta>
	<header class="gz-mast">
		<div class="wrap">
			<p class="gz-mast__top"><span><?php echo mi_t('Muzeul Ianca'); ?></span><span><?php echo $e(mi_param($params, 'adresa')); ?></span></p>
			<h1 class="gz-mast__title"><span><?php echo $e($title === mi_t('Știri') ? mi_t('Gazeta muzeului') : $title); ?></span></h1>
			<p class="gz-mast__line">
				<span><?php echo mi_t('Știri și povești din viața muzeului'); ?></span>
				<?php if ($com = $app->getMenu()->getItems('alias', 'comunicate-de-presa', true)) : ?><a href="<?php echo $e(Route::_('index.php?Itemid=' . $com->id)); ?>"><?php echo mi_t('Comunicate de presă'); ?></a><?php endif; ?>
			</p>
		</div>
	</header>

	<div class="wrap">
		<?php if (!$lead) : ?>
			<p class="gz-empty"><?php echo mi_t('Primul număr al gazetei este în pregătire.'); ?></p>
		<?php else : ?>
			<?php if (array_filter($stiri, static fn ($s) => $s->propusa)) : ?>
				<p class="cp-nota"><?php echo mi_t('Text propus, în curs de aprobare de către muzeu.'); ?></p>
			<?php endif; ?>
			<!-- articolul principal -->
			<article class="gz-lead">
				<?php if ($lead->img) : ?>
					<a class="gz-lead__img develop" href="<?php echo $e($lead->link); ?>" tabindex="-1" aria-hidden="true">
						<img src="<?php echo $e($mic($lead->img, 1600)); ?>"<?php echo $size($mic($lead->img, 1600)); ?> alt="" fetchpriority="high">
					</a>
				<?php endif; ?>
				<div class="gz-lead__body">
					<?php if (!$lead->propusa) : ?><p class="gz-date"><?php if ($lead->tip) : ?><span class="gz-tag"><?php echo $e($lead->tip); ?></span><?php endif; ?><time datetime="<?php echo $lead->date->format('Y-m-d'); ?>"><?php echo $e($lead->zi); ?></time></p><?php endif; ?>
					<h2 class="gz-lead__title press"><a href="<?php echo $e($lead->link); ?>"><?php echo $e($lead->title); ?></a></h2>
					<?php // fara introducerea lunga: titlul, data si poza spun destul, restul e pe pagina stirii ?>
					<a class="link-arrow" href="<?php echo $e($lead->link); ?>"><?php echo mi_t('Citește tot'); ?> <svg width="16" height="16"><use href="#i-arrow"/></svg></a>
				</div>
			</article>

			<?php if ($coloane) : ?>
				<!-- urmatoarele stiri, pe coloane ca in ziar -->
				<div class="gz-cols">
					<?php foreach ($coloane as $k => $s) : ?>
						<article class="gz-col press" style="--d:<?php echo $k % 3; ?>">
							<?php if ($s->img) : ?>
								<a class="gz-col__img develop" href="<?php echo $e($s->link); ?>" tabindex="-1" aria-hidden="true"><img src="<?php echo $e($mic($s->img)); ?>"<?php echo $size($mic($s->img)); ?> alt="" loading="lazy"></a>
							<?php endif; ?>
							<?php if (!$s->propusa) : ?><p class="gz-date"><?php if ($s->tip) : ?><span class="gz-tag"><?php echo $e($s->tip); ?></span><?php endif; ?><time datetime="<?php echo $s->date->format('Y-m-d'); ?>"><?php echo $e($s->zi); ?></time></p><?php endif; ?>
							<h3 class="gz-col__title"><a href="<?php echo $e($s->link); ?>"><?php echo $e($s->title); ?></a></h3>
							<?php if ($s->text) : ?><p class="gz-col__text"><?php echo $e(HTMLHelper::_('string.truncate', $s->text, 220, true, false)); ?></p><?php endif; ?>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ($arhiva) : ?>
				<!-- restul stirilor, pe luni -->
				<section class="gz-archive" aria-labelledby="gz-arhiva">
					<h2 id="gz-arhiva" class="gz-archive__title"><?php echo mi_t('Numere mai vechi'); ?></h2>
					<?php foreach ($arhiva as $luna => $lista) : ?>
						<div class="gz-archive__month press">
							<p class="gz-archive__luna"><?php echo $e($luna); ?></p>
							<ul>
								<?php foreach ($lista as $s) : ?>
									<li><a href="<?php echo $e($s->link); ?>"><?php echo $e($s->title); ?></a><time datetime="<?php echo $s->date->format('Y-m-d'); ?>"><?php echo $e($s->date->format('j')); ?></time></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endforeach; ?>
				</section>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</div>
