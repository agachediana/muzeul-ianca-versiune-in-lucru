/*
  Muzeul Ianca · funcțiile adăugate (noiembrie 2026). Merge la fel în Joomla și în copia statică.
    1. Contact: formular care trimite mesajul direct la muzeu (anti-spam + acord GDPR);
       dacă serviciul nu răspunde, se deschide e-mailul ca până acum.
    2. O pagină pentru fiecare corp: corpurile-muzeului?corp=b (Joomla) sau corp-b.html (copia statică).
    3. Galerii: tab-urile „Fotografii” și „Obiecte 3D” pe fiecare colecție.
    4. Povești ale locului: butoane de distribuire, etichete și bibliografie.
    5. Mod dislexie, în panoul Accesibilitate.
    6. Statistici de vizitare fără cookie-uri: doar pagina și ziua, nimic despre vizitator.
  Adresa serviciului (contor + mesaje) vine din atributul data-api al scriptului.
*/
(function () {
  'use strict';
  var root = document.documentElement;
  var sc = document.currentScript;
  var API = (sc && sc.getAttribute('data-api')) || window.MI_API || '/api';
  var L = (root.getAttribute('lang') || 'ro').slice(0, 2);
  var D = {
    'Mod dislexie': { en: 'Dyslexia mode', fr: 'Mode dyslexie', de: 'Legasthenie-Modus', es: 'Modo dislexia' },
    'Distribuie': { en: 'Share', fr: 'Partager', de: 'Teilen', es: 'Compartir' },
    'Copiază linkul': { en: 'Copy link', fr: 'Copier le lien', de: 'Link kopieren', es: 'Copiar enlace' },
    'Linkul a fost copiat': { en: 'Link copied', fr: 'Lien copié', de: 'Link kopiert', es: 'Enlace copiado' },
    'Etichete': { en: 'Tags', fr: 'Étiquettes', de: 'Schlagwörter', es: 'Etiquetas' },
    'Bibliografie': { en: 'Bibliography', fr: 'Bibliographie', de: 'Literatur', es: 'Bibliografía' },
    'Fotografii': { en: 'Photos', fr: 'Photos', de: 'Fotos', es: 'Fotos' },
    'Obiecte 3D': { en: '3D objects', fr: 'Objets 3D', de: '3D-Objekte', es: 'Objetos 3D' },
    'Rotește în 3D': { en: 'Rotate in 3D', fr: 'Tourner en 3D', de: 'In 3D drehen', es: 'Girar en 3D' },
    'Povești ale locului': { en: 'Local stories', fr: 'Histoires du lieu', de: 'Geschichten des Ortes', es: 'Historias del lugar' },
    'Interviuri': { en: 'Interviews', fr: 'Entretiens', de: 'Interviews', es: 'Entrevistas' },
    'Filme': { en: 'Films', fr: 'Films', de: 'Filme', es: 'Películas' },
    'Presă și televiziune': { en: 'Press and TV', fr: 'Presse et télévision', de: 'Presse und Fernsehen', es: 'Prensa y televisión' },
    'Aviație': { en: 'Aviation', fr: 'Aviation', de: 'Luftfahrt', es: 'Aviación' },
    'Credință': { en: 'Faith', fr: 'Foi', de: 'Glaube', es: 'Fe' },
    'Istoria muzeului': { en: 'Museum history', fr: 'Histoire du musée', de: 'Museumsgeschichte', es: 'Historia del museo' },
    'E-mail (ca să vă putem răspunde)': { en: 'E-mail (so we can reply)', fr: 'Courriel (pour vous répondre)', de: 'E-Mail (für unsere Antwort)', es: 'Correo (para responderle)' },
    'Sunt de acord ca muzeul să folosească aceste date doar pentru a-mi răspunde. Mesajul se șterge după 12 luni.': { en: 'I agree that the museum uses these details only to reply to me. The message is deleted after 12 months.', fr: 'J’accepte que le musée utilise ces données uniquement pour me répondre. Le message est supprimé après 12 mois.', de: 'Ich bin einverstanden, dass das Museum diese Angaben nur für die Antwort nutzt. Die Nachricht wird nach 12 Monaten gelöscht.', es: 'Acepto que el museo use estos datos solo para responderme. El mensaje se borra a los 12 meses.' },
    'Politica de confidențialitate': { en: 'Privacy policy', fr: 'Politique de confidentialité', de: 'Datenschutzerklärung', es: 'Política de privacidad' },
    'Trimite mesajul': { en: 'Send the message', fr: 'Envoyer le message', de: 'Nachricht senden', es: 'Enviar el mensaje' },
    'Se trimite…': { en: 'Sending…', fr: 'Envoi…', de: 'Wird gesendet…', es: 'Enviando…' },
    'Mulțumim! Mesajul a ajuns la muzeu. Vă răspundem cât de curând.': { en: 'Thank you! Your message has reached the museum. We will reply soon.', fr: 'Merci ! Votre message est arrivé au musée. Nous répondrons bientôt.', de: 'Danke! Ihre Nachricht ist im Museum angekommen. Wir antworten bald.', es: '¡Gracias! Su mensaje ha llegado al museo. Le responderemos pronto.' },
    'Bifați acordul, ca să putem primi mesajul.': { en: 'Please tick the consent box so we can receive the message.', fr: 'Cochez l’accord pour que nous puissions recevoir le message.', de: 'Bitte setzen Sie das Häkchen, damit wir die Nachricht erhalten können.', es: 'Marque la casilla de consentimiento para poder recibir el mensaje.' },
    'Mesajul nu s-a putut trimite de pe site. Se deschide e-mailul, cu mesajul scris.': { en: 'The message could not be sent from the site. Your e-mail opens with the message written.', fr: 'Le message n’a pas pu être envoyé depuis le site. Votre messagerie s’ouvre avec le message.', de: 'Die Nachricht konnte nicht gesendet werden. Ihr E-Mail-Programm öffnet sich mit dem Text.', es: 'No se pudo enviar desde el sitio. Se abre su correo con el mensaje escrito.' },
    'Pagina corpului': { en: 'Page of building', fr: 'Page du bâtiment', de: 'Seite von Gebäude', es: 'Página del edificio' },
    'Toate corpurile': { en: 'All buildings', fr: 'Tous les bâtiments', de: 'Alle Gebäude', es: 'Todos los edificios' },
    'Corpul': { en: 'Building', fr: 'Bâtiment', de: 'Gebäude', es: 'Edificio' },
  };
  var t = function (s) { return L !== 'ro' && D[s] && D[s][L] ? D[s][L] : s; };
  var el = function (tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; };
  var stem = function (s) {
    return String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').split(/[^a-z0-9]+/).filter(function (w) { return w.length >= 4; }).map(function (w) { return w.slice(0, 5); });
  };
  var post = function (path, data) {
    // text/plain: fara cerere de verificare in plus (CORS simplu)
    return fetch(API + path, { method: 'POST', body: JSON.stringify(data), headers: { 'content-type': 'text/plain' }, keepalive: true, credentials: 'omit' });
  };

  /* ---- 5. mod dislexie (aplicat cat mai devreme) ---- */
  var DYS = 'mi-dyslexia';
  var dysOn = function () { try { return localStorage.getItem(DYS) === 'on'; } catch (e) { return false; } };
  var dysSet = function (v) { try { localStorage.setItem(DYS, v ? 'on' : ''); } catch (e) {} if (v) root.setAttribute('data-dyslexia', 'on'); else root.removeAttribute('data-dyslexia'); };
  if (dysOn()) root.setAttribute('data-dyslexia', 'on');

  var gata = function () {
    // buton in panoul Accesibilitate, langa „Font usor de citit”
    var langa = document.querySelector('[data-a11y="readable"]');
    if (langa && !document.querySelector('[data-mi-dyslexia]')) {
      var b = langa.cloneNode(true);
      b.removeAttribute('data-a11y');
      b.setAttribute('data-mi-dyslexia', '');
      b.setAttribute('aria-pressed', dysOn() ? 'true' : 'false');
      b.innerHTML = '<span class="a11y-opt__ic" aria-hidden="true">Dd</span>';
      b.appendChild(document.createTextNode(t('Mod dislexie')));
      langa.parentNode.insertBefore(b, langa.nextSibling);
      b.addEventListener('click', function () { var v = !dysOn(); dysSet(v); b.setAttribute('aria-pressed', v ? 'true' : 'false'); if (window.ScrollTrigger) window.ScrollTrigger.refresh(); });
      document.addEventListener('click', function (e) { if (e.target.closest('[data-a11y="reset"]')) { dysSet(false); b.setAttribute('aria-pressed', 'false'); } });
    }

    /* ---- 6. vizita (fara cookie, fara date despre vizitator) ---- */
    try {
      if (navigator.doNotTrack !== '1' && !/bot|crawl|spider|headless|lighthouse/i.test(navigator.userAgent)) post('/v', { p: location.pathname });
    } catch (e) {}

    /* ---- 1. formularul Contact ---- */
    var f = document.querySelector('form[data-scrisoare]');
    if (f && !f.hasAttribute('data-mi-trimite')) {
      f.setAttribute('data-mi-trimite', '');
      var start = Date.now();
      var nume = f.querySelector('[name="nume"]');
      var lblEmail = el('label', 'letter__field');
      lblEmail.appendChild(el('span', null, t('E-mail (ca să vă putem răspunde)')));
      var email = el('input');
      email.type = 'email'; email.name = 'email'; email.autocomplete = 'email'; email.maxLength = 160;
      lblEmail.appendChild(email);
      if (nume) nume.closest('label').after(lblEmail);
      // capcana pentru roboti: un camp pe care oamenii nu il vad
      var capcana = el('div', 'mi-hp');
      capcana.setAttribute('aria-hidden', 'true');
      capcana.innerHTML = '<label>Site <input type="text" name="site" tabindex="-1" autocomplete="off"></label>';
      f.appendChild(capcana);
      var acord = el('label', 'mi-acord');
      var cb = el('input'); cb.type = 'checkbox'; cb.name = 'acord'; cb.setAttribute('aria-required', 'true');
      acord.appendChild(cb);
      var txt = el('span', null, t('Sunt de acord ca muzeul să folosească aceste date doar pentru a-mi răspunde. Mesajul se șterge după 12 luni.') + ' ');
      var pol = document.querySelector('a[href*="confidentialitate"]');
      var a = el('a', null, t('Politica de confidențialitate'));
      a.href = pol ? pol.getAttribute('href') : 'confidentialitate.html';
      txt.appendChild(a);
      acord.appendChild(txt);
      var btn = f.querySelector('button[type="submit"]');
      f.insertBefore(acord, btn);
      if (btn) btn.lastChild.textContent = ' ' + t('Trimite mesajul');
      var stare = el('p', 'mi-stare'); stare.setAttribute('role', 'status'); f.appendChild(stare);
      // inaintea scriptului temei (care deschidea doar e-mailul)
      f.addEventListener('submit', function (e) {
        e.preventDefault(); e.stopImmediatePropagation();
        if (!cb.checked) { stare.textContent = t('Bifați acordul, ca să putem primi mesajul.'); cb.focus(); return; }
        var subiect = (f.querySelector('[name="subiect"]:checked') || {}).value || '';
        var mesaj = (f.querySelector('[name="mesaj"]') || {}).value || '';
        btn.disabled = true; stare.textContent = t('Se trimite…');
        var mailto = function () {
          stare.textContent = t('Mesajul nu s-a putut trimite de pe site. Se deschide e-mailul, cu mesajul scris.');
          location.href = 'mailto:' + f.getAttribute('data-email') + '?subject=' + encodeURIComponent(subiect) + '&body=' + encodeURIComponent(mesaj + '\n\n' + (nume ? nume.value : ''));
          btn.disabled = false;
        };
        post('/m', { nume: nume ? nume.value : '', email: email.value, subiect: subiect, mesaj: mesaj, acord: true, site: f.querySelector('[name="site"]').value, t: Date.now() - start, pagina: location.pathname })
          .then(function (r) { return r.ok ? r.json() : Promise.reject(r.status); })
          .then(function (j) { if (!j.ok) return Promise.reject(j.e); stare.textContent = t('Mulțumim! Mesajul a ajuns la muzeu. Vă răspundem cât de curând.'); f.reset(); btn.disabled = false; })
          .catch(mailto);
      }, true);
    }

    /* ---- 2. o pagina pentru fiecare corp ---- */
    var corpuri = document.querySelectorAll('[id^="corp-"].corp, section[id^="corp-"]');
    var static_ = /\.html$/.test(location.pathname);
    var pref = (location.pathname.split('/').pop().match(/^(en|fr|de|es)-/) || [''])[0];
    var link = function (c) { return static_ ? pref + 'corp-' + c + '.html' : location.pathname + '?corp=' + c; };
    var ales = root.getAttribute('data-un-corp') || (new URLSearchParams(location.search).get('corp') || '').toLowerCase();
    if (corpuri.length && /^[a-d]$/.test(ales) && document.getElementById('corp-' + ales)) {
      corpuri.forEach(function (s) { if (s.id !== 'corp-' + ales) s.hidden = true; });
      var tinta = document.getElementById('corp-' + ales);
      var nav = el('nav', 'mi-corp-nav'); nav.setAttribute('aria-label', t('Corpul'));
      var toate = el('a', 'mi-corp-nav__all', t('Toate corpurile'));
      toate.href = static_ ? pref + 'corpurile-muzeului.html' : location.pathname;
      nav.appendChild(toate);
      ['a', 'b', 'c', 'd'].forEach(function (c) {
        if (!document.getElementById('corp-' + c)) return;
        var x = el('a', null, t('Corpul') + ' ' + c.toUpperCase()); x.href = link(c);
        if (c === ales) x.setAttribute('aria-current', 'page');
        nav.appendChild(x);
      });
      tinta.parentNode.insertBefore(nav, tinta);
      var h = document.getElementById(tinta.getAttribute('aria-labelledby')) || tinta.querySelector('h2, h3');
      if (h) document.title = h.textContent.trim() + ' · ' + document.title.split('·').pop().trim();
    } else if (corpuri.length) {
      // pe pagina cu toate corpurile: sub titlul fiecarui corp, legatura spre pagina lui
      // (langa titlu, nu in el: animatia temei rescrie titlurile)
      corpuri.forEach(function (s) {
        var c = s.id.slice(5), h = document.getElementById(s.getAttribute('aria-labelledby')) || s.querySelector('h2, h3');
        if (!h || s.querySelector('.mi-corp-link')) return;
        var x = el('a', 'mi-corp-link', t('Pagina corpului') + ' ' + c.toUpperCase() + ' →'); x.href = link(c);
        h.parentNode.insertBefore(x, h.nextSibling);
      });
    }

    /* ---- 3. Fotografii / Obiecte 3D pe fiecare colectie ---- */
    var galPage = document.querySelector('article.gal-page');
    var inv = document.querySelector('#inventar .gal-inv__list');
    var galLink = document.querySelector('.crumbs a[href*="galerii-foto"]');
    if (galPage && inv && galLink && !document.querySelector('.mi-tabs')) {
      var grid = galPage.querySelector('.gal-grid');
      var invStems = {};
      inv.querySelectorAll('li').forEach(function (li) { stem(li.textContent.replace(/^\s*\d+/, '')).forEach(function (s) { invStems[s] = 1; }); });
      fetch(galLink.href).then(function (r) { return r.text(); }).then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var carduri = [].slice.call(doc.querySelectorAll('.gal-3d__item')).filter(function (li) {
          var b = li.querySelector('[data-model-title]');
          return b && stem(b.getAttribute('data-model-title')).some(function (s) { return invStems[s]; });
        });
        if (!carduri.length && !grid) return;
        var tabs = el('div', 'mi-tabs wrap'); tabs.setAttribute('role', 'tablist');
        var panouri = [];
        var adauga = function (nume, panou) {
          var i = panouri.length;
          var b = el('button', 'mi-tab', nume); b.type = 'button'; b.setAttribute('role', 'tab'); b.id = 'mi-tab-' + i;
          b.setAttribute('aria-controls', 'mi-panou-' + i);
          panou.id = 'mi-panou-' + i; panou.setAttribute('role', 'tabpanel'); panou.setAttribute('aria-labelledby', b.id);
          tabs.appendChild(b); panouri.push([b, panou]);
        };
        var alege = function (k) { panouri.forEach(function (p, i) { p[0].setAttribute('aria-selected', i === k ? 'true' : 'false'); p[0].tabIndex = i === k ? 0 : -1; p[1].hidden = i !== k; }); };
        if (grid) { var pf = el('div', 'mi-panou'); grid.parentNode.insertBefore(pf, grid); pf.appendChild(grid); adauga(t('Fotografii') + ' (' + grid.querySelectorAll('[data-lightbox]').length + ')', pf); }
        if (carduri.length) {
          var p3 = el('div', 'mi-panou wrap');
          var ul = el('ul', 'mi-3d');
          carduri.forEach(function (li) {
            var b = li.querySelector('[data-model-title]'), img = li.querySelector('img');
            var a = el('a', 'mi-3d__card'); a.href = galLink.getAttribute('href').split('#')[0] + '#' + li.id;
            if (img) { var im = el('img'); im.src = new URL(img.getAttribute('src'), galLink.href).href; im.alt = ''; im.loading = 'lazy'; im.width = 640; im.height = 360; a.appendChild(im); }
            a.appendChild(el('span', 'mi-3d__title', b.getAttribute('data-model-title')));
            a.appendChild(el('span', 'mi-3d__go', t('Rotește în 3D')));
            var x = el('li'); x.appendChild(a); ul.appendChild(x);
          });
          p3.appendChild(ul);
          (pf || inv.closest('section')).parentNode.insertBefore(p3, inv.closest('section'));
          adauga(t('Obiecte 3D') + ' (' + carduri.length + ')', p3);
        }
        if (panouri.length < 2) { panouri.forEach(function (p) { p[1].removeAttribute('role'); }); return; }
        panouri[0][1].parentNode.insertBefore(tabs, panouri[0][1]);
        tabs.addEventListener('click', function (e) { var b = e.target.closest('.mi-tab'); if (b) alege(panouri.findIndex(function (p) { return p[0] === b; })); });
        tabs.addEventListener('keydown', function (e) {
          var i = panouri.findIndex(function (p) { return p[0] === document.activeElement; });
          if (i < 0 || (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft')) return;
          var k = (i + (e.key === 'ArrowRight' ? 1 : panouri.length - 1)) % panouri.length; alege(k); panouri[k][0].focus();
        });
        alege(0);
      }).catch(function () {});
    }

    /* ---- 4. Povesti ale locului: distribuire, etichete, bibliografie ---- */
    var poveste = document.querySelector('.crumbs a[href*="povesti-ale-locului"]') && document.querySelector('.item-page .item-page__body');
    if (poveste && !document.querySelector('.mi-share')) {
      var titlu = (document.querySelector('h1') || {}).textContent || document.title;
      titlu = titlu.trim();
      // bibliografia: un paragraf care incepe cu „Bibliografie” sau „Surse”, cu ce urmeaza dupa el
      [].slice.call(poveste.querySelectorAll('p, h2, h3, h4, strong')).some(function (p) {
        if (!/^\s*(bibliografie|surse|bibliography|sources)\s*:?/i.test(p.textContent)) return false;
        var bloc = p.closest('p, h2, h3, h4') || p;
        var sec = el('section', 'mi-biblio'); sec.setAttribute('aria-label', t('Bibliografie'));
        sec.appendChild(el('h2', null, t('Bibliografie')));
        var rest = bloc.textContent.replace(/^\s*(bibliografie|surse|bibliography|sources)\s*:?/i, '').trim();
        var ol = el('ol');
        if (rest) rest.split(/\s*;\s*|\n/).forEach(function (r) { if (r.trim()) ol.appendChild(el('li', null, r.trim())); });
        var n = bloc.nextElementSibling;
        while (n) { var urm = n.nextElementSibling; if (n.tagName === 'UL' || n.tagName === 'OL') { [].slice.call(n.children).forEach(function (li) { ol.appendChild(li); }); n.remove(); } else if (n.tagName === 'P') { ol.appendChild(el('li', null, n.textContent.trim())); n.remove(); } else break; n = urm; }
        sec.appendChild(ol); bloc.replaceWith(sec);
        return true;
      });
      // etichetele: cele din Joomla, daca exista; altfel, din felul povestii
      if (!document.querySelector('.tags, ul.tags')) {
        var et = [t('Povești ale locului')];
        var low = titlu.toLowerCase();
        if (/interviu|interview/.test(low)) et.push(t('Interviuri'));
        if (/film/.test(low)) et.push(t('Filme'));
        if (/tvr|televiz|pres/.test(low)) et.push(t('Presă și televiziune'));
        if (/aviat|comandor|pilot/.test(low)) et.push(t('Aviație'));
        if (/preot|biseric|paroh/.test(low)) et.push(t('Credință'));
        if (/barbuceanu|bărbuceanu|ani de la|aniversar/.test(low)) et.push(t('Istoria muzeului'));
        var tg = el('ul', 'mi-tags'); tg.setAttribute('aria-label', t('Etichete'));
        var lista = document.querySelector('.crumbs a[href*="povesti-ale-locului"]').getAttribute('href');
        et.forEach(function (x) { var li = el('li'); var a = el('a', null, x); a.href = lista; li.appendChild(a); tg.appendChild(li); });
        poveste.appendChild(tg);
      }
      // distribuirea: simple legaturi, fara scripturi ale altor site-uri (nimic nu urmareste vizitatorul)
      var u = location.href.split('#')[0];
      var share = el('div', 'mi-share');
      share.appendChild(el('span', 'mi-share__label', t('Distribuie')));
      [['Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(u)],
        ['WhatsApp', 'https://wa.me/?text=' + encodeURIComponent(titlu + ' ' + u)],
        ['E-mail', 'mailto:?subject=' + encodeURIComponent(titlu) + '&body=' + encodeURIComponent(u)]].forEach(function (s) {
        var a = el('a', 'mi-share__btn', s[0]); a.href = s[1]; if (s[0] !== 'E-mail') { a.target = '_blank'; a.rel = 'noopener noreferrer'; } share.appendChild(a);
      });
      var copy = el('button', 'mi-share__btn', t('Copiază linkul')); copy.type = 'button';
      copy.addEventListener('click', function () {
        var ok = function () { copy.textContent = t('Linkul a fost copiat'); setTimeout(function () { copy.textContent = t('Copiază linkul'); }, 2500); };
        if (navigator.share && matchMedia('(pointer:coarse)').matches) navigator.share({ title: titlu, url: u }).catch(function () {});
        else if (navigator.clipboard) navigator.clipboard.writeText(u).then(ok, function () {});
      });
      share.appendChild(copy);
      poveste.appendChild(share);
    }
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', gata); else gata();
}());
