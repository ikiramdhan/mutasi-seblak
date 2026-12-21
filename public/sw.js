// Service worker Mutasi Seblak Teh Wanti
// Halaman berisi data keuangan TIDAK disimpan di cache: selalu diambil dari server.
// Yang di-cache hanya tampilan (CSS, JS, ikon, font) dan halaman offline.
const VERSI = 'mutasi-v3';
const PRECACHE = ['/offline.html', '/assets/app.css?v=6', '/assets/app.js?v=6', '/icons/icon-192.png', '/assets/logo-tile.png', '/manifest.webmanifest'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(VERSI).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== VERSI).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);

  // Navigasi halaman: selalu dari jaringan, kalau gagal tampilkan halaman offline.
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match('/offline.html')));
    return;
  }

  const statis = url.origin === location.origin
    ? /^\/(assets|icons)\//.test(url.pathname)
    : /fonts\.(googleapis|gstatic)\.com$/.test(url.hostname);
  if (!statis) return;

  // Aset tampilan: dari cache dulu, sambil diperbarui di belakang.
  e.respondWith(
    caches.open(VERSI).then((cache) =>
      cache.match(req).then((hit) => {
        const ambil = fetch(req).then((res) => {
          if (res && (res.ok || res.type === 'opaque')) cache.put(req, res.clone());
          return res;
        }).catch(() => hit);
        return hit || ambil;
      })
    )
  );
});
