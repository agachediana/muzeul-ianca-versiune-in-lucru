/*
  Paginile noi ale site-ului (DECIZII-FABLE 1, 2, 3, 5), in cunostintele asistentului.

  Pe site-ul Joomla, articolele noi (Politica de confidențialitate, Declarație de accesibilitate,
  Termeni de utilizare, Muzeul pe scurt) intra singure in cunostinte, prin index.php/cunostinte.
  date.json este insa o copie a site-ului facuta inainte ca ele sa existe. Scriptul acesta le
  adauga in date.json din aceleasi surse din care le construiesc si paginile:
    - unelte/continut-legal/*.html          (textele legale)
    - unelte/continut-carte.html            (Muzeul pe scurt)
    - muzeulianca/partials/bilete-text.html (sectiunea Bilete de pe Vizită și bilete, ca loc #bilete)
  plus butoanele spre pagini („Pagina · …”), aceleasi ca in partials/asistent-locuri.php.
  Ce e marcat data-muzeu (intrebari pentru muzeu) nu intra: nu apare nici pe site.

  Folosire (din folderul proiectului):
    node asistent/test-fara-model/pagini-noi.js          (actualizeaza date.json; se poate rula oricand)
  Din cod: require('./pagini-noi.js').adauga(date, repo, 'joomla' | 'static')
*/
const fs = require('fs');
const path = require('path');

const LEGALE = [
  ['confidentialitate', 'Politica de confidențialitate'],
  ['accesibilitate', 'Declarație de accesibilitate'],
  ['termeni-utilizare', 'Termeni de utilizare'],
];
// butoanele spre paginile noi (acelasi text ca in partials/asistent-locuri.php)
const LOCURI_PAGINI = [
  ['confidentialitate', 'confidentialitate', 'Politica de confidențialitate', 'Politica de confidențialitate: ce date personale prelucrează site-ul și de ce, cookie-urile, mesajele trimise din formular, asistentul, cât timp se păstrează datele și drepturile dumneavoastră.'],
  ['accesibilitate', 'accesibilitate', 'Declarație de accesibilitate', 'Declarația de accesibilitate: cât de accesibil este site-ul, panoul Accesibilitate (mărimea textului, contrast ridicat, mod dislexie și altele), ce nu merge încă și cui scrieți dacă nu puteți folosi site-ul.'],
  ['despre/comunicate-de-presa', 'comunicate-de-presa', 'Comunicate de presă', 'Comunicate de presă: textele oficiale ale muzeului pentru jurnaliști.'],
  ['despre/muzeul-pe-scurt', 'muzeul-pe-scurt', 'Muzeul pe scurt', 'Muzeul pe scurt: broșura muzeului, o carte de 12 file despre muzeu, de citit pe site sau de descărcat ca PDF.'],
];

const ent = (s) => s.replace(/&nbsp;/g, ' ').replace(/&quot;/g, '"').replace(/&#0?39;/g, "'").replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&amp;/g, '&');
// HTML -> textul pe care il vede vizitatorul, intr-o varianta a site-ului ('joomla' sau 'static')
function text(html, varianta) {
  const alta = varianta === 'static' ? 'joomla' : 'static';
  let h = html.replace(new RegExp(`<!--doar-${alta}-->[\\s\\S]*?<!--/doar-${alta}-->`, 'g'), '');
  h = h.replace(/<!--[\s\S]*?-->/g, '');
  h = h.replace(/<(\w+)\b[^>]*\sdata-muzeu\b[^>]*>[\s\S]*?<\/\1>/g, '');
  h = h.replace(/<figure[\s\S]*?<\/figure>/g, '').replace(/\{\{[^}]*\}\}/g, '');
  h = h.replace(/<\/(td|th)>/g, '; ').replace(/<\/(p|li|tr|h[1-6]|caption|dt|dd)>/g, '\u0001').replace(/<[^>]+>/g, ' ');
  h = ent(h).replace(/\s+/g, ' ').replace(/\s*;\s*\u0001/g, '\u0001').replace(/([^.!?:…\s])\s*\u0001/g, '$1. ').replace(/\s*\u0001/g, ' ');
  // nota de proiect („Proiect de text, în curs de aprobare…”) e pentru cititor, nu o informatie
  return h.replace(/\s+/g, ' ').replace(/ ([.,;:])/g, '$1').replace(/^\s*Proiect de text, în curs de aprobare de către muzeu\.\s*/, '').trim();
}

// sectiunea Bilete: {{PRETURI}} = randurile cu „:” din setarea „Prețurile biletelor”
function bilete(repo, preturi) {
  const f = path.join(repo, 'muzeulianca', 'partials', 'bilete-text.html');
  if (!fs.existsSync(f)) return null;
  const linii = String(preturi || '').split(/\r?\n/).map((x) => x.trim()).filter((x) => x.includes(':'));
  // (intai fara comentarii: si comentariul de la inceput contine {{PRETURI}})
  const h = fs.readFileSync(f, 'utf8').replace(/<!--[\s\S]*?-->/g, '').replace('{{PRETURI}}', linii.map((x) => `<p>${x}</p>`).join(''));
  return 'Biletele muzeului. ' + text(h, 'joomla');
}

function adauga(date, repo, varianta = 'joomla') {
  const pagini = date.date.pagini;
  const pune = (p) => { const i = pagini.findIndex((x) => x.adresa === p.adresa); if (i >= 0) pagini[i] = { ...pagini[i], ...p }; else pagini.push(p); };
  for (const [alias, titlu] of LEGALE) {
    const f = path.join(repo, 'unelte', 'continut-legal', alias + '.html');
    if (fs.existsSync(f)) pune({ titlu, categorie: 'Uncategorised', adresa: 'index.php/' + alias, text: text(fs.readFileSync(f, 'utf8'), varianta) });
  }
  const carte = path.join(repo, 'unelte', 'continut-carte.html');
  if (fs.existsSync(carte)) pune({ titlu: 'Muzeul pe scurt', categorie: 'Uncategorised', adresa: 'index.php/despre/muzeul-pe-scurt', text: text(fs.readFileSync(carte, 'utf8'), varianta) });

  // butoanele: doar spre paginile care exista
  const locuri = date.locuri;
  const puneLoc = (l) => { const i = locuri.findIndex((x) => x.titlu === l.titlu); if (i >= 0) locuri[i] = l; else locuri.splice(locuri.findIndex((x) => x.tip !== 'loc' || !/^Pagina /.test(x.titlu)), 0, l); };
  for (const [adr, , nume, t] of LOCURI_PAGINI) {
    if (pagini.some((p) => p.adresa === 'index.php/' + adr)) puneLoc({ tip: 'loc', titlu: 'Pagina ' + nume, adresa: 'index.php/' + adr, eticheta: 'Pagina · ' + nume, text: t });
  }
  const b = bilete(repo, date.date.muzeu.preturi);
  if (b) {
    const l = { tip: 'loc', titlu: 'Vizită și bilete · Bilete', adresa: 'index.php/vizita#bilete', eticheta: 'Vizită și bilete · Bilete', text: b };
    const i = locuri.findIndex((x) => x.titlu === l.titlu);
    if (i >= 0) locuri[i] = l; else locuri.splice(locuri.findIndex((x) => x.titlu === 'Pagina Vizită și bilete') + 1, 0, l);
  }
  return date;
}

module.exports = { adauga, text, LOCURI_PAGINI };

if (require.main === module) {
  const repo = path.join(__dirname, '..', '..');
  const f = path.join(__dirname, 'date.json');
  const date = adauga(JSON.parse(fs.readFileSync(f, 'utf8')), repo, 'joomla');
  fs.writeFileSync(f, JSON.stringify(date, null, 1));
  console.log(`date.json: ${date.date.pagini.length} pagini, ${date.locuri.filter((l) => l.tip === 'loc').length} locuri`);
}
