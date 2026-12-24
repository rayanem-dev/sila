// Essai « téléphone Android » sur un site local déjà installé : node tests/pwa.js http://127.0.0.1:8099/
const { chromium, devices } = require('playwright'), assert = require('assert');
const BASE = process.argv[2] || 'http://127.0.0.1:8099/';
(async () => {
  const b = await chromium.launch(), c = await b.newContext({ ...devices['Pixel 7'] }), p = await c.newPage(), erreurs = [];
  p.on('pageerror', e => erreurs.push(e.message));
  await p.goto(BASE + 'index.php?p=login');
  const m = await (await p.request.get(BASE + 'manifest.json')).json();
  assert.ok(m.name && m.start_url && m.display === 'standalone' && m.icons.some(i => i.purpose === 'maskable'));
  for (const i of m.icons) assert.strictEqual((await p.request.get(BASE + i.src)).status(), 200, i.src);
  assert.strictEqual((await p.request.get(BASE + '.well-known/assetlinks.json')).status(), 200);
  await p.evaluate(() => navigator.serviceWorker.ready); await p.reload();
  await p.fill('[name=societe]', 'demo'); await p.fill('[name=identifiant]', 'demo'); await p.fill('[name=mdp]', 'demo');
  await Promise.all([p.waitForNavigation(), p.click('main form button')]);
  for (const l of ['fr', 'en', 'ar']) {
    await c.addCookies([{ name: 'lang', value: l, url: BASE }]);
    for (const q of ['accueil', 'commandes', 'nouvelle', 'visites', 'comptes']) {
      await p.goto(BASE + 'index.php?p=' + q);
      assert.strictEqual(await p.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), true, `débordement ${q} ${l}`);
      assert.strictEqual(await p.evaluate(() => document.documentElement.dir), l === 'ar' ? 'rtl' : 'ltr');
    }
  }
  await p.goBack(); assert.ok(p.url().includes('p='), 'retour arrière');
  await c.setOffline(true); await p.goto(BASE + 'index.php?p=accueil');
  assert.ok((await p.innerText('body')).includes('Pas de connexion'), 'page d’attente hors connexion');
  await c.setOffline(false); await p.click('a'); await p.waitForLoadState(); assert.ok((await p.innerText('body')).includes('Sila'));
  assert.deepStrictEqual(erreurs, []);
  await b.close(); console.log('PWA OK (Pixel 7 émulé)');
})().catch(e => { console.error(e.message); process.exit(1); });
