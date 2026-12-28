@php
    // Bar jelajah etalase. Penjual hanya pratinjau, labelnya deskriptif dan
    // tidak mengajak nego atau belanja. Pembeli tetap label ajakan biasa.
    $penjualBar = auth()->user()?->akunPenjual() ?? false;
    $jalurBar = trim(request()->path(), '/');
    $katBar = (string) request()->query('kategori', 'semua');
    $tokoAktifBar = $jalurBar === 'semua-toko'
        || (bool) preg_match('#^toko/(?!produk/|keranjang|checkout|pesanan|asisten|notifikasi|wishlist|akun|pengaturan|kupon|bandingkan|nego-lanjutan|chat/|masuk|daftar|bantuan|syarat|pemberitahuan-privasi)[^/]+$#', $jalurBar);
    $negoAktifBar = $jalurBar === '' && $katBar === 'nego';
    $labelTokoBar = $penjualBar ? 'Pratinjau toko' : 'Semua Toko';
    $labelNegoBar = $penjualBar ? 'Produk bisa nego' : 'Bisa Nego';
@endphp
@once
<style>
.lp-bar-kat{display:flex;align-items:center;gap:.5rem;overflow-x:auto;overflow-y:hidden;overscroll-behavior-x:contain;scroll-snap-type:x proximity;scrollbar-width:none;-webkit-overflow-scrolling:touch;touch-action:pan-x pan-y;cursor:grab;mask-image:linear-gradient(90deg,#000 0,#000 calc(100% - 28px),transparent 100%)}
.lp-bar-kat a,.lp-bar-kat summary,.lp-bar-kat img{-webkit-user-drag:none;user-select:none}
.lp-bar-kat::-webkit-scrollbar{display:none}
.lp-bar-kat.menyeret{scroll-snap-type:none;cursor:grabbing;user-select:none}
.lp-bar-kat>*{scroll-snap-align:start}
.lp-chip-kat{display:flex;min-height:44px;flex:0 0 auto;align-items:center;gap:.375rem;border:1px solid #e2e8f0;border-radius:999px;background:#fff;padding:.25rem .8rem .25rem .45rem;font-size:13.5px;font-weight:550;line-height:1;white-space:nowrap;color:#475569;box-shadow:0 1px 2px rgb(23 37 84/.05);transition:border-color .18s ease,background .18s ease,color .18s ease,transform .18s ease}
.lp-chip-kat:hover{border-color:#7dd3fc;color:#1e40af}
.lp-chip-kat:active{transform:scale(.98)}
.lp-chip-kat:focus-visible{outline:2px solid #7dd3fc;outline-offset:2px}
.lp-chip-kat.aktif{border-color:#1d4ed8;background:#1d4ed8;color:#fff;box-shadow:0 6px 16px -8px rgb(29 78 216/.65)}
.lp-chip-kat.aktif:hover{color:#fff}
.lp-chip-kat .ikon-lingkaran{width:1.5rem;height:1.5rem}
html.gelap .lp-chip-kat{background:#182846;border-color:rgb(125 211 252/.18);color:#c7d6f2;box-shadow:none}
html.gelap .lp-chip-kat:hover{border-color:#7dd3fc;color:#fff}
html.gelap .lp-chip-kat.aktif{background:#1d4ed8;border-color:#7dd3fc;color:#fff}
@media (min-width:768px){.lp-bar-kat-hp{display:none}}
@media (prefers-reduced-motion:reduce){.lp-chip-kat{transition:none}.lp-chip-kat:active{transform:none}}
</style>
@endonce
<nav @isset($idBar) id="{{ $idBar }}" @endisset data-bar-kategori data-mode="{{ $penjualBar ? 'pratinjau-penjual' : 'pembeli' }}" aria-label="{{ $penjualBar ? 'Jelajahi pratinjau etalase' : 'Jelajahi katalog' }}" class="lp-bar-kat {{ $kelasBar ?? '' }}">
    @include('partials.kategori-menu', ['sheet' => true])
    <a href="/semua-toko" @if ($tokoAktifBar) aria-current="page" @endif class="lp-chip-kat {{ $tokoAktifBar ? 'aktif' : '' }}">@include('partials.ikon-menu', ['nama' => 'buka-toko', 'class' => 'h-6 w-6']){{ $labelTokoBar }}</a>
    <a href="/?kategori=nego#katalog" @if ($negoAktifBar) aria-current="page" @endif class="lp-chip-kat {{ $negoAktifBar ? 'aktif' : '' }}">@include('partials.ikon-menu', ['nama' => 'nego', 'class' => 'h-6 w-6']){{ $labelNegoBar }}</a>
</nav>
@once
<script>
(function () {
    document.querySelectorAll('[data-bar-kategori]').forEach(function (bar) {
        if (bar.dataset.geserSiap) return;
        bar.dataset.geserSiap = '1';
        var aktif = bar.querySelector('[aria-current="page"]');
        if (aktif) requestAnimationFrame(function () {
            bar.scrollLeft = Math.max(0, aktif.offsetLeft - 16);
        });
        // Seret mouse untuk geser, sentuh memakai gulir bawaan. Mulai seret
        // boleh dari chip mana pun termasuk Kategori, klik sesudah seret
        // dibatalkan di bawah supaya panel dan tautan tidak ikut terbuka.
        // Drag bawaan tautan dan gambar dimatikan, itu yang memutus seretan.
        bar.addEventListener('dragstart', function (e) { e.preventDefault(); });
        var seret = false, awalX = 0, awalKiri = 0, bergerak = false;
        bar.addEventListener('pointerdown', function (e) {
            if (e.pointerType !== 'mouse' || e.button !== 0) return;
            seret = true; bergerak = false; awalX = e.clientX; awalKiri = bar.scrollLeft;
        });
        addEventListener('pointermove', function (e) {
            if (!seret) return;
            var dx = e.clientX - awalX;
            if (Math.abs(dx) > 6) { bergerak = true; bar.classList.add('menyeret'); }
            if (bergerak) bar.scrollLeft = awalKiri - dx;
        });
        addEventListener('pointerup', function () {
            if (!seret) return;
            seret = false; bar.classList.remove('menyeret');
        });
        bar.addEventListener('click', function (e) {
            if (bergerak) { e.preventDefault(); e.stopPropagation(); bergerak = false; }
        }, true);
    });
})();
</script>
@endonce
