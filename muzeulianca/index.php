<?php
/*
  Pagina principala a temei Muzeul Ianca (Joomla 6)

  Aici se construieste fiecare pagina a site-ului: bara de sus cu programul,
  adresa si butoanele de accesibilitate, antetul cu logo si meniu, continutul
  paginii si subsolul cu datele muzeului. Continutul de pe Acasa e in
  partials/home.php.

  Licenta: GNU GPL 2 sau mai noua.
*/

defined('_JEXEC') or die;

require_once JPATH_THEMES . '/muzeulianca/partials/limba.php';

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

/** @var Joomla\CMS\Document\HtmlDocument $this */

$app    = Factory::getApplication();
$params = $this->params;
$menu   = $app->getMenu();
$active = $menu->getActive();
$isHome = $active && (int) $active->home === 1;

$this->getWebAssetManager()->usePreset('template.muzeulianca');
// functiile adaugate in noiembrie 2026 (media/js/muzeu-extra.js): contact, corpuri, galerii, povesti, dislexie, vizite
$this->getWebAssetManager()->useStyle('template.muzeulianca.extra')->useScript('template.muzeulianca.extra');
// scriptul de baza Joomla nu trebuie sa opreasca desenarea paginii: se incarca dupa (viteza pe telefon)
foreach (['core', 'messages'] as $script) {
	if ($this->getWebAssetManager()->assetExists('script', $script)) {
		$this->getWebAssetManager()->getAsset('script', $script)->setAttribute('defer', true);
	}
}
$this->setMetaData('viewport', 'width=device-width, initial-scale=1');

// iconitele site-ului (logo-ul Mi pe fundal crem), din media/templates/site/muzeulianca/images
$icons = Uri::root(true) . '/media/templates/site/muzeulianca/images/';
$this->addHeadLink($icons . 'favicon-32.png', 'icon', 'rel', ['type' => 'image/png', 'sizes' => '32x32']);
$this->addHeadLink($icons . 'favicon-48.png', 'icon', 'rel', ['type' => 'image/png', 'sizes' => '48x48']);
$this->addHeadLink($icons . 'icon-192.png', 'icon', 'rel', ['type' => 'image/png', 'sizes' => '192x192']);
$this->addHeadLink($icons . 'apple-touch-icon.png', 'apple-touch-icon', 'rel', ['sizes' => '180x180']);

$e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$siteName = $app->get('sitename');
$museumName = trim((string) $params->get('heroName', 'Muzeul Ianca')) ?: 'Muzeul Ianca';
$homeUrl  = mi_acasa();
$logo     = $params->get('logo') ? HTMLHelper::_('cleanImageURL', $params->get('logo'))->url : '';
$tagline  = mi_param($params, 'siteTagline', 'Câmpia Brăilei · din 1999');
$telefon  = $params->get('telefon', '0723 609 033');
$telLink  = 'tel:+4' . preg_replace('/\D/', '', $telefon);
$bilete   = $params->get('bileteUrl', 'https://muzeul-ianca.booktes.com/');

$pageClass = $active ? $active->getParams()->get('pageclass_sfx', '') : '';

// titlul paginii de Acasa: numele muzeului si zona, in loc de "Acasa - Muzeul Ianca"
if ($isHome) {
	$this->setTitle($museumName . ' · ' . $tagline);
}

// titlul din bara browserului ("Știri - Muzeul Ianca") in limba paginii, daca pagina nu l-a tradus singura
if (!$isHome && mi_limba() !== 'ro') {
	$titluDoc = (string) $this->getTitle();
	$this->setTitle(preg_match('/^(.*?)( [-–] )([^-–]*)$/u', $titluDoc, $tm) ? mi_titlu($tm[1]) . $tm[2] . $tm[3] : mi_titlu($titluDoc));
}

/*
  In celelalte limbi, la sfarsit (dupa ce Joomla a pus in pagina si continutul):
    - numele muzeului devine cel din limba paginii (Ianca Museum, Musée de Ianca...),
      oriunde ar aparea: antet, banner, titluri, subsol, texte inca netraduse;
    - orice legatura interna fara limba in adresa primeste /en/, /fr/... ca
      vizitatorul sa ramana in limba aleasa (de exemplu legaturile scrise in articole).
*/
if (mi_limba() !== 'ro') {
	$app->getDispatcher()->addListener('onAfterRender', static function () use ($app) {
		$html = (string) $app->getBody();
		$nume = mi_t('Muzeul Ianca');
		// textul lasat intentionat in romana (un bloc cu lang="ro", de exemplu textele legale sau restul unui
		// comunicat) ramane neschimbat: il scoatem pe durata inlocuirii si il punem la loc
		$pastrate = [];
		$pozitie  = 0;
		while (preg_match('#<(div|section|article|p)\b[^>]*\slang="ro"[^>]*>#i', $html, $m, PREG_OFFSET_CAPTURE, $pozitie)) {
			$tag   = strtolower($m[1][0]);
			$start = $m[0][1];
			$i     = $start + strlen($m[0][0]);
			$nivel = 1;
			while ($nivel > 0 && preg_match('#<(/?)' . $tag . '\b[^>]*>#i', $html, $t, PREG_OFFSET_CAPTURE, $i)) {
				$nivel += $t[1][0] === '/' ? -1 : 1;
				$i      = $t[0][1] + strlen($t[0][0]);
			}
			if ($nivel > 0) {
				break;
			}
			$cheie            = '<!--mi-ro-' . count($pastrate) . '-->';
			$pastrate[$cheie] = substr($html, $start, $i - $start);
			$html             = substr_replace($html, $cheie, $start, $i - $start);
			$pozitie          = $start + strlen($cheie);
		}
		$html = str_replace(['Muzeul Ianca', 'MUZEUL IANCA', 'Muzeului Ianca', 'Muzeul „Ianca”', 'Muzeul “Ianca”'], [$nume, mb_strtoupper($nume), $nume, $nume, $nume], $html);
		$html = strtr($html, $pastrate);
		// titlurile legaturilor RSS puse de Joomla („Știri - ...”)
		$html = preg_replace_callback('#(<link\b[^>]*rel="alternate"[^>]*title=")([^"]*?)( [-–] [^"]*)?"#u', static fn ($m) => $m[1] . htmlspecialchars(mi_titlu(html_entity_decode($m[2])), ENT_QUOTES, 'UTF-8') . ($m[3] ?? '') . '"', $html);
		$l    = mi_limba();
		$baza = preg_quote(Uri::base(true), '#');
		$host = preg_quote(rtrim(Uri::root(), '/'), '#');
		$html = preg_replace_callback('#(<a\b[^>]*?\shref=")((?:' . $host . ')?' . $baza . '/(?:index\.php)?)(/?)([^"]*)"(?=([^>]*)>)#i', static function ($m) use ($l) {
			// schimbatorul de limba (hreflang poate fi si dupa href) si legaturile spre fisiere raman cum sunt
			if (str_contains($m[0] . ($m[5] ?? ''), 'hreflang=') || preg_match('#^(images|media|administrator|panou|templates)/#', $m[4])
				|| preg_match('#^(en|fr|de|es|ro)(/|$|\?|\#)#', $m[4]) || ($m[2] !== '' && !str_ends_with($m[2], 'index.php') && $m[4] !== '' && $m[4][0] !== '#' && $m[4][0] !== '?')) {
				return $m[0];
			}
			$baza = str_ends_with($m[2], 'index.php') ? $m[2] : $m[2] . 'index.php';

			return $m[1] . $baza . '/' . $l . '/' . ltrim($m[4], '/') . '"';
		}, $html);
		$app->setBody($html);
	});
}

// limba paginii (ro-RO, en-GB, fr-FR, de-DE, es-ES), ca s-o citeasca corect cititoarele de ecran
$htmlLang = mi_limbi()[mi_limba()]['tag'];

/*
  Cand cineva trimite linkul pe WhatsApp sau Facebook, apare cu titlu, descriere si o poza:
  prima fotografie din continutul paginii, iar daca pagina n-are, fotografia din banner.
  Adresa pozei trebuie sa fie completa (cu http...), altfel retelele nu o gasesc.
*/
$ogImg = '';
if (!$isHome && preg_match_all('#<img[^>]+src="([^"]+\.(?:jpe?g|png|webp))[^"]*"#i', (string) $this->getBuffer('component'), $m)) {
	$ogImg = $m[1][0];
}
if ($ogImg === '') {
	$ogImg = HTMLHelper::_('cleanImageURL', $params->get('heroImage', 'images/muzeu/hero-muzeu.jpg'))->url;
}
if (!preg_match('#^https?://#', $ogImg)) {
	$root  = Uri::root();
	$ogImg = rtrim($root, '/') . '/' . ltrim(preg_replace('#^' . preg_quote(Uri::root(true), '#') . '/#', '', $ogImg), '/');
}
// copie de test: din setarile temei ("Ascunde site-ul de Google"), toate paginile primesc noindex
if ($params->get('ascundeGoogle', 0)) {
	$this->setMetaData('robots', 'noindex, nofollow');
}
$this->setMetaData('og:type', $isHome ? 'website' : 'article', 'property');
$this->setMetaData('og:site_name', $museumName, 'property');
$this->setMetaData('og:locale', mi_limbi()[mi_limba()]['locale'], 'property');
$this->setMetaData('og:title', $this->getTitle(), 'property');
if ($this->getDescription()) {
	$this->setMetaData('og:description', $this->getDescription(), 'property');
}
$this->setMetaData('og:url', Uri::current(), 'property');
$this->setMetaData('og:image', $ogImg, 'property');
$this->setMetaData('twitter:card', 'summary_large_image');

// pe Acasa, datele muzeului pentru Google (tipul Museum): adresa, program, telefon
if ($isHome) {
	$museum = [
		'@context'   => 'https://schema.org',
		'@type'      => 'Museum',
		'name'       => $museumName,
		'url'        => Uri::root(),
		'image'      => $ogImg,
		'telephone'  => '+4' . preg_replace('/\D/', '', $telefon),
		'email'      => trim((string) $params->get('email', '')) ?: null,
		'address'    => [
			'@type'           => 'PostalAddress',
			'streetAddress'   => 'Str. Gării nr. 9',
			'addressLocality' => 'Ianca',
			'addressRegion'   => 'Brăila',
			'addressCountry'  => 'RO',
		],
		'openingHoursSpecification' => array_values(array_filter(array_map(static function ($z) {
			$zile = ['Luni' => 'Monday', 'Marți' => 'Tuesday', 'Miercuri' => 'Wednesday', 'Joi' => 'Thursday', 'Vineri' => 'Friday', 'Sâmbătă' => 'Saturday', 'Duminică' => 'Sunday'];

			return $z['deschis'] && isset($zile[$z['zi']])
				? ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $zile[$z['zi']], 'opens' => $z['deschis'], 'closes' => $z['inchis']]
				: null;
		}, (require __DIR__ . '/partials/orar.php')($params)))),
		'sameAs' => array_values(array_filter([$params->get('facebook'), $params->get('youtube')])),
	];
	$this->addCustomTag('<script type="application/ld+json">' . json_encode(array_filter($museum), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>');
}

// paginile de evenimente si paginile obisnuite isi pun singure titlul (vezi html/com_content)
// componenta ruleaza inaintea acestui fisier, deci aici stim deja daca au facut-o
$ownHead = !$isHome && $app->get('muzeulianca.ownHead', false);

/*
  Paginile Panoului muzeului (intrarea, panoul, formularele de articol) sunt o
  aplicatie separata: au aspectul lor, fara meniul si subsolul site-ului.
*/
$input   = $app->getInput();
$isPanel = in_array($active->alias ?? '', ['panou', 'panou-intrare'], true)
	|| str_starts_with((string) ($active->alias ?? ''), 'adauga-')
	|| ($input->getCmd('option') === 'com_content' && $input->getCmd('view') === 'form')
	|| $input->getCmd('option') === 'com_users';
if ($isPanel) {
	require __DIR__ . '/partials/panou-app.php';

	return;
}
?>
<!DOCTYPE html>
<html lang="<?php echo $e($htmlLang); ?>" dir="<?php echo $this->direction; ?>" class="no-js">
<head>
	<script>if ('scrollRestoration' in history) { history.scrollRestoration = 'manual'; }</script>
	<?php // alegerile de accesibilitate se pun inainte sa se deseneze pagina, ca sa nu clipeasca ?>
	<script>try { ['contrast', 'links', 'readable', 'spacing', 'motion', 'cursor', 'guide', 'focus', 'gray'].forEach(function (k) { var v = localStorage.getItem('mi-' + k); if (v) document.documentElement.setAttribute('data-' + k, v); }); var f = localStorage.getItem('mi-fs'); if (f) document.documentElement.style.setProperty('--fs-scale', f); } catch (e) {}</script>
	<?php // textele din template.js in limba paginii (vezi T() in script si limbi/xx-js.php) ?>
	<?php if (mi_limba() !== 'ro' && is_file(__DIR__ . '/limbi/' . mi_limba() . '-js.php')) : ?>
		<script>window.MI_T = <?php echo json_encode(require __DIR__ . '/limbi/' . mi_limba() . '-js.php', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>;</script>
	<?php endif; ?>
	<jdoc:include type="metas" />
	<jdoc:include type="styles" />
	<jdoc:include type="scripts" />
	<script>window.MI_API = <?php echo json_encode(rtrim(trim((string) $params->get('apiUrl', 'https://muzeu.savingdog.win/api')), '/')); ?>;</script>
</head>
<body class="<?php echo $isHome ? 'is-home' : 'is-page'; ?><?php echo $ownHead ? ' has-own-head' : ''; ?> <?php echo $e($pageClass); ?>">

<?php require __DIR__ . '/partials/icons.php'; ?>

<a class="skip-link" href="#main"><?php echo mi_t('Sari la conținut'); ?></a>

<!-- bara cu programul, adresa si telefonul ramane sus impreuna cu antetul, pe orice pagina -->
<div class="site-top">
<aside class="topbar" aria-label="<?php echo mi_t('Informații rapide'); ?>">
	<div class="wrap">
		<div class="topbar__info">
			<span><svg><use href="#i-clock"/></svg><?php echo $e(mi_param($params, 'program')); ?></span>
			<span><svg><use href="#i-pin"/></svg><?php echo $e(mi_param($params, 'adresa')); ?></span>
			<span><svg><use href="#i-phone"/></svg><a href="<?php echo $e($telLink); ?>"><?php echo $e($telefon); ?></a></span>
		</div>
		<div class="topbar__actions">
			<div class="a11y">
				<button type="button" class="a11y__open" data-radio-start aria-label="<?php echo mi_t('Ascultă pagina'); ?>"><svg aria-hidden="true"><use href="#i-sound"/></svg><span aria-hidden="true"><?php echo mi_t('Ascultă'); ?></span></button>
			</div>
			<?php // limba site-ului: aceeasi pagina in alta limba (vezi partials/limba.php) ?>
			<details class="langs" data-langs>
				<summary class="a11y__open" aria-label="<?php echo strtoupper(mi_limba()); ?>, <?php echo mi_t('Limba site-ului'); ?>: <?php echo $e(mi_limbi()[mi_limba()]['nume']); ?>"><svg aria-hidden="true"><use href="#i-globe"/></svg><span aria-hidden="true"><?php echo strtoupper(mi_limba()); ?></span></summary>
				<ul class="langs__list">
					<?php foreach (mi_limbi() as $cod => $l) : ?>
						<li><a href="<?php echo $e(mi_url($cod)); ?>" hreflang="<?php echo $cod; ?>" lang="<?php echo $cod; ?>"<?php echo $cod === mi_limba() ? ' aria-current="true"' : ''; ?>><span class="langs__code" aria-hidden="true"><?php echo strtoupper($cod); ?></span><?php echo $e($l['nume']); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</details>
			<?php if ($bilete) : ?>
				<a class="topbar__tickets" href="<?php echo $e($bilete); ?>" target="_blank" rel="noopener"><?php echo mi_t('Bilete online'); ?></a>
			<?php endif; ?>
		</div>
	</div>
</aside>

<header class="header">
	<div class="wrap">
		<a class="brand" href="<?php echo $e($homeUrl); ?>" aria-label="<?php echo $e($museumName . ' — ' . mi_t('Acasă')); ?>">
			<span class="brand__mark">
				<?php if ($logo) : ?><img src="<?php echo $e($logo); ?>" alt=""><?php else : ?><?php require __DIR__ . '/partials/logo.php'; ?><?php endif; ?>
			</span>
			<span class="brand__name"><?php echo $e($museumName); ?></span>
		</a>

		<?php if ($this->countModules('menu')) : ?>
			<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="nav" aria-label="<?php echo mi_t('Deschide meniul'); ?>"><span></span></button>
			<nav class="nav" id="nav" aria-label="<?php echo mi_t('Meniu principal'); ?>">
				<jdoc:include type="modules" name="menu" style="none" />
			</nav>
			<div class="nav-scrim"></div>
			<?php // (lupa de cautare din antet a fost scoasa: asistentul raspunde la intrebari; pagina Căutare ramane la index.php/cautare) ?>
		<?php endif; ?>
	</div>
</header>
</div>

<main id="main">
	<jdoc:include type="message" />

	<?php
	/*
	  Firul de navigare (Acasă / Despre / Asociația), pe toate paginile in afara de Acasa.
	  Vine din drumul pe care il stie Joomla (meniul si categoriile); ultimul pas e
	  pagina curenta, fara link. Elementele de meniu fara pagina (ex. Despre) apar fara link.
	*/
	if (!$isHome) :
		$crumbs = array_values(array_filter($app->getPathway()->getPathway(), static fn ($c) => trim((string) $c->name) !== ''));
		?>
		<nav class="crumbs" aria-label="<?php echo mi_t('Ești aici'); ?>">
			<div class="wrap">
				<ol itemscope itemtype="https://schema.org/BreadcrumbList">
					<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem"><a itemprop="item" href="<?php echo $e($homeUrl); ?>"><span itemprop="name"><?php echo mi_t('Acasă'); ?></span></a><meta itemprop="position" content="1"></li>
					<?php foreach ($crumbs as $k => $c) : ?>
						<?php $last = $k === count($crumbs) - 1; ?>
						<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem"<?php echo $last ? ' aria-current="page"' : ''; ?>>
							<?php if (!$last && $c->link) : ?>
								<a itemprop="item" href="<?php echo $e(Route::_($c->link)); ?>"><span itemprop="name"><?php echo $e(mi_titlu($c->name)); ?></span></a>
							<?php else : ?>
								<span itemprop="name"><?php echo $e(mi_titlu($c->name)); ?></span>
							<?php endif; ?>
							<meta itemprop="position" content="<?php echo $k + 2; ?>">
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
		</nav>
	<?php endif; ?>

	<?php if ($isHome) : ?>
		<?php require __DIR__ . '/partials/home.php'; ?>
		<?php if ($params->get('homeShowComponent', 0)) : ?>
			<section class="section"><div class="wrap"><jdoc:include type="component" /></div></section>
		<?php endif; ?>
	<?php elseif ($ownHead) : ?>
		<jdoc:include type="component" />
	<?php else : ?>
		<div class="page-head">
			<div class="wrap">
				<h1 class="reveal"><?php echo $e(mi_titlu($active ? $active->title : $this->getTitle())); ?></h1>
			</div>
		</div>
		<div class="content">
			<div class="wrap">
				<jdoc:include type="component" />
				<?php if ($this->countModules('sidebar')) : ?>
					<aside><jdoc:include type="modules" name="sidebar" style="card" /></aside>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>
	<?php // sub un articol tradus automat: nota si legatura spre textul romanesc ?>
	<?php if (mi_corp_tradus()) : ?>
		<div class="wrap"><?php echo mi_nota_traducere(); ?></div>
	<?php endif; ?>
</main>

<?php
// subsolul are aceleasi informatii ca site-ul vechi: vizita, despre muzeu, de interes public, AFCN
$footerLink = static function (string $alias) use ($menu) {
	$item = $menu->getItems('alias', $alias, true);

	return $item ? Route::_('index.php?Itemid=' . $item->id) : '';
};
$despreLinks = [
	'Asociația'            => $footerLink('asociatia'),
	'Istoricul'            => $footerLink('istoric'),
	'Muzeul pe scurt'      => $footerLink('muzeul-pe-scurt'),
	'Amplasamentul'        => $footerLink('amplasament'),
	'Colecția'             => $footerLink('corpurile-muzeului'),
	'Oamenii muzeului'     => $footerLink('oamenii-muzeului'),
	'Susține Muzeul Ianca' => $footerLink('sustine-muzeul'),
	'Scrie-ne'             => $footerLink('contact'),
];
/*
  Textele legale (noiembrie 2026, unelte/continut-legal.php face paginile): etichetele noi au traducerea aici,
  ca sa nu depinda de dictionarul comun. Paginile apar in subsol doar daca exista in meniu.
*/
$lg = static function (string $ro) {
	$t = [
		'Declarație de accesibilitate' => ['en' => 'Accessibility statement', 'fr' => 'Déclaration d’accessibilité', 'de' => 'Erklärung zur Barrierefreiheit', 'es' => 'Declaración de accesibilidad'],
		'Termeni de utilizare'         => ['en' => 'Terms of use', 'fr' => 'Conditions d’utilisation', 'de' => 'Nutzungsbedingungen', 'es' => 'Condiciones de uso'],
		'Sediu: '                      => ['en' => 'Registered office: ', 'fr' => 'Siège: ', 'de' => 'Sitz: ', 'es' => 'Sede: '],
		'Nr. în Registrul asociațiilor și fundațiilor: ' => ['en' => 'No. in the Register of Associations and Foundations: ', 'fr' => 'N° au Registre des associations et fondations : ', 'de' => 'Nr. im Register der Vereine und Stiftungen: ', 'es' => 'N.º en el Registro de asociaciones y fundaciones: '],
	];

	return $t[$ro][mi_limba()] ?? $ro;
};
$publicLinks = array_filter([
	'Politica de confidențialitate (GDPR)' => $footerLink('confidentialitate'),
	$lg('Declarație de accesibilitate') => $footerLink('accesibilitate'),
	$lg('Termeni de utilizare')         => $footerLink('termeni-utilizare'),
	'A.N.P.C. – Protecția Consumatorilor'  => 'https://anpc.ro/',
	'Acreditarea acordată de Ministerul Culturii: O.M.C.C.P.N. nr. 2465/03.11.2009' => $footerLink('acreditare'),
], static fn ($url, $text) => $url !== '' || str_starts_with($text, 'Acreditarea') || str_starts_with($text, 'Politica'), ARRAY_FILTER_USE_BOTH);
// pictograma oficiala ANPC SAL (201 x 50 px, fisierul nemodificat de pe anpc.ro/sal, „PICTOGRAMA SAL ONLINE”);
// leaga spre reclamatiisal.anpc.ro, legatura „Ce este SAL?” a ANPC. Fara fisier, ramane legatura de text.
$salUrl = 'https://reclamatiisal.anpc.ro/';
$salImg = is_file(JPATH_ROOT . '/media/templates/site/muzeulianca/images/anpc-sal.png')
	? Uri::root(true) . '/media/templates/site/muzeulianca/images/anpc-sal.png' : '';
if (!$salImg) {
	$publicLinks['Soluționarea alternativă a litigiilor (ANPC SAL)'] = $salUrl;
}
// stilul tabelelor din paginile legale (antetul paginii se scrie la sfarsit, deci stilul ajunge in el)
if ($active && in_array($active->alias, ['confidentialitate', 'accesibilitate', 'termeni-utilizare'], true)) {
	$this->getWebAssetManager()->registerAndUseStyle('template.muzeulianca.legal', 'media/templates/site/muzeulianca/css/muzeu-legal.css');
}
// platforma europeana SOL nu se mai pune: Comisia Europeana a inchis-o la 20 iulie 2025 (Regulamentul (UE) 2024/3228)

// datele de identificare ale asociatiei (Legea 365/2002): denumirea, sediul, CIF si nr. din Registru (doar cand sunt
// completate in setarile temei), e-mailul. Sediul implicit e cel din contract.
$email = trim((string) $params->get('email', '')) ?: 'iancamuzeul@yahoo.ro';
$identitate = array_filter([
	trim(mi_param($params, 'denumireOficiala')),
	$lg('Sediu: ') . (trim((string) $params->get('sediu', '')) ?: 'orașul Ianca, str. Gării nr. 9, județul Brăila'),
	($c = trim((string) $params->get('cif', ''))) ? 'CIF: ' . $c : '',
	($r = trim((string) $params->get('registru', ''))) ? $lg('Nr. în Registrul asociațiilor și fundațiilor: ') . $r : '',
	$email,
]);
$linkList = static function (array $links) use ($e) {
	foreach ($links as $text => $url) {
		echo '<li>' . ($url ? '<a href="' . $e($url) . '"' . (str_starts_with($url, 'http') ? ' target="_blank" rel="noopener"' : '') . '>' . $e(mi_t($text)) . '</a>' : '<span>' . $e(mi_t($text)) . '</span>') . '</li>';
	}
};
?>
<footer class="footer">
	<div class="wrap">
		<div class="footer__grid">
			<div class="footer__brand">
				<a class="brand" href="<?php echo $e($homeUrl); ?>" aria-label="<?php echo $e($museumName . ' — ' . mi_t('Acasă')); ?>"><span class="brand__mark"><?php require __DIR__ . '/partials/logo.php'; ?></span><span class="brand__name"><?php echo $e($museumName); ?></span></a>
				<h2 class="footer__h"><?php echo mi_t('Vizitează'); ?> <?php echo $e($museumName); ?></h2>
				<dl class="footer__visit">
					<div><dt><?php echo mi_t('Adresă'); ?></dt><dd><?php echo $e(mi_param($params, 'adresa')); ?></dd></div>
					<div><dt><?php echo mi_t('Program'); ?></dt><dd><?php echo $e(mi_param($params, 'program')); ?></dd></div>
					<div><dt><?php echo mi_t('Telefon'); ?></dt><dd><a href="<?php echo $e($telLink); ?>"><?php echo $e($telefon); ?></a></dd></div>
					<?php if ($email) : ?><div><dt>E-mail</dt><dd><a href="mailto:<?php echo $e($email); ?>"><?php echo $e($email); ?></a></dd></div><?php endif; ?>
				</dl>
				<div class="footer__social">
					<?php if ($params->get('facebook')) : ?><a href="<?php echo $e($params->get('facebook')); ?>" aria-label="<?php echo mi_t('Facebook'); ?>"><svg><use href="#i-fb"/></svg></a><?php endif; ?>
					<?php if ($params->get('youtube')) : ?><a href="<?php echo $e($params->get('youtube')); ?>" aria-label="YouTube"><svg><use href="#i-yt"/></svg></a><?php endif; ?>
				</div>
			</div>
			<?php if ($this->countModules('footer-1')) : ?>
				<div><jdoc:include type="modules" name="footer-1" style="none" headerLevel="4" /></div>
			<?php else : ?>
				<div>
					<h2 class="footer__h"><?php echo mi_t('Despre muzeu'); ?></h2>
					<ul><?php $linkList($despreLinks); ?></ul>
				</div>
			<?php endif; ?>
			<?php if ($this->countModules('footer-2')) : ?>
				<div><jdoc:include type="modules" name="footer-2" style="none" headerLevel="4" /></div>
			<?php else : ?>
				<div>
					<h2 class="footer__h"><?php echo mi_t('De interes public'); ?></h2>
					<ul><?php $linkList($publicLinks); ?></ul>
					<?php if ($salImg) : ?>
						<a class="footer__sal" href="<?php echo $e($salUrl); ?>" target="_blank" rel="noopener"><img src="<?php echo $e($salImg); ?>" width="201" height="50" style="width:201px" loading="lazy" decoding="async" alt="<?php echo $e(mi_t('Soluționarea alternativă a litigiilor (ANPC SAL)')); ?>"></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<?php if ($this->countModules('footer-3')) : ?>
				<div><jdoc:include type="modules" name="footer-3" style="none" headerLevel="4" /></div>
			<?php else : ?>
				<div class="footer__afcn">
					<p><strong><?php echo mi_t('Proiect cultural co-finanțat de Administrația Fondului Cultural Național.'); ?></strong></p>
					<p><?php echo mi_t('Proiectul nu reprezintă în mod necesar poziția Administrației Fondului Cultural Național. AFCN nu este responsabilă de conținutul proiectului sau de modul în care rezultatele proiectului pot fi folosite. Acestea sunt în întregime responsabilitatea beneficiarului finanțării.'); ?></p>
				</div>
			<?php endif; ?>
		</div>
		<div class="footer__bottom">
			<?php if ($identitate) : ?><p class="footer__id"><?php echo $e(implode(' · ', $identitate)); ?></p><?php endif; ?>
			<span>© <?php echo date('Y'); ?> <?php echo mi_t('Toate drepturile rezervate |'); ?> <?php echo $e($museumName); ?></span>
		</div>
	</div>
	<?php // numele mare doar ca decor: scris din CSS (::before), ca sa nu fie text de citit sau de verificat la contrast ?>
	<p class="footer__wordmark" aria-hidden="true" data-text="<?php echo $e($museumName); ?>"></p>
</footer>

<!--
  Panoul de accesibilitate (vezi initA11y din template.js). Optiunile urmaresc
  criteriile WCAG 2.1 nivel AA cerute de OUG 112/2018 si Legea 232/2022:
  marirea textului (1.4.4), contrastul (1.4.3), spatierea textului (1.4.12),
  oprirea animatiilor (2.2.2), focusul vizibil (2.4.7). Alegerile raman in browser.
-->
<?php // butonul fix de pe marginea stanga a ecranului; panoul se deschide langa el, ca o fereastra laterala ?>
<button type="button" class="a11y-tab" aria-expanded="false" aria-controls="a11y-panel" data-a11y-open aria-label="<?php echo mi_t('Accesibilitate'); ?>"><svg aria-hidden="true"><use href="#i-a11y"/></svg><span class="a11y-tab__txt" aria-hidden="true"><?php echo mi_t('Accesibilitate'); ?></span></button>
<div class="a11y-panel" id="a11y-panel" role="dialog" aria-modal="false" aria-labelledby="a11y-title" hidden>
	<div class="a11y-panel__head">
		<h2 id="a11y-title"><?php echo mi_t('Accesibilitate'); ?></h2>
		<button type="button" class="a11y-panel__close" data-a11y-close aria-label="<?php echo mi_t('Închide panoul de accesibilitate'); ?>"><svg aria-hidden="true"><use href="#i-x"/></svg></button>
	</div>
	<p class="a11y-panel__intro"><?php echo mi_t('Alegerile se păstrează în acest browser, pe toate paginile.'); ?></p>

	<div class="a11y-size">
		<span id="a11y-size-label"><?php echo mi_t('Mărimea textului'); ?></span>
		<div class="a11y-size__btns" role="group" aria-labelledby="a11y-size-label">
			<button type="button" data-a11y="dec" aria-label="<?php echo mi_t('Micșorează textul'); ?>">A−</button>
			<span class="a11y__size" data-a11y-size aria-live="polite">100%</span>
			<button type="button" data-a11y="inc" aria-label="<?php echo mi_t('Mărește textul'); ?>">A+</button>
		</div>
	</div>

	<div class="a11y-grid">
		<button type="button" class="a11y-opt" data-a11y="contrast" aria-pressed="false"><svg aria-hidden="true"><use href="#i-contrast"/></svg><?php echo mi_t('Contrast ridicat'); ?></button>
		<button type="button" class="a11y-opt" data-a11y="links" aria-pressed="false"><svg aria-hidden="true"><use href="#i-link"/></svg><?php echo mi_t('Subliniază linkurile'); ?></button>
		<button type="button" class="a11y-opt" data-a11y="readable" aria-pressed="false"><span class="a11y-opt__ic" aria-hidden="true"><?php echo mi_t('Aa'); ?></span><?php echo mi_t('Font ușor de citit'); ?></button>
		<button type="button" class="a11y-opt" data-a11y="spacing" aria-pressed="false"><span class="a11y-opt__ic" aria-hidden="true">↕</span><?php echo mi_t('Spațiere mărită'); ?></button>
		<button type="button" class="a11y-opt" data-a11y="motion" aria-pressed="false"><svg aria-hidden="true"><use href="#i-pause"/></svg><?php echo mi_t('Oprește animațiile'); ?></button>
		<button type="button" class="a11y-opt" data-a11y="cursor" aria-pressed="false"><span class="a11y-opt__ic" aria-hidden="true">➤</span><?php echo mi_t('Cursor mare'); ?></button>
		<button type="button" class="a11y-opt" data-a11y="guide" aria-pressed="false"><span class="a11y-opt__ic" aria-hidden="true">▭</span><?php echo mi_t('Ghid de citire'); ?></button>
		<button type="button" class="a11y-opt" data-a11y="focus" aria-pressed="false"><span class="a11y-opt__ic" aria-hidden="true">◎</span><?php echo mi_t('Evidențiază elementul activ'); ?></button>
		<button type="button" class="a11y-opt" data-a11y="gray" aria-pressed="false"><span class="a11y-opt__ic" aria-hidden="true">◐</span><?php echo mi_t('Tonuri de gri'); ?></button>
	</div>

	<div class="a11y-audio">
		<button type="button" class="btn a11y-audio__play" data-radio-start><svg aria-hidden="true"><use href="#i-sound"/></svg><?php echo mi_t('Citește pagina cu voce tare'); ?></button>
		<button type="button" class="a11y-opt a11y-opt--wide" data-a11y="autoread" aria-pressed="false"><?php echo mi_t('Pornește ghidul singur după 30 de secunde fără activitate (oprit, dacă nu îl alegi)'); ?></button>
	</div>

	<div class="a11y-panel__foot">
		<button type="button" class="link-arrow" data-a11y="reset"><svg aria-hidden="true"><use href="#i-reset"/></svg><?php echo mi_t('Resetează tot'); ?></button><?php if ($declUrl = $footerLink('accesibilitate')) : ?><a class="mi-a11y-decl" href="<?php echo $e($declUrl); ?>"><?php echo $e($lg('Declarație de accesibilitate')); ?></a><?php endif; ?>	</div>
</div>
<div class="reading-guide" aria-hidden="true"></div>

<!--
  Ghidul audio, ca un radio de epoca: citeste pagina in romana cu vocea
  browserului (fara servicii externe). Acul arata cat s-a citit.
  Porneste doar la apasare; pornirea singura dupa 30 de secunde fara activitate e o optiune din panou, oprita de la inceput (vezi initRadio).
  Sagetile sar la bucata de dinainte sau la cea care urmeaza.
-->
<div class="radio" data-radio hidden role="region" aria-label="<?php echo mi_t('Ghid audio'); ?>">
	<span class="radio__grille" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
	<div class="radio__info">
		<p class="radio__title"><?php echo mi_t('Povestea paginii'); ?></p>
		<p class="radio__now" data-radio-now aria-live="polite"></p>
		<div class="radio__dial" aria-hidden="true"><span class="radio__scale"></span><span class="radio__needle"></span></div>
	</div>
	<div class="radio__btns">
		<button type="button" class="radio__btn radio__btn--step" data-radio-prev aria-label="<?php echo mi_t('Citește ce e înainte'); ?>"><svg aria-hidden="true"><use href="#i-arrow"/></svg></button>
		<button type="button" class="radio__btn" data-radio-toggle aria-label="<?php echo mi_t('Pauză'); ?>"><svg aria-hidden="true"><use href="#i-pause2"/></svg></button>
		<button type="button" class="radio__btn radio__btn--speed" data-radio-speed aria-label="<?php echo mi_t('Viteza vocii: normală'); ?>">1×</button>
		<button type="button" class="radio__btn radio__btn--step" data-radio-next aria-label="<?php echo mi_t('Citește ce urmează'); ?>"><svg aria-hidden="true"><use href="#i-arrow"/></svg></button>
		<button type="button" class="radio__btn" data-radio-stop aria-label="<?php echo mi_t('Oprește și închide ghidul'); ?>"><svg aria-hidden="true"><use href="#i-stop"/></svg></button>
	</div>
</div>

<?php // butonul "Inapoi sus", apare dupa ce derulezi mai mult de un ecran (vezi initToTop) ?>
<a class="to-top" href="#top" data-to-top aria-label="<?php echo mi_t('Înapoi sus'); ?>" hidden><svg aria-hidden="true"><use href="#i-arrow"/></svg></a>

<?php
/*
  Asistentul „Întreabă muzeul”: butonul rotund din dreapta jos si fereastra de
  conversatie (antet cu semnul muzeului, mesajele ca bule, sugestii de intrebari,
  butoanele „du-ma acolo” sub raspuns, campul de intrebare). Vezi initAi din template.js.
*/
$aiItem = $params->get('asistentActiv', 0) ? $menu->getItems('alias', 'asistent', true) : null;
?>
<button class="ai-fab" type="button" aria-label="<?php echo mi_t('Întreabă muzeul'); ?>" aria-expanded="false" aria-controls="ai-panel">
	<span class="ai-fab__ic" aria-hidden="true"><svg class="ai-fab__chat"><use href="#i-chat"/></svg><svg class="ai-fab__x"><use href="#i-x"/></svg></span>
	<span class="ai-fab__txt"><?php echo mi_t('Întreabă muzeul'); ?></span>
</button>
<div class="ai-panel" id="ai-panel" role="dialog" aria-labelledby="ai-title">
	<div class="ai-head">
		<span class="ai-head__mark" aria-hidden="true"><?php require __DIR__ . '/partials/logo.php'; ?></span>
		<div class="ai-head__txt">
			<h3 id="ai-title"><?php echo mi_t('Asistentul muzeului'); ?></h3>
			<p class="ai-head__sub"><span class="ai-head__dot<?php echo $aiItem ? '' : ' is-off'; ?>" aria-hidden="true"></span><?php echo $aiItem ? mi_t('Asistent AI · răspunde din informațiile site-ului') : mi_t('în lucru'); ?></p>
		</div>
		<button class="ai-panel__close" type="button" aria-label="<?php echo mi_t('Închide'); ?>"><svg aria-hidden="true"><use href="#i-x"/></svg></button>
	</div>
	<?php if ($aiItem) : ?>
		<?php // asistentul raspunde din informatiile site-ului (vezi html/com_content/featured/asistent.php si initAi) ?>
		<div class="ai-panel__log" data-ai-log aria-live="polite">
			<div class="ai-msg ai-msg--bot"><div class="ai-msg__bubble"><?php echo mi_t('Bună! Sunt asistentul virtual al muzeului, un program de inteligență artificială. Răspund din informațiile de pe acest site: program, bilete, colecții, evenimente, istoria locului.'); ?></div></div>
			<div class="ai-chips" data-ai-chips>
				<?php foreach (['Când e deschis muzeul?', 'Există ștergare în colecție?', 'Vreau turul virtual al zonei de artă', 'Cât costă biletul?'] as $sugestie) : ?>
					<button type="button" class="ai-chip" data-ai-chip><?php echo mi_t($sugestie); ?></button>
				<?php endforeach; ?>
			</div>
		</div>
		<form class="ai-form" data-ai-form action="<?php echo $e(Route::_('index.php?Itemid=' . $aiItem->id)); ?>" method="post">
			<label class="sr-only" for="ai-q"><?php echo mi_t('Întrebarea ta'); ?></label>
			<input id="ai-q" name="intrebare" type="text" maxlength="400" placeholder="<?php echo mi_t('Scrie o întrebare…'); ?>" autocomplete="off" required>
			<input type="hidden" name="<?php echo Session::getFormToken(); ?>" value="1">
			<button class="ai-send" type="submit" aria-label="<?php echo mi_t('Trimite'); ?>"><svg aria-hidden="true"><use href="#i-arrow"/></svg></button>
		</form>
		<p class="ai-panel__note"><?php echo mi_t('Răspunsurile pot conține greșeli. Pentru siguranță, sunați la'); ?> <a href="<?php echo $e($telLink); ?>"><?php echo $e($telefon); ?></a>.</p>
	<?php else : ?>
		<?php // asistentul nu raspunde inca: spunem asta deschis, iar campul ramane oprit pana e gata ?>
		<div class="ai-panel__log">
			<div class="ai-msg ai-msg--bot"><div class="ai-msg__bubble"><?php echo mi_t('Asistentul virtual al muzeului este în lucru momentan și încă nu poate răspunde la întrebări. Până atunci, ne găsiți la'); ?> <a href="<?php echo $e($telLink); ?>"><?php echo $e($telefon); ?></a><?php if ($email = trim((string) $params->get('email', ''))) : ?> <?php echo mi_t('sau la'); ?> <a href="mailto:<?php echo $e($email); ?>"><?php echo $e($email); ?></a><?php endif; ?>.</div></div>
		</div>
		<form class="ai-form" aria-disabled="true"><label class="sr-only" for="ai-q"><?php echo mi_t('Întrebarea ta (indisponibil momentan)'); ?></label><input id="ai-q" type="text" placeholder="<?php echo mi_t('În curând puteți întreba aici'); ?>" disabled><button class="ai-send" type="submit" disabled aria-label="<?php echo mi_t('Trimite'); ?>"><svg aria-hidden="true"><use href="#i-arrow"/></svg></button></form>
	<?php endif; ?>
</div>

<jdoc:include type="modules" name="debug" style="none" />
</body>
</html>
