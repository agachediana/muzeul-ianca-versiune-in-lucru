/*
  Paritate: asistentul din browser (asistent-local.js) trebuie sa dea exact acelasi raspuns
  si aceleasi butoane ca asistentul PHP (modul „Fara model”), la fiecare intrebare din
  asistent/test-fara-model/test-fara-model.js si din test-asistent.js.
  Folosire: node asistent/static/test-paritate.js --php=<php.exe> "--phpargs=..."
*/
const { spawnSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const Asistent = require('./asistent-local.js');
const arg = (n) => (process.argv.find((a) => a.startsWith(`--${n}=`)) || '').split('=').slice(1).join('=');
const PHP = arg('php') || 'php';
const PHP_ARGS = (arg('phpargs') || '').split(' ').filter(Boolean);
const tf = path.join(__dirname, '..', 'test-fara-model');
const date = JSON.parse(fs.readFileSync(path.join(tf, 'date.json'), 'utf8'));
const a = new Asistent(date);

// intrebarile: aceleasi ca in testul PHP (le citim din fisier) + cateva in plus
const src = fs.readFileSync(path.join(tf, 'test-fara-model.js'), 'utf8');
const T = [];
for (const m of src.matchAll(/\{ q: '((?:[^'\\]|\\.)*)'(?:, azi: '([^']+)')?(?:, ist: \[([^\]]*)\])?/g)) T.push({ q: m[1].replace(/\\'/g, "'"), azi: m[2], ist: m[3] ? [...m[3].matchAll(/'([^']*)'/g)].map((x) => x[1]) : [] });
const asist = fs.readFileSync(path.join(__dirname, '..', 'test-asistent.js'), 'utf8');
for (const m of asist.matchAll(/\{ q: '((?:[^'\\]|\\.)*)'(?:, ist: \[([^\]]*)\])?/g)) T.push({ q: m[1].replace(/\\'/g, "'"), ist: m[2] ? [...m[2].matchAll(/'([^']*)'/g)].map((x) => x[1]) : [] });
['Ce e în Corpul A?', 'Aveți costume populare?', 'Există icoane?', 'Când a fost Noaptea Muzeelor?', 'Ce este Școala de vară?', 'Unde este Ianca?', 'Pot face poze în muzeu?', 'Există o bibliotecă?', 'Aveți obiecte de la Casa Regală?', 'Cine este Georgeta Crainic?', 'Ce spune preotul paroh?', 'Este acreditat muzeul?', 'Ce găsesc în casa țărănească?', 'Există scoarțe?', 'luni', 'Program duminica', 'cat costa', 'aveti carute?', 'Ce avioane aveți?', 'Există vreun eveniment de Crăciun?']
  .forEach((q) => T.push({ q, ist: [] }));

let ok = 0;
const dif = [];
const ms = [];
for (const t of T) {
  const azi = t.azi || '2026-11-26 11:00';
  const r = spawnSync(PHP, [...PHP_ARGS, path.join(tf, 'ruleaza.php')], { env: { ...process.env, MUZEU_TEST: JSON.stringify({ intrebare: t.q, istoric: t.ist, azi }) }, encoding: 'utf8' });
  const ev = (r.stdout || '').split('\n').filter((l) => l.startsWith('data: ')).map((l) => JSON.parse(l.slice(6)));
  const pText = ev.filter((e) => typeof e.t === 'string').map((e) => e.t).join('');
  const pSurse = ((ev.find((e) => e.surse) || {}).surse || []).map((s) => s.adresa).join(' | ');
  const t0 = process.hrtime.bigint();
  const j = a.raspunde(t.q, t.ist, new Date(azi.replace(' ', 'T')));
  ms.push(Number(process.hrtime.bigint() - t0) / 1e6);
  const jSurse = j.surse.map((s) => s.adresa).join(' | ');
  if (pText === j.text && pSurse === jSurse) ok++;
  else dif.push({ q: t.q, php: pText, js: j.text, pS: pSurse, jS: jSurse });
}
for (const d of dif) console.log(`DIFERIT  ${d.q}\n  php: ${d.php}\n  js : ${d.js}\n  php butoane: ${d.pS}\n  js  butoane: ${d.jS}`);
ms.sort((x, y) => x - y);
console.log(`\nparitate ${ok} din ${T.length} · in browser: median ${ms[ms.length >> 1].toFixed(1)} ms, cel mai lent ${ms.at(-1).toFixed(1)} ms`);
process.exit(dif.length ? 1 : 0);
