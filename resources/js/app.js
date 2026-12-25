// Progres loading LapakPilot berbasis tahap nyata, bukan animasi bebas.
//
// Pola frontend yang diriset: NProgress (MIT) memakai kenaikan acak,
// Pace (MIT) memakai heuristik ajax dan event-loop, Turbo Drive (MIT)
// mengganti navigasi jadi fetch. Ketiganya tidak dipakai: kenaikan acak dan
// heuristik menghasilkan persen perkiraan, Turbo terlalu invasif untuk
// aplikasi multi-halaman ini. Implementasi sendiri ringan ini hanya
// bergerak saat peristiwa nyata terjadi:
//
//   Tahap 1  Permintaan dikirim   klik/submit, lalu beforeunload
//   Tahap 2  Respons diterima     PerformanceNavigationTiming.responseStart
//   Tahap 3  Halaman siap dibaca  DOMContentLoaded
//   Tahap 4  Aset selesai         hitungan aset DOM + window load
//
// Garis bergerak per TAHAP selesai (25/50/75/100), tanpa angka persen
// visual. Persen hanya ada di aria untuk pembaca layar. Loader ini hanya
// untuk navigasi halaman lewat link dan reload, tidak pernah untuk submit
// form, chat AI, AJAX, fetch, atau polling dalam halaman.
(function () {
    'use strict';

    var TUNDA_MS = 150;      // kartu hanya muncul bila muat lebih lama dari ini
    var BATAS_MS = 12000;    // sesudah DOM siap, overlay tidak boleh nyangkut
    var BATAS_MAKS_MS = 30000;
    var KUNCI = 'lp-loading-navigasi';
    var TAHAP = [
        'Permintaan dikirim',
        'Respons diterima',
        'Halaman siap dibaca',
        'Aset selesai'
    ];

    var overlay = null;
    var barEl = null;
    var isiBarEl = null;
    var tujuanEl = null;

    var aktif = false;          // sesi progres berjalan
    var kartuTampil = false;
    var tahapSelesai = 0;       // 0..4
    var fraksiAset = 0;         // 0..1 di dalam tahap 4, terukur dari aset
    var tujuanTeks = '';
    var detailTeks = '';
    var timerKartu = null;
    var timerBatas = null;
    var timerSembunyi = null;
    var mulaiSesi = 0;
    var domSiap = document.readyState !== 'loading';
    var asetTotal = 0;
    var asetSelesai = 0;
    var pengamatAset = null;

    function buatOverlay() {
        if (overlay) return overlay;
        overlay = document.createElement('div');
        overlay.className = 'lp-loading';
        overlay.innerHTML =
            '<div class="lp-loading-kartu" role="status" aria-label="Memuat halaman">' +
                // From Uiverse.io by mobinkakei - https://uiverse.io/mobinkakei/grumpy-turtle-41
                // MIT License, Copyright (c) mobinkakei (Mobeen)
                '<div class="lp-loader" aria-hidden="true">' +
                    '<span class="lp-loader-circle"></span>' +
                    '<span class="lp-loader-circle"></span>' +
                    '<span class="lp-loader-circle"></span>' +
                    '<span class="lp-loader-shadow"></span>' +
                    '<span class="lp-loader-shadow"></span>' +
                    '<span class="lp-loader-shadow"></span>' +
                '</div>' +
                '<div class="lp-loading-garis" role="progressbar" aria-label="Progres memuat halaman" ' +
                    'aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">' +
                    '<span class="lp-loading-isi"></span>' +
                '</div>' +
                '<p class="lp-loading-tujuan"></p>' +
            '</div>';
        barEl = overlay.querySelector('.lp-loading-garis');
        isiBarEl = overlay.querySelector('.lp-loading-isi');
        tujuanEl = overlay.querySelector('.lp-loading-tujuan');
        document.body.appendChild(overlay);
        return overlay;
    }

    function persenTahap() {
        // Persen tahap selesai. Fraksi aset hanya mengisi segmen tahap 4.
        var dasar = tahapSelesai >= 4 ? 100 : tahapSelesai * 25;
        if (tahapSelesai === 3) dasar += Math.round(fraksiAset * 25);
        return Math.min(100, dasar);
    }

    function gambar() {
        buatOverlay();
        var persen = persenTahap();
        isiBarEl.style.width = persen + '%';
        barEl.setAttribute('aria-valuenow', String(persen));
        var berjalan = Math.min(tahapSelesai + 1, 4);
        var labelTahap = tahapSelesai >= 4
            ? 'Selesai, 4 dari 4 tahap'
            : 'Tahap ' + berjalan + ' dari 4, ' + TAHAP[berjalan - 1];
        barEl.setAttribute('aria-valuetext', labelTahap + ', ' + persen + '% tahap selesai' + (detailTeks ? ', ' + detailTeks : ''));
        tujuanEl.textContent = tujuanTeks;
        tujuanEl.style.display = tujuanTeks ? '' : 'none';
    }

    function tampilkanKartu() {
        if (!aktif) return;
        gambar();
        overlay.classList.add('lp-loading-aktif');
        kartuTampil = true;
    }

    function mulai(tujuan, segera) {
        buatOverlay();
        clearTimeout(timerSembunyi);
        if (!aktif) {
            aktif = true;
            tahapSelesai = 0;
            fraksiAset = 0;
            mulaiSesi = Date.now();
            detailTeks = '';
        }
        if (tujuan) tujuanTeks = tujuan;
        overlay.classList.remove('lp-loading-selesai');
        overlay.classList.add('lp-loading-bar-aktif');
        gambar();
        clearTimeout(timerKartu);
        if (segera || Date.now() - mulaiSesi >= TUNDA_MS) {
            tampilkanKartu();
        } else {
            timerKartu = setTimeout(tampilkanKartu, TUNDA_MS);
        }
        pasangBatas();
    }

    function pasangBatas() {
        clearTimeout(timerBatas);
        timerBatas = setTimeout(function () {
            // Halaman sudah bisa dibaca tetapi aset menggantung: lepaskan
            // overlay tanpa mengklaim 100%. Bila DOM pun belum siap,
            // beri label jujur dan tunggu sampai batas maksimum.
            if (domSiap || Date.now() - mulaiSesi >= BATAS_MAKS_MS) {
                sembunyikan(false);
            } else {
                detailTeks = 'Server belum menjawab, masih menunggu';
                gambar();
                pasangBatas();
            }
        }, BATAS_MS);
    }

    function capaiTahap(n, detail) {
        if (!aktif) return;
        if (n > tahapSelesai) tahapSelesai = Math.min(n, 4);
        if (detail) detailTeks = detail;
        gambar();
        if (tahapSelesai >= 4) selesaikan();
    }

    function selesaikan() {
        if (!aktif) return;
        fraksiAset = 1;
        gambar();
        overlay.classList.add('lp-loading-selesai');
        clearTimeout(timerKartu);
        clearTimeout(timerBatas);
        // Beri mata sempat melihat garis penuh, lalu fadeout. Halaman di
        // belakangnya sudah siap, overlay tembus klik sejak awal.
        timerSembunyi = setTimeout(function () { sembunyikan(true); }, 260);
    }

    function sembunyikan(selesaiPenuh) {
        clearTimeout(timerKartu);
        clearTimeout(timerBatas);
        clearTimeout(timerSembunyi);
        aktif = false;
        kartuTampil = false;
        try { sessionStorage.removeItem(KUNCI); } catch (e) {}
        if (!overlay) return;
        if (selesaiPenuh) overlay.classList.add('lp-loading-selesai');
        overlay.classList.remove('lp-loading-aktif');
        timerSembunyi = setTimeout(function () {
            if (!aktif) overlay.classList.remove('lp-loading-bar-aktif', 'lp-loading-selesai');
        }, 300);
    }

    // ---- Navigasi halaman penuh -------------------------------------

    function labelDari(el) {
        var teks = (el.getAttribute && (el.getAttribute('aria-label') || el.getAttribute('title'))) || el.textContent || '';
        teks = teks.replace(/\s+/g, ' ').trim();
        if (!teks || teks.length > 40) return '';
        return 'Menuju ' + teks;
    }

    function tautanNavigasi(a, e) {
        if (!a || !a.getAttribute('href')) return false;
        if (e.defaultPrevented || e.button !== 0) return false;
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return false;
        if (a.target && a.target !== '_self') return false;
        if (a.hasAttribute('download') || a.hasAttribute('data-no-loading')) return false;
        var href = a.getAttribute('href');
        if (/^(#|mailto:|tel:|sms:|javascript:)/i.test(href)) return false;
        var url;
        try { url = new URL(a.href, location.href); } catch (err) { return false; }
        if (url.origin !== location.origin) return false;
        if (url.pathname === location.pathname && url.search === location.search) return false;
        return true;
    }

    function mulaiNavigasi(tujuan) {
        mulai(tujuan, false);
        try {
            sessionStorage.setItem(KUNCI, JSON.stringify({
                mulai: mulaiSesi, tujuan: tujuanTeks
            }));
        } catch (e) {}
    }

    document.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('a[href]') : null;
        if (!tautanNavigasi(a, e)) return;
        var tujuan = labelDari(a);
        setTimeout(function () {
            if (!e.defaultPrevented) mulaiNavigasi(tujuan);
        }, 0);
    });

    // Submit form dan chat AI tidak memicu loader halaman.

    window.addEventListener('beforeunload', function () {
        // Hanya lanjutkan sesi yang dimulai klik link. Submit form biasa
        // dan chat tidak memulai loader dari sini.
        if (!aktif) return;
        // Browser benar benar berangkat: tahap 1 selesai.
        capaiTahap(1, 'Menunggu respons server');
        try {
            sessionStorage.setItem(KUNCI, JSON.stringify({
                mulai: mulaiSesi, tujuan: tujuanTeks
            }));
        } catch (e) {}
    });

    window.addEventListener('pageshow', function (e) {
        // Kembali dari bfcache: halaman sudah utuh, jangan tampilkan apa pun.
        if (e.persisted) sembunyikan(false);
    });
    window.addEventListener('pagehide', function () {
        clearTimeout(timerKartu);
    });

    function entriNavigasi() {
        try {
            var daftar = performance.getEntriesByType('navigation');
            return daftar && daftar[0] ? daftar[0] : null;
        } catch (e) { return null; }
    }

    function hitungAset() {
        var elemen = document.querySelectorAll(
            'img[src], script[src], link[rel="stylesheet"][href], video[poster], iframe[src]'
        );
        asetTotal = 0;
        asetSelesai = 0;
        var selesaiSatu = function () {
            asetSelesai++;
            fraksiAset = asetTotal ? asetSelesai / asetTotal : 0;
            if (aktif && tahapSelesai === 3) {
                detailTeks = 'Aset ' + asetSelesai + ' dari ' + asetTotal + ' selesai';
                gambar();
            }
        };
        Array.prototype.forEach.call(elemen, function (el) {
            asetTotal++;
            var sudah = (el.tagName === 'IMG' && el.complete) ||
                (el.tagName === 'LINK' && el.sheet) ||
                (el.tagName === 'SCRIPT' && el.dataset.lpMuat === '1');
            if (sudah) { asetSelesai++; return; }
            el.addEventListener('load', selesaiSatu, { once: true });
            el.addEventListener('error', selesaiSatu, { once: true });
        });
        fraksiAset = asetTotal ? asetSelesai / asetTotal : 0;
        if (asetTotal && tahapSelesai === 3) {
            detailTeks = 'Aset ' + asetSelesai + ' dari ' + asetTotal + ' selesai';
        }
    }

    function sambutHalamanBaru() {
        var nav = entriNavigasi();
        var tersimpan = null;
        try { tersimpan = JSON.parse(sessionStorage.getItem(KUNCI) || 'null'); } catch (e) {}
        var dariKlik = tersimpan && tersimpan.mulai &&
            tersimpan.mulai < performance.timeOrigin &&
            Date.now() - tersimpan.mulai < 60000;
        var muatUlang = nav && (nav.type === 'reload' || nav.type === 'back_forward');
        // Halaman pertama tanpa klik dan bukan reload: tidak ada yang
        // perlu dilaporkan, jangan ganggu.
        if (!dariKlik && !muatUlang) return;

        mulaiSesi = dariKlik ? tersimpan.mulai : Math.round(performance.timeOrigin);
        mulai(dariKlik ? tersimpan.tujuan : '', Date.now() - mulaiSesi >= TUNDA_MS);
        mulaiSesi = dariKlik ? tersimpan.mulai : mulaiSesi;

        // Tahap 1 dan 2 sudah terjadi sebelum skrip ini jalan, buktinya
        // dari Navigation Timing halaman ini sendiri.
        capaiTahap(1);
        if (nav && nav.responseStart > 0) {
            capaiTahap(2, 'Respons server ' + Math.round(nav.responseStart) + ' ms');
        }
        if (domSiap) tahapDomSiap();
    }

    function tahapDomSiap() {
        domSiap = true;
        if (!aktif) return;
        hitungAset();
        var nav = entriNavigasi();
        var detail = asetTotal
            ? 'Aset ' + asetSelesai + ' dari ' + asetTotal + ' selesai'
            : (nav && nav.domContentLoadedEventEnd > 0
                ? 'Halaman siap ' + Math.round(nav.domContentLoadedEventEnd) + ' ms'
                : '');
        capaiTahap(3, detail);
        if (document.readyState === 'complete') tahapAsetSelesai();
    }

    function tahapAsetSelesai() {
        if (!aktif) return;
        var nav = entriNavigasi();
        var detail = nav && nav.loadEventEnd > 0
            ? 'Selesai dalam ' + Math.round(nav.loadEventEnd) + ' ms'
            : 'Semua aset selesai';
        capaiTahap(4, detail);
    }

    document.addEventListener('DOMContentLoaded', tahapDomSiap);
    window.addEventListener('load', tahapAsetSelesai);
    sambutHalamanBaru();

    // ---- Fetch dalam halaman: tanpa loader halaman ------------------
    // Chat AI, AJAX, dan polling memakai indikator kecil di tempatnya
    // masing masing, bukan kartu loader pindah tab.
    function pantauFetch(url, pilihan) {
        return fetch(url, pilihan);
    }
    function pantauPromise(promise) {
        return Promise.resolve(promise);
    }

    window.LapakLoading = {
        tampil: function () {},
        tampilSegera: function () {},
        tahap: function () {},
        fetch: pantauFetch,
        pantau: pantauPromise,
        sembunyi: function () { sembunyikan(false); }
    };
})();

/* Bar Riwayat nego dan chat di detail pesanan.
   Delegasi dokumen karena isi laci detail dimuat lewat fetch. */
(function () {
    var timer = null;
    var urutanPermintaan = 0;

    function akar(el) { return el.closest('[data-riwayat-nego]'); }

    function skeleton() {
        return '<div aria-hidden="true" class="space-y-2">' +
            '<div class="riwayat-nego-skeleton h-16 rounded-2xl bg-slate-100"></div>' +
            '<div class="riwayat-nego-skeleton h-16 rounded-2xl bg-slate-100"></div>' +
            '<div class="riwayat-nego-skeleton h-16 rounded-2xl bg-slate-100"></div></div>' +
            '<span class="sr-only">Memuat riwayat nego dan chat</span>';
    }

    function parameter(root, halaman) {
        var form = root.querySelector('[data-riwayat-form]');
        var data = new FormData(form);
        var params = new URLSearchParams();
        params.set('q_nego', String(data.get('q_nego') || '').trim());
        params.set('status_nego', String(data.get('status_nego') || 'semua'));
        params.set('urut_nego', String(data.get('urut_nego') || 'terbaru'));
        params.set('halaman_nego', String(halaman));
        return params;
    }

    function muat(root, halaman, tambah) {
        if (!root) return;
        var daftar = root.querySelector('[data-riwayat-daftar]');
        var jumlah = root.querySelector('[data-riwayat-jumlah]');
        var tombol = root.querySelector('[data-riwayat-muat-lagi]');
        var gagal = root.querySelector('[data-riwayat-gagal]');
        var nomor = ++urutanPermintaan;
        gagal.classList.add('hidden');
        daftar.setAttribute('aria-busy', 'true');
        if (tambah) {
            tombol.disabled = true;
            tombol.textContent = 'Memuat...';
        } else {
            daftar.innerHTML = skeleton();
            daftar.scrollTop = 0;
            tombol.classList.add('hidden');
        }

        fetch(root.dataset.url + '?' + parameter(root, halaman).toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
            cache: 'no-store'
        }).then(function (respons) {
            if (!respons.ok) throw new Error('HTTP ' + respons.status);
            return respons.text();
        }).then(function (html) {
            if (nomor !== urutanPermintaan || !document.body.contains(root)) return;
            var wadah = document.createElement('div');
            wadah.innerHTML = html;
            var meta = wadah.querySelector('[data-riwayat-meta]');
            var total = parseInt(meta && meta.dataset.total || '0', 10);
            var tertampil = parseInt(meta && meta.dataset.tertampil || '0', 10);
            var halamanAktif = parseInt(meta && meta.dataset.halaman || String(halaman), 10);
            var adaLagi = meta && meta.dataset.adaLagi === '1';
            if (meta) meta.remove();

            if (tambah) {
                daftar.insertAdjacentHTML('beforeend', wadah.innerHTML);
                var tampilTotal = daftar.querySelectorAll('article').length;
                jumlah.textContent = total + ' hasil' + (total > tampilTotal ? ', tampil ' + tampilTotal : '');
            } else {
                daftar.innerHTML = wadah.innerHTML;
                jumlah.textContent = total + ' hasil' + (total > tertampil ? ', tampil ' + tertampil : '');
            }
            tombol.dataset.halaman = String(halamanAktif);
            tombol.disabled = false;
            tombol.textContent = 'Muat lagi';
            tombol.classList.toggle('hidden', !adaLagi);
        }).catch(function () {
            if (nomor !== urutanPermintaan) return;
            if (!tambah) daftar.innerHTML = '<p class="rounded-2xl border border-dashed border-slate-200 px-4 py-6 text-center text-sm text-slate-500">Riwayat belum bisa dimuat.</p>';
            tombol.disabled = false;
            tombol.textContent = 'Muat lagi';
            gagal.classList.remove('hidden');
        }).finally(function () {
            daftar.removeAttribute('aria-busy');
        });
    }

    document.addEventListener('input', function (event) {
        if (!event.target.matches('[data-riwayat-form] [name="q_nego"]')) return;
        var root = akar(event.target);
        clearTimeout(timer);
        timer = setTimeout(function () { muat(root, 1, false); }, 300);
    });

    document.addEventListener('change', function (event) {
        if (!event.target.matches('[data-riwayat-form] select')) return;
        muat(akar(event.target), 1, false);
    });

    document.addEventListener('submit', function (event) {
        if (!event.target.matches('[data-riwayat-form]')) return;
        event.preventDefault();
        muat(akar(event.target), 1, false);
    });

    document.addEventListener('click', function (event) {
        var aturUlang = event.target.closest('[data-riwayat-atur-ulang]');
        if (aturUlang) {
            var rootAtur = akar(aturUlang);
            var form = rootAtur.querySelector('[data-riwayat-form]');
            form.reset();
            form.querySelector('[name="q_nego"]').value = '';
            form.querySelector('[name="status_nego"]').value = 'semua';
            form.querySelector('[name="urut_nego"]').value = 'terbaru';
            muat(rootAtur, 1, false);
            return;
        }
        var tombol = event.target.closest('[data-riwayat-muat-lagi]');
        if (tombol && !tombol.disabled) {
            muat(akar(tombol), parseInt(tombol.dataset.halaman || '1', 10) + 1, true);
        }
    });
})();
