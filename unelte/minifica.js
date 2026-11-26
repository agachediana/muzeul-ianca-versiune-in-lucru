/*
  Face variantele micsorate ale stilurilor si scriptului temei:
  template.min.css, fonts.min.css si template.min.js, langa fisierele originale.
  Joomla le foloseste singur pe cele .min (cand site-ul nu e in modul debug),
  asa ca paginile se incarca mai repede. Se editeaza mereu fisierele originale,
  apoi se ruleaza din nou acest script.

  Are nevoie de esbuild (o singura data):  npm install esbuild
  Folosire:  node unelte/minifica.js muzeulianca/media
*/
const fs = require('fs');
const path = require('path');
const esbuild = require('esbuild');

const media = process.argv[2];
if (!media) { console.log('folosire: node minifica.js <folder-media-tema>'); process.exit(1); }

const fisiere = [
  ['css/template.css', 'css'],
  ['css/fonts.css', 'css'],
  ['js/template.js', 'js'],
];
for (const [rel, loader] of fisiere) {
  const sursa = path.join(media, rel);
  const tinta = sursa.replace(/\.(css|js)$/, '.min.$1');
  const cod = fs.readFileSync(sursa, 'utf8');
  // pentru CSS pastram sintaxa moderna (nesting, :has) asa cum e; doar scoatem spatiile si comentariile
  const r = esbuild.transformSync(cod, { loader, minify: true, legalComments: 'none', target: loader === 'js' ? 'es2018' : 'chrome100' });
  fs.writeFileSync(tinta, r.code);
  console.log(`${rel}: ${Math.round(cod.length / 1024)} KB -> ${Math.round(r.code.length / 1024)} KB`);
}
