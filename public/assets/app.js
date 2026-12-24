'use strict';
(function () {
  var d = document.body.dataset;
  var lang = d.lang;
  function choisirLangue(code) {
    if (code === lang) return;
    document.cookie = 'lang=' + code + ';path=/;max-age=31536000;samesite=lax';
    location.reload();
  }
  // Le serveur rend la page : sa langue (cookie) fait foi pour les briques.
  try { localStorage.setItem('sila-lang', lang); } catch (e) { /* stockage indisponible */ }
  BasDePage.monter({
    nom: 'Sila', version: d.version, comparer: { urlSite: 'version.json' },
    copyright: '© 2026 JawlaDev — Tous droits réservés',
    copyrightLien: { texte: 'JawlaDev', href: 'https://jawladev.com' },
    actualiser: function () { location.reload(); },
    langues: [['fr', 'Français'], ['ar', 'العربية'], ['en', 'English']],
    langue: lang, surLangue: choisirLangue, cle: 'sila'
  });
  BoutonInstaller.monter({ cible: '#installer', icone: 'icon-192.png', langue: lang, serviceWorker: 'sw.js', nom: 'Sila' });
  Naim.monter({ app: 'sila', nomApp: 'Sila' });
  ThemeDynamique.monter({ langue: lang, mode: d.travail ? 'travail' : 'accueil', entete: '#barre' });

  var imp = document.getElementById('imprimer');
  if (imp) imp.addEventListener('click', function () { window.print(); });

  var qr = document.getElementById('qr');
  if (qr) {
    var url = new URL(qr.dataset.lien, location.href).href;
    var q = qrcode(0, 'M'); q.addData(url); q.make();
    qr.insertAdjacentHTML('afterbegin', q.createSvgTag({ cellSize: 4, scalable: true }));
    qr.querySelector('.lien').textContent = url;
  }
})();
