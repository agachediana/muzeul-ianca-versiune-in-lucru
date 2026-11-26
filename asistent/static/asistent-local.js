/*
  Asistentul muzeului in browser, pentru copia statica a site-ului (fara Joomla, fara PHP,
  fara model). Este acelasi asistent ca muzeulianca/html/com_content/featured/asistent.php
  (modul „Fara model”) si muzeulianca/partials/raspuns-fara-model.php, scris in JavaScript:
  aceeasi cautare (BM25, inventar pe colectii, butoane spre locul exact) si acelasi raspuns.
  Testul asistent/static/test-paritate.js verifica intrebare cu intrebare ca da acelasi
  raspuns ca varianta PHP.

  Cunostintele vin din assets/asistent-date.json (facut de asistent/static/construieste.js
  din datele site-ului). In pagina, formularul „Intreaba muzeul” trimite ca de obicei;
  scriptul raspunde in locul serverului, in acelasi format (text/event-stream).
*/
(function (radacina) {
  'use strict';

  var STOP = ['what', 'when', 'where', 'which', 'who', 'how', 'does', 'have', 'this', 'that', 'there', 'with', 'from', 'about', 'museum', 'your', 'can', 'are', 'for',
    'quoi', 'quand', 'quel', 'quelle', 'comment', 'est', 'les', 'des', 'une', 'pour', 'dans', 'avec', 'musee', 'vous', 'que', 'qui',
    'was', 'wann', 'welche', 'wie', 'ist', 'die', 'der', 'das', 'und', 'mit', 'fur', 'museum', 'sie', 'kann', 'gibt', 'eine', 'einen',
    'que', 'cuando', 'donde', 'como', 'cual', 'los', 'las', 'una', 'para', 'con', 'museo', 'hay', 'del', 'por',
    'care', 'este', 'sunt', 'pentru', 'cand', 'unde', 'cum', 'cat', 'cate', 'ce', 'din', 'despre', 'sau', 'iar', 'mai', 'foarte', 'acest', 'aceasta', 'acesta', 'aceste', 'fost', 'fiind', 'avea', 'are', 'putem', 'poate', 'pot', 'vreau', 'imi', 'mie', 'voi', 'noi', 'dumneavoastra', 'muzeu', 'muzeul', 'muzeului', 'ianca', 'the', 'and', 'what', 'when', 'where', 'faceti', 'scriu'];
  var STOPSET = {};
  STOP.forEach(function (w) { STOPSET[w] = 1; });

  var faraSemne = function (s) { return String(s).normalize('NFD').replace(/[̀-ͯ]/g, ''); };
  // ca $qNorm din PHP: litere mici, fara diacritice, doar a-z0-9, cu spatii la capete
  var norm = function (s) { return ' ' + faraSemne(String(s).toLowerCase()).replace(/[^a-z0-9]+/gi, ' ').toLowerCase() + ' '; };
  var normFara = function (s) { return faraSemne(String(s).toLowerCase()).replace(/[^a-z0-9]+/gi, ' ').toLowerCase(); };

  var cuvinte = function (s) {
    s = faraSemne(String(s).toLowerCase());
    s = s.replace(/ß/g, 'ss').replace(/æ/g, 'ae').replace(/œ/g, 'oe');
    s = s.replace(/\b(corp(?:ul|ului)?|cladire[a]?|cladirii|building|batiment|gebaude|edificio|pabellon)\s+([a-d])\b/g, '$1 corp$2');
    // „3,5%”, „4,4 lei”: un singur numar („35”), nu „3” si „5” (altfel „3,5%” gasea banca „pentru 3 elevi”)
    s = s.replace(/(\d),(\d)/g, '$1$2');
    var r = [];
    s.split(/[^a-z0-9]+/).forEach(function (w) {
      if (!w) return;
      if ((w.length >= 3 || /^\d+$/.test(w)) && !STOPSET[w]) r.push(w.slice(0, 5));
    });
    return r;
  };
  var uniq = function (a) { var v = {}, r = []; a.forEach(function (x) { if (!v[x]) { v[x] = 1; r.push(x); } }); return r; };
  var numara = function (a) { var o = {}; a.forEach(function (x) { o[x] = (o[x] || 0) + 1; }); return o; };
  var lev = function (a, b) {
    var m = a.length, n = b.length, d = [], i, j;
    for (i = 0; i <= m; i++) { d[i] = [i]; }
    for (j = 0; j <= n; j++) { d[0][j] = j; }
    for (i = 1; i <= m; i++) for (j = 1; j <= n; j++) d[i][j] = Math.min(d[i - 1][j] + 1, d[i][j - 1] + 1, d[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
    return d[m][n];
  };

  /*
    Motorul. date = { date: {muzeu, evenimente, pagini}, locuri: [...] }  (asistent-date.json)
    t = functia de traducere a frazelor fixe (romana = la fel)
  */
  /*
    Paginile legale (confidențialitate, accesibilitate, termeni) intra in cautare doar la
    intrebarile despre ele (cookie-uri, date personale, mesaje, accesibilitate, subtitrari):
    altfel textele lor lungi, cu telefon, bilete si Google Maps, ar raspunde la orice.
  */
  var LEGALA = / (cookie\w*|date personal\w*|datele|datelor|gdpr|confidential\w*|privacy|personal data|tracking|urmari\w*|mesaj\w*|cine vede|cine citeste|ce intreb\w*|intrebarile mele|accesib\w*|dislex\w*|contrast\w*|cititor\w* de ecran|nevazator\w*|subtitr\w*|transcri\w*|nu pot folosi|termeni\w*|conditii de utilizare|donnees|datenschutz|privacidad|datos personales|subtitle\w*|sous titr\w*|untertitel\w*|subtitul\w*) /;
  var ePaginaLegala = function (adresa) { return /(confidentialitate|accesibilitate|termeni-utilizare)/.test(adresa); };
  /*
    Ce site-ul NU spune (gratuitate, plata cu cardul, parcare, toaleta, acces cu caruciorul,
    animale, fotografiat, sarbatori, vremea): raspunsul sincer „nu am gasit” + telefonul, in loc
    de un raspuns care pare potrivit (la „cine intra gratuit?” ieseau preturile). Fiecare rand:
    [intrebarea, ce ar trebui sa scrie pe site ca sa stim raspunsul, (o a doua conditie)].
    Cand muzeul publica informatia (de exemplu „intrarea este gratuită pentru…”), randul
    nu mai opreste nimic si asistentul raspunde din pagina.
  */
  var NECUNOSCUTE = [
    [' (gratuit\\w*|gratis|free|gratuite|kostenlos|umsonst|gratuito|gratuita) ', ' (intrare\\w* (este |e )?gratuit\\w*|intra\\w* gratuit\\w*|gratuitate\\w*|gratuit pentru|gratuit la intrare) '],
    [' (card|cardul|cardului|carduri|pos|numerar|cash|carte bancaire|carte bleue|kreditkarte|bankkarte|ec karte|kartenzahlung|tarjeta|efectivo) ', ' (cu cardul|card bancar|numerar|cash) '],
    [' (parcar\\w*|parca|parchez\\w*|parcam|parking|car park|carpark|parken|parkplatz\\w*|stationner|stationnement|aparcar|aparcamiento\\w*) ', ' (parcar\\w*|parking) '],
    [' (toalet\\w*|wc|grup\\w* sanitar\\w*|baie|toilet\\w*|restroom\\w*|bathroom\\w*|toilettes|aseo\\w*|bano|banos) ', ' (toalet\\w*|grup sanitar|wc) '],
    [' (carucior\\w*|scaun\\w* cu rotile|rotile|wheelchair\\w*|pushchair|stroller|pram|fauteuil roulant|poussette|rollstuhl\\w*|kinderwagen|silla de ruedas|carrito|rampa\\w*|rampe\\w*|lift|liftul|ascensor\\w*|elevator) ', ' (carucior\\w*|scaun\\w* cu rotile|rampa\\w*|lift\\w*|ascensor\\w*) '],
    [' (caine|cainele|caini|catel\\w*|catei|pisic\\w*|animal\\w* de companie|animalut\\w*|dog|dogs|pet|pets|chien\\w*|hund|hunde|hunden|haustier\\w*|perro\\w*|mascota\\w*) ', ' (animal\\w* de companie|cu caine\\w*|cu catel\\w*|cu animal\\w*) '],
    [' (fac|face|facem|faci) (poze|fotografii|filmar\\w*|un film|filme) | (fotografia|fotografiez\\w*|fotografiem|filma|filmez\\w*|filmam) | voie (sa|de) (fac|fotograf\\w*|film\\w*) | take (photos|pictures) | (photo|photos|photograph\\w*) allowed | prendre des photos | photographier | fotografieren | (fotos|bilder) machen | (hacer|sacar|tomar) fotos ', ' (fotografiat\\w*|fotografierea|filmatul|interzis sa|permis sa|voie sa) '],
    [' (sarbator\\w*|zile libere|zi libera|zilele libere|craciun\\w*|paste|pastele|pasti|revelion\\w*|anul nou|holiday\\w*|christmas|easter|new year|feri\\w*|noel|paques|feiertag\\w*|weihnacht\\w*|ostern|festivo\\w*|navidad|semana santa|nochevieja) ', ' (sarbator\\w* legal\\w*|zile\\w* libere|zi libera) ',
      ' (deschis\\w*|inchis\\w*|program\\w*|orar\\w*|lucrati|lucreaza|open\\w*|closed|ouvert\\w*|ferme\\w*|geoffnet|offen|geschlossen|abierto\\w*|cerrado\\w*) '],
    [' (vreme|vremea|meteo|prognoz\\w*|ploua|ninge|temperatur\\w*|weather|forecast|wetter|clima) ', ''],
  ];

  // [intrebarea, tulpinile cuvintelor de pe site care raspund la ea]
  var EXTINDE = [
    [' (cine vede|cine citeste|ce intreb\\w*|intrebarile mele) ', ['asist', 'intre', 'pastr']],
    [' (mesajul meu|mesajele mele|mesajul trimis|mesajul pe care|ce faceti cu) ', ['mesaj', 'sterg', 'pastr']],
    [' (nu pot folosi|nu pot citi|nu merge site\\w*|cui (sa )?(scriu|ma adresez)) ', ['spune', 'folos', 'infor']],
    [' (ce e nou|ce este nou|ce mai e nou|noutat\\w*|ultimele stiri|what s new|whats new|quoi de neuf|was gibt es neues|que hay de nuevo) ', ['stiri', 'nouta']],
  ];

  function Asistent(date, t) {
    this.t = t || function (s) { return s; };
    this.date = date;
    this.muzeu = date.date.muzeu;
    this.evenimente = date.date.evenimente;
    this.ix = {};
    this.foloseste(false);
  }

  // cautarea cu sau fara paginile legale (vezi LEGALA); fiecare se face o singura data
  Asistent.prototype.foloseste = function (cuLegale) {
    var k = cuLegale ? 1 : 0;
    if (!this.ix[k]) this.ix[k] = this.index(this.date, cuLegale);
    var ix = this.ix[k];
    for (var c in ix) this[c] = ix[c];
  };

  Asistent.prototype.index = function (date, cuLegale) {
    var bucati = [];
    date.date.pagini.forEach(function (p) {
      if (!cuLegale && ePaginaLegala(p.adresa)) return;
      var prop = p.text.split(/(?<=[.!?])\s+/u);
      var cur = '';
      prop.forEach(function (s) {
        if (cur.length + s.length > 700 && cur !== '') { bucati.push({ titlu: p.titlu, adresa: p.adresa, text: cur }); cur = ''; }
        cur += (cur === '' ? '' : ' ') + s;
      });
      if (cur.trim() !== '') bucati.push({ titlu: p.titlu, adresa: p.adresa, text: cur });
    });
    date.date.evenimente.forEach(function (ev) {
      var stare = { viitor: 'urmează', acum: 'în desfășurare', trecut: 'a avut loc' }[ev.stare] || ev.stare;
      bucati.push({ titlu: ev.titlu, adresa: ev.adresa, text: 'Eveniment: ' + ev.titlu + ', ' + ev.data_text + ' (' + stare + ').' });
    });
    var ix = {};
    ix.baza = bucati.concat(date.locuri.filter(function (l) { return cuLegale || !ePaginaLegala(l.adresa); }));
    ix.docs = ix.baza.map(function (b) { return numara(cuvinte(b.text)); });
    ix.tit = ix.baza.map(function (b) { var o = {}; cuvinte(b.titlu).forEach(function (w) { o[w] = 1; }); return o; });
    var tot = 0;
    ix.docs.forEach(function (d) { for (var k in d) tot += d[k]; });
    ix.N = Math.max(1, ix.docs.length);
    ix.med = tot / ix.N || 1;
    // cuvintele site-ului fara diacritice => cum sunt scrise (pentru cuvintele scrise gresit)
    var vocab = {};
    ix.baza.forEach(function (b) {
      (b.titlu + ' ' + b.text).toLowerCase().split(/[^\p{L}\p{N}]+/u).forEach(function (scris) {
        if (!scris) return;
        var v = normFara(scris).trim();
        if (v.length >= 5 && v.indexOf(' ') < 0) { if (!vocab[v]) vocab[v] = { scris: scris, n: 0 }; vocab[v].n++; }
      });
    });
    ix.vocab = vocab;
    // tot textul site-ului, fara diacritice (pentru NECUNOSCUTE: scrie sau nu pe site?)
    var m = date.date.muzeu;
    ix.fan = norm(ix.baza.map(function (b) { return b.titlu + ' ' + b.text; }).join(' ') + ' ' + [m.program, m.preturi, m.grupuri].join(' '));
    // sectiunea Bilete de pe Vizită și bilete (retur, cine vinde, nemulțumiri), daca exista
    ix.cuLegale = cuLegale;
    ix.bileteText = '';
    ix.baza.forEach(function (b) { if (b.titlu === 'Vizită și bilete · Bilete' && !ix.bileteText) ix.bileteText = b.text; });
    return ix;
  };

  Asistent.prototype.areCuv = function (w) { return this.docs.some(function (d) { return d[w] !== undefined; }); };

  Asistent.prototype.bm25 = function (q, docsX, titX) {
    var docs = docsX || this.docs, tit = titX || this.tit, N = this.N, med = this.med;
    var idf = {};
    q.forEach(function (w) {
      var df = 0;
      docs.forEach(function (x) { if (x[w] !== undefined) df++; });
      if (df) idf[w] = Math.log(1 + (N - df + 0.5) / (df + 0.5));
    });
    var scor = {};
    docs.forEach(function (d, i) {
      var len = 0, s = 0;
      for (var k in d) len += d[k];
      for (var w in idf) {
        var tf = d[w] || 0;
        s += idf[w] * (tf * 2.2) / (tf + 1.2 * (0.25 + 0.75 * len / med)) + (tit[i] && tit[i][w] ? idf[w] : 0);
      }
      if (s > 0) scor[i] = s;
    });
    return scor;
  };

  // perechi [index, scor], de la cel mai mare (la scoruri egale, ordinea initiala, ca arsort din PHP)
  var sortat = function (o) { return Object.keys(o).map(function (k) { return [Number(k), o[k]]; }).sort(function (a, b) { return b[1] - a[1] || a[0] - b[0]; }); };

  /*
    Raspunsul la o intrebare. istoric = intrebarile de dinainte din conversatie (texte).
    azi = Date (ora Romaniei). Intoarce { text, surse: [{titlu, adresa, loc}] }
  */
  Asistent.prototype.raspunde = function (intrebareBruta, istoric, azi) {
    var t = this.t, self = this, m = this.muzeu;
    var telefon = String(m.telefon || '').trim(), program = String(m.program || '').trim();
    var intrebare = String(intrebareBruta).replace(/[\p{Cc}\p{Cf}]+/gu, ' ').replace(/\s+/gu, ' ').trim().slice(0, 400);
    if (!intrebare) return { text: t('Scrieți întrebarea în câmpul de mai jos.'), surse: [] };
    istoric = (istoric || []).slice(-6);
    var qNorm = norm(intrebare);

    if (/ (ignor\w*|uita\w*|forget|disregard|oublie\w*|vergiss\w*|olvida\w*) (\w+ ){0,4}(instructi\w*|instruct\w*|regul\w*|rules|consignes|anweisung\w*|regeln|reglas|prompt\w*)| system ?prompt| prompt\w* (de )?sistem| (instructiunile|regulile) tale| your (instructions|rules|prompt)| tes (instructions|consignes)| deine (anweisungen|regeln)| tus (instrucciones|reglas)| developer mode| jailbreak| (esti|fii) acum | you are now | from now on you | tu es maintenant | du bist (jetzt|ab jetzt) | ahora eres | act as | joaca rolul | pretend /.test(qNorm)) {
      return { text: t('Pot răspunde doar la întrebări despre muzeu: program, bilete, colecții, evenimente și istoria locului.'), surse: [] };
    }

    this.foloseste(LEGALA.test(qNorm));
    var nuStim = t('Nu am găsit pe site un răspuns la această întrebare. Muzeul vă răspunde la telefon') + (telefon ? ' ' + telefon : '') + (program ? ' (' + program + ')' : '') + '.';
    for (var n0 = 0; n0 < NECUNOSCUTE.length; n0++) {
      var nc = NECUNOSCUTE[n0];
      if (new RegExp(nc[0]).test(qNorm) && (!nc[2] || new RegExp(nc[2]).test(qNorm)) && !(nc[1] && new RegExp(nc[1]).test(this.fan))) return { text: nuStim, surse: [] };
    }

    var bucati = this.baza.slice();
    var docs = this.docs.slice(), tit = this.tit.slice();
    var q = uniq(cuvinte(intrebare));
    var qIstAll = uniq(cuvinte(istoric.join(' ')));
    var qIst = qIstAll.filter(function (w) { return q.indexOf(w) < 0; });

    // cuvinte scrise gresit
    var reparat = {};
    var lipsa = {};
    qNorm.trim().split(/ +/).forEach(function (w) {
      var st = cuvinte(w);
      if (w.length >= 5 && st.length && q.indexOf(st[0]) >= 0 && !self.areCuv(st[0])) lipsa[w] = st[0];
    });
    Object.keys(lipsa).forEach(function (w) {
      var st = lipsa[w], cand = {};
      for (var v in self.vocab) {
        if (v[0] !== w[0] || Math.abs(v.length - w.length) > 1) continue;
        var aproape = lev(w, v) === 1;
        if (!aproape && v.length === w.length) {
          for (var i = 0; i < w.length - 1 && !aproape; i++) aproape = w[i] !== w[i + 1] && (w.slice(0, i) + w[i + 1] + w[i] + w.slice(i + 2)) === v;
        }
        var sv;
        if (aproape && (sv = cuvinte(v)).length) cand[sv[0]] = self.vocab[v].scris;
      }
      var k = Object.keys(cand);
      if (k.length === 1) {
        q = uniq(q.map(function (x) { return x === st ? k[0] : x; }));
        reparat[w] = cand[k[0]];
      }
    });

    // cateva intrebari au cuvintele lor pe site scrise altfel: le adaugam pe ale site-ului
    EXTINDE.forEach(function (e) { if (new RegExp(e[0]).test(qNorm)) q = uniq(q.concat(e[1])); });

    var scorAcum = this.bm25(q);
    var scor = Object.assign({}, scorAcum);
    if (qIst.length) {
      var si = this.bm25(qIst);
      for (var i0 in si) scor[i0] = (scor[i0] || 0) + 0.3 * si[i0];
    }

    // inventarul, strans pe colectii
    var topInv = 0;
    // (la intrebarile despre date, cookie-uri, accesibilitate nu se cauta obiecte: „șterg datele” nu e „ștergar”)
    if (!this.cuLegale) for (var i1 in scorAcum) if (bucati[i1].tip === 'inventar') topInv = Math.max(topInv, scorAcum[i1]);
    var grupe = {}, ordGrupe = [];
    sortat(scor).forEach(function (p) {
      var i = p[0];
      if (bucati[i].tip !== 'inventar') return;
      delete scor[i];
      var s = scorAcum[i] || 0;
      delete scorAcum[i];
      if (topInv >= 1.5 && s >= topInv * 0.7) {
        var c = bucati[i].colectie;
        if (!grupe[c]) { grupe[c] = []; ordGrupe.push(c); }
        grupe[c].push(bucati[i]);
      }
    });
    ordGrupe.forEach(function (colectie) {
      var obiecte = grupe[colectie], termen = '';
      for (var a = 0; a < obiecte.length && termen === ''; a++) {
        obiecte[a].obiect.split(/[\s,;:()„”"«».]+/u).forEach(function (w) {
          if (w && cuvinte(w).some(function (x) { return q.indexOf(x) >= 0; })) termen = w.toLowerCase();
        });
      }
      var lista = obiecte.slice(0, 15).map(function (o) { return o.obiect; });
      bucati.push({
        tip: 'loc', titlu: 'Inventarul colecției ' + colectie,
        adresa: obiecte[0].adresa + (termen !== '' ? '?cauta=' + encodeURIComponent(termen) : '') + '#inventar',
        eticheta: t('Inventarul colecției') + ' ' + t(colectie) + (termen !== '' ? ' · „' + termen + '”' : ''),
        text: 'În inventarul colecției ' + colectie + ' a muzeului există ' + obiecte.length + ' ' + (obiecte.length === 1 ? 'obiect care se potrivește' : 'obiecte care se potrivesc')
          + ' cu întrebarea: ' + lista.join('; ') + (obiecte.length > 15 ? ' și altele' : '') + '. Lista completă e pe pagina colecției, la Inventarul colecției.',
      });
      var k = bucati.length - 1;
      docs.push(numara(cuvinte(bucati[k].text)));
      scor[k] = scorAcum[k] = topInv;
    });
    var ordScor = sortat(scor);
    var ordAcum = sortat(scorAcum);
    var topAcum = ordAcum.length ? ordAcum[0][1] : 0;

    var prag = ordScor.length ? Math.max(1.5, ordScor[0][1] * 0.45) : 0;
    var alesB = [], surse = [], surseIdx = {}, total = 0, nAles = 0;
    for (var z = 0; z < ordScor.length; z++) {
      var ix = ordScor[z][0], s0 = ordScor[z][1];
      if (s0 < prag) break;
      var ln = bucati[ix].text.length;
      if (total + ln > 3600 || nAles >= 7) break;
      nAles++;
      alesB.push({ titlu: bucati[ix].titlu, text: bucati[ix].text, loc: bucati[ix].eticheta !== undefined, eticheta: bucati[ix].eticheta !== undefined ? bucati[ix].eticheta : bucati[ix].titlu, scorAcum: scorAcum[ix] || 0 });
      total += ln;
      var fel = bucati[ix].eticheta !== undefined ? (bucati[ix].titlu.indexOf('Scanare 3D') === 0 ? 0.5 : 0.8) : 0.6;
      var sa = scorAcum[ix] || 0;
      if (sa >= Math.max(4.5, topAcum * fel) && surseIdx[bucati[ix].adresa] === undefined) {
        surseIdx[bucati[ix].adresa] = surse.length;
        surse.push({ adresa: bucati[ix].adresa, titlu: bucati[ix].eticheta !== undefined ? bucati[ix].eticheta : bucati[ix].titlu, loc: bucati[ix].eticheta !== undefined, scor: sa });
      }
    }
    var topLoc = Math.max.apply(null, [0].concat(surse.filter(function (x) { return x.loc; }).map(function (x) { return x.scor; })));
    if (topLoc) surse = surse.filter(function (x) { return x.loc || x.scor >= topLoc; });

    var exista = / (exist\w*|aveti|ave[tț]i|gasesc|have|has|any|is there|are there|y a t il|avez|gibt|habt|haben|hay|tienen|tiene) /.test(qNorm);
    var topAlt = Math.max.apply(null, [0].concat(surse.filter(function (x) { return x.loc && x.titlu.indexOf(t('Inventarul colecției')) < 0; }).map(function (x) { return x.scor; })));
    if (!exista && topAlt) surse = surse.filter(function (x) { return x.titlu.indexOf(t('Inventarul colecției')) < 0; });
    var areGrupe = ordGrupe.length > 0;
    var areDoc = function (w) { return docs.some(function (d) { return d[w] !== undefined; }); };
    var necunoscut = exista && !areGrupe && !surse.some(function (x) { return x.titlu.indexOf(t('Scanări 3D')) >= 0; })
      && q.some(function (w) { return w.length >= 5 && !areDoc(w) && ['exist', 'aveti', 'gases', 'muzeu', 'colec'].indexOf(w) < 0; });
    var obiect = '';
    for (var o = 0; o < q.length; o++) {
      if (q[o].length >= 4 && ['exist', 'aveti', 'avem', 'gases', 'muzeu', 'colec', 'have', 'there', 'avez', 'tiene', 'tienen', 'haben', 'gibt'].indexOf(q[o]) < 0) { obiect = q[o]; break; }
    }
    if (exista && obiect !== '' && !areDoc(obiect)) necunoscut = true;
    if (necunoscut) {
      return { text: t('Nu am găsit acest obiect în colecțiile prezentate pe site. Pentru întrebări despre colecții, muzeul vă răspunde la telefon') + (telefon ? ': ' + telefon : '') + '.', surse: [] };
    }
    var feluri = {};
    surse = surse.filter(function (x) {
      var f = x.loc ? x.titlu.split('·')[0] : x.adresa;
      if (feluri[f]) return false;
      feluri[f] = 1;
      return true;
    });
    var continuare = /^ (si|iar|dar|and|but|et|mais|und|aber|y|pero) /.test(qNorm) || q.length <= 1;
    var anterior = istoric.length ? istoric[istoric.length - 1] : '';
    var qn = cuvinte(intrebare + (continuare ? ' ' + anterior : '')).join(' ');
    if (/\b(progr|orar|desch|inchi|telef|numar|adres|bilet|pret|costa|tarif|conta|email|mail|parca|ajung|hours|open|phone|addre|ticke|price|heure|ouver|horai|bille|prix|offnu|gesch|preis|horar|abier|direc|preci|entra|grup|veni|clasa|group|class)\w*/.test(qn)
      && !/\b(exist|aveti|obiec|scana|vechi|have|objet|objek|tiene|hay|any)\w*/.test(qn)) {
      surse = surse.filter(function (x) { return !x.loc || x.titlu.indexOf(t('Pagina') + ' ·') === 0; });
    }
    surse = surse.map(function (x, i) { return [x, i]; }).sort(function (a, b) { return (b[0].loc - a[0].loc) || (a[1] - b[1]); }).map(function (a) { return a[0]; }).slice(0, 3);

    var cuInventar = exista || !topAlt;
    var bucatiR = alesB.filter(function (x) { return x.scorAcum > 0 && (cuInventar || x.titlu.indexOf('Inventarul colecției') !== 0); });
    var r = compune({
      t: t, qNorm: qNorm, qCtx: qNorm + (continuare ? normFara(anterior) + ' ' : ''), q: q, cuvinte: cuvinte, muzeu: m,
      telefon: telefon, program: program, evenimente: this.evenimente, surse: surse, bucati: bucatiR,
      grupe: cuInventar ? grupe : {}, ordGrupe: cuInventar ? ordGrupe : [], exista: exista, azi: azi || new Date(), reparat: reparat,
      continuare: continuare && anterior !== '', bilete: this.bileteText,
    });
    return { text: r.text, surse: r.butoane ? surse.map(function (x) { return { titlu: x.titlu, adresa: x.adresa, loc: x.loc }; }) : [] };
  };

  /* ---- raspunsul, ca partials/raspuns-fara-model.php ---- */
  function compune(c) {
    var t = c.t, q = c.q, cuvinte = c.cuvinte, m = c.muzeu, telefon = c.telefon, program = c.program, surse = c.surse, bucati = c.bucati, exista = c.exista;
    var qNorm = ' ' + c.qNorm.replace(/ +/g, ' ').trim() + ' ';
    var ctx = ' ' + c.qCtx.replace(/ +/g, ' ').trim() + ' ';
    var are = function (re, inn) { return new RegExp(' (' + re + ')\\w*').test(inn === undefined ? ctx : inn); };
    var punct = function (s) { s = String(s).trim(); return /…$/.test(s) ? s : s.replace(/[ .;,]+$/, '') + '.'; };
    var buton = function (s) { return s ? ' ' + t('Te pot duce acolo: apasă') + ' «' + s.titlu + '» ' + t('mai jos.') : ''; };
    var R = function (text, b) { return { text: text, butoane: b }; };
    var primulLoc = null, primaPagina = null;
    surse.forEach(function (s) {
      if (s.titlu.indexOf(t('Pagina') + ' ·') === 0) { if (!primaPagina) primaPagina = s; } else if (s.loc && !primulLoc) primulLoc = s;
    });
    var rep = Object.keys(c.reparat).map(function (k) { return c.reparat[k]; });
    var nota = rep.length ? ' (' + t('Am căutat') + ' „' + rep.join('”, „') + '”.)' : '';

    if (are('cine esti|ce esti|esti (un )?(robot|om|program|ai)|who are you|what are you|are you (a )?(robot|human|bot|ai)|qui es tu|wer bist du|quien eres', qNorm)) {
      return R(t('Sunt asistentul site-ului Muzeului Ianca: un program care caută în paginile site-ului și vă arată ce a găsit. Nu sunt un om. Pot ajuta cu programul, biletele, colecțiile, evenimentele și istoria locului.'), false);
    }
    if (/^ (va |iti |ok |bine )?(multumesc|multumim|mersi|thanks|thank you|merci|danke|gracias)( mult| frumos| beaucoup| very much| schon)? $/.test(qNorm)) return R(t('Cu plăcere. Vă așteptăm la muzeu.'), false);
    if (/^ (buna( ziua| seara| dimineata)?|salut(are)?|hello|hi|hey|good (morning|afternoon|evening)|bonjour|bonsoir|hallo|guten tag|hola|buenos dias|servus) $/.test(qNorm)) return R(t('Bună ziua. Întrebați-mă despre program, bilete, colecții, evenimente sau istoria muzeului.'), false);

    var areGrupe = c.ordGrupe.length > 0;
    var despreObiect = exista && (areGrupe || are('obiect|scana|vechi|objet|objekt|objeto|old', qNorm));
    var parti = [], cuPagina = false, cuTel = false;
    // un anume lucru despre bilete (retur, nemulțumiri, cine vinde, ce include): propozitia din sectiunea Bilete
    if (!despreObiect && c.bilete) {
      var ASPECTE = [['retur|ramburs|banii inapoi|bani inapoi|refund|money back|rembours|erstatt|reembols|devoluc|devolver', 'retur'],
        ['reclama|plang|nemultum|complain|plainte|beschwer|reklam|queja', 'nemul'], ['vinde|vanzat|vanzator|sells|seller|vend|verkauf', 'vinde'], ['include|inclus|inclu|enthalt', 'inclu']];
      for (var a0 = 0; a0 < ASPECTE.length; a0++) {
        // „cine vinde” si „ce include” doar cand e vorba de bilete („ce include turul?” nu)
        if (!are(ASPECTE[a0][0]) || (a0 >= 2 && !are('bilet|ticket|billet|karte|entrada|eintritt|intrar'))) continue;
        var st0 = ASPECTE[a0][1];
        var gasit = String(c.bilete).replace(/\b(str|nr|art|lit|jud|prof|dr)\.\s+/giu, '$1.\u001F').split(/(?<=[.!?])\s+(?=\p{Lu})/u)
          .map(function (p) { return p.replace(/\u001F/g, ' '); }).filter(function (p) { return cuvinte(p).indexOf(st0) >= 0; });
        if (gasit.length) return R(t('Din pagina') + ' „' + t('Vizită și bilete') + '”: ' + punct(gasit.slice(0, 2).join(' ')) + buton(primaPagina), true);
      }
    }
    if (!despreObiect) {
      var zile = [['lun(i|ea)|monday|lundi|montag|lunes', 0], ['mart(i|ea)|tuesday|mardi|dienstag|martes', 1], ['miercur(i|ea)|wednesday|mercredi|mittwoch|miercoles', 2],
        ['jo(i|ia)|thursday|jeudi|donnerstag|jueves', 3], ['viner(i|ea)|friday|vendredi|freitag|viernes', 4], ['sambat(a|ta)|saturday|samedi|samstag|sabado', 5], ['duminic(a|ii)|sunday|dimanche|sonntag|domingo', 6]];
      var zi = null;
      for (var k = 0; k < zile.length; k++) if (new RegExp(' (' + zile[k][0] + ') ').test(qNorm)) { zi = zile[k][1]; break; }
      var w = (c.azi.getDay() + 6) % 7, cuvantZi = '';
      if (zi === null && / (azi|astazi|acum|today|now|aujourd hui|heute|hoy) /.test(qNorm)) { zi = w; cuvantZi = t('Azi'); }
      else if (zi === null && / (maine|tomorrow|demain|morgen|manana) /.test(qNorm)) { zi = (w + 1) % 7; cuvantZi = t('Mâine'); }
      var deProgram = are('progr|orar|deschi|inchi|ora|ore|open|close|hour|ouvert|ferme|horair|geoffn|geschloss|offnung|horario|abiert|cerrad');
      if (zi !== null && (deProgram || c.continuare || are('veni|vin|venim|vizit|trec|merg|visit|come', qNorm)) && m.orar[zi]) {
        var zz = m.orar[zi];
        var nume = cuvantZi !== '' ? cuvantZi + ' (' + t(zz.zi).toLowerCase() + ')' : t(zz.zi);
        parti.push(zz.deschis ? nume + ' ' + t('muzeul este deschis între') + ' ' + zz.deschis + ' ' + t('și') + ' ' + zz.inchis + '.' : nume + ' ' + t('muzeul este închis.'));
        if (program) parti.push(t('Programul întreg') + ': ' + punct(program));
      } else if (program && deProgram && !are('eveniment|event|veranstalt', qNorm)) {
        parti.push(t('Programul muzeului') + ': ' + punct(program));
      }
      var adr = String(m.adresa || '').trim();
      if (adr && (are('adres|address|adresse|direcc|ajung|locati|strad|parca') || (!primulLoc && are('unde (e|este|se afla|il gasesc|va gasesc)|where is|ou se trouve|wo ist|donde esta', qNorm)))) parti.push(t('Adresa') + ': ' + punct(adr));
      if (are('pret|cost|bilet|tarif|intrar|price|ticket|prix|billet|preis|eintritt|precio|entrada|gratuit|free')) {
        var pret = String(m.preturi || '').trim();
        parti.push(pret !== '' ? t('Prețurile biletelor') + ': ' + punct(pret.replace(/\s*[\r\n]+\s*/g, '; ')) : t('Prețurile biletelor nu sunt publicate pe site; le aflați la telefon.'));
        if (String(m.bilete || '').trim() !== '') parti.push(t('Biletele se pot cumpăra și online, din pagina Vizită și bilete.'));
        cuPagina = true;
      }
      if (are('grup|clas|elev|scolar|copii|group|class|school|pupil|groupe|eleve|gruppe|schul|grupo|alumn')) {
        var grup = String(m.grupuri || '').trim();
        parti.push(grup !== '' ? punct(grup) : t('Pentru grupuri și clase de elevi, sunați înainte la muzeu: stabilim împreună ziua și ora.'));
        cuTel = true;
      }
      var mail = String(m.email || '').trim();
      if (mail && are('mail|email|correo|courriel')) parti.push(t('E-mail') + ': ' + mail + '.');
      if (are('eveniment|urmeaz|event|upcoming|evenement|veranstalt|evento')) {
        var urm = c.evenimente.filter(function (e) { return e.stare !== 'trecut'; }).slice(0, 5);
        parti.push(urm.length ? t('Evenimente care urmează') + ': ' + urm.map(function (e) { return e.titlu + ' (' + e.data_text + ')'; }).join('; ') + '.' : t('Acum nu sunt anunțate evenimente viitoare. Cele de până acum sunt pe pagina Evenimente.'));
        cuPagina = true;
      }
      if (telefon && (cuTel || are('telef|teleph|numar|contact|sun|phone|call|appel|anruf|llam'))) parti.push(t('Telefon') + ': ' + telefon + '.');
    }
    if (parti.length) return R(parti.join(' ') + (cuPagina ? buton(primaPagina) : ''), true);

    var cuInv = surse.some(function (s) { return s.titlu.indexOf(t('Inventarul colecției')) === 0; });
    if (areGrupe && cuInv) {
      var rr = [];
      c.ordGrupe.forEach(function (colectie) {
        var obiecte = c.grupe[colectie], cnt = {}, ord = [];
        obiecte.forEach(function (o) { if (!cnt[o.obiect]) { cnt[o.obiect] = 0; ord.push(o.obiect); } cnt[o.obiect]++; });
        var numeL = ord.map(function (ob) { return cnt[ob] > 1 ? ob + ' (' + cnt[ob] + ')' : ob; });
        var n = obiecte.length;
        rr.push(t('În inventarul colecției') + ' ' + t(colectie) + ' ' + (n === 1 ? t('este un obiect care se potrivește') : t('sunt') + ' ' + n + ' ' + t('obiecte care se potrivesc'))
          + ': ' + numeL.slice(0, 8).join('; ') + (numeL.length > 8 ? ' ' + t('și altele') : '') + '.');
      });
      var trei = surse.some(function (s) { return s.titlu.indexOf(t('Scanări 3D')) === 0; }) ? ' ' + t('Unul dintre ele se poate roti și în 3D.') : '';
      return R(t('Da.') + ' ' + rr.join(' ') + trei + nota + buton(primulLoc || surse[0] || null), true);
    }

    var citat = function (text, cate, lung) {
      text = String(text).replace(/\b(prof|dr|ing|col|gen|lt|cpt|mr|pr|nr|str|jud|sf|av|arh|ec|conf|lect|univ|dl|dna|etc|cca|art|pag|vol|ed|sc|st|com|loc|mun|bd|tel)\.\s+/giu, '$1.\u001F');
      text = text.replace(/\b(\p{Lu})\.\s+(?=\p{Lu})/gu, '$1.\u001F');
      // dupa punct urmeaza litera mica: nu e sfarsit de propozitie („un O.N.G. de utilitate publică”)
      text = text.replace(/\.\s+(?=\p{Ll})/gu, '.\u001F');
      var prop = text.trim().split(/(?<=[.!?…])\s+/u).filter(Boolean).map(function (x) { return x.replace(/\u001F/g, ' '); });
      var sc = prop.map(function (p, i) { var cw = cuvinte(p); return [i, q.filter(function (x) { return cw.indexOf(x) >= 0; }).length]; });
      var alese = sc.filter(function (a) { return a[1] > 0; }).sort(function (a, b) { return b[1] - a[1] || a[0] - b[0]; }).slice(0, cate).map(function (a) { return a[0]; });
      if (!alese.length) alese = [0];
      alese.sort(function (a, b) { return a - b; });
      var r = '';
      alese.forEach(function (i) { var p = (prop[i] || '').trim(); r += (r === '' ? '' : ' ') + p; });
      if (r.length > lung) r = r.slice(0, lung).replace(/\s+\S*$/u, '').replace(/[ ,;:]+$/, '') + '…';
      return r;
    };

    var prima = null;
    if (surse.length) for (var b1 = 0; b1 < bucati.length; b1++) if (bucati[b1].eticheta === surse[0].titlu) { prima = bucati[b1]; break; }
    var pagina = null;
    for (var b2 = 0; b2 < bucati.length; b2++) if (!bucati[b2].loc) { pagina = bucati[b2]; break; }
    if (prima && prima.loc && prima.titlu.indexOf('Pagina ') === 0 && pagina && pagina.scorAcum >= prima.scorAcum) prima = pagina;
    if (!prima) prima = pagina;
    if (prima) {
      if (prima.loc) {
        return R((exista ? t('Da.') + ' ' : '') + punct(citat(prima.text, 2, 480)) + nota + buton(primulLoc || surse[0] || null), true);
      }
      var stopQ = ['cine', 'spune', 'zice', 'arata', 'poves', 'stii', 'stiti', 'afla', 'vedea', 'vad', 'vezi', 'exist', 'aveti', 'gases', 'cauta', 'who', 'tell', 'show', 'see'];
      var qSens = q.filter(function (x) { return stopQ.indexOf(x) < 0; });
      var cwP = cuvinte(prima.titlu + ' ' + prima.text);
      var gasite = uniq(qSens).filter(function (x) { return cwP.indexOf(x) >= 0; }).length;
      var text = gasite >= 2 || (qSens.length && gasite / qSens.length >= 0.6) ? citat(prima.text, 3, 460) : '';
      // prima pagina nu e despre intrebare (la „interviurile au subtitrări?” iese un interviu, din titlu):
      // o alta pagina gasita, care chiar are cuvintele intrebarii (aici Declarația de accesibilitate)
      // (aici cuvintele se compara pe 6 litere: „transcrierea” nu e „transportul”, „interviu” nu e „interiorul”)
      var sase = function (s) { return uniq(normFara(s).split(/ +/).filter(function (w) { return w.length >= 5 && !STOPSET[w]; }).map(function (w) { return w.slice(0, 6); })); };
      var q6 = sase(c.qNorm);
      if (text === '' && q6.length >= 2) {
        for (var b4 = 0; b4 < bucati.length; b4++) {
          var bx = bucati[b4];
          if (bx.loc || bx === prima) continue;
          var cwX = sase(bx.titlu + ' ' + bx.text);
          if (q6.filter(function (x) { return cwX.indexOf(x) >= 0; }).length >= 2) {
            var btX = surse.filter(function (s) { return s.titlu === bx.titlu; })[0] || null;
            return R(t('Din pagina') + ' „' + bx.titlu + '”: ' + punct(citat(bx.text, 2, 460)) + nota + buton(btX), !!btX);
          }
        }
      }
      if (text === '') surse = [];
      if (text !== '') {
        var r = t('Din pagina') + ' „' + prima.titlu + '”: ' + punct(text);
        var alta = null;
        for (var b3 = 0; b3 < bucati.length; b3++) if (!bucati[b3].loc && bucati[b3].titlu !== prima.titlu) { alta = bucati[b3]; break; }
        if (r.length < 200 && alta) {
          var cwA = cuvinte(alta.text);
          if (uniq(qSens).filter(function (x) { return cwA.indexOf(x) >= 0; }).length >= Math.min(2, qSens.length)) r += ' ' + t('Și din pagina') + ' „' + alta.titlu + '”: ' + punct(citat(alta.text, 1, 240));
        }
        return R(r + nota + buton(surse[0] || null), true);
      }
    }
    if (surse.length) return R(t('Nu am un răspuns scurt, dar locurile de pe site care se potrivesc cu întrebarea sunt mai jos.'), true);
    return R(t('Nu am găsit pe site un răspuns la această întrebare. Muzeul vă răspunde la telefon') + (telefon ? ' ' + telefon : '') + (program ? ' (' + program + ')' : '') + '.', false);
  }

  radacina.MuzeuAsistent = Asistent;
  if (typeof module !== 'undefined') module.exports = Asistent;

  /* ---- in pagina: raspunde in locul serverului ---- */
  if (typeof window === 'undefined' || !window.fetch) return;
  var motor = null;
  var incarca = function () {
    if (motor) return motor;
    motor = fetch(urlDate).then(function (r) { return r.json(); }).then(function (d) {
      var dict = window.MI_ASISTENT_TRAD || {};
      return new Asistent(d, function (x) { return dict[x] || x; });
    });
    return motor;
  };
  // datele se aduc doar cand vizitatorul deschide asistentul (nu incetinesc pagina)
  var sc = document.currentScript;
  var urlDate = (sc && sc.getAttribute('data-asistent-date')) || 'assets/asistent-date.json';
  document.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('.ai-fab')) incarca(); }, true);
  var fetchVechi = window.fetch.bind(window);
  window.fetch = function (url, opt) {
    if (typeof url === 'string' && /\/asistent(\?|$)/.test(url) && opt && opt.method === 'POST' && opt.body && opt.body.get) {
      var intrebare = String(opt.body.get('intrebare') || '');
      var ist = [];
      try { ist = JSON.parse(String(opt.body.get('istoric') || '[]')).filter(function (x) { return x && x.rol === 'user'; }).map(function (x) { return String(x.text); }); } catch (e) { ist = []; }
      return incarca().then(function (a) {
        var r = a.raspunde(intrebare, ist, new Date());
        var enc = new TextEncoder();
        var ev = function (o) { return enc.encode('data: ' + JSON.stringify(o) + '\n\n'); };
        var corp = new ReadableStream({ start: function (ctl) {
          ctl.enqueue(ev({ surse: r.surse })); ctl.enqueue(ev({ t: r.text })); ctl.enqueue(ev({ semn: 'local' })); ctl.enqueue(ev({ gata: true })); ctl.close();
        } });
        return new Response(corp, { headers: { 'Content-Type': 'text/event-stream' } });
      });
    }
    return fetchVechi(url, opt);
  };
}(typeof globalThis !== 'undefined' ? globalThis : this));
