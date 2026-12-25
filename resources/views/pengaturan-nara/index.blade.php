@extends('layouts.console')
@section('content')
<div class="nara-panel-halaman" data-pengaturan-nara-panel>
@if ($errors->any())
    <div class="mb-4 rounded-lg border border-lp-deep/40 bg-white px-4 py-3 text-sm font-medium text-lp-deep" role="alert">{{ $errors->first() }}</div>
@endif
<div class="nara-terpadu-kepala">
    <div>
        <p>Pengaturan Nara terpadu</p>
        <h2 class="font-display">Satu tab untuk semua batas Nara</h2>
        <span>Satu tab satu fungsi. Pengaturan Nara berisi batasan, persetujuan, dan pagar harga. Audit Margin memeriksa margin produk. Pemasok mengelola pemasok dan pesanan ulang.</span>
    </div>
    <div class="nara-terpadu-aksi">
        <a href="?nara=1" data-buka-nara data-perintah-nara="Status Nara dan pagar toko" class="rounded-full border border-lp-sky bg-white px-3.5 py-1.5 text-xs font-semibold text-lp-deep hover:bg-lp-bg">Tanya Nara</a>
        <a href="?nara=1&amp;perintah=Statistik%20Nara&amp;kirim=1" data-buka-nara data-perintah-nara="Statistik Nara" data-kirim-nara="1" class="rounded-full border border-lp-sky bg-white px-3.5 py-1.5 text-xs font-semibold text-lp-deep hover:bg-lp-bg">Statistik Nara</a>
        <span class="nara-terpadu-status {{ $statusNaraTerpadu === 'Nara aktif' ? 'aktif' : '' }}"><i aria-hidden="true"></i>{{ $statusNaraTerpadu }}</span>
        <button type="button" class="nara-panel-tutup-teks" data-tutup-pengaturan-nara>Tutup</button>
        <button type="button" class="nara-panel-tutup-x" data-tutup-pengaturan-nara aria-label="Tutup Pengaturan Nara" title="Tutup Pengaturan Nara">
            <svg class="lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>
</div>
@include('partials.subtab-nara')
@if ($tabNara === 'lanjutan')
    @include('pagar._lanjutan')
    <div id="pagar-harga" class="scroll-mt-24"></div>
    @include('pagar._pagar')
@elseif ($tabNara === 'margin')
    @include('margin._isi')
@else
    @include('pemasok._isi')
@endif
</div>

<div class="nara-panel-modal" data-nara-panel-modal hidden>
    <div class="nara-panel-modal-latar" data-nara-panel-batal></div>
    <div class="nara-panel-modal-kartu" role="dialog" aria-modal="true" aria-labelledby="judul-tutup-pengaturan-nara" aria-describedby="isi-tutup-pengaturan-nara">
        <button type="button" class="nara-panel-tutup-x nara-panel-modal-x" data-nara-panel-batal aria-label="Batal menutup Pengaturan Nara">
            <svg class="lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
        <p class="nara-panel-modal-eyebrow">Perubahan belum disimpan</p>
        <h2 id="judul-tutup-pengaturan-nara" class="font-display">Tutup Pengaturan Nara?</h2>
        <p id="isi-tutup-pengaturan-nara">Ada perubahan yang belum kamu simpan. Kalau ditutup sekarang, perubahan itu hilang dan pengaturan lama tetap berlaku.</p>
        <div class="nara-panel-modal-aksi">
            <button type="button" class="nara-panel-modal-tetap" data-nara-panel-batal>Tetap di sini</button>
            <button type="button" class="nara-panel-modal-buang" data-nara-panel-buang>Buang perubahan dan tutup</button>
        </div>
    </div>
</div>

<script>
(function () {
    var panel = document.querySelector('[data-pengaturan-nara-panel]');
    var modal = document.querySelector('[data-nara-panel-modal]');
    if (!panel || !modal) return;
    var tujuan = '/konsol';
    var kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)');
    var pemicuTerakhir = null;
    var sedangMenutup = false;
    var formulir = Array.prototype.slice.call(panel.querySelectorAll('form'));

    function potret(form) {
        var bagian = [];
        new FormData(form).forEach(function (nilai, kunci) {
            if (kunci === '_token' || kunci === '_method' || kunci === 'paham_dampak') return;
            bagian.push(kunci + '=' + (nilai && nilai.name ? nilai.name + ':' + nilai.size : String(nilai)));
        });
        return bagian.join('&');
    }
    var awal = formulir.map(potret);
    function kotor() {
        return formulir.some(function (form, i) { return potret(form) !== awal[i]; });
    }
    formulir.forEach(function (form, i) {
        form.addEventListener('submit', function () { awal[i] = potret(form); });
    });
    window.addEventListener('beforeunload', function (e) {
        if (!sedangMenutup && kotor()) { e.preventDefault(); e.returnValue = ''; }
    });

    function tutupModal() {
        if (modal.hidden) return;
        modal.classList.remove('tampil');
        var selesai = function () { modal.hidden = true; };
        if (kurangiGerak.matches) selesai();
        else window.setTimeout(selesai, 180);
        if (pemicuTerakhir) pemicuTerakhir.focus();
    }
    function bukaModal(pemicu) {
        pemicuTerakhir = pemicu || document.activeElement;
        modal.hidden = false;
        window.requestAnimationFrame(function () {
            modal.classList.add('tampil');
            var tetap = modal.querySelector('.nara-panel-modal-tetap');
            if (tetap) tetap.focus();
        });
    }
    function pergi() {
        if (sedangMenutup) return;
        sedangMenutup = true;
        modal.hidden = true;
        panel.classList.add('menutup');
        window.setTimeout(function () { window.location.href = tujuan; }, kurangiGerak.matches ? 0 : 230);
    }
    function mintaTutup(pemicu) {
        if (kotor()) bukaModal(pemicu);
        else pergi();
    }

    document.querySelectorAll('[data-tutup-pengaturan-nara]').forEach(function (tombol) {
        tombol.addEventListener('click', function () { mintaTutup(tombol); });
    });
    modal.querySelectorAll('[data-nara-panel-batal]').forEach(function (el) {
        el.addEventListener('click', tutupModal);
    });
    modal.querySelector('[data-nara-panel-buang]').addEventListener('click', pergi);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (!modal.hidden) { e.preventDefault(); tutupModal(); return; }
            var dialogLain = Array.prototype.slice.call(document.querySelectorAll('[role="dialog"]')).some(function (el) {
                if (modal.contains(el) || el.getAttribute('aria-hidden') === 'true') return false;
                var gaya = window.getComputedStyle(el), kotak = el.getBoundingClientRect();
                return gaya.display !== 'none' && gaya.visibility !== 'hidden'
                    && kotak.width > 0 && kotak.right > 0 && kotak.left < window.innerWidth;
            });
            var statusTerbuka = document.querySelector('.nara-status-panel:not([hidden])');
            if (!dialogLain && !statusTerbuka) { e.preventDefault(); mintaTutup(document.activeElement); }
            return;
        }
        if (e.key === 'Tab' && !modal.hidden) {
            var fokus = Array.prototype.slice.call(modal.querySelectorAll('button:not([disabled])'));
            if (!fokus.length) return;
            var pertama = fokus[0], terakhir = fokus[fokus.length - 1];
            if (e.shiftKey && document.activeElement === pertama) { e.preventDefault(); terakhir.focus(); }
            else if (!e.shiftKey && document.activeElement === terakhir) { e.preventDefault(); pertama.focus(); }
        }
    });
})();
</script>
@endsection
