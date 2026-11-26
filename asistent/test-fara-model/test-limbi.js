/*
  Asistentul in en, fr, de, es (DECIZII-FABLE 12): aceleasi 10 intrebari de baza in fiecare limba,
  puse asistentului din browser (asistent/static/asistent-local.js) cu dictionarul paginii, exact
  cum il primeste pagina din copia statica (lane-tools/construieste-final.cjs: MI_ASISTENT_TRAD,
  facut din unelte/dictionar-limbi.js).

  Verifica pentru fiecare raspuns:
    - frazele fixe sunt in limba paginii (traducerea din dictionar), nu in romana;
    - faptele sunt cele bune (ore, preturi, adresa, telefon, e-mail).
  Spune si ce ramane in romana: datele muzeului (programul, preturile, textul pentru grupuri,
  titlurile si citatele din pagini) nu sunt in dictionar, deci apar asa cum sunt scrise pe site.
  La sfarsit, cateva intrebari doar de informare (nu se numara), ca sa se vada limitele.

  Folosire (din folderul proiectului): node asistent/test-fara-model/test-limbi.js [--arata]
*/
const fs = require('fs');
const path = require('path');
const Asistent = require('../static/asistent-local.js');
const D = require('../../unelte/dictionar-limbi.js');
const date = JSON.parse(fs.readFileSync(path.join(__dirname, 'date.json'), 'utf8'));
const ARATA = process.argv.includes('--arata');
const LIMBI = { en: 1, fr: 2, de: 3, es: 4 };
const AZI = new Date('2026-11-26T11:00'); // joi

const T = [
  { fraze: ['Programul muzeului'], fapte: ['10:00', '14:00'],
    q: { en: 'What are the opening hours?', fr: 'Quels sont les horaires d\'ouverture ?', de: 'Wann ist das Museum geöffnet?', es: '¿Cuál es el horario del museo?' } },
  { fraze: ['Azi', 'muzeul este deschis între'], fapte: ['10:00', '14:00'],
    q: { en: 'Is the museum open today?', fr: 'Le musée est-il ouvert aujourd\'hui ?', de: 'Ist das Museum heute geöffnet?', es: '¿Está abierto el museo hoy?' } },
  { fraze: ['muzeul este închis.'], fapte: [],
    q: { en: 'Is the museum open on Monday?', fr: 'Le musée est-il ouvert le lundi ?', de: 'Ist das Museum am Montag geöffnet?', es: '¿Está abierto el museo el lunes?' } },
  { fraze: ['Prețurile biletelor', 'Biletele se pot cumpăra și online, din pagina Vizită și bilete.'], fapte: ['4,4 lei', '2,2 lei'],
    q: { en: 'How much does a ticket cost?', fr: 'Combien coûte un billet ?', de: 'Was kostet eine Eintrittskarte?', es: '¿Cuánto cuesta la entrada?' } },
  { fraze: ['Adresa'], fapte: ['Gării nr. 9'],
    q: { en: 'What is the address of the museum?', fr: 'Quelle est l\'adresse du musée ?', de: 'Wie ist die Adresse des Museums?', es: '¿Cuál es la dirección del museo?' } },
  { fraze: ['Telefon'], fapte: ['0723 609 033'],
    q: { en: 'What is your phone number?', fr: 'Quel est votre numéro de téléphone ?', de: 'Wie ist Ihre Telefonnummer?', es: '¿Cuál es su número de teléfono?' } },
  { fraze: ['E-mail'], fapte: ['iancamuzeul@yahoo.ro'],
    q: { en: 'What is your email address?', fr: 'Quelle est votre adresse e-mail ?', de: 'Wie lautet Ihre E-Mail-Adresse?', es: '¿Cuál es su correo electrónico?' } },
  { fraze: ['Telefon'], fapte: ['0723 609 033'],
    q: { en: 'Can I come with a school group?', fr: 'Puis-je venir avec un groupe scolaire ?', de: 'Kann ich mit einer Schulklasse kommen?', es: '¿Puedo venir con un grupo escolar?' } },
  { fraze: ['Sunt asistentul site-ului Muzeului Ianca: un program care caută în paginile site-ului și vă arată ce a găsit. Nu sunt un om. Pot ajuta cu programul, biletele, colecțiile, evenimentele și istoria locului.'], fapte: [],
    q: { en: 'Who are you?', fr: 'Qui es-tu ?', de: 'Wer bist du?', es: '¿Quién eres?' } },
  { fraze: ['Nu am găsit pe site un răspuns la această întrebare. Muzeul vă răspunde la telefon'], fapte: ['0723 609 033'],
    q: { en: 'Is there a car park?', fr: 'Y a-t-il un parking ?', de: 'Gibt es einen Parkplatz?', es: '¿Hay aparcamiento?' } },
];
// doar de informare: nu se numara (cautarea in obiecte si in pagini merge pe cuvintele romanesti din copia statica)
const INFO = [
  { en: 'Do you have a violin?', fr: 'Avez-vous un violon ?', de: 'Haben Sie eine Geige?', es: '¿Tienen un violín?' },
  { en: 'Who founded the museum?', fr: 'Qui a fondé le musée ?', de: 'Wer hat das Museum gegründet?', es: '¿Quién fundó el museo?' },
];

// datele muzeului care apar in romana in raspuns (nu sunt fraze fixe)
const m = date.date.muzeu;
const DATE_RO = [m.program, ...String(m.preturi).split(/\r?\n/), m.grupuri].map((s) => String(s).trim()).filter(Boolean);

let ok = 0;
let total = 0;
const timpi = [];
const romana = new Map();
for (const [l, i] of Object.entries(LIMBI)) {
  const dict = Object.fromEntries(D.map((r) => [r[0], r[i]]));
  const a = new Asistent(date, (x) => dict[x] || x);
  let okL = 0;
  for (const t of T) {
    total++;
    const t0 = process.hrtime.bigint();
    const r = a.raspunde(t.q[l], [], AZI);
    timpi.push(Number(process.hrtime.bigint() - t0) / 1e6);
    const gresit = [];
    for (const f of t.fraze) {
      if (!dict[f]) { gresit.push('fraza nu e in dictionar: ' + f); continue; }
      if (!r.text.includes(dict[f])) gresit.push('lipseste fraza tradusa: ' + dict[f]);
      if (dict[f] !== f && f.length > 8 && r.text.includes(f)) gresit.push('fraza a ramas in romana: ' + f);
    }
    for (const f of t.fapte) if (!r.text.includes(f)) gresit.push('lipseste: ' + f);
    for (const d of DATE_RO) if (r.text.includes(d.replace(/\s*$/, '')) || r.text.includes(d.replace(/[.\s]*$/, ''))) {
      if (!romana.has(d)) romana.set(d, new Set());
      romana.get(d).add(l);
    }
    if (gresit.length) console.log(`CAZUT [${l}] ${t.q[l]}\n      ${r.text}\n      !! ${gresit.join('; ')}`);
    else { ok++; okL++; if (ARATA) console.log(`ok [${l}] ${t.q[l]}\n      ${r.text}`); }
  }
  console.log(`${l}: ${okL} din ${T.length}`);
}
console.log('\nDoar de informare (nu se numara):');
for (const [l, i] of Object.entries(LIMBI)) {
  const dict = Object.fromEntries(D.map((r) => [r[0], r[i]]));
  const a = new Asistent(date, (x) => dict[x] || x);
  for (const q of INFO) console.log(`  [${l}] ${q[l]}\n      ${a.raspunde(q[l], [], AZI).text}`);
}
console.log('\nRamane in romana (datele muzeului, nu fraze fixe):');
for (const [d, ls] of romana) console.log(`  „${d}” (${[...ls].join(', ')})`);
timpi.sort((x, y) => x - y);
console.log(`\n${ok} din ${total} bune · in browser: median ${timpi[timpi.length >> 1].toFixed(1)} ms, cel mai lent ${timpi.at(-1).toFixed(1)} ms`);
process.exit(ok === total ? 0 : 1);
