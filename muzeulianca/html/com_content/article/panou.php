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

/*
  Traducerile facute de browser (js/traducere.js, traducatorul inclus in Google Chrome): pagina
  le primeste si le pune in #__muzeu_traduceri, ca site-ul sa arate articolul in celelalte limbi.
  Se primeste doar traducerea textului romanesc de acum (md5 la fel ca in baza de date) si doar
  de la un cont care are voie sa modifice articolul. Fara serviciu extern, fara cheie.
*/
$limbiSite = ['en', 'fr', 'de', 'es'];
// raman in romana: paginile legale (cu nota lor), cartea Muzeul pe scurt si albumul (titlul e in dictionar)
$faraTraducere = ['confidentialitate', 'accesibilitate', 'termeni-utilizare', 'panoul-muzeului', 'muzeul-pe-scurt', 'albumul-aniversar'];
if (!$user->guest && $input->getMethod() === 'POST' && $input->post->getString('pm_traduceri', '') !== '') {
	$raspuns = ['ok' => 0];
	if (Session::checkToken()) {
		$lista = json_decode($input->post->getRaw('pm_traduceri', ''), true);
		$filtru = \Joomla\CMS\Filter\InputFilter::getInstance([], [], 1, 1);
		foreach (is_array($lista) ? array_slice($lista, 0, 60) : [] as $t) {
			$id   = (int) ($t['id'] ?? 0);
			$camp = (string) ($t['camp'] ?? '');
			$l    = (string) ($t['limba'] ?? '');
			if (!$id || !in_array($camp, ['title', 'introtext', 'fulltext'], true) || !in_array($l, $limbiSite, true)
				|| !($user->authorise('core.edit', 'com_content.article.' . $id) || $user->authorise('core.edit.own', 'com_content.article.' . $id) || $user->authorise('core.edit', 'com_content'))) {
				continue;
			}
			$sursa = (string) $db->setQuery('SELECT ' . $db->quoteName($camp) . ' FROM #__content WHERE id = ' . $id)->loadResult();
			if (md5($sursa) !== (string) ($t['sursa'] ?? '')) {
				continue; // textul s-a schimbat intre timp: se traduce din nou data viitoare
			}
			$text = $camp === 'title' ? trim(strip_tags((string) ($t['text'] ?? ''))) : $filtru->clean((string) ($t['text'] ?? ''), 'html');
			$db->setQuery('INSERT INTO #__muzeu_traduceri (tip, item_id, limba, camp, text, sursa_hash, modificat) VALUES ('
				. implode(', ', [$db->quote('articol'), $id, $db->quote($l), $db->quote($camp), $db->quote($text), $db->quote(md5($sursa)), $db->quote(Factory::getDate()->toSql())])
				. ') ON DUPLICATE KEY UPDATE text = VALUES(text), sursa_hash = VALUES(sursa_hash), modificat = VALUES(modificat)')->execute();
			$raspuns['ok']++;
		}
	}
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode($raspuns);
	$app->close();
}

// ce poate adauga muzeul: butonul, categoria si o explicatie scurta
$tipuri = [
	['adauga-eveniment', 'Un eveniment', 'evenimente', 'Expoziții, lecții, lansări, sărbători. Cu data lui, apare la „Luna aceasta” și pe Acasă.'],
	['adauga-stire', 'O știre', 'stiri', 'Vești din viața muzeului. Apar în „Gazeta muzeului”.'],
	['adauga-obiect', 'Obiectul lunii', 'obiectul-lunii', 'Un obiect, o poză bună și cam 150 de cuvinte. Cel mai nou apare singur pe Acasă.'],
	['adauga-poveste', 'O poveste a locului', 'articole-istorice', 'Amintiri, scrisori, interviuri. Apar la Povești ale locului.'],
	['adauga-anunt', 'Un anunț', 'anunturi', 'Un rând scurt care trece prin banda de anunțuri de pe Acasă.'],
];

/*
  Ghidul panoului (partials/ghid-panou.php): omul scrie ce vrea sa faca, ghidul raspunde cu
  textul si cu butoanele potrivite (formularul de adaugare, Modifică, Ascunde/Publică, Șterge).
  Raspunsul e JSON, cerut de scriptul de jos al paginii.
*/
if (!$user->guest && $input->getMethod() === 'POST' && $input->post->getString('pm_ghid', '') !== '') {
	$raspuns = ['text' => 'Ceva nu a mers. Reîncărcați pagina și încercați din nou.', 'butoane' => [], 'articole' => []];
	if (Session::checkToken()) {
		$cats  = array_map(static fn ($t) => $db->quote($t[2]), $tipuri);
		$rows  = $db->setQuery('SELECT a.id, a.title, a.introtext, a.state, c.alias AS cat FROM #__content AS a INNER JOIN #__categories AS c ON c.id = a.catid'
			. ' WHERE a.state IN (0, 1) AND c.alias IN (' . implode(',', $cats) . ') ORDER BY a.created DESC')->loadObjectList() ?: [];
		$articole = array_map(static fn ($r) => ['id' => (int) $r->id, 'title' => (string) $r->title, 'text' => (string) $r->introtext, 'state' => (int) $r->state, 'cat' => (string) $r->cat], $rows);
		$ghid = require JPATH_THEMES . '/' . $app->getTemplate() . '/partials/ghid-panou.php';
		$r    = $ghid(mb_substr($input->post->getString('pm_ghid', ''), 0, 300), $articole, $tipuri);
		$raspuns = ['text' => $r['text'], 'actiune' => $r['actiune'], 'butoane' => [], 'articole' => []];
		$panouItem = (int) ($menu->getActive()->id ?? 0);
		// adaugarea: butonul tipului spus, sau toate tipurile
		if ($r['actiune'] === 'adauga' || (!$r['gasite'] && $r['actiune'] === 'cauta')) {
			foreach ($tipuri as [$alias, $nume, $cat]) {
				if (($r['tip'] === '' || $r['tip'] === $cat) && ($url = $link($alias))) {
					$raspuns['butoane'][] = ['eticheta' => 'Adaugă: ' . mb_strtolower($nume), 'url' => $url];
				}
			}
		}
		$numeCat = [];
		foreach ($tipuri as [$alias, $nume, $cat]) {
			$numeCat[$cat] = $nume;
		}
		foreach ($r['gasite'] as $id) {
			foreach ($articole as $a) {
				if ($a['id'] === $id) {
					$raspuns['articole'][] = [
						'id' => $id, 'titlu' => $a['title'], 'publicat' => $a['state'] === 1, 'tip' => $numeCat[$a['cat']] ?? '',
						'modifica' => Route::_('index.php?option=com_content&task=article.edit&a_id=' . $id . '&Itemid=' . $panouItem . '&return=' . base64_encode($aiciComplet), false),
					];
				}
			}
		}
	}
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode($raspuns, JSON_UNESCAPED_UNICODE);
	$app->close();
}

/*
  Articolele publicate care inca nu au traducerea textului de acum in toate limbile (dupa o
  salvare, sau cele vechi schimbate): scriptul de jos le traduce in browser (Chrome) si le trimite
  inapoi. Cate 3 o data, cele modificate de curand intai. Paginile legale raman in romana.
*/
$deTradus = [];
if (!$user->guest) {
	$fac = [];
	foreach ($db->setQuery("SELECT item_id, limba, camp, sursa_hash FROM #__muzeu_traduceri WHERE tip = 'articol'")->loadObjectList() ?: [] as $t) {
		$fac[$t->item_id . ':' . $t->limba . ':' . $t->camp] = $t->sursa_hash;
	}
	$q = $db->getQuery(true)
		->select('id, title, introtext, `fulltext`')
		->from('#__content')
		->where('state = 1')
		->where('alias NOT IN (' . implode(',', array_map([$db, 'quote'], $faraTraducere)) . ')')
		->order('modified DESC');
	foreach ($db->setQuery($q)->loadObjectList() ?: [] as $a) {
		$lipsa = [];
		foreach (['title', 'introtext', 'fulltext'] as $c) {
			if (trim((string) $a->$c) === '') {
				continue;
			}
			foreach ($limbiSite as $l) {
				if (($fac[$a->id . ':' . $l . ':' . $c] ?? '') !== md5((string) $a->$c)) {
					$lipsa[$c][] = $l;
				}
			}
		}
		if ($lipsa) {
			$camp = [];
			foreach ($lipsa as $c => $ls) {
				$camp[] = ['camp' => $c, 'limbi' => $ls, 'text' => (string) $a->$c, 'sursa' => md5((string) $a->$c)];
			}
			$deTradus[] = ['id' => (int) $a->id, 'titlu' => (string) $a->title, 'campuri' => $camp];
		}
		if (count($deTradus) >= 3) {
			break;
		}
	}
}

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
			<?php
			$wa = $this->getDocument()->getWebAssetManager();
			$wa->registerAndUseScript('template.muzeulianca.traducere', 'media/templates/site/muzeulianca/js/traducere.js', ['version' => (string) @filemtime(JPATH_ROOT . '/media/templates/site/muzeulianca/js/traducere.js')], ['defer' => true]);
			?>
			<section class="pm-ghid" aria-labelledby="pm-ghid-t" data-pm-ghid data-token="<?php echo $e(Session::getFormToken()); ?>" data-aici="<?php echo $e($aici); ?>">
				<h2 id="pm-ghid-t" class="pm-title">Ce vreți să faceți?</h2>
				<p class="pm-help">Scrieți simplu, ca unui coleg. Vă arăt unde să apăsați.</p>
				<form class="pm-ghid__form" data-pm-ghid-form>
					<label class="visually-hidden" for="pm-ghid-q">Ce vreți să faceți?</label>
					<input class="pm-input pm-input--big" id="pm-ghid-q" type="text" maxlength="300" autocomplete="off" placeholder="de exemplu: adaug o expoziție pe 12 decembrie">
					<button class="btn" type="submit">Arată-mi <svg aria-hidden="true"><use href="#i-arrow"/></svg></button>
				</form>
				<ul class="pm-ghid__ex">
					<?php foreach (['adaug o expoziție pe 12 decembrie', 'modific știrea despre căruță', 'pun o știre nouă', 'ascund evenimentul Stejari pentru eroi'] as $ex) : ?>
						<li><button type="button" class="pm-link" data-pm-ghid-ex><?php echo $e($ex); ?></button></li>
					<?php endforeach; ?>
				</ul>
				<div class="pm-ghid__raspuns" data-pm-ghid-raspuns aria-live="polite" hidden></div>
			</section>

			<section class="pm-card pm-traduceri" data-pm-traduceri data-token="<?php echo $e(Session::getFormToken()); ?>" data-aici="<?php echo $e($aici); ?>" data-lista="<?php echo $e(json_encode($deTradus, JSON_UNESCAPED_UNICODE)); ?>"<?php echo $deTradus ? '' : ' hidden'; ?>>
				<h2>Traducerea în celelalte limbi</h2>
				<p class="pm-help" data-pm-tr-text>Articolele salvate se traduc automat în engleză, franceză, germană și spaniolă, direct în browser (Google Chrome), fără alt program.</p>
				<ul class="pm-tr-lista" data-pm-tr-lista></ul>
				<button type="button" class="btn" data-pm-tr-start hidden>Traduce acum</button>
			</section>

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

/*
  Ghidul panoului: intrebarea pleaca la pagina (pm_ghid), raspunsul vine cu textul si
  butoanele. Ștergerea cere confirmare tot pe pagina, ca butoanele din „Adăugate recent”.
*/
(function () {
  var box = document.querySelector('[data-pm-ghid]');
  if (!box) return;
  var form = box.querySelector('[data-pm-ghid-form]');
  var q = box.querySelector('#pm-ghid-q');
  var out = box.querySelector('[data-pm-ghid-raspuns]');
  var token = box.getAttribute('data-token');
  var aici = box.getAttribute('data-aici');
  var el = function (tag, cls, text) { var x = document.createElement(tag); if (cls) x.className = cls; if (text != null) x.textContent = text; return x; };
  // un buton care trimite actiunea panoului (publica / ascunde / sterge) pentru un articol
  var actiune = function (id, act, eticheta, titlu) {
    var f = el('form');
    f.method = 'post';
    f.action = aici;
    f.style.display = 'inline';
    [['pm_id', id], ['pm_actiune', act], [token, '1']].forEach(function (p) {
      var i = el('input'); i.type = 'hidden'; i.name = p[0]; i.value = p[1]; f.appendChild(i);
    });
    var b = el('button', 'pm-btn' + (act === 'sterge' ? ' pm-btn--del' : act === 'publica' ? ' pm-btn--ok' : ''), eticheta);
    b.type = 'submit';
    if (act === 'sterge') {
      var timer = null;
      b.addEventListener('click', function (e) {
        if (b.classList.contains('is-sure')) return;
        e.preventDefault();
        b.classList.add('is-sure');
        b.textContent = 'Sigur ștergeți „' + titlu + '”? Apăsați din nou';
        clearTimeout(timer);
        timer = setTimeout(function () { b.classList.remove('is-sure'); b.textContent = eticheta; }, 6000);
      });
    }
    f.appendChild(b);
    return f;
  };
  var arata = function (r) {
    out.innerHTML = '';
    out.appendChild(el('p', 'pm-ghid__text', r.text));
    if (r.butoane && r.butoane.length) {
      var p = el('p', 'pm-ghid__btns');
      r.butoane.forEach(function (b) { var a = el('a', 'btn', b.eticheta); a.href = b.url; p.appendChild(a); });
      out.appendChild(p);
    }
    if (r.articole && r.articole.length) {
      var ul = el('ul', 'pm-list pm-ghid__lista');
      r.articole.forEach(function (a) {
        var li = el('li');
        var t = el('span', 'pm-list__title', a.titlu + ' ');
        t.appendChild(el('em', a.publicat ? 'pm-live' : 'pm-draft', a.publicat ? 'pe site' : 'ciornă, nu se vede pe site'));
        li.appendChild(t);
        li.appendChild(el('span', 'pm-list__meta', a.tip));
        var btns = el('span', 'pm-list__btns');
        var m = el('a', 'pm-btn' + (r.actiune === 'modifica' ? ' pm-btn--ok' : ''), 'Modifică'); m.href = a.modifica; btns.appendChild(m);
        btns.appendChild(a.publicat ? actiune(a.id, 'ascunde', 'Ascunde') : actiune(a.id, 'publica', 'Publică'));
        btns.appendChild(actiune(a.id, 'sterge', 'Șterge', a.titlu));
        li.appendChild(btns);
        ul.appendChild(li);
      });
      out.appendChild(ul);
    }
    out.hidden = false;
  };
  var intreaba = function () {
    var text = q.value.trim();
    if (!text) { q.focus(); return; }
    out.hidden = false;
    out.textContent = 'Caut…';
    var date = new FormData();
    date.append('pm_ghid', text);
    date.append(token, '1');
    fetch(aici, { method: 'POST', body: date, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(arata)
      .catch(function () { out.textContent = 'Nu am putut răspunde acum. Reîncărcați pagina și încercați din nou.'; });
  };
  form.addEventListener('submit', function (e) { e.preventDefault(); intreaba(); });
  box.querySelectorAll('[data-pm-ghid-ex]').forEach(function (b) {
    b.addEventListener('click', function () { q.value = b.textContent; intreaba(); });
  });
})();

/*
  Traducerea articolelor salvate, in browser (js/traducere.js, Google Chrome): fiecare camp
  (titlu, text) in fiecare limba lipsa, apoi trimis paginii (pm_traduceri). Daca modelele
  limbilor trebuie descarcate prima data, Chrome cere un clic: butonul „Traduce acum”.
*/
// js/traducere.js e incarcat cu defer: pornim dupa ce s-a incarcat pagina
document.addEventListener('DOMContentLoaded', function () {
  var box = document.querySelector('[data-pm-traduceri]');
  if (!box) return;
  var lista = JSON.parse(box.getAttribute('data-lista') || '[]');
  if (!lista.length) return;
  var ul = box.querySelector('[data-pm-tr-lista]');
  var info = box.querySelector('[data-pm-tr-text]');
  var start = box.querySelector('[data-pm-tr-start]');
  var nume = { en: 'engleză', fr: 'franceză', de: 'germană', es: 'spaniolă' };
  var randuri = lista.map(function (a) {
    var li = document.createElement('li');
    li.textContent = a.titlu + ': ';
    var s = document.createElement('span');
    s.className = 'pm-tr-stare';
    s.textContent = 'de tradus';
    li.appendChild(s);
    ul.appendChild(li);
    return s;
  });
  var porneste = function () {
    start.hidden = true;
    info.textContent = 'Se traduce, direct în browser. Puteți lucra mai departe; nu închideți pagina până nu scrie „gata” la fiecare.';
    var lant = Promise.resolve();
    lista.forEach(function (a, k) {
      lant = lant.then(function () {
        var trimise = [];
        var pasi = Promise.resolve();
        a.campuri.forEach(function (c) {
          c.limbi.forEach(function (l) {
            pasi = pasi.then(function () {
              randuri[k].textContent = 'se traduce în ' + nume[l] + '…';
              return (c.camp === 'title' ? MiTraduce.text(c.text, l) : MiTraduce.html(c.text, l)).then(function (t) {
                trimise.push({ id: a.id, camp: c.camp, limba: l, sursa: c.sursa, text: t });
              });
            });
          });
        });
        return pasi.then(function () {
          var date = new FormData();
          date.append('pm_traduceri', JSON.stringify(trimise));
          date.append(box.getAttribute('data-token'), '1');
          return fetch(box.getAttribute('data-aici'), { method: 'POST', body: date, credentials: 'same-origin' }).then(function (r) { return r.json(); });
        }).then(function (r) {
          randuri[k].textContent = r && r.ok ? 'gata, se vede pe site în toate limbile' : 'nu s-a putut salva; se reîncearcă data viitoare';
        }, function () {
          randuri[k].textContent = 'nu s-a putut traduce acum; se reîncearcă data viitoare';
        });
      });
    });
    lant.then(function () { info.textContent = 'Traducerile sunt pe site. Sunt traduceri automate: pe site apare o notă care spune asta.'; });
  };
  if (!window.MiTraduce || !MiTraduce.exista()) {
    info.textContent = 'Traducerea automată se face în Google Chrome (versiunea 138 sau mai nouă). Deschideți panoul în Chrome și articolele de mai jos se vor traduce singure. Până atunci, pe site apar în română.';
    return;
  }
  Promise.all(MiTraduce.limbi.map(MiTraduce.stare)).then(function (st) {
    if (st.indexOf('unavailable') !== -1) {
      info.textContent = 'Acest browser nu poate traduce din română. Deschideți panoul în Google Chrome (versiunea 138 sau mai nouă).';
      return;
    }
    if (st.every(function (s) { return s === 'available'; })) { porneste(); return; }
    // prima data: Chrome descarca limbile, dar doar dupa un clic
    info.textContent = 'Prima dată, Chrome trebuie să descarce limbile (o singură dată, câteva minute). Apăsați butonul de mai jos.';
    start.hidden = false;
    start.addEventListener('click', function () {
      start.disabled = true;
      info.textContent = 'Se descarcă limbile în Chrome…';
      MiTraduce.pregateste(MiTraduce.limbi, function (l, p) {
        info.textContent = 'Se descarcă limba ' + nume[l] + ': ' + Math.round(p * 100) + '%';
      }).then(porneste, function () {
        start.disabled = false;
        info.textContent = 'Limbile nu s-au putut descărca acum. Încercați din nou mai târziu.';
      });
    }, { once: true });
  });
});
</script>
