// LapakPilot service worker: halaman selalu dari jaringan lebih dulu,
// aset statis dari cache. Data akun dan pesanan tidak pernah disimpan di cache.
const CACHE = 'lapakpilot-v3';
const STATIS = ['/offline', '/manifest.json', '/icons/icon-192.png', '/icons/icon-512.png', '/favicon.svg'];

self.addEventListener('install', (e) => {
  // Per item dengan allSettled: satu aset 404 tidak menggagalkan seluruh instalasi.
  e.waitUntil(caches.open(CACHE).then((c) => Promise.allSettled(STATIS.map((u) => c.add(u).catch(() => null)))).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (e) => {
  const url = new URL(e.request.url);
  if (e.request.method !== 'GET' || url.origin !== self.location.origin) return;
  // Aset statis: cache dulu, segarkan di belakang layar.
  if (/\/(build|images|fonts|icons)\//.test(url.pathname) || url.pathname === '/favicon.svg') {
    e.respondWith(
      caches.match(e.request).then((hit) => {
        const segar = fetch(e.request).then((res) => {
          const salin = res.clone();
          caches.open(CACHE).then((c) => c.put(e.request, salin));
          return res;
        }).catch(() => hit);
        return hit || segar;
      })
    );
    return;
  }
  // Halaman: jaringan dulu, jatuh ke halaman offline bila tidak ada koneksi.
  if (e.request.mode === 'navigate') {
    e.respondWith(fetch(e.request).catch(() => caches.match('/offline')));
  }
});
