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
  // Libellés de la brique « basdepage » dans la langue choisie.
  var libelles = {
    en: { 'nouveautés': 'what’s new', 'Actualiser': 'Refresh', 'Relire les données depuis le serveur': 'Reload data from the server', 'Langue': 'Language', 'Mode clair / sombre': 'Light / dark mode', 'Mode sombre': 'Dark mode', '✓ Tout est à jour': '✓ Up to date' },
    ar: { 'version': 'الإصدار', 'nouveautés': 'الجديد', 'Actualiser': 'تحديث', 'Relire les données depuis le serveur': 'إعادة تحميل البيانات من الخادم', 'Langue': 'اللغة', 'Mode clair / sombre': 'المظهر الفاتح / الداكن', 'Mode sombre': 'المظهر الداكن', '✓ Tout est à jour': '✓ محدّث' }
  };
  var droits = { fr: 'Tous droits réservés', en: 'All rights reserved', ar: 'جميع الحقوق محفوظة' };
  BasDePage.monter({
    t: function (x) { return (libelles[lang] || {})[x] || x; },
    nom: 'Sila', version: d.version, comparer: { urlSite: 'version.json' },
    copyright: '© 2026 JawlaDev — ' + (droits[lang] || droits.fr),
    copyrightLien: { texte: 'JawlaDev', href: 'https://jawladev.com' },
    actualiser: function () { location.reload(); },
    langues: [['fr', 'Français'], ['ar', 'العربية'], ['en', 'English']],
    langue: lang, surLangue: choisirLangue, cle: 'sila'
  });
  BoutonInstaller.monter({ cible: '#installer', icone: 'icon-192.png', langue: lang, serviceWorker: 'sw.js', nom: 'Sila' });
  Naim.monter({ app: 'sila', nomApp: 'Sila' });
  ThemeDynamique.monter({ langue: lang, mode: d.travail ? 'travail' : 'accueil', entete: '#barre' });

  // Position à la visite : demandée seulement quand le commercial appuie.
  document.querySelectorAll('[data-position]').forEach(function (b) {
    b.addEventListener('click', function () {
      var f = b.closest('form');
      var non = function () { b.textContent = b.dataset.non; };
      if (!navigator.geolocation) return non();
      navigator.geolocation.getCurrentPosition(function (p) {
        f.elements.lat.value = p.coords.latitude; f.elements.lng.value = p.coords.longitude; f.elements.precision.value = Math.round(p.coords.accuracy);
        b.textContent = b.dataset.ok;
      }, non, { enableHighAccuracy: true, timeout: 15000 });
    });
  });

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
