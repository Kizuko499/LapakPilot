// LapakPilot service worker remote shell.
// HTML, API, manifest, dan data akun selalu network-first atau network-only,
// jadi deploy web langsung tampil di aplikasi tanpa update aplikasi.
// Hanya aset ber-hash dan ikon yang boleh dari cache. Halaman offline jujur
// dipakai bila jaringan benar-benar putus, bukan salinan UI lama.
const CACHE = 'lapakpilot-shell-v16';
const STATIS = ['/offline', '/icons/icon-192.png', '/icons/icon-512.png', '/icons/icon-maskable-192.png', '/icons/icon-maskable-512.png', '/icons/apple-touch-icon.png', '/favicon.svg'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => Promise.allSettled(STATIS.map((u) => c.add(u).catch(() => null)))).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});

self.addEventListener('message', (e) => {
  if (e.data && e.data.type === 'SKIP_WAITING') self.skipWaiting();
});

self.addEventListener('fetch', (e) => {
  const url = new URL(e.request.url);
  if (e.request.method !== 'GET' || url.origin !== self.location.origin) return;
  // OAuth harus navigasi browser murni. Service worker tidak boleh
  // mengikuti redirect ke Google atau menangani callback berisi code/state.
  if (url.pathname === '/sambungan/drive/oauth' || url.pathname === '/sambungan/drive/callback') return;
  if (url.pathname.startsWith('/api/')) {
    e.respondWith(fetch(e.request, { cache: 'no-store' }));
    return;
  }
  if (url.pathname === '/manifest.json' || url.pathname === '/.well-known/assetlinks.json') {
    e.respondWith(fetch(e.request, { cache: 'no-store' }).catch(() => caches.match(e.request)));
    return;
  }
  if (/^\/(build|icons)\//.test(url.pathname) || url.pathname === '/favicon.svg') {
    e.respondWith(caches.match(e.request).then((hit) => {
      const segar = fetch(e.request).then((res) => {
        if (res.ok) { const salin = res.clone(); caches.open(CACHE).then((c) => c.put(e.request, salin)); }
        return res;
      }).catch(() => hit);
      return hit || segar;
    }));
    return;
  }
  if (/^\/(images|fonts)\//.test(url.pathname)) {
    e.respondWith(fetch(e.request).then((res) => {
      if (res.ok) { const salin = res.clone(); caches.open(CACHE).then((c) => c.put(e.request, salin)); }
      return res;
    }).catch(() => caches.match(e.request)));
    return;
  }
  if (e.request.mode === 'navigate' || (e.request.headers.get('accept') || '').includes('text/html')) {
    e.respondWith(fetch(e.request, { cache: 'no-store' }).catch(() => caches.match('/offline')));
    return;
  }
  e.respondWith(fetch(e.request).catch(() => caches.match(e.request)));
});

// Web Push nyata. Payload dari server sengaja ringkas dan generik, tanpa
// data sensitif. Klik notifikasi membuka deep link konsol atau etalase
// yang sudah terbuka bila ada, selain itu jendela baru.
self.addEventListener('push', (e) => {
  let data = {};
  try { data = e.data ? e.data.json() : {}; } catch (err) { data = {}; }
  const judul = data.judul || 'LapakPilot';
  const pilihan = {
    body: data.isi || 'Ada kabar baru di LapakPilot.',
    icon: '/icons/icon-192.png',
    badge: '/icons/icon-192.png',
    tag: data.tag || 'lapakpilot',
    renotify: !!data.tag,
    data: { url: (typeof data.url === 'string' && data.url.startsWith('/') && !data.url.startsWith('//')) ? data.url : '/' },
  };
  e.waitUntil(self.registration.showNotification(judul, pilihan));
});

self.addEventListener('notificationclick', (e) => {
  e.notification.close();
  const tujuan = (e.notification.data && e.notification.data.url) || '/';
  e.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((daftar) => {
      for (const klien of daftar) {
        const url = new URL(klien.url);
        if (url.origin === self.location.origin && 'focus' in klien) {
          if ('navigate' in klien) klien.navigate(tujuan).catch(() => null);
          return klien.focus();
        }
      }
      return self.clients.openWindow(tujuan);
    })
  );
});

// Browser mengganti langganan: daftarkan ulang ke server dengan sesi yang
// masih masuk. Bila sesi sudah keluar, server menolak dan pengguna cukup
// menekan Aktifkan notifikasi lagi sesudah masuk.
self.addEventListener('pushsubscriptionchange', (e) => {
  const kunciLama = e.oldSubscription && e.oldSubscription.options
    ? e.oldSubscription.options.applicationServerKey
    : null;
  e.waitUntil((async () => {
    try {
      const langganan = e.newSubscription || await self.registration.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: kunciLama,
      });
      if (!langganan) return;
      const konfig = await fetch('/push/konfigurasi', {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' },
      }).then((r) => (r.ok ? r.json() : null)).catch(() => null);
      if (!konfig || !konfig.csrf) return;
      await fetch('/push/langganan', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': konfig.csrf },
        body: JSON.stringify(langganan.toJSON()),
      });
    } catch (err) { /* jujur diam, panel menunjukkan status sebenarnya */ }
  })());
});
