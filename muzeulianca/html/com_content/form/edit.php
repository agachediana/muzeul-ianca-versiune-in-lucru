<?php
/*
  Formularul din Panoul muzeului: un articol nou (eveniment, știre, poveste,
  obiectul lunii, anunț) sau modificarea unuia existent.

  Gandit pentru cineva care nu a mai folosit un site: pasi numerotati, cate
  o intrebare simpla pe rand, exemple sub fiecare camp.
    1. titlul   2. textul   3. data (doar la evenimente) sau scanarea 3D
    (doar la obiectul lunii)   4. poza, aleasa din calculator   5. publicat sau ciorna
  Data si poza au campuri obisnuite ale browserului (calendar, buton de fisier);
  scriptul de jos le pune in campurile Joomla inainte de salvare. Poza se
  micsoreaza in browser si se incarca in images/muzeu/panou/.
  Ce se salveaza intra imediat in baza de date (site, cautare, ghid audio, asistent).
*/

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;

/** @var \Joomla\Component\Content\Site\View\Form\HtmlView $this */

$app = Factory::getApplication();
$app->set('muzeulianca.ownHead', true);

$wa = $this->getDocument()->getWebAssetManager();
$wa->useScript('keepalive')->useScript('form.validate')->useScript('com_content.form-edit');

$e      = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$params = $this->state->get('params');
$nou    = empty($this->item->id);

// categoria articolului (din butonul ales in panou sau a articolului modificat)
$catid = (int) ($this->form->getValue('catid') ?: $params->get('catid'));
$db    = Factory::getContainer()->get(DatabaseInterface::class);
$cat   = $catid ? $db->setQuery('SELECT alias, title FROM #__categories WHERE id = ' . $catid)->loadObject() : null;
$alias = $cat->alias ?? '';
$tipuri = [
	'evenimente'        => ['un eveniment', 'Cum se numește evenimentul?', 'De exemplu: „Ziua Eroilor la Muzeul Ianca”', 'Ce se întâmplă, pentru cine, cine vine, dacă intrarea e liberă.'],
	'stiri'             => ['o știre', 'Care e vestea, pe scurt?', 'De exemplu: „Muzeul a primit o donație de costume populare”', 'Spuneți vestea în prima frază, apoi detaliile.'],
	'articole-istorice' => ['o poveste a locului', 'Cum se numește povestea?', 'De exemplu: „Amintiri de la prima școală din Ianca”', 'Povestea, amintirea sau prezentarea interviului.'],
	'obiectul-lunii'    => ['obiectul lunii', 'Cum se numește obiectul?', 'De exemplu: „Ie cu cusătură neagră”', 'În jur de 150 de cuvinte: ce este, de unde vine, ce poveste are.'],
	'anunturi'          => ['un anunț', 'Ce anunțați?', 'De exemplu: „Muzeul este închis pe 1 decembrie”', 'Detaliile anunțului (opțional).'],
];
$tip   = $tipuri[$alias] ?? ['o pagină', 'Titlul paginii', '', 'Textul paginii.'];
$pas   = 0;

// valorile de acum (la modificare): data, poza, starea
$campuri = (array) ($this->form->getValue('com_fields') ?? []);
$dataEv  = (string) ($campuri['data-eveniment'] ?? '');
$dataSf  = (string) ($campuri['data-sfarsit'] ?? '');
$doarLuna = (string) ($campuri['doar-luna'] ?? '0') === '1';
$imgs    = (array) ($this->form->getValue('images') ?? []);
$poza    = (string) ($imgs['image_intro'] ?? '');
$pozaUrl = $poza !== '' ? Uri::root(true) . '/' . ltrim(HTMLHelper::_('cleanImageURL', $poza)->url, '/') : '';
$pozaAlt = (string) ($imgs['image_intro_alt'] ?? '');
$stare   = $nou ? 1 : (int) $this->form->getValue('state');
$titlu   = (string) $this->form->getValue('title');

// adresa pentru incarcarea pozei (managerul de fisiere al Joomla, folderul muzeu/panou)
$upload = Route::_('index.php?option=com_media&task=api.files&format=json&mediatypes=0&path=local-images:/muzeu/panou', false);
?>
<div class="pm">
	<header class="evp-head pm-head">
		<div class="wrap">
			<p class="eyebrow">Panoul muzeului</p>
			<h1 class="evp-head__title evp-head__title--long"><span><?php echo $e(($nou ? 'Adaugă ' : 'Modifică ') . $tip[0]); ?></span></h1>
			<p class="pm-lead">Completați pașii de mai jos, de sus în jos. Câmpurile cu <span class="pm-req">*</span> sunt obligatorii; restul le puteți lăsa goale.</p>
		</div>
	</header>

	<div class="wrap">
		<form action="<?php echo Route::_('index.php'); ?>" method="post" name="adminForm" id="adminForm" class="form-validate pm-form" data-pm-form data-upload="<?php echo $e($upload); ?>" data-token="<?php echo $e(Session::getFormToken()); ?>">
			<input type="hidden" name="jform[catid]" value="<?php echo $catid; ?>">

			<section class="pm-step">
				<p class="pm-step__nr"><?php echo ++$pas; ?></p>
				<div class="pm-step__body">
					<label class="pm-step__q" for="jform_title"><?php echo $e($tip[1]); ?> <span class="pm-req">*</span></label>
					<input class="pm-input pm-input--big" type="text" id="jform_title" name="jform[title]" value="<?php echo $e($titlu); ?>" required maxlength="255" placeholder="<?php echo $e(trim(str_replace(['De exemplu: ', '„', '”'], '', $tip[2]))); ?>">
					<?php if ($tip[2]) : ?><p class="pm-help"><?php echo $e($tip[2]); ?></p><?php endif; ?>
				</div>
			</section>

			<section class="pm-step">
				<p class="pm-step__nr"><?php echo ++$pas; ?></p>
				<div class="pm-step__body">
					<p class="pm-step__q" id="pm-text-q">Scrieți textul</p>
					<p class="pm-help"><?php echo $e($tip[3]); ?> Puteți lipi text copiat din Word sau dintr-un e-mail.</p>
					<?php echo $this->form->getInput('articletext'); ?>
				</div>
			</section>

			<?php
			// previzualizarea traducerii (js/traducere.js: traducatorul inclus in Google Chrome, fara serviciu extern)
			$wa->registerAndUseScript('template.muzeulianca.traducere', 'media/templates/site/muzeulianca/js/traducere.js', ['version' => (string) @filemtime(JPATH_ROOT . '/media/templates/site/muzeulianca/js/traducere.js')], ['defer' => true]);
			?>
			<section class="pm-step pm-tr" data-pm-tr>
				<p class="pm-step__nr" aria-hidden="true">✓</p>
				<div class="pm-step__body">
					<p class="pm-step__q">Cum se va citi în celelalte limbi</p>
					<p class="pm-help" data-pm-tr-info>Site-ul se citește în română, engleză, franceză, germană și spaniolă. După „Salvează”, panoul traduce automat titlul și textul, direct în browser (Google Chrome). Aici vedeți dinainte cum va arăta traducerea.</p>
					<div class="pm-tr__limbi" role="tablist" aria-label="Limba">
						<?php foreach (['en' => 'English', 'fr' => 'Français', 'de' => 'Deutsch', 'es' => 'Español'] as $cod => $numeL) : ?>
							<button type="button" class="pm-btn" role="tab" data-pm-tr-limba="<?php echo $cod; ?>" aria-selected="<?php echo $cod === 'en' ? 'true' : 'false'; ?>"><?php echo $numeL; ?></button>
						<?php endforeach; ?>
						<button type="button" class="btn" data-pm-tr-arata>Arată traducerea</button>
					</div>
					<div class="pm-tr__rez" data-pm-tr-rez aria-live="polite" hidden>
						<p class="pm-tr__titlu" data-pm-tr-titlu></p>
						<div class="pm-tr__text" data-pm-tr-text></div>
					</div>
				</div>
			</section>

			<?php if ($alias === 'evenimente') : ?>
				<!-- data evenimentului: campuri obisnuite, puse in campurile Joomla de script -->
				<section class="pm-step" data-pm-date>
					<p class="pm-step__nr"><?php echo ++$pas; ?></p>
					<div class="pm-step__body">
						<p class="pm-step__q">Când are loc? <span class="pm-req">*</span></p>
						<div class="pm-row" data-pm-zi<?php echo $doarLuna ? ' hidden' : ''; ?>>
							<label class="pm-mini">Ziua<input class="pm-input" type="date" data-pm-start-zi value="<?php echo $e($dataEv && !$doarLuna ? substr($dataEv, 0, 10) : ''); ?>"></label>
							<label class="pm-mini">Ora (dacă se știe)<input class="pm-input" type="time" data-pm-start-ora value="<?php echo $e($dataEv && substr($dataEv, 11, 5) !== '00:00' ? substr($dataEv, 11, 5) : ''); ?>"></label>
						</div>
						<div class="pm-row" data-pm-luna<?php echo $doarLuna ? '' : ' hidden'; ?>>
							<label class="pm-mini">Luna<input class="pm-input" type="month" data-pm-start-luna value="<?php echo $e($dataEv && $doarLuna ? substr($dataEv, 0, 7) : ''); ?>"></label>
						</div>
						<label class="pm-check"><input type="checkbox" data-pm-doar-luna<?php echo $doarLuna ? ' checked' : ''; ?>> Nu se știe ziua exactă, doar luna</label>
						<label class="pm-check"><input type="checkbox" data-pm-mai-multe<?php echo $dataSf ? ' checked' : ''; ?>> Durează mai multe zile (de exemplu o expoziție)</label>
						<div class="pm-row" data-pm-sfarsit<?php echo $dataSf ? '' : ' hidden'; ?>>
							<label class="pm-mini">Până în ziua<input class="pm-input" type="date" data-pm-sf-zi value="<?php echo $e($dataSf ? substr($dataSf, 0, 10) : ''); ?>"></label>
						</div>
						<p class="pm-help">După dată, evenimentul apare singur la „Urmează”, la „Luna aceasta” sau la „Au avut loc”.</p>
						<input type="hidden" name="jform[com_fields][data-eveniment]" value="<?php echo $e($dataEv); ?>" data-pm-out-start>
						<input type="hidden" name="jform[com_fields][data-sfarsit]" value="<?php echo $e($dataSf); ?>" data-pm-out-sf>
						<input type="hidden" name="jform[com_fields][doar-luna]" value="<?php echo $doarLuna ? '1' : '0'; ?>" data-pm-out-luna>
						<p class="pm-error" data-pm-date-error hidden role="alert">Alegeți ziua (sau luna) evenimentului.</p>
					</div>
				</section>
			<?php endif; ?>

			<?php if ($alias === 'obiectul-lunii' && ($f3d = $this->form->getField('model-3d', 'com_fields'))) : ?>
				<section class="pm-step">
					<p class="pm-step__nr"><?php echo ++$pas; ?></p>
					<div class="pm-step__body">
						<label class="pm-step__q" for="<?php echo $e($f3d->id); ?>">Obiectul are scanare 3D?</label>
						<p class="pm-help">Dacă da, alegeți-l din listă: pe prima pagină, poza lui va deschide obiectul în 3D. Dacă nu, lăsați „(fără scanare 3D)”.</p>
						<?php echo $f3d->input; ?>
					</div>
				</section>
			<?php endif; ?>

			<!-- poza: aleasa din calculator, micsorata si incarcata pe site de script -->
			<section class="pm-step" data-pm-poza>
				<p class="pm-step__nr"><?php echo ++$pas; ?></p>
				<div class="pm-step__body">
					<p class="pm-step__q">Adăugați o poză</p>
					<p class="pm-help">O poză, de preferat orizontală. Apare în listă și sus, în pagină. Pozele cu copii care se recunosc se pun doar cu acordul scris al părinților.</p>
					<div class="pm-photo">
						<img class="pm-photo__img" data-pm-preview src="<?php echo $e($pozaUrl); ?>" alt=""<?php echo $pozaUrl ? '' : ' hidden'; ?>>
						<div class="pm-photo__actions">
							<label class="btn pm-photo__pick"><input type="file" accept="image/*" data-pm-file hidden><?php echo $pozaUrl ? 'Schimbă poza' : 'Alege o poză din calculator'; ?></label>
							<button type="button" class="pm-link" data-pm-remove<?php echo $pozaUrl ? '' : ' hidden'; ?>>Scoate poza</button>
							<p class="pm-status" data-pm-status aria-live="polite"></p>
						</div>
					</div>
					<label class="pm-mini pm-mini--wide" data-pm-alt-box<?php echo $pozaUrl ? '' : ' hidden'; ?>>Ce se vede în poză? (pentru cei care nu văd, citit cu voce tare)
						<input class="pm-input" type="text" name="jform[images][image_intro_alt]" value="<?php echo $e($pozaAlt); ?>" placeholder="de exemplu: Ie cusută cu negru, în vitrina secției de etnografie">
					</label>
					<input type="hidden" name="jform[images][image_intro]" value="<?php echo $e($poza); ?>" data-pm-out-poza>
				</div>
			</section>

			<section class="pm-step">
				<p class="pm-step__nr"><?php echo ++$pas; ?></p>
				<div class="pm-step__body">
					<p class="pm-step__q">Apare pe site acum?</p>
					<div class="pm-choices" role="radiogroup">
						<label class="pm-choice"><input type="radio" name="jform[state]" value="1"<?php echo $stare === 1 ? ' checked' : ''; ?>><span><strong>Da, publică acum</strong><small>Apare pe site imediat după ce apăsați „Salvează”.</small></span></label>
						<label class="pm-choice"><input type="radio" name="jform[state]" value="0"<?php echo $stare !== 1 ? ' checked' : ''; ?>><span><strong>Nu încă, păstrează ca ciornă</strong><small>Nu apare pe site. O găsiți în panou, la „Adăugate recent”, și o puteți publica mai târziu.</small></span></label>
					</div>
				</div>
			</section>

			<?php echo $this->form->renderControlFields(); ?>
			<?php
			// dupa Salvează sau Renunță te intorci mereu in panou (al doilea camp "return" il inlocuieste pe cel al Joomla)
			if ($panouMenu = $app->getMenu()->getItems('alias', 'panou', true)) : ?>
				<input type="hidden" name="return" value="<?php echo base64_encode(Uri::getInstance()->toString(['scheme', 'host', 'port']) . Route::_('index.php?Itemid=' . $panouMenu->id, false)); ?>">
			<?php endif; ?>

			<div class="pm-actions pm-actions--final">
				<button type="button" class="btn pm-save" data-submit-task="article.save">Salvează <svg aria-hidden="true"><use href="#i-arrow"/></svg></button>
				<button type="button" class="pm-link" data-submit-task="article.cancel">Renunță (nu se salvează nimic)</button>
			</div>
		</form>
	</div>
</div>

<script>
/*
  Formularul simplu al panoului: pune data si poza in campurile Joomla.
  - data: din campurile de zi/ora/luna in formatul Joomla (2026-11-16 18:00:00)
  - poza: o micsoreaza la cel mult 1600 px si o incarca in images/muzeu/panou/
*/
(function () {
  var form = document.querySelector('[data-pm-form]');
  if (!form) return;
  var $ = function (s) { return form.querySelector(s); };

  // data evenimentului
  var box = $('[data-pm-date]');
  var pune = function () {
    if (!box) return true;
    var luna = $('[data-pm-doar-luna]').checked;
    var start = '';
    if (luna) {
      if ($('[data-pm-start-luna]').value) start = $('[data-pm-start-luna]').value + '-01 00:00:00';
    } else if ($('[data-pm-start-zi]').value) {
      start = $('[data-pm-start-zi]').value + ' ' + ($('[data-pm-start-ora]').value || '00:00') + ':00';
    }
    $('[data-pm-out-start]').value = start;
    $('[data-pm-out-luna]').value = luna ? '1' : '0';
    $('[data-pm-out-sf]').value = $('[data-pm-mai-multe]').checked && $('[data-pm-sf-zi]').value ? $('[data-pm-sf-zi]').value + ' 23:59:00' : '';
    $('[data-pm-date-error]').hidden = !!start;
    return !!start;
  };
  if (box) {
    $('[data-pm-doar-luna]').addEventListener('change', function () {
      $('[data-pm-zi]').hidden = this.checked;
      $('[data-pm-luna]').hidden = !this.checked;
    });
    $('[data-pm-mai-multe]').addEventListener('change', function () { $('[data-pm-sfarsit]').hidden = !this.checked; });
  }

  // poza: micsorata in browser, apoi incarcata
  var file = $('[data-pm-file]'), status = $('[data-pm-status]'), prev = $('[data-pm-preview]');
  var outPoza = $('[data-pm-out-poza]'), altBox = $('[data-pm-alt-box]'), scoate = $('[data-pm-remove]');
  var pick = form.querySelector('.pm-photo__pick');
  var ocupat = false;
  var micsoreaza = function (f) {
    return new Promise(function (ok, nu) {
      var img = new Image();
      img.onload = function () {
        var max = 1600, w = img.naturalWidth, h = img.naturalHeight, k = Math.min(1, max / Math.max(w, h));
        var c = document.createElement('canvas');
        c.width = Math.round(w * k); c.height = Math.round(h * k);
        c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
        ok(c.toDataURL('image/jpeg', 0.85));
        URL.revokeObjectURL(img.src);
      };
      img.onerror = nu;
      img.src = URL.createObjectURL(f);
    });
  };
  var curat = function (nume) {
    return nume.replace(/\.[^.]+$/, '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase()
      .replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 50) || 'poza';
  };
  file.addEventListener('change', function () {
    var f = file.files[0];
    if (!f) return;
    ocupat = true;
    status.textContent = 'Se pregătește poza…';
    micsoreaza(f).then(function (dataUrl) {
      prev.src = dataUrl; prev.hidden = false;
      status.textContent = 'Se încarcă poza pe site…';
      var nume = curat(f.name) + '-' + Date.now().toString(36) + '.jpg';
      var corp = { name: nume, content: dataUrl.split(',')[1], override: false };
      corp[form.getAttribute('data-token')] = '1';
      return fetch(form.getAttribute('data-upload'), {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': form.getAttribute('data-token') },
        body: JSON.stringify(corp)
      }).then(function (r) { return r.json().then(function (j) { if (!r.ok || !j.success) throw new Error(j.message || 'eroare'); return nume; }); });
    }).then(function (nume) {
      outPoza.value = 'images/muzeu/panou/' + nume;
      status.textContent = 'Poza a fost adăugată. Scrieți mai jos ce se vede în ea.';
      altBox.hidden = false; scoate.hidden = false;
      pick.lastChild.textContent = 'Schimbă poza';
    }).catch(function () {
      status.textContent = 'Poza nu a putut fi încărcată. Încercați altă poză (JPG sau PNG) sau mai târziu.';
    }).then(function () { ocupat = false; file.value = ''; });
  });
  scoate.addEventListener('click', function () {
    outPoza.value = ''; prev.hidden = true; prev.removeAttribute('src'); altBox.hidden = true; scoate.hidden = true;
    status.textContent = 'Poza a fost scoasă.';
  });

  // inainte de "Salvează": data pusa la loc si poza terminata de incarcat
  form.querySelectorAll('[data-submit-task="article.save"]').forEach(function (b) {
    b.addEventListener('click', function (ev) {
      if (ocupat) { ev.stopImmediatePropagation(); status.textContent = 'Așteptați să se termine încărcarea pozei, apoi apăsați din nou „Salvează”.'; return; }
      if (!pune()) { ev.stopImmediatePropagation(); box.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
    }, true);
  });
})();

/*
  Previzualizarea traducerii: titlul si textul de acum, traduse in limba aleasa de
  traducatorul inclus in Google Chrome (js/traducere.js). Nu se salveaza nimic aici:
  traducerea pe site o face panoul dupa „Salvează”.
*/
document.addEventListener('DOMContentLoaded', function () {
  var box = document.querySelector('[data-pm-tr]');
  if (!box) return;
  var info = box.querySelector('[data-pm-tr-info]');
  var rez = box.querySelector('[data-pm-tr-rez]');
  var arata = box.querySelector('[data-pm-tr-arata]');
  var limba = 'en';
  var nume = { en: 'engleză', fr: 'franceză', de: 'germană', es: 'spaniolă' };
  if (!window.MiTraduce || !MiTraduce.exista()) {
    info.textContent = 'Previzualizarea și traducerea automată se fac în Google Chrome (versiunea 138 sau mai nouă). În acest browser articolul se salvează în română și se traduce data viitoare când deschideți panoul în Chrome.';
    box.querySelector('.pm-tr__limbi').hidden = true;
    return;
  }
  var textul = function () {
    try {
      if (window.Joomla && Joomla.editors && Joomla.editors.instances && Joomla.editors.instances.jform_articletext) {
        return Joomla.editors.instances.jform_articletext.getValue();
      }
    } catch (e) {}
    var t = document.getElementById('jform_articletext');
    return t ? t.value : '';
  };
  var traduce = function () {
    var titlu = (document.getElementById('jform_title') || {}).value || '';
    var text = textul();
    if (!titlu.trim() && !text.trim()) { info.textContent = 'Scrieți întâi titlul și textul, apoi apăsați „Arată traducerea”.'; return; }
    rez.hidden = false;
    box.querySelector('[data-pm-tr-titlu]').textContent = 'Se traduce în ' + nume[limba] + '…';
    box.querySelector('[data-pm-tr-text]').innerHTML = '';
    MiTraduce.pregateste([limba], function (l, p) {
      box.querySelector('[data-pm-tr-titlu]').textContent = 'Chrome descarcă limba ' + nume[l] + ' (o singură dată): ' + Math.round(p * 100) + '%';
    }).then(function () {
      return Promise.all([MiTraduce.text(titlu, limba), MiTraduce.html(text, limba)]);
    }).then(function (r) {
      box.querySelector('[data-pm-tr-titlu]').textContent = r[0];
      // previzualizarea: doar textul tradus, fara scripturi (e textul scris aici, tradus)
      var tpl = document.createElement('template');
      tpl.innerHTML = r[1];
      tpl.content.querySelectorAll('script, iframe, object, embed').forEach(function (x) { x.remove(); });
      var t = box.querySelector('[data-pm-tr-text]');
      t.innerHTML = '';
      t.appendChild(tpl.content);
      t.setAttribute('lang', limba);
    }).catch(function () {
      box.querySelector('[data-pm-tr-titlu]').textContent = 'Traducerea nu a mers acum. Încercați din nou peste puțin timp.';
    });
  };
  box.querySelectorAll('[data-pm-tr-limba]').forEach(function (b) {
    b.addEventListener('click', function () {
      limba = b.getAttribute('data-pm-tr-limba');
      box.querySelectorAll('[data-pm-tr-limba]').forEach(function (x) { x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
      if (!rez.hidden) traduce();
    });
  });
  arata.addEventListener('click', traduce);
  MiTraduce.stare('en').then(function (s) {
    if (s === 'unavailable') {
      info.textContent = 'Acest browser nu poate traduce din română. Folosiți Google Chrome (versiunea 138 sau mai nouă) pentru previzualizare și traducerea automată.';
      box.querySelector('.pm-tr__limbi').hidden = true;
    }
  });
});
</script>
