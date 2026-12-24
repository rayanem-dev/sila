// Service worker : rend l'application installable et affiche une page d'attente quand le réseau est coupé.
// Aucune page de l'application n'est mise en cache.
const ATTENTE = 'sila-hors-ligne-1';
self.addEventListener('install', (e) => e.waitUntil(caches.open(ATTENTE).then((c) => c.addAll(['offline.html', 'icon-192.png'])).then(() => self.skipWaiting())));
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));
self.addEventListener('fetch', (e) => {
  if (e.request.mode === 'navigate') e.respondWith(fetch(e.request).catch(() => caches.match('offline.html')));
  else if (e.request.url.endsWith('icon-192.png')) e.respondWith(fetch(e.request).catch(() => caches.match('icon-192.png')));
});
