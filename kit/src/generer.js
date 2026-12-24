// Génère captures, PDF (manuel, flyer A5, dépliant A4), e-mails et QR depuis la démonstration fictive.
// Usage : lancer l'application en local (base jetable, installée), puis : node kit/src/generer.js http://127.0.0.1:8099/
const { chromium } = require('playwright'), fs = require('fs'), path = require('path');
const BASE = process.argv[2] || 'http://127.0.0.1:8099/', kit = path.join(__dirname, '..'), T = require('./textes.json');
const L = ['fr', 'en', 'ar'], MARQUE = 'JawlaDev';
const data = (f, mime) => `data:${mime};base64,` + fs.readFileSync(f).toString('base64');
const esc = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;');
for (const d of ['captures', 'docs', 'emails']) fs.mkdirSync(path.join(kit, d), { recursive: true });

async function captures(browser, l) {
  const ctx = await browser.newContext({ viewport: { width: 1100, height: 760 }, deviceScaleFactor: 1.5 });
  await ctx.addCookies([{ name: 'lang', value: l, url: BASE }]);
  const p = await ctx.newPage();
  const prendre = async nom => {
    await p.addStyleTag({ content: '.demo,.td-cadre,.td-voeux,.td-neige,.td-flocon,.td-guirlande,.td-etoiles,[id^="bi-"]:not(style),[class^="bi-"]{display:none!important}' });
    await p.screenshot({ path: path.join(kit, 'captures', `${nom}-${l}.png`) });
  };
  await p.goto(BASE + 'index.php?p=login'); await prendre('connexion');
  await p.fill('[name=societe]', 'demo'); await p.fill('[name=identifiant]', 'demo'); await p.fill('[name=mdp]', 'demo');
  await Promise.all([p.waitForNavigation(), p.click('main form button')]);
  for (const [nom, q] of [['accueil', 'accueil'], ['catalogue', 'catalogue'], ['detaillants', 'detaillants'], ['commandes', 'commandes'], ['visites', 'visites'], ['objectifs', 'objectifs'], ['preparations', 'preparations'], ['stock', 'stock'], ['compte', 'compte&id=3'], ['echanges', 'echanges']]) {
    await p.goto(BASE + 'index.php?p=' + q);
    await prendre(nom);
  }
  await ctx.close();
}
/** QR de l'adresse, dessiné par la même bibliothèque que l'application. */
async function qr(browser, url) {
  const p = await browser.newPage();
  await p.addScriptTag({ path: path.join(kit, '..', 'public', 'assets', 'qrcode.js') });
  const svg = await p.evaluate(u => { const q = qrcode(0, 'M'); q.addData(u); q.make(); return q.createSvgTag({ cellSize: 8, margin: 16, scalable: true }); }, url);
  await p.close();
  return 'data:image/svg+xml;base64,' + Buffer.from(svg).toString('base64');
}
const page = (l, format, css, corps) => `<!doctype html><html lang="${l}" dir="${l === 'ar' ? 'rtl' : 'ltr'}"><meta charset="utf-8"><style>
@font-face{font-family:Cairo;src:url(${data(path.join(kit, 'fonts', 'Cairo.ttf'), 'font/ttf')})}
@page{size:${format};margin:0}*{box-sizing:border-box}body{margin:0;font:11pt/1.45 Cairo,sans-serif;color:#10222e;-webkit-print-color-adjust:exact}
h1,h2,h3{line-height:1.25;margin:0 0 3mm}h2{color:#0a5c8f;font-size:14pt}h3{color:#0a5c8f;font-size:11.5pt;margin-bottom:1.5mm}ul{margin:0;padding-inline-start:5mm}li{margin-bottom:1mm}
.bandeau{background:linear-gradient(120deg,#0a5c8f,#1b9e6b);color:#fff}img.cap{width:100%;border:1px solid #cfdae2;border-radius:2mm;display:block}.ltr{direction:ltr;unicode-bidi:isolate}${css}</style>${corps}</html>`;

async function pdf(browser, html, fichier, pages) {
  const p = await browser.newPage(); await p.setContent(html, { waitUntil: 'load' }); await p.evaluate(() => document.fonts.ready);
  const deborde = await p.evaluate(() => [...document.querySelectorAll('section,.volet')].filter(s => s.scrollHeight > s.clientHeight + 2).length);
  if (deborde) throw new Error(`${path.basename(fichier)} : ${deborde} bloc(s) qui débordent`);
  await p.pdf({ path: fichier, preferCSSPageSize: true, printBackground: true }); await p.close();
  console.log(path.basename(fichier));
}

(async () => {
  const browser = await chromium.launch();
  const logo = data(path.join(kit, '..', 'assets', 'logo-sila.webp'), 'image/webp');
  const q = await qr(browser, T.adresse);
  fs.writeFileSync(path.join(kit, 'captures', 'qr.svg'), Buffer.from(q.split(',')[1], 'base64'));
  for (const l of L) {
    await captures(browser, l);
    const x = T[l], cap = n => data(path.join(kit, 'captures', `${n}-${l}.png`), 'image/png'), nom = l === 'ar' ? 'صلة' : 'Sila';
    const pied = `<p class="ltr">${T.adresse} · ${T.contact}</p>`;
    // Manuel A4 : couverture puis une page par étape
    await pdf(browser, page(l, 'A4', 'section{width:210mm;height:297mm;padding:18mm;break-after:page;overflow:hidden}section:last-child{break-after:auto}.couv{display:flex;flex-direction:column;justify-content:center;align-items:center;text-align:center}.couv h1{font-size:30pt}p{font-size:12pt}',
      `<section class="couv bandeau"><img src="${logo}" style="width:38mm;background:#fff;border-radius:6mm;padding:3mm"><h1>${nom}</h1><h2 style="color:#fff">${x.manuel}</h2><p>${esc(x.accroche)}</p>${pied}</section>`
      + x.etapes.map(([c, t, d], i) => `<section><h2>${i + 1}. ${esc(t)}</h2><p>${esc(d)}</p>${c === 'sauvegardes' ? '' : `<img class="cap" src="${cap(c)}">`}</section>`).join('')), path.join(kit, 'docs', `Sila-manuel-${l}.pdf`));
    // Flyer A5 recto verso
    await pdf(browser, page(l, 'A5', 'section{width:148mm;height:210mm;overflow:hidden;break-after:page}section:last-child{break-after:auto}.h{padding:10mm}.c{padding:8mm 10mm}h1{font-size:19pt}',
      `<section><div class="h bandeau"><img src="${logo}" style="width:18mm;background:#fff;border-radius:3mm;padding:1.5mm"><h1>${esc(x.accroche)}</h1><div>${esc(x.intro)}</div></div><div class="c"><img class="cap" src="${cap('commandes')}"></div><div class="c" style="display:flex;gap:6mm;align-items:center;padding-top:0"><img src="${q}" style="width:30mm"><div><h3>${x.scan}</h3><div class="ltr">${T.adresse}</div><div>${x.eval} : <div class="ltr">${T.essai}</div></div></div></div></section>`
      + `<section><div class="c" style="font-size:9.5pt">${x.themes.slice(0, 6).map(([, t, pts]) => `<h3>${esc(t)}</h3><ul style="margin-bottom:2mm">${pts.slice(0, 3).map(p => `<li>${esc(p)}</li>`).join('')}</ul>`).join('')}${pied}</div></section>`), path.join(kit, 'docs', `Sila-flyer-A5-recto-verso-${l}.pdf`));
    // Dépliant A4 paysage, deux plis (extérieur : rabat, dos, couverture ; intérieur : trois volets)
    const volet = ([c, t, pts]) => `<h3>${esc(t)}</h3><img class="cap" src="${cap(c)}" style="margin-bottom:2mm"><ul>${pts.map(p => `<li>${esc(p)}</li>`).join('')}</ul>`;
    await pdf(browser, page(l, 'A4 landscape', 'section{width:297mm;height:210mm;display:flex;overflow:hidden;break-after:page;font-size:9pt}section:last-child{break-after:auto}.volet{width:99mm;height:210mm;padding:8mm;overflow:hidden}h3{margin-top:2mm}',
      `<section><div class="volet">${volet(x.themes[3])}${volet(x.themes[4])}</div><div class="volet" style="text-align:center;display:flex;flex-direction:column;justify-content:center;align-items:center"><img src="${q}" style="width:45mm"><h3>${x.scan}</h3><p class="ltr">${T.adresse}</p><p>${x.eval}<br><span class="ltr">${T.essai}</span></p><p class="ltr">${T.contact}</p><p>${MARQUE}</p></div><div class="volet bandeau" style="display:flex;flex-direction:column;justify-content:center;text-align:center;align-items:center"><img src="${logo}" style="width:32mm;background:#fff;border-radius:5mm;padding:2mm"><h1 style="font-size:28pt">${nom}</h1><h2 style="color:#fff">${esc(x.accroche)}</h2><p>${esc(x.intro)}</p></div></section>`
      + `<section>${[[x.themes[0]], [x.themes[1], x.themes[6]], [x.themes[2], x.themes[5]]].map(g => `<div class="volet">${g.filter(Boolean).map(volet).join('')}</div>`).join('')}</section>`), path.join(kit, 'docs', `Sila-depliant-A4-2-plis-${l}.pdf`));
    // E-mails : HTML prêts à envoyer, et message court
    for (const [cle, [objet, paras]] of Object.entries(x.mails)) {
      const corps = paras.map(p => p.replace('{essai}', T.essai));
      if (cle === 'court') { fs.writeFileSync(path.join(kit, 'emails', `court-${l}.txt`), corps.join('\n') + '\n'); continue; }
      fs.writeFileSync(path.join(kit, 'emails', `${cle}-${l}.html`), `<!doctype html><html lang="${l}" dir="${l === 'ar' ? 'rtl' : 'ltr'}"><meta charset="utf-8"><title>${esc(objet)}</title><body style="font-family:${l === 'ar' ? 'Cairo,Tahoma' : 'Arial'},sans-serif;color:#10222e;max-width:600px;margin:auto;padding:16px">${corps.map(p => `<p>${esc(p).replace(/(https:\/\/[^\s<]+)/g, '<a href="$1" dir="ltr">$1</a>')}</p>`).join('')}<p>${MARQUE}<br><a href="${T.adresse}" dir="ltr">${T.adresse}</a> · <span dir="ltr">${T.contact}</span></p></body></html>\n`);
    }
  }
  const pitch = Object.fromEntries(L.map(l => [l, { accroche: T[l].accroche, intro: T[l].intro, groups: T[l].themes.map(([, title, items]) => ({ title, items })) }]));
  fs.writeFileSync(path.join(kit, 'pitch.json'), JSON.stringify({ pitch }, null, 1) + '\n');
  await browser.close();
})().catch(e => { console.error(e.message); process.exit(1); });
