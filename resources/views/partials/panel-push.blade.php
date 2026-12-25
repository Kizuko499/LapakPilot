{{-- Panel Web Push nyata: izin hanya diminta saat tombol ditekan.
     Status jujur untuk browser tak mendukung, izin ditolak, dan iOS PWA. --}}
<section id="panel-push" class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100 sm:p-6" data-csrf="{{ csrf_token() }}">
    <div class="flex items-start gap-4">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-lp-sky text-lp-deep">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        </span>
        <div class="min-w-0 flex-1">
            <p class="font-display text-base font-bold text-lp-ink">Notifikasi push perangkat</p>
            <p class="mt-0.5 text-sm leading-relaxed text-slate-500">Kabar langsung ke HP atau desktop ini walau LapakPilot sedang tertutup. Isi push ringkas dan generik, rincian hanya tampil sesudah kamu masuk.</p>
            <p id="push-status" class="mt-2 text-sm font-medium text-slate-600" role="status">Memeriksa dukungan perangkat ini…</p>
        </div>
    </div>

    <div class="mt-4 flex flex-wrap gap-2">
        <button type="button" id="push-aktifkan" class="btn-press hidden rounded-2xl bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Aktifkan notifikasi</button>
        <button type="button" id="push-uji" class="btn-press hidden rounded-2xl border border-lp-primary px-4 py-2.5 text-sm font-semibold text-lp-deep">Uji kirim ke perangkat ini</button>
        <button type="button" id="push-matikan" class="btn-press hidden rounded-2xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600">Matikan di perangkat ini</button>
    </div>
    <p id="push-pesan" class="mt-2 hidden text-sm text-slate-600" role="status"></p>

    <div id="push-jenis" class="mt-4 hidden divide-y divide-slate-100 border-t border-slate-100"></div>
    <p class="mt-3 text-xs leading-relaxed text-slate-400">Di iPhone dan iPad, notifikasi push hanya bekerja dari aplikasi LapakPilot yang ditambahkan ke Layar Utama (iOS 16.4 atau lebih baru), bukan dari tab Safari biasa. Di Android dan desktop, Chrome dan browser sejenis mendukung langsung dari sini.</p>
</section>
<script>
(function () {
    var panel = document.getElementById('panel-push');
    if (!panel) return;
    var statusEl = document.getElementById('push-status');
    var pesanEl = document.getElementById('push-pesan');
    var btnAktif = document.getElementById('push-aktifkan');
    var btnUji = document.getElementById('push-uji');
    var btnMati = document.getElementById('push-matikan');
    var jenisEl = document.getElementById('push-jenis');
    var csrf = panel.getAttribute('data-csrf');
    var konfig = null;
    var langganan = null;

    function pesan(teks) {
        pesanEl.textContent = teks || '';
        pesanEl.classList.toggle('hidden', !teks);
    }
    function tampil(el, ya) { el.classList.toggle('hidden', !ya); }
    function api(url, pilihan) {
        pilihan = pilihan || {};
        pilihan.credentials = 'same-origin';
        pilihan.headers = Object.assign({
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf,
            'X-Requested-With': 'XMLHttpRequest'
        }, pilihan.headers || {});
        return fetch(url, pilihan).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (data) {
                if (!r.ok) throw new Error(data.message || ('Server menjawab ' + r.status));
                return data;
            });
        });
    }
    function kunciAplikasi(base64) {
        var pad = '='.repeat((4 - base64.length % 4) % 4);
        var mentah = atob((base64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
        var hasil = new Uint8Array(mentah.length);
        for (var i = 0; i < mentah.length; i++) hasil[i] = mentah.charCodeAt(i);
        return hasil;
    }
    function gambarJenis() {
        if (!konfig) return;
        jenisEl.innerHTML = '';
        konfig.jenis.forEach(function (j) {
            var baris = document.createElement('div');
            baris.className = 'flex items-center gap-4 py-3';
            var teks = document.createElement('span');
            teks.className = 'min-w-0 flex-1 leading-tight';
            var judul = document.createElement('span');
            judul.className = 'block text-sm font-semibold text-lp-ink';
            judul.textContent = j.label;
            var sub = document.createElement('span');
            sub.className = 'mt-0.5 block text-[13px] text-slate-500';
            sub.textContent = j.keterangan;
            teks.appendChild(judul); teks.appendChild(sub);
            var saklar = document.createElement('button');
            saklar.type = 'button';
            saklar.setAttribute('role', 'switch');
            saklar.setAttribute('aria-label', j.label);
            function cat() {
                var nyala = !!konfig.saklar[j.kunci];
                saklar.setAttribute('aria-checked', nyala ? 'true' : 'false');
                saklar.className = 'relative h-8 w-14 shrink-0 rounded-full transition ' + (nyala ? 'bg-lp-primary shadow-sm shadow-blue-600/20' : 'bg-slate-300');
                saklar.innerHTML = '<span class="absolute top-1 h-6 w-6 rounded-full bg-white shadow transition-all ' + (nyala ? 'left-7' : 'left-1') + '"></span>';
            }
            cat();
            saklar.addEventListener('click', function () {
                var baru = !konfig.saklar[j.kunci];
                konfig.saklar[j.kunci] = baru;
                cat();
                var badan = {}; badan[j.kunci] = baru;
                api('/push/jenis', { method: 'POST', body: JSON.stringify({ jenis: badan }) })
                    .then(function (data) { konfig.saklar = data.saklar; cat(); pesan('Saklar ' + j.label + ' tersimpan.'); })
                    .catch(function (e) { konfig.saklar[j.kunci] = !baru; cat(); pesan('Gagal menyimpan: ' + e.message); });
            });
            baris.appendChild(teks); baris.appendChild(saklar);
            jenisEl.appendChild(baris);
        });
        tampil(jenisEl, true);
    }
    function segarkan() {
        var dukung = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
        if (!dukung) {
            var ios = /iPhone|iPad|iPod/.test(navigator.userAgent);
            var standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
            statusEl.textContent = ios && !standalone
                ? 'Di iPhone, tambahkan LapakPilot ke Layar Utama dulu, lalu buka dari ikon itu untuk mengaktifkan notifikasi.'
                : 'Browser ini tidak mendukung notifikasi push. Notifikasi di dalam LapakPilot tetap bekerja seperti biasa.';
            tampil(btnAktif, false); tampil(btnUji, false); tampil(btnMati, false);
            return Promise.resolve();
        }
        return navigator.serviceWorker.ready.then(function (reg) {
            return reg.pushManager.getSubscription();
        }).then(function (sub) {
            langganan = sub;
            var izin = Notification.permission;
            if (sub && izin === 'granted') {
                statusEl.textContent = 'Aktif di perangkat ini' + (konfig && konfig.perangkat > 1 ? ' · ' + konfig.perangkat + ' perangkat terdaftar di akunmu.' : '.');
                tampil(btnAktif, false); tampil(btnUji, true); tampil(btnMati, true);
            } else if (izin === 'denied') {
                statusEl.textContent = 'Izin notifikasi ditolak di browser ini. Buka pengaturan situs di browser, izinkan Notifikasi untuk LapakPilot, lalu muat ulang halaman ini.';
                tampil(btnAktif, false); tampil(btnUji, false); tampil(btnMati, !!sub);
            } else {
                statusEl.textContent = 'Belum aktif di perangkat ini. Izin hanya diminta saat kamu menekan tombol di bawah.';
                tampil(btnAktif, true); tampil(btnUji, false); tampil(btnMati, false);
            }
        }).catch(function () {
            statusEl.textContent = 'Service worker belum siap di perangkat ini. Muat ulang halaman lalu coba lagi.';
        });
    }

    api('/push/konfigurasi').then(function (data) {
        konfig = data;
        gambarJenis();
        return segarkan();
    }).catch(function (e) {
        statusEl.textContent = 'Panel notifikasi belum bisa dimuat: ' + e.message;
    });

    btnAktif.addEventListener('click', function () {
        btnAktif.disabled = true;
        pesan('Meminta izin notifikasi…');
        Notification.requestPermission().then(function (izin) {
            if (izin !== 'granted') {
                pesan(izin === 'denied'
                    ? 'Izin ditolak. Kamu bisa mengizinkannya lewat pengaturan situs di browser.'
                    : 'Izin belum diberikan, notifikasi belum aktif.');
                return segarkan();
            }
            return navigator.serviceWorker.ready.then(function (reg) {
                return reg.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: kunciAplikasi(konfig.public_key)
                });
            }).then(function (sub) {
                langganan = sub;
                return api('/push/langganan', { method: 'POST', body: JSON.stringify(sub.toJSON()) });
            }).then(function (data) {
                if (konfig) konfig.perangkat = data.perangkat;
                pesan('Notifikasi aktif di perangkat ini. Tekan Uji kirim untuk membuktikannya.');
                return segarkan();
            });
        }).catch(function (e) {
            pesan('Gagal mengaktifkan: ' + e.message);
        }).finally(function () { btnAktif.disabled = false; });
    });

    btnUji.addEventListener('click', function () {
        btnUji.disabled = true;
        pesan('Mengirim notifikasi uji…');
        api('/push/uji', { method: 'POST', body: '{}' }).then(function (data) {
            pesan(data.terkirim > 0
                ? 'Uji terkirim ke ' + data.terkirim + ' perangkat. Periksa pemberitahuan di perangkatmu.'
                : 'Uji belum terkirim (' + data.gagal + ' gagal, ' + data.kedaluwarsa + ' kedaluwarsa). Coba lagi sebentar lagi.');
            return segarkan();
        }).catch(function (e) {
            pesan('Uji gagal: ' + e.message);
        }).finally(function () { btnUji.disabled = false; });
    });

    btnMati.addEventListener('click', function () {
        btnMati.disabled = true;
        var endpoint = langganan ? langganan.endpoint : null;
        var janji = langganan ? langganan.unsubscribe() : Promise.resolve(true);
        janji.then(function () {
            if (!endpoint) return null;
            return api('/push/langganan', { method: 'DELETE', body: JSON.stringify({ endpoint: endpoint }) });
        }).then(function (data) {
            if (data && konfig) konfig.perangkat = data.perangkat;
            langganan = null;
            pesan('Notifikasi dimatikan di perangkat ini. Perangkat lain tidak berubah.');
            return segarkan();
        }).catch(function (e) {
            pesan('Gagal mematikan: ' + e.message);
        }).finally(function () { btnMati.disabled = false; });
    });
})();
</script>
