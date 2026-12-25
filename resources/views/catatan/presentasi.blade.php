<!DOCTYPE html>
<html lang="id" class="{{ (session('preferensi.mode_tampilan') ?? auth()->user()?->preferences['mode_tampilan'] ?? 'terang') === 'gelap' ? 'gelap' : '' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title }} · LapakPilot</title>
@vite(['resources/css/app.css'])
</head>
<body class="lp-slide-body">
<header class="lp-slide-top">
    <a class="lp-slide-back" href="/catatan/{{ $catatan->id }}" aria-label="Kembali ke catatan">‹ <span>Catatan</span></a>
    <input id="judul-catatan" class="lp-slide-deck-title" value="{{ $catatan->judul }}" maxlength="200" aria-label="Judul presentasi">
    <span id="status-simpan" class="lp-slide-status" role="status">Tersimpan</span>
    <div class="lp-slide-themes" role="group" aria-label="Tema slide">
        @foreach (['terang' => 'Terang', 'langit' => 'Langit', 'navy' => 'Navy', 'biru' => 'Biru'] as $nilai => $label)
            <button type="button" class="lp-slide-swatch tema-{{ $nilai }} {{ $tema === $nilai ? 'aktif' : '' }}" data-tema="{{ $nilai }}" aria-label="Tema {{ $label }}" aria-pressed="{{ $tema === $nilai ? 'true' : 'false' }}" title="Tema {{ $label }}"></button>
        @endforeach
    </div>
    <button type="button" id="mulai-presentasi" class="lp-slide-present">Presentasi</button>
</header>

<main class="lp-slide-editor">
    <aside class="lp-slide-panel" aria-label="Daftar slide">
        <div class="lp-slide-panel-head">
            <strong>Slide</strong>
            <button type="button" id="tambah-slide" class="lp-slide-mini primary">+ Tambah</button>
        </div>
        <ol id="daftar-slide" class="lp-slide-list"></ol>
        <p class="lp-slide-hint">Seret untuk mengurutkan, atau pakai tombol naik dan turun.</p>
    </aside>

    <section class="lp-slide-stage" aria-label="Kanvas slide">
        <div class="lp-slide-toolbar" role="toolbar" aria-label="Alat isi slide">
            <button type="button" data-perintah="bold" aria-label="Tebal"><strong>B</strong></button>
            <button type="button" data-perintah="italic" aria-label="Miring"><em>I</em></button>
            <button type="button" data-perintah="underline" aria-label="Garis bawah"><u>U</u></button>
            <button type="button" data-perintah="insertUnorderedList">Daftar</button>
            <button type="button" data-perintah="insertOrderedList">Nomor</button>
            <button type="button" id="alat-tabel">Tabel</button>
            <span class="lp-slide-toolbar-sep"></span>
            <button type="button" id="duplikat-slide">Duplikat</button>
            <button type="button" id="hapus-slide">Hapus</button>
        </div>
        <div id="kanvas" class="lp-slide-canvas tema-{{ $tema }}">
            <textarea id="judul-slide" class="lp-slide-title" maxlength="200" rows="2" aria-label="Judul slide" placeholder="Judul slide"></textarea>
            <div id="isi-slide" class="lp-slide-content isi-catatan" contenteditable="true" aria-label="Isi slide" data-placeholder="Tulis isi slide di sini. Paragraf, daftar, tabel, dan gambar dari catatan tampil di sini."></div>
            <span id="nomor-kanvas" class="lp-slide-canvas-number"></span>
        </div>
        <p id="kosong-jujur" class="lp-slide-empty-note" hidden>Catatan ini masih kosong, jadi baru ada satu slide kosong. Tulis judul dan isi di kanvas, tersimpan otomatis ke catatan.</p>
    </section>
</main>

<div id="mode-presentasi" class="lp-slide-show tema-{{ $tema }}" hidden role="dialog" aria-modal="true" aria-label="Mode presentasi">
    <div class="lp-slide-show-head">
        <span id="nomor-presentasi"></span>
        <button type="button" id="tutup-presentasi" aria-label="Tutup presentasi">Tutup</button>
    </div>
    <article class="lp-slide-show-card" aria-live="polite">
        <h1 id="judul-presentasi"></h1>
        <div id="isi-presentasi" class="isi-catatan"></div>
    </article>
    <button type="button" id="presentasi-sebelum" class="lp-slide-nav prev" aria-label="Slide sebelumnya">‹</button>
    <button type="button" id="presentasi-berikut" class="lp-slide-nav next" aria-label="Slide berikutnya">›</button>
    <div class="lp-slide-progress"><span id="progres-presentasi"></span></div>
</div>

<script>
(function () {
    var slides = @json($slide);
    var tema = @json($tema);
    var aktif = 0, timer = null, menyimpan = false, kotor = false;
    var daftar = document.getElementById('daftar-slide');
    var judulSlide = document.getElementById('judul-slide');
    var isiSlide = document.getElementById('isi-slide');
    var kanvas = document.getElementById('kanvas');
    var status = document.getElementById('status-simpan');
    var judulCatatan = document.getElementById('judul-catatan');

    function teks(html) { var d = document.createElement('div'); d.innerHTML = (html || '').replace(/></g, '> <'); return (d.innerText || '').replace(/\s+/g, ' ').trim(); }
    function tandaiBlok(akar) {
        akar.querySelectorAll('[data-blok]').forEach(function (el) {
            el.setAttribute('contenteditable', 'false'); el.className = 'blok-toko';
            el.textContent = el.dataset.blok === 'grafik' ? 'Grafik: ' + (el.dataset.judul || 'tanpa judul') : 'Data toko hidup: ' + (el.dataset.jenis || '');
        });
    }
    function isiBersih() {
        var salin = isiSlide.cloneNode(true);
        salin.querySelectorAll('[data-blok]').forEach(function (el) { el.textContent = ''; el.removeAttribute('contenteditable'); el.removeAttribute('class'); });
        return salin.innerHTML;
    }
    function simpanKeState() {
        if (!slides[aktif]) return;
        slides[aktif].judul = judulSlide.value.trim() || ('Slide ' + (aktif + 1));
        slides[aktif].isi_html = isiBersih();
        slides[aktif].kosong = teks(slides[aktif].isi_html) === '' && !/<img|data-blok/.test(slides[aktif].isi_html);
    }
    function gambarDaftar() {
        daftar.innerHTML = '';
        slides.forEach(function (s, i) {
            var li = document.createElement('li');
            li.className = 'lp-slide-thumb tema-' + tema + (i === aktif ? ' aktif' : '');
            li.draggable = true; li.dataset.indeks = i;
            var cuplikan = teks(s.isi_html) || 'Masih kosong';
            li.innerHTML = '<button type="button" class="lp-slide-thumb-main" aria-current="' + (i === aktif) + '">'
                + '<span class="lp-slide-thumb-num">' + (i + 1) + '</span>'
                + '<span class="lp-slide-thumb-text"><strong></strong><small></small></span></button>'
                + '<span class="lp-slide-thumb-actions">'
                + '<button type="button" data-aksi="naik" aria-label="Naikkan slide ' + (i + 1) + '">↑</button>'
                + '<button type="button" data-aksi="turun" aria-label="Turunkan slide ' + (i + 1) + '">↓</button></span>';
            li.querySelector('strong').textContent = s.judul || ('Slide ' + (i + 1));
            li.querySelector('small').textContent = cuplikan;
            li.querySelector('.lp-slide-thumb-main').addEventListener('click', function () { pilih(i); });
            li.querySelectorAll('[data-aksi]').forEach(function (b) {
                b.addEventListener('click', function () { geser(i, b.dataset.aksi === 'naik' ? -1 : 1); });
            });
            li.addEventListener('dragstart', function (e) { e.dataTransfer.setData('text/plain', String(i)); li.classList.add('diseret'); });
            li.addEventListener('dragend', function () { li.classList.remove('diseret'); });
            li.addEventListener('dragover', function (e) { e.preventDefault(); });
            li.addEventListener('drop', function (e) {
                e.preventDefault(); var dari = parseInt(e.dataTransfer.getData('text/plain'), 10);
                if (isNaN(dari) || dari === i) return;
                simpanKeState(); var pindah = slides.splice(dari, 1)[0]; slides.splice(i, 0, pindah); aktif = i; tampil(); jadwalSimpan();
            });
            daftar.appendChild(li);
        });
        document.getElementById('kosong-jujur').hidden = !(slides.length === 1 && slides[0].kosong);
    }
    function tampil() {
        var s = slides[aktif];
        judulSlide.value = s.judul || '';
        isiSlide.innerHTML = s.isi_html || '<p></p>';
        tandaiBlok(isiSlide);
        document.getElementById('nomor-kanvas').textContent = (aktif + 1) + ' / ' + slides.length;
        document.getElementById('hapus-slide').disabled = slides.length <= 1;
        gambarDaftar();
    }
    function pilih(i) { simpanKeState(); aktif = Math.max(0, Math.min(i, slides.length - 1)); tampil(); }
    function geser(i, arah) {
        var tujuan = i + arah; if (tujuan < 0 || tujuan >= slides.length) return;
        simpanKeState(); var tmp = slides[i]; slides[i] = slides[tujuan]; slides[tujuan] = tmp; aktif = tujuan; tampil(); jadwalSimpan();
    }
    function jadwalSimpan() {
        kotor = true; status.textContent = 'Belum tersimpan';
        clearTimeout(timer); timer = setTimeout(simpan, 900);
    }
    function simpan() {
        if (menyimpan) { jadwalSimpan(); return; }
        simpanKeState(); menyimpan = true; status.textContent = 'Menyimpan otomatis';
        fetch('/catatan/{{ $catatan->id }}/presentasi/simpan', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
            body: JSON.stringify({judul_catatan: judulCatatan.value.trim() || 'Catatan', tema: tema,
                slides: slides.map(function (s) { return {judul: s.judul, isi_html: s.isi_html}; })})
        }).then(function (r) { if (!r.ok) throw new Error('gagal'); return r.json(); })
        .then(function (d) {
            kotor = false; status.textContent = 'Tersimpan otomatis ' + d.tersimpan_pada;
            if (Array.isArray(d.slide) && d.slide.length === slides.length) {
                d.slide.forEach(function (s, i) { slides[i].tampil_html = s.tampil_html; });
            }
        }).catch(function () { status.textContent = 'Simpan gagal, periksa koneksi lalu ubah sedikit untuk mencoba lagi'; })
        .finally(function () { menyimpan = false; });
    }
    [judulSlide, isiSlide, judulCatatan].forEach(function (el) {
        el.addEventListener('input', function () { simpanKeState(); gambarDaftar(); jadwalSimpan(); });
    });
    document.querySelectorAll('[data-perintah]').forEach(function (b) {
        b.addEventListener('click', function () { isiSlide.focus(); document.execCommand(b.dataset.perintah, false, null); simpanKeState(); gambarDaftar(); jadwalSimpan(); });
    });
    document.getElementById('alat-tabel').addEventListener('click', function () {
        isiSlide.focus(); document.execCommand('insertHTML', false, '<table><thead><tr><th>Kolom 1</th><th>Kolom 2</th></tr></thead><tbody><tr><td>Isi</td><td>Isi</td></tr></tbody></table><p></p>');
        simpanKeState(); gambarDaftar(); jadwalSimpan();
    });
    document.getElementById('tambah-slide').addEventListener('click', function () {
        simpanKeState(); slides.splice(aktif + 1, 0, {judul: 'Slide baru', isi_html: '<p></p>', tampil_html: '<p></p>', kosong: true});
        aktif++; tampil(); judulSlide.focus(); judulSlide.select(); jadwalSimpan();
    });
    document.getElementById('duplikat-slide').addEventListener('click', function () {
        simpanKeState(); var salin = JSON.parse(JSON.stringify(slides[aktif]));
        salin.judul = (salin.judul + ' (salinan)').slice(0, 200);
        slides.splice(aktif + 1, 0, salin); aktif++; tampil(); jadwalSimpan();
    });
    document.getElementById('hapus-slide').addEventListener('click', function () {
        if (slides.length <= 1 || !confirm('Hapus slide ini?')) return;
        slides.splice(aktif, 1); aktif = Math.max(0, aktif - 1); tampil(); jadwalSimpan();
    });
    document.querySelectorAll('[data-tema]').forEach(function (b) {
        b.addEventListener('click', function () {
            tema = b.dataset.tema;
            kanvas.className = 'lp-slide-canvas tema-' + tema;
            document.getElementById('mode-presentasi').className = 'lp-slide-show tema-' + tema;
            document.querySelectorAll('[data-tema]').forEach(function (x) {
                x.classList.toggle('aktif', x === b); x.setAttribute('aria-pressed', x === b ? 'true' : 'false');
            });
            gambarDaftar(); jadwalSimpan();
        });
    });

    var mode = document.getElementById('mode-presentasi'), indeksShow = 0, sentuhX = null;
    function tampilShow() {
        var s = slides[indeksShow];
        document.getElementById('judul-presentasi').textContent = s.judul || ('Slide ' + (indeksShow + 1));
        document.getElementById('isi-presentasi').innerHTML = s.tampil_html || s.isi_html || '<p>Slide ini masih kosong.</p>';
        document.getElementById('nomor-presentasi').textContent = 'Slide ' + (indeksShow + 1) + ' dari ' + slides.length;
        document.getElementById('progres-presentasi').style.width = ((indeksShow + 1) / slides.length * 100) + '%';
        document.getElementById('presentasi-sebelum').disabled = indeksShow === 0;
        document.getElementById('presentasi-berikut').disabled = indeksShow === slides.length - 1;
    }
    function bukaShow() {
        simpanKeState(); if (kotor) simpan();
        indeksShow = aktif; mode.hidden = false; tampilShow();
        if (mode.requestFullscreen) mode.requestFullscreen().catch(function () {});
        document.getElementById('tutup-presentasi').focus();
    }
    function tutupShow() {
        mode.hidden = true; aktif = indeksShow; tampil();
        if (document.fullscreenElement) document.exitFullscreen().catch(function () {});
    }
    document.getElementById('mulai-presentasi').addEventListener('click', bukaShow);
    document.getElementById('tutup-presentasi').addEventListener('click', tutupShow);
    document.getElementById('presentasi-sebelum').addEventListener('click', function () { if (indeksShow > 0) { indeksShow--; tampilShow(); } });
    document.getElementById('presentasi-berikut').addEventListener('click', function () { if (indeksShow < slides.length - 1) { indeksShow++; tampilShow(); } });
    document.addEventListener('keydown', function (e) {
        if (mode.hidden) return;
        if (e.key === 'ArrowRight' || e.key === ' ' || e.key === 'PageDown') { e.preventDefault(); if (indeksShow < slides.length - 1) { indeksShow++; tampilShow(); } }
        else if (e.key === 'ArrowLeft' || e.key === 'PageUp') { e.preventDefault(); if (indeksShow > 0) { indeksShow--; tampilShow(); } }
        else if (e.key === 'Home') { indeksShow = 0; tampilShow(); }
        else if (e.key === 'End') { indeksShow = slides.length - 1; tampilShow(); }
        else if (e.key === 'Escape' && !document.fullscreenElement) tutupShow();
    });
    document.addEventListener('fullscreenchange', function () { if (!document.fullscreenElement && !mode.hidden) { mode.hidden = true; aktif = indeksShow; tampil(); } });
    mode.addEventListener('touchstart', function (e) { sentuhX = e.changedTouches[0].clientX; }, {passive: true});
    mode.addEventListener('touchend', function (e) {
        if (sentuhX === null) return; var dx = e.changedTouches[0].clientX - sentuhX; sentuhX = null;
        if (dx < -45 && indeksShow < slides.length - 1) { indeksShow++; tampilShow(); }
        if (dx > 45 && indeksShow > 0) { indeksShow--; tampilShow(); }
    }, {passive: true});
    window.addEventListener('beforeunload', function () { if (kotor) simpan(); });
    tampil();
})();
</script>
</body>
</html>
