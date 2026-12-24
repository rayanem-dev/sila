// Écrit public/.well-known/assetlinks.json à partir d'android/empreintes.txt ([] tant qu'aucune empreinte).
const fs = require('fs'), path = require('path');
function generer(texte) {
  const e = texte.split('\n').map(l => l.trim().toUpperCase()).filter(l => l && !l.startsWith('#'));
  for (const x of e) if (!/^([0-9A-F]{2}:){31}[0-9A-F]{2}$/.test(x)) throw new Error('Empreinte invalide : ' + x);
  return e.length ? [{ relation: ['delegate_permission/common.handle_all_urls'], target: { namespace: 'android_app', package_name: 'com.jawladev.sila', sha256_cert_fingerprints: e } }] : [];
}
module.exports = { generer };
if (require.main === module) {
  const r = path.join(__dirname, '..');
  fs.writeFileSync(path.join(r, 'public/.well-known/assetlinks.json'), JSON.stringify(generer(fs.readFileSync(path.join(r, 'android/empreintes.txt'), 'utf8')), null, 2) + '\n');
}
