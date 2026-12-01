/*
  Albumul aniversar al muzeului (PDF) ca o carte care se rasfoieste, pe pagina „Muzeul pe scurt”
  (html/com_content/article/album.php).

  - Pe ecran lat cartea e deschisa: doua pagini fata in fata, cotorul la mijloc. La inceput e
    inchisa (se vede coperta) si se deschide singura cand ajunge pe ecran.
  - Foaia se intoarce: cu un clic pe pagina din dreapta / stanga, cu butoanele, cu sagetile
    tastaturii sau trasa cu mouse-ul / degetul (foaia urmareste mana; daca o lasi inainte de
    jumatate, revine). Umbrele se misca odata cu foaia, iar marginea paginilor se ingroasa pe
    partea citita, ca la o carte adevarata.
  - „Răsfoiește singur” intoarce paginile la cateva secunde; miniaturile duc direct la o pagina.
  - Pe telefon (ecran ingust): o pagina pe rand, foaia se intoarce spre stanga.
  - Cu „Oprește animațiile” sau miscarea redusa din sistem: paginile se schimba fara animatie.
  - pdf.js (Mozilla, Apache 2.0, varianta legacy, js/vendor/pdfjs) se incarca abia cand cartea
    ajunge pe ecran; pozele albumului sunt JPEG 2000 (wasm/openjpeg.wasm). Fara JavaScript
    ramane legatura spre PDF.
*/
(function () {
  'use strict';
  var root = document.documentElement;
  // rasfoirea e chiar felul in care se citeste cartea, asa ca se animeaza mereu; se opreste doar cu
  // „Oprește animațiile” din panoul de accesibilitate al site-ului (setarea din Windows, „efecte de
  // animatie” oprite, ar lasa altfel cartea fara rasfoire)
  var calm = function () {
    return root.getAttribute('data-motion') === 'reduce';
  };
  var L = (root.getAttribute('lang') || 'ro').slice(0, 2);
  var T = {
    'Pagina': { en: 'Page', fr: 'Page', de: 'Seite', es: 'Página' },
    'Paginile': { en: 'Pages', fr: 'Pages', de: 'Seiten', es: 'Páginas' },
    'Coperta': { en: 'Cover', fr: 'Couverture', de: 'Einband', es: 'Portada' },
    'Se deschide albumul…': { en: 'Opening the album…', fr: 'Ouverture de l’album…', de: 'Das Album wird geöffnet…', es: 'Abriendo el álbum…' },
    'Albumul nu s-a putut deschide aici. Îl puteți descărca de mai jos.': { en: 'The album could not be opened here. You can download it below.', fr: 'L’album n’a pas pu s’ouvrir ici. Vous pouvez le télécharger ci-dessous.', de: 'Das Album konnte hier nicht geöffnet werden. Sie können es unten herunterladen.', es: 'El álbum no se pudo abrir aquí. Puede descargarlo abajo.' },
    'Oprește': { en: 'Stop', fr: 'Arrêter', de: 'Anhalten', es: 'Detener' },
  };
  var t = function (s) { return L !== 'ro' && T[s] && T[s][L] ? T[s][L] : s; };
  var usor = function (x) { return x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2; };

  var init = function (el) {
    var pdfUrl = el.getAttribute('data-pdf');
    var base = el.getAttribute('data-pdfjs');
    var carte = el.querySelector('.album__carte');
    var stare = el.querySelector('.album__stare');
    var nr = el.querySelector('[data-album-nr]');
    var inapoi = el.querySelector('[data-album-inapoi]');
    var inainte = el.querySelector('[data-album-inainte]');
    var singur = el.querySelector('[data-album-singur]');
    var mare = el.querySelector('[data-album-mare]');
    var progres = el.querySelector('[data-album-progres]');
    var mini = el.querySelector('.album__miniaturi');
    var doc = null, n = 0;

    // cartea: doua pagini fixe (stanga, dreapta) si foaia care se intoarce (fata + spate)
    carte.innerHTML =
      '<div class="ab-carte">' +
        '<div class="ab-pag ab-pag--s"><canvas></canvas><i class="ab-umbra"></i></div>' +
        '<div class="ab-pag ab-pag--d"><canvas></canvas><i class="ab-umbra"></i></div>' +
        '<div class="ab-foaie"><div class="ab-fata"><canvas></canvas><i class="ab-lum"></i></div><div class="ab-spate"><canvas></canvas><i class="ab-lum"></i></div></div>' +
        '<span class="ab-cotor" aria-hidden="true"></span>' +
      '</div>';
    var corp = carte.firstChild;
    var pS = corp.querySelector('.ab-pag--s'), pD = corp.querySelector('.ab-pag--d');
    var cS = pS.querySelector('canvas'), cD = pD.querySelector('canvas');
    var foaie = corp.querySelector('.ab-foaie');
    var cF = foaie.querySelector('.ab-fata canvas'), cB = foaie.querySelector('.ab-spate canvas');

    // doua pagini (ecran lat) sau una (telefon)
    var dublu = function () { return carte.clientWidth >= 720; };
    var mod = dublu();
    // pozitia: in modul dublu, pagina din dreapta (1 = coperta singura; stanga = poz - 1);
    // in modul simplu, pagina de pe ecran
    var poz = 1;
    var ocupat = false;

    // desenarea paginilor: una cate una (doua deodata pot lasa pozele nedesenate), pagina
    // vazuta are intaietate fata de miniaturi; cel mult 10 pagini tinute minte
    var coada = [], lucreaza = false, cache = new Map(), latime = 0;
    var urmatoarea = function () {
      if (lucreaza || !coada.length) return;
      lucreaza = true;
      var j = coada.shift();
      doc.getPage(j.p).then(function (pg) {
        var v1 = pg.getViewport({ scale: 1 });
        var dpr = j.mic ? 1 : Math.min(window.devicePixelRatio || 1, 2);
        var v = pg.getViewport({ scale: (j.w * dpr) / v1.width });
        var c = document.createElement('canvas');
        c.width = Math.round(v.width);
        c.height = Math.round(v.height);
        return pg.render({ canvasContext: c.getContext('2d'), viewport: v }).promise.then(function () { return c; });
      }).then(j.ok, j.nu).then(function () { lucreaza = false; urmatoarea(); });
    };
    var deseneaza = function (p, w, micut) {
      return new Promise(function (ok, nu) {
        var j = { p: p, w: w, mic: !!micut, ok: ok, nu: nu };
        if (micut) coada.push(j); else coada.unshift(j);
        urmatoarea();
      });
    };
    var latPagina = function () { return mod ? carte.clientWidth / 2 : carte.clientWidth; };
    var pagina = function (p) {
      if (p < 1 || p > n) return Promise.resolve(null);
      var w = Math.round(latPagina());
      if (w !== latime) { cache.clear(); latime = w; }
      if (!cache.has(p)) {
        cache.set(p, deseneaza(p, w));
        if (cache.size > 10) cache.delete(cache.keys().next().value);
      }
      return cache.get(p);
    };
    var pune = function (canvas, sursa) {
      var box = canvas.parentNode;
      if (!sursa) { box.classList.add('ab-gol'); canvas.width = canvas.height = 1; return; }
      box.classList.remove('ab-gol');
      canvas.width = sursa.width;
      canvas.height = sursa.height;
      canvas.getContext('2d').drawImage(sursa, 0, 0);
    };

    // ce se vede acum
    var stanga = function () { return mod ? poz - 1 : 0; };
    var dreapta = function () { return poz; };
    var maiSunt = function (dir) { return dir > 0 ? (mod ? poz + 1 <= n : poz < n) : (mod ? poz > 1 : poz > 1); };
    var pas = function () { return mod ? 2 : 1; };
    // cartea inchisa (doar coperta, sau doar ultima pagina) sta pe mijloc
    var aseaza = function () {
      var x = 0;
      if (mod && poz === 1) x = -25;
      else if (mod && poz > n) x = 25;
      corp.style.setProperty('--x', x + '%');
      corp.classList.toggle('ab-inchisa', mod && (poz === 1 || poz > n));
      // marginile paginilor: groase pe partea citita
      var citit = Math.min(1, Math.max(0, (poz - 1) / Math.max(1, n - 1)));
      corp.style.setProperty('--s', citit.toFixed(3));
      corp.style.setProperty('--d', (1 - citit).toFixed(3));
    };
    var arata = function () {
      return Promise.all([pagina(stanga()), pagina(dreapta())]).then(function (c) {
        if (mod) pune(cS, c[0]);
        pune(cD, c[1]);
        aseaza();
      });
    };
    var vecini = function () {
      for (var k = 1; k <= 3; k++) { pagina(poz + k); pagina(poz - k - 1); }
    };
    var bara = function () {
      var a = mod ? Math.max(1, poz - 1) : poz, b = mod ? Math.min(n, poz) : poz;
      nr.textContent = poz === 1 ? t('Coperta') + ' · 1 / ' + n : (a === b ? a : a + '–' + b) + ' / ' + n;
      inapoi.disabled = !maiSunt(-1);
      inainte.disabled = !maiSunt(1);
      carte.setAttribute('aria-label', (a === b ? t('Pagina') + ' ' + a : t('Paginile') + ' ' + a + '–' + b) + ' / ' + n);
      if (progres) progres.style.transform = 'scaleX(' + (Math.min(n, poz) / n).toFixed(3) + ')';
      if (mini) {
        mini.querySelectorAll('[aria-current]').forEach(function (x) { x.removeAttribute('aria-current'); });
        [a, b].forEach(function (p) {
          var m = mini.querySelector('[data-p="' + p + '"]');
          if (m) m.setAttribute('aria-current', 'page');
        });
        var m = mini.querySelector('[data-p="' + b + '"]');
        if (m) {
          var r = m.getBoundingClientRect(), rm = mini.getBoundingClientRect();
          if (r.left < rm.left || r.right > rm.right) mini.scrollTo({ left: m.offsetLeft - mini.clientWidth / 2 + m.clientWidth / 2, behavior: calm() ? 'auto' : 'smooth' });
        }
      }
    };

    // foaia: unghiul (0 = asezata, 1 = intoarsa de tot) si umbrele care merg cu ea
    var cadru = function (dir, f) {
      // doua pagini: inainte, foaia din dreapta se roteste spre stanga in jurul cotorului (-180);
      // inapoi, foaia din stanga se roteste spre dreapta (+180).
      // o pagina: inainte, foaia pleaca spre stanga; inapoi, foaia vine dinspre stanga peste pagina
      var a = mod ? (dir > 0 ? -180 * f : 180 * f) : (dir > 0 ? -180 * f : -180 * (1 - f));
      var x = Math.sin(Math.PI * f);
      foaie.style.transform = 'rotateY(' + a + 'deg)';
      corp.style.setProperty('--f', f.toFixed(3));
      corp.style.setProperty('--u', x.toFixed(3));
    };
    var anim = null;
    var animeaza = function (de, la, dur, pe, gata) {
      if (anim) cancelAnimationFrame(anim.id);
      if (calm() || dur <= 0) { pe(la); gata(); return; }
      var t0 = performance.now();
      var pasA = function (acum) {
        var k = Math.min(1, (acum - t0) / dur);
        pe(de + (la - de) * usor(k));
        if (k < 1) anim.id = requestAnimationFrame(pasA);
        else { anim = null; gata(); }
      };
      anim = { id: requestAnimationFrame(pasA) };
    };

    // pregateste foaia pentru o intoarcere: ce e pe ea si ce e dedesubt
    var pregateste = function (dir) {
      var p = poz, s = pas();
      var noi = dir > 0 ? p + s : p - s;
      var cere = mod
        ? (dir > 0 ? [p, p + 1, p + 2] : [p - 1, p - 2, p - 3]) // fata, spate, dedesubt
        : (dir > 0 ? [p, 0, p + 1] : [p - 1, 0, p]);
      return Promise.all(cere.map(pagina)).then(function (c) {
        foaie.className = 'ab-foaie ab-foaie--' + (dir > 0 ? 'd' : 's') + (mod ? '' : ' ab-foaie--simplu');
        if (mod) {
          // fata foii = pagina care pleaca; spatele = pagina care ajunge pe partea cealalta
          pune(cF, c[0]);
          pune(cB, c[1]);
          // dedesubt: pagina care apare dupa intoarcere
          if (dir > 0) pune(cD, c[2]); else pune(cS, c[2]);
        } else {
          if (dir > 0) { pune(cF, c[0]); pune(cB, null); pune(cD, c[2]); }
          else { pune(cF, c[0]); pune(cB, null); }
        }
        corp.classList.add('ab-intoarce');
        return noi;
      });
    };
    var termina = function (noi) {
      poz = noi;
      // intai paginile de dedesubt puse la zi, apoi foaia scoasa (altfel clipeste pagina veche)
      arata().then(function () {
        corp.classList.remove('ab-intoarce');
        foaie.style.transform = '';
        corp.style.setProperty('--u', 0);
        bara(); vecini(); ocupat = false;
      });
    };
    var anuleaza = function () {
      corp.classList.remove('ab-intoarce');
      foaie.style.transform = '';
      corp.style.setProperty('--u', 0);
      arata().then(function () { ocupat = false; });
    };
    var intoarce = function (dir) {
      if (!doc || ocupat || !maiSunt(dir)) return;
      ocupat = true;
      pregateste(dir).then(function (noi) {
        // cartea se muta odata cu foaia, cand se deschide sau se inchide
        if (mod) { var vechi = poz; poz = noi; aseaza(); poz = vechi; }
        animeaza(0, 1, mod ? 1200 : 900, function (f) { cadru(dir, f); }, function () { termina(noi); });
      }, function () { ocupat = false; });
    };
    var mergiLa = function (p) {
      if (!doc || ocupat) return;
      if (mod) p = p % 2 ? p : p + 1; // pagina din dreapta a deschiderii
      p = Math.max(1, Math.min(mod ? n + (n % 2 ? 0 : 1) : n, p));
      if (p === poz) return;
      if (Math.abs(p - poz) === pas()) { intoarce(p > poz ? 1 : -1); return; }
      ocupat = true;
      corp.classList.add('ab-sare');
      poz = p;
      arata().then(function () {
        setTimeout(function () { corp.classList.remove('ab-sare'); }, 20);
        bara(); vecini(); ocupat = false;
      });
    };

    // trasul foii cu mouse-ul sau degetul: foaia urmareste mana
    var trage = null;
    carte.addEventListener('pointerdown', function (e) {
      if (!doc || ocupat || e.button > 0) return;
      var r = carte.getBoundingClientRect();
      var dir = mod ? (e.clientX - r.left > r.width / 2 ? 1 : -1) : (e.clientX - r.left > r.width * 0.35 ? 1 : -1);
      if (!maiSunt(dir)) return;
      trage = { dir: dir, x0: e.clientX, t0: performance.now(), w: mod ? r.width / 2 : r.width, f: 0, gata: false, mutat: false };
      carte.setPointerCapture(e.pointerId);
    });
    carte.addEventListener('pointermove', function (e) {
      if (!trage) return;
      var dx = (e.clientX - trage.x0) * -trage.dir;
      if (!trage.mutat && Math.abs(dx) < 8) return;
      if (!trage.mutat) {
        trage.mutat = true;
        ocupat = true;
        oprireSinga();
        pregateste(trage.dir).then(function (noi) { if (trage) { trage.noi = noi; trage.gata = true; } }, function () { trage = null; ocupat = false; });
      }
      trage.f = Math.max(0, Math.min(1, dx / (trage.w * 1.6)));
      if (trage.gata) cadru(trage.dir, trage.f);
    });
    var lasa = function (e) {
      if (!trage) return;
      var tr = trage;
      trage = null;
      if (!tr.mutat) { oprireSinga(); intoarce(tr.dir); return; }
      if (!tr.gata) { ocupat = false; return; }
      var repede = (performance.now() - tr.t0) < 300 && tr.f > 0.08;
      if (tr.f > 0.4 || repede) {
        animeaza(tr.f, 1, 500 * (1 - tr.f) + 150, function (f) { cadru(tr.dir, f); }, function () { termina(tr.noi); });
      } else {
        animeaza(tr.f, 0, 400, function (f) { cadru(tr.dir, f); }, anuleaza);
      }
    };
    carte.addEventListener('pointerup', lasa);
    carte.addEventListener('pointercancel', lasa);

    /*
      „Răsfoiește singur”: fiecare deschidere sta pe ecran cat sa poata fi citita. Timpul vine din
      textul paginilor vazute (pdf.js il scoate din PDF): cam 3 cuvinte pe secunda, plus 5 secunde
      pentru poze si titluri, intre 8 secunde si 2 minute (oricine poate trece mai departe cu Înainte). Bara de sub carte se umple pana la intoarcere.
    */
    var cuvinte = new Map();
    var numara = function (p) {
      if (p < 1 || p > n) return Promise.resolve(0);
      if (!cuvinte.has(p)) {
        cuvinte.set(p, doc.getPage(p).then(function (pg) { return pg.getTextContent(); }).then(function (tc) {
          return tc.items.map(function (i) { return i.str || ''; }).join(' ').split(/\s+/).filter(function (w) { return w.length > 1; }).length;
        }, function () { return 0; }));
      }
      return cuvinte.get(p);
    };
    var timpCitire = function () {
      return Promise.all([numara(stanga()), numara(dreapta())]).then(function (c) {
        return Math.max(8000, Math.min(120000, 5000 + (c[0] + c[1]) / 3 * 1000));
      });
    };
    var timpBara = el.querySelector('[data-album-timp]');
    var timer = null, pornitSingur = false;
    var bara0 = function () { if (timpBara) { timpBara.style.transition = 'none'; timpBara.style.transform = 'scaleX(0)'; } };
    var programeaza = function () {
      if (!pornitSingur) return;
      if (!maiSunt(1)) { oprireSinga(); return; }
      timpCitire().then(function (ms) {
        if (!pornitSingur) return;
        bara0();
        if (timpBara) {
          void timpBara.offsetWidth;
          timpBara.style.transition = 'transform ' + ms + 'ms linear';
          timpBara.style.transform = 'scaleX(1)';
        }
        timer = setTimeout(function () {
          if (!pornitSingur) return;
          if (ocupat) { setTimeout(programeaza, 400); return; }
          intoarce(1);
          // dupa intoarcere, timpul pentru deschiderea noua
          var astept = setInterval(function () { if (!ocupat) { clearInterval(astept); programeaza(); } }, 150);
        }, ms);
      });
    };
    var oprireSinga = function () {
      if (!pornitSingur) return;
      pornitSingur = false;
      clearTimeout(timer);
      timer = null;
      bara0();
      el.classList.remove('album--singur');
      singur.setAttribute('aria-pressed', 'false');
      singur.lastChild.textContent = singur.getAttribute('data-eticheta');
    };
    singur.setAttribute('data-eticheta', singur.lastChild.textContent);
    singur.addEventListener('click', function () {
      if (pornitSingur) { oprireSinga(); return; }
      pornitSingur = true;
      el.classList.add('album--singur');
      singur.setAttribute('aria-pressed', 'true');
      singur.lastChild.textContent = t('Oprește');
      if (!maiSunt(1)) { mergiLa(1); setTimeout(programeaza, 600); return; }
      programeaza();
    });

    inapoi.addEventListener('click', function () { oprireSinga(); intoarce(-1); });
    inainte.addEventListener('click', function () {
      // in timpul rasfoirii singure, „Înainte” sare la urmatoarea deschidere si rasfoirea continua
      if (pornitSingur) {
        clearTimeout(timer);
        bara0();
        if (ocupat) return;
        intoarce(1);
        var astept = setInterval(function () { if (!ocupat) { clearInterval(astept); programeaza(); } }, 150);
        return;
      }
      intoarce(1);
    });
    carte.addEventListener('keydown', function (e) {
      var k = { ArrowRight: 1, PageDown: 1, ArrowLeft: -1, PageUp: -1 }[e.key];
      if (k) { e.preventDefault(); oprireSinga(); intoarce(k); }
      if (e.key === 'Home') { e.preventDefault(); mergiLa(1); }
      if (e.key === 'End') { e.preventDefault(); mergiLa(n); }
    });
    if (mare && el.querySelector('.album__scena').requestFullscreen) {
      mare.addEventListener('click', function () {
        if (document.fullscreenElement) document.exitFullscreen();
        else el.querySelector('.album__scena').requestFullscreen();
      });
    } else if (mare) {
      mare.hidden = true;
    }

    // la alta marime (ecran complet, telefon intors): paginile se deseneaza din nou, clare;
    // daca s-a schimbat modul (doua pagini / una), cartea se reaseaza la aceeasi pagina
    var rt;
    window.addEventListener('resize', function () {
      clearTimeout(rt);
      rt = setTimeout(function () {
        if (!doc || ocupat) return;
        var m = dublu();
        if (m !== mod) {
          var vazuta = mod ? Math.max(1, poz - 1) : poz;
          mod = m;
          corp.classList.toggle('ab-dublu', mod);
          poz = mod ? (vazuta % 2 ? vazuta : vazuta + 1) : vazuta;
          if (!mod) poz = Math.min(poz, n);
        }
        arata().then(function () { bara(); vecini(); });
      }, 250);
    });

    var miniaturi = function () {
      if (!mini) return;
      var frag = document.createDocumentFragment();
      for (var p = 1; p <= n; p++) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'album__mini';
        b.setAttribute('data-p', p);
        b.setAttribute('aria-label', t('Pagina') + ' ' + p);
        b.style.setProperty('--i', p % 12);
        b.innerHTML = '<span>' + p + '</span>';
        frag.appendChild(b);
      }
      mini.appendChild(frag);
      mini.addEventListener('click', function (e) {
        var b = e.target.closest('[data-p]');
        if (b) { oprireSinga(); mergiLa(parseInt(b.getAttribute('data-p'), 10)); }
      });
      var io = new IntersectionObserver(function (ints) {
        ints.forEach(function (i) {
          if (!i.isIntersecting) return;
          io.unobserve(i.target);
          deseneaza(parseInt(i.target.getAttribute('data-p'), 10), 160, true).then(function (c) {
            c.setAttribute('aria-hidden', 'true');
            i.target.insertBefore(c, i.target.firstChild);
            i.target.classList.add('is-gata');
          });
        });
      }, { root: mini, rootMargin: '0px 300px' });
      mini.querySelectorAll('[data-p]').forEach(function (b) { io.observe(b); });
    };

    corp.classList.toggle('ab-dublu', mod);
    stare.textContent = t('Se deschide albumul…');
    import(base + 'pdf.min.js?v=6.5.438-legacy').then(function (pdfjs) {
      pdfjs.GlobalWorkerOptions.workerSrc = base + 'pdf.worker.min.js?v=6.5.438-legacy';
      return pdfjs.getDocument({
        url: pdfUrl, rangeChunkSize: 262144,
        // pozele albumului sunt JPEG 2000 (au nevoie de wasm/openjpeg.wasm); fonturile, hartile de
        // caractere si profilurile de culoare vin tot din folderul pdf.js, fisiere statice
        wasmUrl: base + 'wasm/', standardFontDataUrl: base + 'standard_fonts/', cMapUrl: base + 'cmaps/', cMapPacked: true, iccUrl: base + 'iccs/'
      }).promise;
    }).then(function (d) {
      doc = d;
      n = d.numPages;
      return arata();
    }).then(function () {
      el.classList.add('album--gata');
      stare.hidden = true;
      bara();
      vecini();
      miniaturi();
      // cartea inchisa se deschide singura, o data, ca la prima rasfoire
      if (mod && !calm()) setTimeout(function () { if (poz === 1 && !ocupat) intoarce(1); }, 900);
    }).catch(function (err) {
      if (window.console) console.error('Albumul nu s-a putut deschide:', err);
      stare.textContent = t('Albumul nu s-a putut deschide aici. Îl puteți descărca de mai jos.');
      var micT = document.createElement('small');
      micT.className = 'album__motiv';
      micT.textContent = String(err && (err.message || err.name) || err).slice(0, 160);
      stare.appendChild(document.createElement('br'));
      stare.appendChild(micT);
      el.classList.add('album--eroare');
    });
  };

  var porneste = function () {
    document.querySelectorAll('[data-album]').forEach(function (el) {
      if (!('IntersectionObserver' in window)) { init(el); return; }
      var io = new IntersectionObserver(function (ints) {
        if (ints.some(function (i) { return i.isIntersecting; })) { io.disconnect(); init(el); }
      }, { rootMargin: '300px 0px' });
      io.observe(el);
    });
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', porneste);
  else porneste();
})();
