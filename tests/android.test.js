// node --test tests/android.test.js
const test = require('node:test'), assert = require('node:assert'), fs = require('fs'), path = require('path');
const lire = f => fs.readFileSync(path.join(__dirname, '..', f), 'utf8');
const { generer } = require('../dev/gen-assetlinks');
test('twa-manifest cohérent avec le site', () => {
  const t = JSON.parse(lire('android/twa-manifest.json')), v = JSON.parse(lire('public/version.json')).version, m = JSON.parse(lire('public/manifest.json'));
  const [a, mo, j, n] = v.split('.').map(Number);
  assert.strictEqual(t.packageId, 'com.jawladev.sila'); assert.strictEqual(t.host, 'sila.jawladev.com');
  assert.strictEqual(t.appVersion, v); assert.strictEqual(t.appVersionCode, ((a * 10000 + mo * 100 + j) * 100) + n);
  assert.strictEqual(t.themeColor.toLowerCase(), m.theme_color.toLowerCase()); assert.strictEqual(t.enableNotifications, false);
  assert.ok(!/pompa|github\.io|raw\.githubusercontent/i.test(JSON.stringify(t) + lire('.github/workflows/android.yml')));
});
test('aucune clé dans le dépôt', () => {
  const suivis = require('child_process').execFileSync('git', ['ls-files'], { cwd: path.join(__dirname, '..'), encoding: 'utf8' });
  assert.ok(!/\.(keystore|jks|p12|pfx|apk|aab)$/im.test(suivis)); assert.ok(lire('.gitignore').includes('*.keystore'));
});
test('assetlinks : vide sans empreinte, invalide refusée, publié à jour', () => {
  assert.deepStrictEqual(generer('# vide\n'), []); assert.throws(() => generer('AB:CD'));
  assert.deepStrictEqual(JSON.parse(lire('public/.well-known/assetlinks.json')), generer(lire('android/empreintes.txt')));
});

require('node:test')('le workflow désactive R8', () => require('node:assert').match(require('fs').readFileSync(__dirname + '/../.github/workflows/android.yml', 'utf8'), /minifyEnabled true\/minifyEnabled false/));
require('node:test')('raccourci des réglages du site activé', () => require('node:assert').strictEqual(require('../android/twa-manifest.json').enableSiteSettingsShortcut, true));
