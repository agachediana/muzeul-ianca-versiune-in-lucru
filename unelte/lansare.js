/*
  Pachetul pentru ziua lansarii pe domeniul oficial

  Parcurge site-ul din XAMPP pornind de la Acasa (ca o vizita a lui Google) si scrie
  in folderul ales:
    - sitemap.xml: toate paginile publice, cu adresa de pe domeniul oficial
    - robots.txt: Google poate intra peste tot in afara de administrare si cautare,
      si afla unde e sitemap-ul
    - redirectionari.csv si redirectionari.htaccess: adresele site-ului vechi
      (muzeulianca.ro, HelloWeb) si pagina noua la care duc, ca oamenii care vin
      din Google sau din articolele de presa sa nu dea de o pagina inexistenta.
      Regulile din .htaccess se pun in fisierul .htaccess al site-ului, la lansare.

  Folosire:
    node unelte/lansare.js http://localhost/joomla/ https://www.muzeulianca.ro lansare
  Al patrulea argument "fara-index" scrie adresele fara index.php, daca pe server
  sunt pornite adresele scurte (URL rewriting) din setarile Joomla.
*/
const fs = require('fs');
const path = require('path');
const [site, domeniu, out, mod] = process.argv.slice(2);
if (!site || !domeniu || !out) {
  console.log('folosire: node lansare.js <adresa-site> <domeniul-oficial> <folder> [fara-index]');
  process.exit(1);
}
const origin = new URL(site).origin;
const root = new URL(site).pathname; // /joomla/
const dom = domeniu.replace(/\/$/, '');
const curat = (p) => (mod === 'fara-index' ? p.replace(/^index\.php\/?/, '') : p);
const adresa = (p) => dom + '/' + curat(p);

/*
  Site-ul vechi -> pagina noua. Adresele vechi sunt cele din meniul site-ului
  HelloWeb; paginile care nu mai exista duc la pagina cea mai apropiata.
*/
const vechi = [
  ['/home/', ''],
  ['/despre-muzeu/', 'index.php/despre/asociatia'],
  ['/repere-cronologice/', 'index.php/despre/istoric'],
  ['/corpurile-muzeului/', 'index.php/corpurile-muzeului'],
  ['/acreditare-muzeul-ianca/', 'index.php/despre/asociatia'],
  ['/dati-un-leu/', 'index.php/sustine-muzeul'],
  ['/contact/', 'index.php/contact'],
  ['/privacy/', 'index.php/confidentialitate'],
  ['/evenimente/', 'index.php/stiri-si-evenimente/evenimente'],
  ['/concurs-cel-mai-vechi-dans-din-satul-meu/', 'index.php/stiri-si-evenimente/evenimente'],
  ['/blog/', 'index.php/povesti-ale-locului'],
  ['/muzeul-ianca---tvr-3/', 'index.php/povesti-ale-locului/muzeul-ianca-la-tvr-3'],
  ['/galerie-foto/', 'index.php/muzeul-in-imagini/galerii-foto'],
  ['/catalog-selectiv/', 'index.php/muzeul-in-imagini/galerii-foto/etnografie'],
  ['/obiecte-de-patrimoniu-etnografie/', 'index.php/muzeul-in-imagini/galerii-foto/etnografie', true],
  ['/obiecte-de-patrimoniu-arte/', 'index.php/muzeul-in-imagini/galerii-foto/arta', true],
  ['/scanari-3d/', 'index.php/muzeul-in-imagini/galerii-foto#gal-3d-title'],
  ['/scanare-3d-a-artefactelor-muzeului-ianca/', 'index.php/muzeul-in-imagini/galerii-foto#gal-3d-title'],
  ['/macheta-virtuala-a-muzeului-ianca/', 'index.php/muzeul-in-imagini/tur-virtual'],
  ['/accesibilizare-prin-digitalizare-fond-patrimonial-muzeul-ianca/', 'index.php/despre/comunicate-de-presa'],
  ['/patrimoniul-muzeal-fragil-la-granita-dintre-trecut-si-viitor-digitalizarea-muzeului-ianca/', 'index.php/despre/comunicate-de-presa'],
  ['/brosura-flipbook/', ''],
  ['/feed/', ''],
];

(async () => {
  fs.mkdirSync(out, { recursive: true });

  // paginile site-ului, gasite din link in link
  const isPage = (p) => p === '' || p === 'index.php' || /^index\.php\/[^?#]*$/.test(p);
  const queue = [''];
  const seen = new Set(queue);
  const pagini = [];
  while (queue.length) {
    const p = queue.shift();
    const res = await fetch(origin + root + p);
    if (!res.ok) continue;
    const html = await res.text();
    // paginile marcate noindex (cautarea, erorile) nu intra in sitemap
    if (!/<meta name="robots" content="noindex/.test(html)) pagini.push(p === 'index.php' ? '' : p);
    for (const m of html.matchAll(/href="(\/[^"#?]*)"/g)) {
      if (!m[1].startsWith(root)) continue;
      const rel = decodeURIComponent(m[1].slice(root.length)).replace(/\/$/, '');
      if (isPage(rel) && !seen.has(rel)) { seen.add(rel); queue.push(rel); }
    }
  }
  const unice = [...new Set(pagini)].sort();
  const azi = new Date().toISOString().slice(0, 10);
  const esc = (s) => s.replace(/&/g, '&amp;');
  const sitemap = '<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n'
    + unice.map((p) => `  <url><loc>${esc(adresa(encodeURI(p)))}</loc><lastmod>${azi}</lastmod>${p === '' ? '<priority>1.0</priority>' : ''}</url>`).join('\n')
    + '\n</urlset>\n';
  fs.writeFileSync(path.join(out, 'sitemap.xml'), sitemap);

  const robots = [
    '# Muzeul Ianca: Google poate citi tot site-ul public',
    'User-agent: *',
    'Disallow: /administrator/',
    'Disallow: /api/',
    'Disallow: /cli/',
    'Disallow: /tmp/',
    `Disallow: /${curat('index.php/cautare')}`,
    '',
    `Sitemap: ${dom}/sitemap.xml`,
    '',
  ].join('\n');
  fs.writeFileSync(path.join(out, 'robots.txt'), robots);

  // redirectionarile, ca tabel (pentru verificat) si ca reguli pentru .htaccess
  const csv = ['adresa veche;pagina noua'];
  const ht = ['# Redirectionari de pe site-ul vechi (HelloWeb) spre paginile noi', '# se pun in .htaccess, dupa "RewriteEngine On"', ''];
  for (const [v, n, toate] of vechi) {
    // cand adresa noua e chiar cea veche (fara index.php), nu e nevoie de redirectionare (ar face o bucla)
    if (curat(n).replace(/#.*$/, '') === v.replace(/^\/|\/$/g, '')) continue;
    const nou = adresa(n);
    csv.push(`${dom}${v}${toate ? '*' : ''};${nou}`);
    const regula = v.replace(/^\//, '').replace(/\/$/, '').replace(/[.]/g, '\\.');
    ht.push(`RewriteRule ^${regula}${toate ? '(/.*)?' : '/?'}$ ${nou.replace(/#.*$/, '')}${n.includes('#') ? ' [R=301,L,NE]' : ' [R=301,L]'}`);
  }
  fs.writeFileSync(path.join(out, 'redirectionari.csv'), '﻿' + csv.join('\n') + '\n');
  fs.writeFileSync(path.join(out, 'redirectionari.htaccess'), ht.join('\n') + '\n');

  console.log(`${unice.length} pagini in sitemap.xml, ${vechi.length} redirectionari, in ${out}/`);
})();
