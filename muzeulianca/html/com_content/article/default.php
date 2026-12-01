<?php
/*
  Pagina unui articol obisnuit (Istoric, Contact, Etnografie...)

  Titlul apare o singura data, ca titlu mare al paginii, tema nu mai pune inca
  unul (vezi index.php). Antetul e acelasi ca la celelalte pagini ale muzeului:
  deasupra numele meniului din care face parte pagina (de exemplu "Despre muzeu"),
  titlul mare cursiv care se scrie de la stanga la dreapta si o nota de mana.
  Fara autor, date, vizualizari si fara butoanele Previous article / Next article,
  pentru ca la paginile muzeului se ajunge din meniu.
*/

defined('_JEXEC') or die;

require_once JPATH_THEMES . '/muzeulianca/partials/limba.php';

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\LayoutHelper;

/** @var \Joomla\Component\Content\Site\View\Article\HtmlView $this */

$app = Factory::getApplication();
// titlul paginii il pune fisierul asta, nu tema (vezi index.php)
$app->set('muzeulianca.ownHead', true);

$item   = $this->item;
// in alta limba decat romana: titlul si textul tradus automat, daca exista (partials/limba.php)
mi_articol($item);
$params = $item->params;
// subtitrarile in romana ale videoclipului din articol (fisier text static images/subtitrari/<alias>.ro.vtt):
// le pune playerul (initVideo din template.js) daca fisierul exista
$vtt = 'images/subtitrari/' . $item->alias . '.ro.vtt';
if (is_file(JPATH_ROOT . '/' . $vtt) && str_contains((string) $item->text, 'video-link')) {
	$item->text = preg_replace('#<a\b(?=[^>]*class="[^"]*video-link)#', '<a data-vtt="' . htmlspecialchars(\Joomla\CMS\Uri\Uri::root(true) . '/' . $vtt . '?' . filemtime(JPATH_ROOT . '/' . $vtt), ENT_QUOTES, 'UTF-8') . '"', (string) $item->text, 1);
}
// titlul: cel din elementul de meniu daca e setat acolo, altfel titlul articolului
$title  = $this->params->get('show_page_heading') && $this->params->get('page_heading')
	? $this->params->get('page_heading')
	: $item->title;

// descrierea pentru Google: cea scrisa in articol, altfel inceputul textului (daca pagina are text)
$text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $item->text)));
if (!trim((string) $item->metadesc) && $text !== '') {
	$this->document->setDescription(HTMLHelper::_('string.truncate', $text, 160, true, false));
}

// deasupra titlului: elementul de meniu parinte (Despre muzeu, Muzeul in imagini...)
$active  = $app->getMenu()->getActive();
$parinte = $active && $active->parent_id > 1 ? $app->getMenu()->getItem($active->parent_id) : null;
// (la o poveste deschisa din Povesti ale locului, numele paginii povestilor)
$eyebrow = mi_titlu($parinte ? $parinte->title : ($active && ($active->query['view'] ?? '') === 'category' ? $active->title : 'Muzeul Ianca'));
// un comunicat de presa (categoria lui are alias comunicate-presa): „Comunicat de presă”, sau „Din arhivă”
// pentru textele alcatuite din articolele vechi, ca pe muzeu.savingdog.win
if (($item->category_alias ?? '') === 'comunicate-presa') {
	$eyebrow = mi_t(str_starts_with((string) $item->alias, 'din-arhiva') ? 'Din arhivă' : 'Comunicat de presă');
}
// o stire deschisa din pagina Stiri: deasupra „Știri” (numele paginii), nu „Știri și evenimente”
if (($item->category_alias ?? '') === 'stiri' && $active && ($active->query['view'] ?? '') === 'category') {
	$eyebrow = mi_titlu($active->title);
}

// nota de mana de sub titlu, pentru paginile din Despre muzeu
$note = [
	'asociatia'        => mi_t('împreună pentru memoria locului'),
	'oamenii-muzeului' => mi_t('cei care țin muzeul viu'),
	'amplasament'      => mi_t('pe strada Gării, la Ianca'),
	'sustine-muzeul'   => mi_t('fiecare obiect are nevoie de o mână'),
	'confidentialitate' => mi_t('datele tale rămân ale tale'),
];
$nota = $note[$active ? $active->alias : ''] ?? ($note[$item->alias] ?? '');

// pagina in engleza (Visit the museum): limba ei e marcata, ca s-o citeasca bine cititoarele de ecran si ghidul audio
// (doar pe site-ul romanesc; in celelalte limbi pagina apare in limba site-ului)
$en = $item->params->get('muzeulianca_lang') === 'en' && mi_limba() === 'ro';
if ($en) {
	$eyebrow = 'Ianca Museum · in English';
	$nota    = 'welcome to Ianca';
}
?>
<header class="evp-head"<?php echo $en ? ' lang="en"' : ''; ?>>
	<div class="wrap">
		<p class="eyebrow"><?php echo $this->escape($eyebrow); ?></p>
		<h1 class="evp-head__title<?php echo mb_strlen($title) > 14 ? ' evp-head__title--long' : ''; ?>"><span><?php echo $this->escape($title); ?></span></h1>
		<?php if ($nota) : ?><p class="hand-note" aria-hidden="true"><?php echo $this->escape($nota); ?></p><?php endif; ?>
	</div>
</header>
<?php
/*
  Asociatia: pagina are mult text, asa ca primeste broderii: o hora de femei si
  barbati in port popular, cusuta punct cu punct sub titlu, si motive care se
  leagana usor pe margini (partials/broderie.php)
*/
$brodat = in_array($active ? $active->alias : $item->alias, ['asociatia'], true);
if ($brodat) :
	$broderie = require dirname(__DIR__, 3) . '/partials/broderie.php';
	?>
	<div class="wrap brod-sus"><?php echo $broderie('hora', ['n' => 10, 'clasa' => 'brod-hora', 'pas' => 6]); ?></div>
<?php endif; ?>
<div class="content<?php echo $brodat ? ' content--brodat' : ''; ?>"<?php echo $en ? ' lang="en"' : ''; ?>>
	<?php if ($brodat) : ?>
		<div class="brod-margini" aria-hidden="true">
			<?php foreach (['pom', 'rozeta', 'romb', 'pom', 'rozeta', 'romb'] as $k => $m) : ?>
				<span class="brod-margini__m brod-margini__m--<?php echo $k % 2 ? 'r' : 'l'; ?>" style="--k:<?php echo $k; ?>"><?php echo $broderie($m, ['pas' => 7]); ?></span>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<div class="wrap">
		<article class="item-page<?php echo $this->pageclass_sfx; ?>">
			<?php if ($params->get('access-edit')) : ?>
				<?php echo LayoutHelper::render('joomla.content.icons', ['params' => $params, 'item' => $item]); ?>
			<?php endif; ?>

			<?php echo $item->event->afterDisplayTitle; ?>
			<?php echo $item->event->beforeDisplayContent; ?>

			<?php if ($params->get('access-view')) : ?>
				<?php
				// articolele adaugate din Panoul muzeului au o singura poza (cea din lista); o aratam si sus in pagina
				$imgs = json_decode((string) $item->images);
				if ($imgs && empty($imgs->image_fulltext) && !empty($imgs->image_intro)) {
					$imgs->image_fulltext     = $imgs->image_intro;
					$imgs->image_fulltext_alt = $imgs->image_intro_alt ?? '';
					$item->images             = json_encode($imgs);
				}
				?>
				<?php echo LayoutHelper::render('joomla.content.full_image', $item); ?>
				<div class="item-page__body">
					<?php echo $item->text; ?>
				</div>
			<?php else : ?>
				<?php echo LayoutHelper::render('joomla.content.intro_image', $item); ?>
				<?php echo HTMLHelper::_('content.prepare', $item->introtext); ?>
			<?php endif; ?>

			<?php echo $item->event->afterDisplayContent; ?>
		</article>
	</div>
</div>
