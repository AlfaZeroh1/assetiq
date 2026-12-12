/* Asset IQ portal service worker — app shell cache, network-first pages, offline fallback. */
const VERSION = 'assetiq-portal-v1';
const SHELL = ['offline.html', 'assets/css/assetiq.css', 'assets/css/portal.css', 'assets/js/assetiq.js', 'assets/js/portal.js', 'assets/img/logo-mark.svg', 'assets/img/icon-192.png', 'assets/img/pattern.svg'];
self.addEventListener('install', e => { e.waitUntil(caches.open(VERSION).then(c => c.addAll(SHELL)).then(() => self.skipWaiting())); });
self.addEventListener('activate', e => { e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k !== VERSION).map(k => caches.delete(k)))).then(() => self.clients.claim())); });
self.addEventListener('fetch', e => {
  const r = e.request; if (r.method !== 'GET') return;
  const u = new URL(r.url);
  if (u.origin === location.origin && /\/assets\//.test(u.pathname)) { // static: cache-first
    e.respondWith(caches.match(r, { ignoreSearch: true }).then(hit => hit || fetch(r).then(res => { const c = res.clone(); caches.open(VERSION).then(x => x.put(r, c)); return res; })));
    return;
  }
  if (r.mode === 'navigate') e.respondWith(fetch(r).catch(() => caches.match('offline.html')));
});
