@php
    $katAktif = request()->query('kategori', 'semua');
    $hitungKat = \Illuminate\Support\Facades\DB::table('products')->join('stores', 'stores.id', '=', 'products.store_id')
        ->where('products.is_active', true)->whereNull('products.archived_at')->where('stores.is_active', true)
        ->groupBy('stores.category')->selectRaw('stores.category as kategori, COUNT(*) as jumlah')
        ->pluck('jumlah', 'kategori');
    $kategoriMenu = [
        ['elektronik', 'Elektronik', 'Elektronik', 'M7 3h10v18H7zM11 18h2'],
        ['fashion', 'Fashion', 'Fashion', 'M8 4L3 8l3 3v9h12v-9l3-3-5-4a4 4 0 01-8 0z'],
        ['olahraga', 'Olahraga', 'Olahraga', 'M12 21a9 9 0 100-18 9 9 0 000 18zM3.5 9h17M3.5 15h17M12 3c2.5 2.6 3.8 5.7 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.7-3.8-9S9.5 5.6 12 3z'],
        ['rumah-tangga', 'Rumah Tangga', 'Rumah Tangga', 'M4 11l8-7 8 7M6 9.5V21h12V9.5M10 21v-6h4v6'],
    ];
    $penjualKat = auth()->user()?->akunPenjual() ?? false;
    $jelajahi = [['nego', $penjualKat ? 'Produk bisa nego' : 'Bisa Nego'], ['pas', 'Harga Pas'], ['menipis', 'Stok Menipis'], ['laris', 'Terlaris']];
    $katTerpilih = collect($kategoriMenu)->firstWhere(0, $katAktif);
    $labelRingkasanKat = $katTerpilih ? 'Kategori: ' . $katTerpilih[1] : 'Kategori';
@endphp
@once
<style>.lp-chip-kat{display:flex;min-height:44px;flex:0 0 auto;align-items:center;gap:.375rem;border:1px solid #e2e8f0;border-radius:999px;background:#fff;padding:.25rem .8rem .25rem .45rem;font-size:13.5px;font-weight:550;line-height:1;white-space:nowrap;color:#475569;box-shadow:0 1px 2px rgb(23 37 84/.05);transition:border-color .18s ease,background .18s ease,color .18s ease}.lp-chip-kat:hover{border-color:#7dd3fc;color:#1e40af}.lp-chip-kat:focus-visible{outline:2px solid #7dd3fc;outline-offset:2px}.lp-chip-kat.aktif{border-color:#1d4ed8;background:#1d4ed8;color:#fff}html.gelap .lp-chip-kat{background:#182846;border-color:rgb(125 211 252/.18);color:#c7d6f2}html.gelap .lp-chip-kat.aktif{background:#1d4ed8;border-color:#7dd3fc;color:#fff}@media (prefers-reduced-motion:reduce){.lp-chip-kat{transition:none}}</style>
@endonce
<details data-kategori-menu class="group relative shrink-0">
    <summary aria-haspopup="dialog" @if ($katTerpilih) aria-current="page" @endif class="lp-chip-kat cursor-pointer list-none md:h-10 md:min-h-0 [&::-webkit-details-marker]:hidden {{ $katTerpilih ? 'aktif' : '' }}">@include('partials.ikon-menu', ['nama' => 'kategori', 'class' => 'h-6 w-6']){{ $labelRingkasanKat }} @include('partials.ikon-dropdown', ['nama' => 'bawah', 'kelas' => 'ikon-chevron-kategori'])</summary>
    @if ($sheet ?? false)
        <span data-kategori-latar class="lp-kategori-latar fixed inset-0 z-[60] bg-slate-900/40 md:hidden" aria-hidden="true"></span>
    @endif
    <div data-kategori-panel role="dialog" aria-label="Menu kategori" class="lp-kategori-panel {{ ($sheet ?? false) ? 'lp-kategori-panel-sheet' : 'lp-kategori-panel-dropdown' }}">
        @if ($sheet ?? false)
            <div data-kategori-geser class="-mx-4 -mt-4 cursor-grab touch-none px-4 pt-4 pb-3 select-none active:cursor-grabbing md:hidden" aria-label="Geser turun untuk menutup panel kategori">
                <span class="mx-auto mb-4 block h-1.5 w-12 rounded-full bg-slate-300" aria-hidden="true"></span>
                <div class="flex items-center justify-between gap-3">
                    <p class="font-display text-base font-semibold text-lp-ink">Kategori</p>
                    <button type="button" data-kategori-tutup aria-label="Tutup panel kategori" class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-slate-100 p-0 text-slate-600" style="display:flex;width:36px;height:36px;align-items:center;justify-content:center;padding:0;line-height:0"><svg class="lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                </div>
            </div>
        @endif
        <form method="GET" action="/">
            <label class="lp-kategori-cari kotak-cari flex min-w-0 items-center gap-2 rounded-full border border-slate-200 bg-slate-50 py-1 pr-4 pl-1.5 transition">@include('partials.ikon-menu', ['nama' => 'cari', 'class' => 'h-8 w-8'])<input name="q" value="{{ request()->query('q') }}" placeholder="Cari produk atau toko" class="min-w-0 flex-1 bg-transparent py-1.5 text-sm outline-none"></label>
        </form>
        <p class="mt-4 text-[11px] font-bold tracking-wide text-slate-400">KATEGORI PRODUK</p>
        <div class="lp-kategori-grid mt-2 grid grid-cols-2 gap-2">
            @foreach ($kategoriMenu as [$slug, $label, $namaKat, $path])
                <a href="/?kategori={{ $slug }}#katalog" class="lp-kategori-kartu flex min-w-0 items-center gap-2 rounded-2xl border px-2.5 py-2.5 {{ $katAktif === $slug ? 'border-lp-primary bg-lp-primary text-white' : 'border-slate-200/80 bg-white text-slate-700 hover:border-lp-sky hover:bg-lp-sky/10' }}">
                    <svg class="h-5 w-5 shrink-0 {{ $katAktif === $slug ? 'text-white' : 'text-lp-deep' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                    <span class="min-w-0 leading-tight"><span class="block truncate text-[12.5px] font-semibold">{{ $label }}</span>
                    <span class="tnum block text-[11px] {{ $katAktif === $slug ? 'text-white/80' : 'text-slate-400' }}">{{ $hitungKat[$namaKat] ?? 0 }} produk</span></span>
                </a>
            @endforeach
        </div>
        <p class="mt-4 text-[11px] font-bold tracking-wide text-slate-400">JELAJAHI</p>
        <div class="lp-kategori-grid mt-2 grid grid-cols-2 gap-2">
            @foreach ($jelajahi as [$slug, $label])
                <a href="/?kategori={{ $slug }}#katalog" class="lp-kategori-chip min-w-0 truncate rounded-full border px-3 py-2 text-center text-[13px] font-semibold {{ $katAktif === $slug ? 'border-lp-primary bg-lp-primary text-white' : 'border-slate-200 bg-slate-50 text-slate-600 hover:border-lp-sky hover:text-lp-deep' }}">{{ $label }}</a>
            @endforeach
        </div>
        <a href="/semua-toko" class="lp-kategori-semua mt-4 flex min-w-0 items-center gap-3 rounded-2xl bg-lp-sidebar px-4 py-3 text-white">
            @include('partials.ikon-menu', ['nama' => 'buka-toko', 'class' => 'h-9 w-9'])
            <span class="flex-1 leading-tight"><span class="block text-sm font-semibold">{{ $penjualKat ? 'Pratinjau semua toko' : 'Semua Toko' }}</span>
            <span class="block text-[11px] text-white/70">{{ $penjualKat ? 'Lihat etalase toko lain, tanpa belanja' : 'Cari toko, saring kategori dan kota' }}</span></span>
            @include('partials.ikon-dropdown', ['nama' => 'kanan', 'kelas' => 'ikon-chevron-tautan'])
        </a>
    </div>
</details>

@unless ($sheet ?? false)
<script>
(function () {
    var details = document.currentScript.previousElementSibling;
    if (!details || details.dataset.kategoriDropdownSiap) return;
    details.dataset.kategoriDropdownSiap = '1';
    document.addEventListener('pointerdown', function (e) {
        if (details.open && !details.contains(e.target)) details.removeAttribute('open');
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && details.open) {
            details.removeAttribute('open');
            var ringkas = details.querySelector('summary');
            if (ringkas) ringkas.focus();
        }
    });
})();
</script>
@endunless

@if ($sheet ?? false)
<script>
(function () {
    var details = document.currentScript.previousElementSibling;
    if (!details || details.dataset.kategoriGeserSiap) return;
    details.dataset.kategoriGeserSiap = '1';
    var panel = details.querySelector('[data-kategori-panel]');
    var latar = details.querySelector('[data-kategori-latar]');
    var pegangan = details.querySelector('[data-kategori-geser]');
    var tombolTutup = details.querySelector('[data-kategori-tutup]');
    if (!panel || !pegangan || !latar) return;

    // Portal ke body: panel fixed di dalam bar sticky ber-backdrop-blur dan
    // overflow-x-auto terjebak containing block bar itu, latar tidak
    // selebar layar dan halaman belakang terasa freeze aneh.
    var portal = document.createElement('div');
    portal.setAttribute('data-kategori-portal', '');
    portal.hidden = true;
    document.body.appendChild(portal);
    portal.appendChild(latar);
    portal.appendChild(panel);

    var kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)');
    var mulaiY = 0, geserY = 0, kecepatan = 0, menyeret = false, sampel = [];
    var menutup = false, terkunci = false, bingkai = 0, yTerakhir = 0;

    function kunciGulir() {
        if (terkunci) return;
        terkunci = true;
        var akar = document.documentElement;
        var n = +(akar.dataset.kategoriKunci || 0);
        if (n === 0) {
            var lebarBar = window.innerWidth - akar.clientWidth;
            akar.style.overflow = 'hidden';
            document.body.style.overflow = 'hidden';
            if (lebarBar > 0) document.body.style.paddingRight = lebarBar + 'px';
        }
        akar.dataset.kategoriKunci = String(n + 1);
    }
    function lepasKunci() {
        if (!terkunci) return;
        terkunci = false;
        var akar = document.documentElement;
        var n = Math.max(0, +(akar.dataset.kategoriKunci || 1) - 1);
        akar.dataset.kategoriKunci = String(n);
        if (n === 0) {
            akar.style.overflow = '';
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
        }
    }
    function aturPosisi(y) {
        panel.style.transform = 'translateY(' + y + 'px)';
        var porsi = Math.min(1, Math.max(0, y) / Math.max(1, panel.offsetHeight * 0.9));
        latar.style.opacity = String(1 - porsi);
    }
    function bersihkan() {
        panel.style.transform = '';
        panel.style.transition = '';
        latar.style.opacity = '';
        latar.style.transition = '';
    }
    function sembunyi() {
        portal.hidden = true;
        lepasKunci();
        bersihkan();
    }
    function buka() {
        menutup = false;
        portal.hidden = false;
        kunciGulir();
        panel.scrollTop = 0;
        if (kurangiGerak.matches) { bersihkan(); return; }
        panel.style.transition = 'none';
        latar.style.transition = 'none';
        aturPosisi(panel.offsetHeight);
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                panel.style.transition = 'transform 300ms cubic-bezier(.32,.72,0,1)';
                latar.style.transition = 'opacity 300ms ease';
                aturPosisi(0);
            });
        });
    }
    function tutup() {
        if (menutup || portal.hidden) return;
        menutup = true;
        if (kurangiGerak.matches) {
            details.removeAttribute('open');
            return;
        }
        panel.style.transition = 'transform 260ms cubic-bezier(.32,.72,0,1)';
        latar.style.transition = 'opacity 260ms ease';
        aturPosisi(panel.offsetHeight);
        window.setTimeout(function () { details.removeAttribute('open'); }, 265);
    }
    function kembali() {
        if (kurangiGerak.matches) { bersihkan(); return; }
        panel.style.transition = 'transform 280ms cubic-bezier(.32,.72,0,1)';
        latar.style.transition = 'opacity 280ms ease';
        aturPosisi(0);
        window.setTimeout(bersihkan, 285);
    }

    details.addEventListener('toggle', function () {
        if (details.open) buka();
        else { sembunyi(); menutup = false; }
    });
    latar.addEventListener('click', tutup);
    if (tombolTutup) tombolTutup.addEventListener('click', function (e) { e.stopPropagation(); tutup(); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && details.open) tutup();
    });
    window.addEventListener('resize', function () {
        if (window.innerWidth >= 768 && details.open) details.removeAttribute('open');
    });

    function mulaiSeret(e, dariPegangan) {
        if (window.innerWidth >= 768 || menutup) return;
        if (e.target.closest('[data-kategori-tutup]')) return;
        if (!dariPegangan) {
            if (e.target.closest('a, button, input, select, textarea, label')) return;
            if (panel.scrollTop > 0) return;
        }
        menyeret = true;
        mulaiY = e.clientY;
        geserY = 0; kecepatan = 0; yTerakhir = 0;
        sampel = [{ y: e.clientY, t: performance.now() }];
        panel.style.transition = 'none';
        latar.style.transition = 'none';
        try { e.currentTarget.setPointerCapture(e.pointerId); } catch (err) {}
    }
    function gerakSeret(e) {
        if (!menyeret) return;
        var kini = performance.now();
        sampel.push({ y: e.clientY, t: kini });
        while (sampel.length > 2 && kini - sampel[0].t > 90) sampel.shift();
        var awal = sampel[0];
        kecepatan = kini - awal.t >= 40 ? (e.clientY - awal.y) / (kini - awal.t) : 0;
        var mentah = e.clientY - mulaiY;
        geserY = mentah >= 0 ? mentah : mentah * 0.25;
        yTerakhir = geserY;
        if (!bingkai) {
            bingkai = requestAnimationFrame(function () {
                bingkai = 0;
                if (menyeret) aturPosisi(yTerakhir);
            });
        }
    }
    function lepasSeret() {
        if (!menyeret) return;
        menyeret = false;
        if (bingkai) { cancelAnimationFrame(bingkai); bingkai = 0; }
        var ambang = Math.min(88, Math.max(48, panel.offsetHeight * 0.16));
        if (geserY > ambang || (geserY > 20 && kecepatan > 0.35)) tutup(); else kembali();
    }
    pegangan.addEventListener('pointerdown', function (e) { mulaiSeret(e, true); });
    panel.addEventListener('pointerdown', function (e) { mulaiSeret(e, false); });
    panel.addEventListener('pointermove', gerakSeret);
    panel.addEventListener('pointerup', lepasSeret);
    panel.addEventListener('pointercancel', lepasSeret);
})();
</script>
@endif
