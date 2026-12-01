/*
  Traducerea automata din Panoul muzeului, facuta de browser (Google Chrome), fara niciun
  serviciu extern, cheie sau program pe server: Chrome are traducatorul Google inclus
  (Translator API, Chrome 138+). Modelul fiecarei limbi se descarca o singura data in
  Chrome, apoi traducerea se face pe calculatorul celui care lucreaza in panou.

  window.MiTraduce:
    .limbi                        ['en', 'fr', 'de', 'es']
    .exista()                     browserul are traducatorul?
    .stare(limba)                 Promise: 'available' | 'downloadable' | 'downloading' | 'unavailable'
    .pregateste(limbi, progres)   Promise: pregateste traducatorii (prima data descarca modelele;
                                  trebuie pornit dintr-un clic al utilizatorului)
    .text(text, limba)            Promise: textul tradus
    .html(html, limba)            Promise: HTML-ul tradus, cu etichetele pastrate (se traduc doar
                                  textele si descrierile pozelor; adresele raman neatinse)

  Il folosesc formularul panoului (previzualizarea) si pagina panoului (traducerea articolelor
  salvate, trimisa apoi pe site: vezi html/com_content/article/panou.php).
*/
(function () {
  'use strict';
  var limbi = ['en', 'fr', 'de', 'es'];
  var gata = {};
  var exista = function () { return 'Translator' in self; };
  // unele browsere bazate pe Chromium (nu Google Chrome) au functia, dar fara modelele Google:
  // intrebarea nu primeste raspuns niciodata, asa ca dupa 8 secunde o socotim indisponibila
  var stare = function (l) {
    if (!exista()) return Promise.resolve('unavailable');
    return Promise.race([
      self.Translator.availability({ sourceLanguage: 'ro', targetLanguage: l }).catch(function () { return 'unavailable'; }),
      new Promise(function (ok) { setTimeout(function () { ok('unavailable'); }, 8000); })
    ]);
  };
  var pregateste = function (ls, progres) {
    ls = ls || limbi;
    return Promise.all(ls.map(function (l) {
      if (gata[l]) return gata[l];
      gata[l] = self.Translator.create({
        sourceLanguage: 'ro',
        targetLanguage: l,
        monitor: function (m) {
          m.addEventListener('downloadprogress', function (e) { if (progres) progres(l, e.loaded); });
        }
      }).catch(function (err) { delete gata[l]; throw err; });
      return gata[l];
    }));
  };
  var text = function (s, l) {
    if (!String(s).trim()) return Promise.resolve(s);
    return pregateste([l]).then(function (t) { return t[0].translate(s); });
  };
  // HTML: fiecare bucata de text (nodurile text ale unui paragraf, titlu, element de lista...)
  // se traduce separat; spatiile de la capete raman, ca textul sa nu se lipeasca de etichete
  var html = function (h, l) {
    var tpl = document.createElement('template');
    tpl.innerHTML = h;
    var noduri = [];
    var w = document.createTreeWalker(tpl.content, NodeFilter.SHOW_TEXT, {
      acceptNode: function (n) {
        var p = n.parentNode;
        if (!n.nodeValue.trim()) return NodeFilter.FILTER_REJECT;
        if (p && /^(SCRIPT|STYLE|CODE|PRE)$/.test(p.nodeName)) return NodeFilter.FILTER_REJECT;
        // ce e marcat intentionat in romana (lang="ro") ramane asa
        if (p && p.closest && p.closest('[lang="ro"]')) return NodeFilter.FILTER_REJECT;
        return NodeFilter.FILTER_ACCEPT;
      }
    });
    while (w.nextNode()) noduri.push(w.currentNode);
    var atribute = Array.prototype.slice.call(tpl.content.querySelectorAll('img[alt], [title]'));
    return pregateste([l]).then(function (t) {
      var tr = t[0];
      var lant = Promise.resolve();
      noduri.forEach(function (n) {
        lant = lant.then(function () {
          var v = n.nodeValue;
          var st = v.match(/^\s*/)[0], dr = v.match(/\s*$/)[0];
          return tr.translate(v.trim()).then(function (x) { n.nodeValue = st + x + dr; });
        });
      });
      atribute.forEach(function (el) {
        ['alt', 'title'].forEach(function (a) {
          var v = el.getAttribute(a);
          if (v && v.trim()) lant = lant.then(function () { return tr.translate(v).then(function (x) { el.setAttribute(a, x); }); });
        });
      });
      return lant.then(function () { return tpl.innerHTML; });
    });
  };
  window.MiTraduce = { limbi: limbi, exista: exista, stare: stare, pregateste: pregateste, text: text, html: html };
})();
