<?php
/*
  Panoul muzeului (aspect separat al articolului "Panoul muzeului")

  Pagina de lucru a muzeului, pe site, fara administrarea Joomla:
    - daca nu esti autentificat: formularul de autentificare
    - daca esti: butoanele "Adaugă un eveniment / o știre / o poveste / obiectul
      lunii / un anunț", ultimele articole din fiecare categorie cu "Modifică"
      si linkul spre administrarea completa
  Formularele sunt elementele de meniu ascunse adauga-eveniment, adauga-stire...
  (le face unelte/pagini-noi-2.php). Ce se salveaza intra imediat in baza de date.
  Pagina nu apare in Google (noindex).
*/

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;

/** @var \Joomla\Component\Content\Site\View\Article\HtmlView $this */

$app = Factory::getApplication();
$app->set('muzeulianca.ownHead', true);
$this->getDocument()->setMetaData('robots', 'noindex, nofollow');

$e     = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$user  = $app->getIdentity();
$menu  = $app->getMenu();
$db    = Factory::getContainer()->get(DatabaseInterface::class);
$aici  = Uri::getInstance()->toString(['path', 'query']);
// adresa completa (cu http://...): Joomla accepta ca adresa de intoarcere doar o adresa completa a site-ului
$aiciComplet = Uri::getInstance()->toString(['scheme', 'host', 'port', 'path']);
$link  = static fn (string $alias) => ($m = $menu->getItems('alias', $alias, true)) ? Route::_('index.php?Itemid=' . $m->id) : '';

/*
  Butoanele de langa fiecare articol: Publică (o ciorna), Ascunde (scoate de pe
  site, ramane ciorna) si Șterge (il muta la gunoi; din administrarea Joomla se
  poate recupera). Se folosesc functiile Joomla, ca sa se actualizeze si cautarea.
*/
$input = $app->getInput();
if (!$user->guest && $input->getMethod() === 'POST' && ($act = $input->getCmd('pm_actiune'))) {
	$id      = $input->getInt('pm_id');
	$stari   = ['publica' => 1, 'ascunde' => 0, 'sterge' => -2];
	$mesaj   = ['publica' => 'Gata, articolul se vede acum pe site.', 'ascunde' => 'Articolul nu se mai vede pe site; l-am păstrat ca ciornă.', 'sterge' => 'Articolul a fost șters (mutat la gunoi). Dacă a fost o greșeală, administratorul îl poate recupera.'];
	$voie    = $user->authorise('core.edit.state', 'com_content.article.' . $id) || $user->authorise('core.edit.state', 'com_content');
	if (!Session::checkToken() || !isset($stari[$act]) || !$id) {
		$app->enqueueMessage('Ceva nu a mers. Reîncărcați pagina și încercați din nou.', 'warning');
	} elseif (!$voie) {
		$app->enqueueMessage('Contul dumneavoastră nu are voie să facă asta. Cereți ajutorul administratorului site-ului.', 'warning');
	} else {
		$model = $app->bootComponent('com_content')->getMVCFactory()->createModel('Article', 'Administrator', ['ignore_request' => true]);
		$pks   = [$id];
		if ($model && $model->publish($pks, $stari[$act])) {
			$app->enqueueMessage($mesaj[$act], 'message');
		} else {
			$app->enqueueMessage('Nu s-a putut face schimbarea. Încercați din nou.', 'warning');
		}
	}
	$app->redirect(Route::_('index.php?Itemid=' . ($menu->getActive()->id ?? 0), false));
}

// ce poate adauga muzeul: butonul, categoria si o explicatie scurta
$tipuri = [
	['adauga-eveniment', 'Un eveniment', 'evenimente', 'Expoziții, lecții, lansări, sărbători. Cu data lui, apare la „Luna aceasta” și pe Acasă.'],
	['adauga-stire', 'O știre', 'stiri', 'Vești din viața muzeului. Apar în „Gazeta muzeului”.'],
	['adauga-obiect', 'Obiectul lunii', 'obiectul-lunii', 'Un obiect, o poză bună și cam 150 de cuvinte. Cel mai nou apare singur pe Acasă.'],
	['adauga-poveste', 'O poveste a locului', 'articole-istorice', 'Amintiri, scrisori, interviuri. Apar la Povești ale locului.'],
	['adauga-anunt', 'Un anunț', 'anunturi', 'Un rând scurt care trece prin banda de anunțuri de pe Acasă.'],
];

// ultimele articole dintr-o categorie, cu linkul de modificare
$ultimele = static function (string $alias) use ($db): array {
	$q = $db->getQuery(true)
		->select('a.id, a.title, a.state, a.modified, a.created')
		->from('#__content AS a')
		->join('INNER', '#__categories AS c ON c.id = a.catid')
		->where('c.alias = ' . $db->quote($alias))
		->where('a.state IN (0, 1)')
		->order('a.created DESC');

	return $db->setQuery($q, 0, 4)->loadObjectList() ?: [];
};
$luni = ['ian.', 'feb.', 'mar.', 'apr.', 'mai', 'iun.', 'iul.', 'aug.', 'sept.', 'oct.', 'nov.', 'dec.'];
$zi   = static function ($d) use ($luni) {
	$t = Factory::getDate($d);

	return $t->format('j') . ' ' . $luni[(int) $t->format('n') - 1] . ' ' . $t->format('Y');
};
?>
<div class="pm">
	<?php if (!$user->guest) : ?>
	<header class="evp-head pm-head">
		<div class="wrap">
			<p class="eyebrow">Pagina de lucru</p>
			<h1 class="evp-head__title evp-head__title--long"><span>Panoul muzeului</span></h1>
			<p class="hand-note" aria-hidden="true">tot ce e nou la muzeu, pus pe site din câteva clicuri</p>
		</div>
	</header>
	<?php endif; ?>

	<div class="wrap">
		<?php if ($user->guest) : ?>
			<?php // intrarea, cu contul de administrator al site-ului (vezi partials/panou-login.php) ?>
			<?php require JPATH_THEMES . '/' . $app->getTemplate() . '/partials/panou-login.php'; ?>
		<?php else : ?>
			<section aria-labelledby="pm-add">
				<h2 id="pm-add" class="pm-title">Ce adăugați azi?</h2>
				<ol class="pm-how">
					<li><strong>Alegeți</strong> mai jos ce vreți să adăugați.</li>
					<li><strong>Completați</strong> pașii din pagina care se deschide, de sus în jos.</li>
					<li><strong>Apăsați „Salvează”.</strong> Gata: apare pe site.</li>
				</ol>
				<ul class="pm-tiles">
					<?php foreach ($tipuri as $k => [$alias, $nume, $cat, $text]) : ?>
						<?php if ($url = $link($alias)) : ?>
							<li class="reveal" style="--d:<?php echo $k; ?>">
								<a class="pm-tile" href="<?php echo $e($url); ?>">
									<span class="pm-tile__plus" aria-hidden="true">+</span>
									<span class="pm-tile__name"><?php echo $e($nume); ?></span>
									<span class="pm-tile__text"><?php echo $e($text); ?></span>
								</a>
							</li>
						<?php endif; ?>
					<?php endforeach; ?>
				</ul>
			</section>

			<section class="pm-recent" aria-labelledby="pm-recent">
				<h2 id="pm-recent" class="pm-title">Adăugate recent</h2>
				<div class="pm-cols">
					<?php foreach ($tipuri as [$alias, $nume, $cat]) : ?>
						<?php $lista = $ultimele($cat); ?>
						<div class="pm-card">
							<h3><?php echo $e($nume); ?></h3>
							<?php if ($lista) : ?>
								<ul class="pm-list">
									<?php foreach ($lista as $a) : ?>
										<li>
											<span class="pm-list__title"><?php echo $e($a->title); ?><?php echo (int) $a->state === 0 ? ' <em class="pm-draft">ciornă, nu se vede pe site</em>' : ' <em class="pm-live">pe site</em>'; ?></span>
											<span class="pm-list__meta"><?php echo $e($zi($a->created)); ?></span>
											<span class="pm-list__btns">
												<?php // Route::_(..., false): adresa fara &amp;, o escapam o singura data cu $e ?>
												<a class="pm-btn" href="<?php echo $e(Route::_('index.php?option=com_content&task=article.edit&a_id=' . (int) $a->id . '&Itemid=' . (int) ($menu->getActive()->id ?? 0) . '&return=' . base64_encode($aiciComplet), false)); ?>">Modifică</a>
												<form method="post" action="<?php echo $e($aici); ?>">
													<input type="hidden" name="pm_id" value="<?php echo (int) $a->id; ?>">
													<?php echo HTMLHelper::_('form.token'); ?>
													<?php if ((int) $a->state === 0) : ?>
														<button class="pm-btn pm-btn--ok" type="submit" name="pm_actiune" value="publica">Publică</button>
													<?php else : ?>
														<button class="pm-btn" type="submit" name="pm_actiune" value="ascunde">Ascunde</button>
													<?php endif; ?>
													<button class="pm-btn pm-btn--del" type="submit" name="pm_actiune" value="sterge" data-pm-confirm="Sigur ștergeți „<?php echo $e($a->title); ?>”? Nu se va mai vedea pe site.">Șterge</button>
												</form>
											</span>
										</li>
									<?php endforeach; ?>
								</ul>
							<?php else : ?>
								<p class="pm-help">Nimic încă.</p>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</section>

			<section class="pm-card pm-info">
				<h2>Bine de știut</h2>
				<ul>
					<li>Ce salvați ca „Publicat” apare pe site imediat: în pagina lui, în căutare, la ghidul audio și în informațiile pentru asistentul muzeului.</li>
					<li>Fotografiile cu copii care se recunosc se publică doar cu acordul scris al părinților.</li>
					<li>Pentru tot restul (meniuri, pagini fixe, setările temei, utilizatori) folosiți <a href="<?php echo $e(Uri::root() . 'administrator/'); ?>">administrarea completă Joomla</a>.</li>
				</ul>
			</section>
		<?php endif; ?>
	</div>
</div>
<script>
/*
  "Șterge" cere o confirmare chiar pe pagina (nu fereastra browserului, care in
  unele browsere nu apare): la primul clic butonul intreaba, la al doilea sterge.
  Daca nu mai apasati in 6 secunde, butonul revine la "Șterge".
*/
document.querySelectorAll('[data-pm-confirm]').forEach(function (b) {
  var timer = null;
  b.addEventListener('click', function (e) {
    if (b.classList.contains('is-sure')) return;
    e.preventDefault();
    b.classList.add('is-sure');
    b.textContent = 'Sigur? Apăsați din nou ca să ștergeți';
    b.setAttribute('aria-live', 'polite');
    clearTimeout(timer);
    timer = setTimeout(function () { b.classList.remove('is-sure'); b.textContent = 'Șterge'; }, 6000);
  });
});
</script>
