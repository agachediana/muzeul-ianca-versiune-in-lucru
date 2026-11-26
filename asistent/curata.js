/*
  Curatarea raspunsului asistentului, la fel ca in browser (curata din initAi, template.js):
  fara numele butoanelor singure pe un rand, fara „BUTOANE …”, fara titluri intre [ ],
  formula „Te pot duce acolo: apasă «…» mai jos.” o singura data si nimic dupa ea,
  iar fara butoane, fara formula deloc. Folosita de test-asistent.js si date-antrenare.js.
*/
const FORMULA = { ro: ['Te pot duce acolo', 'mai jos.'], en: ['I can take you there', 'below.'] };

module.exports = function curata(t, faraButoane, limba = 'ro') {
  const [duce, jos] = FORMULA[limba] || FORMULA.ro;
  let vazut = false;
  t = t.split('\n').filter((r) => {
    if (/^\s*«[^»]+»\s*$/.test(r)) return false;
    if (r.trim().indexOf(duce) === 0) { if (vazut) return false; vazut = true; }
    return true;
  }).join('\n').replace(/\s*BUTOANE\b[^\n]*/g, '').replace(/\s*\bButoane\b[^\n.!?]*:?\s*$/i, '').replace(/\s*\[[^\]\n]{2,140}\]/g, '');
  const i = t.indexOf(duce);
  if (faraButoane) {
    if (i > 0) t = t.slice(0, i);
  } else if (i >= 0) {
    const inchis = t.indexOf('»', i);
    if (inchis > 0) {
      const rest = t.slice(inchis + 1);
      const m = rest.match(/^\s*([^«\n]{0,20}?[.!])/);
      t = t.slice(0, inchis + 1) + (rest.trim().indexOf(jos) === 0 ? ' ' + jos : (m ? m[1] : '.'));
    }
  }
  return t.trim();
};
module.exports.FORMULA = FORMULA;
