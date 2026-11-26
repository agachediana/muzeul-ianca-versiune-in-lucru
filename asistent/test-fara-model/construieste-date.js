/*
  Datele de proba pentru testul asistentului fara model (test-fara-model.js).

  Ia continutul adevarat al site-ului:
    - pagina publica de cunostinte (index.php/cunostinte): muzeul, evenimentele, paginile;
    - copia statica (docs/): inventarul colectiilor, scanarile 3D, albumele foto.
  si scrie date.json, in aceeasi forma in care le primeste asistentul de la
  partials/cunostinte-date.php si partials/asistent-locuri.php.

  Folosire (din folderul proiectului):
    node asistent/test-fara-model/construieste-date.js http://localhost/joomla
    node asistent/test-fara-model/construieste-date.js            (foloseste cunostinte-live.json, daca exista)
*/
const fs = require('fs');
const path = require('path');
const aici = __dirname;
const docs = path.join(aici, '..', '..', 'docs');
const site = process.argv[2];

(async () => {
  let cun;
  if (site) {
    const r = await fetch(site.replace(/\/$/, '') + '/index.php/cunostinte');
    if (!r.ok) throw new Error('cunostinte: ' + r.status);
    cun = await r.json();
    fs.writeFileSync(path.join(aici, 'cunostinte-live.json'), JSON.stringify(cun));
  } else {
    cun = JSON.parse(fs.readFileSync(path.join(aici, 'cunostinte-live.json'), 'utf8'));
  }
  // adresele raman relative (fara numele serverului de pe care au fost luate)
  const rel = (u) => String(u).replace(/^https?:\/\/[^/]+\/(joomla\/)?/, '');
  cun.muzeu.site = '';
  cun.evenimente.forEach((e) => { e.adresa = rel(e.adresa); });
  cun.pagini.forEach((p) => { p.adresa = rel(p.adresa); });

  const html = (f) => fs.readFileSync(path.join(docs, f), 'utf8');
  const txt = (s) => s.replace(/&amp;/g, '&').replace(/&quot;/g, '"').replace(/&#039;/g, "'").trim();
  const locuri = [];
  const loc = (titlu, adresa, eticheta, text) => locuri.push({ tip: 'loc', titlu, adresa, eticheta, text });

  // paginile principale (aceleasi texte ca in partials/asistent-locuri.php)
  const povesti = cun.pagini.filter((p) => /povesti-ale-locului\//.test(p.adresa)).map((p) => p.titlu);
  [
    ['povesti-ale-locului', 'Povești ale locului', 'Povești ale locului: amintiri, scrisori, interviuri și filme cu oamenii care au făcut muzeul (profesori, aviatori, preoți, muzeografi, oameni ai locului).' + (povesti.length ? ' Poveștile de pe site: ' + povesti.join('; ') + '.' : '')],
    ['despre/istoric', 'Istoric muzeu', 'Istoricul muzeului: repere de la 1833 până azi, din vitrinele școlii până la muzeul de acum.'],
    ['stiri-si-evenimente/evenimente', 'Evenimente', 'Evenimentele muzeului: lecții de istorie, școli de vară, expoziții, lansări de carte, sărbători ale comunității, cu fotografii.'],
    ['stiri-si-evenimente/stiri', 'Știri', 'Știrile muzeului: noutăți și anunțuri.'],
    ['vizita', 'Vizită și bilete', 'Vizită și bilete: program, adresă, cum ajungeți la muzeu și cumpărarea biletelor online.'],
    ['contact', 'Contact', 'Contact: telefonul și e-mailul muzeului, formularul de mesaje și harta.'],
    ['oamenii-muzeului', 'Oamenii muzeului', 'Oamenii muzeului: cei care au întemeiat și îngrijesc muzeul.'],
    ['despre/asociatia', 'Asociația „Muzeul” Ianca', 'Asociația cultural-istorică „Muzeul” Ianca, organizația care administrează muzeul.'],
    ['sustine-muzeul', 'Susține muzeul', 'Susține muzeul: cum puteți ajuta muzeul (donații, obiecte, voluntariat).'],
  ].forEach(([a, n, t]) => loc('Pagina ' + n, 'index.php/' + a, 'Pagina · ' + n, t));

  // cladirile si tururile (partials/sectiuni.php)
  [
    ['A', 'Artă și expoziții temporare', 'Secția de artă, biblioteca și expoziția dedicată Marii Uniri.'],
    ['B', 'Biserica, Armata, Școala și Viața Satului', 'Piese de uz curent, unelte, costume populare și scoarțe.'],
    ['C', 'Casa țărănească', 'Casă strămutată din satul Oprișenești, refăcută cu sprijinul Muzeului Brăilei.'],
    ['D', 'Depozitul de unelte', 'Căruțe tradiționale pictate, cu motive specifice regiunii.'],
  ].forEach(([c, titlu, text], i) => {
    loc(`Corpul ${c} · ${titlu}`, 'index.php/corpurile-muzeului#corp-' + c.toLowerCase(), `Corpul ${c} · ${titlu}`,
      `Corpul ${c} al muzeului (clădirea ${c}, zona ${c}): ${titlu}. ${text} Pe pagina Corpurile muzeului sunt fotografii și descrierea clădirii.`);
    loc(`Tur virtual 360° · Corpul ${c}`, 'index.php/muzeul-in-imagini/tur-virtual#tour-' + i, `Tur virtual 360° · Corpul ${c}`,
      `Turul virtual 360° al Corpului ${c} (${titlu}): plimbare virtuală prin sălile clădirii ${c}, din orice loc; se deschide pe tot ecranul. Zona: ${titlu}. ${text}`);
  });

  // albumele foto, cu descrierile pozelor
  const gal = html('muzeul-in-imagini-galerii-foto.html');
  let corp = '';
  for (const bucata of gal.split(/(?=id="gal-corp-[A-D]")|(?=<h3 class="gal-album__title">)/)) {
    const c = bucata.match(/^id="gal-corp-([A-D])"/);
    if (c) { corp = c[1]; continue; }
    const t = bucata.match(/^<h3 class="gal-album__title">([^<]+)</);
    if (!t || !corp) continue;
    const descrieri = [...bucata.matchAll(/data-caption="([^"]+)"/g)].map((m) => txt(m[1]));
    if (!descrieri.length) continue;
    loc('Album foto: ' + txt(t[1]), 'index.php/muzeul-in-imagini/galerii-foto#gal-corp-' + corp, 'Albumele foto · ' + txt(t[1]),
      `Album foto „${txt(t[1])}” (Corpul ${corp}), ${descrieri.length} fotografii: ${descrieri.join('; ')}.`);
  }

  // inventarul colectiilor
  for (const [alias, nume] of [['etnografie', 'Etnografie'], ['arta', 'Artă']]) {
    const h = html(`muzeul-in-imagini-galerii-foto-${alias}.html`);
    for (const m of h.matchAll(/<li class="reveal"[^>]*><span>\d+<\/span>([^<]+)/g)) {
      const obiect = txt(m[1]);
      locuri.push({ tip: 'inventar', colectie: nume, obiect, titlu: obiect, adresa: 'index.php/muzeul-in-imagini/galerii-foto/' + alias, eticheta: nume, text: `Obiect din inventarul colecției ${nume} a muzeului: ${obiect}.` });
    }
  }

  // scanarile 3D
  for (const m of gal.matchAll(/id="model-(\d+)"[\s\S]*?data-model-title="([^"]+)"/g)) {
    loc('Scanare 3D: ' + txt(m[2]), 'index.php/muzeul-in-imagini/galerii-foto#model-' + m[1], 'Scanări 3D · ' + txt(m[2]),
      `Obiect scanat 3D, care se poate roti pe toate părțile pe pagina Galerii foto: ${txt(m[2])}.`);
  }

  // paginile noi (legale, Muzeul pe scurt, sectiunea Bilete), din sursele lor din repo: vezi pagini-noi.js
  require('./pagini-noi.js').adauga({ date: cun, locuri }, path.join(aici, '..', '..'), 'joomla');
  fs.writeFileSync(path.join(aici, 'date.json'), JSON.stringify({ date: cun, locuri }, null, 1));
  const n = (t) => locuri.filter((l) => l.tip === t).length;
  console.log(`date.json: ${cun.pagini.length} pagini, ${cun.evenimente.length} evenimente, ${n('loc')} locuri, ${n('inventar')} obiecte de inventar`);
})();
