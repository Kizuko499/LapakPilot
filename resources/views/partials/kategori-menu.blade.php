@php
    $katAktif = request()->query('kategori', 'semua');
    $hitungKat = \App\Models\Product::where('is_active', true)->whereHas('store', fn ($s) => $s->where('is_active', true))
        ->with('store:id,category')->get()->groupBy(fn ($p) => $p->store->category)->map->count();
    $kategoriMenu = [
        ['elektronik', 'Elektronik', 'Elektronik', 'M7 3h10v18H7zM11 18h2'],
        ['fashion', 'Fashion', 'Fashion', 'M8 4L3 8l3 3v9h12v-9l3-3-5-4a4 4 0 01-8 0z'],
        ['olahraga', 'Olahraga', 'Olahraga', 'M12 21a9 9 0 100-18 9 9 0 000 18zM3.5 9h17M3.5 15h17M12 3c2.5 2.6 3.8 5.7 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.7-3.8-9S9.5 5.6 12 3z'],
        ['rumah-tangga', 'Rumah Tangga', 'Rumah Tangga', 'M4 11l8-7 8 7M6 9.5V21h12V9.5M10 21v-6h4v6'],
    ];
    $jelajahi = [['nego', 'Bisa Nego'], ['pas', 'Harga Pas'], ['menipis', 'Stok Menipis'], ['laris', 'Terlaris']];
@endphp
<details class="group relative shrink-0">
    <summary class="flex min-h-11 cursor-pointer list-none items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1 text-sm font-medium whitespace-nowrap text-slate-600 shadow-sm transition hover:border-lp-sky hover:text-lp-deep [&::-webkit-details-marker]:hidden">@include('partials.ikon-menu', ['nama' => 'kategori', 'class' => 'h-6 w-6'])Kategori <span class="text-[10px]">▾</span></summary>
    @if ($sheet ?? false)
        <span data-kategori-latar class="fixed inset-0 z-20 bg-slate-900/40 md:hidden" onclick="this.closest('details').removeAttribute('open')" aria-hidden="true"></span>
    @endif
    <div @if ($sheet ?? false) data-kategori-panel @endif class="{{ ($sheet ?? false) ? 'fixed inset-x-0 bottom-0 z-30 max-h-[85dvh] overflow-y-auto rounded-t-[2rem] border-t border-slate-200/80 bg-white p-4 pb-[max(1rem,env(safe-area-inset-bottom))] shadow-xl shadow-slate-900/20 md:absolute md:inset-x-auto md:bottom-auto md:left-0 md:top-auto md:mt-2 md:max-h-none md:w-[340px] md:rounded-3xl md:border' : 'fixed inset-x-4 top-[116px] z-30 max-h-[calc(100dvh-140px)] overflow-y-auto rounded-3xl border border-slate-200/80 bg-white p-4 shadow-xl shadow-slate-200/60 md:absolute md:inset-x-auto md:left-0 md:top-auto md:mt-2 md:max-h-none md:w-[340px]' }}">
        @if ($sheet ?? false)
            <div data-kategori-geser class="-mx-4 -mt-4 cursor-grab touch-none px-4 pt-3 pb-1 select-none active:cursor-grabbing md:hidden" aria-label="Geser turun untuk menutup panel kategori">
                <span class="mx-auto mb-3 block h-1.5 w-12 rounded-full bg-slate-300" aria-hidden="true"></span>
                <div class="flex items-center justify-between gap-3">
                    <p class="font-display text-base font-semibold text-lp-ink">Kategori</p>
                    <button type="button" data-kategori-tutup aria-label="Tutup panel kategori" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-lg leading-none text-slate-600">×</button>
                </div>
            </div>
        @endif
        <form method="GET" action="/">
            <label class="kotak-cari flex min-w-0 items-center gap-2 rounded-full border border-slate-200 bg-slate-50 py-1 pr-4 pl-1.5 transition">@include('partials.ikon-menu', ['nama' => 'cari', 'class' => 'h-8 w-8'])<input name="q" value="{{ request()->query('q') }}" placeholder="Cari produk atau toko" class="min-w-0 flex-1 bg-transparent py-1.5 text-sm outline-none"></label>
        </form>
        <p class="mt-4 text-[11px] font-bold tracking-wide text-slate-400">KATEGORI PRODUK</p>
        <div class="mt-2 grid grid-cols-2 gap-2">
            @foreach ($kategoriMenu as [$slug, $label, $namaKat, $path])
                <a href="/?kategori={{ $slug }}#katalog" class="flex items-center gap-2.5 rounded-2xl border px-3 py-2.5 {{ $katAktif === $slug ? 'border-lp-primary bg-lp-primary text-white' : 'border-slate-200/80 bg-white text-slate-700 hover:border-lp-sky hover:bg-lp-sky/10' }}">
                    <svg class="h-5 w-5 shrink-0 {{ $katAktif === $slug ? 'text-white' : 'text-lp-deep' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                    <span class="min-w-0 leading-tight"><span class="block truncate text-[13px] font-semibold">{{ $label }}</span>
                    <span class="tnum block text-[11px] {{ $katAktif === $slug ? 'text-white/80' : 'text-slate-400' }}">{{ $hitungKat[$namaKat] ?? 0 }} produk</span></span>
                </a>
            @endforeach
        </div>
        <p class="mt-4 text-[11px] font-bold tracking-wide text-slate-400">JELAJAHI</p>
        <div class="mt-2 grid grid-cols-2 gap-2">
            @foreach ($jelajahi as [$slug, $label])
                <a href="/?kategori={{ $slug }}#katalog" class="rounded-full border px-3 py-2 text-center text-[13px] font-semibold {{ $katAktif === $slug ? 'border-lp-primary bg-lp-primary text-white' : 'border-slate-200 bg-slate-50 text-slate-600 hover:border-lp-sky hover:text-lp-deep' }}">{{ $label }}</a>
            @endforeach
        </div>
        <a href="/semua-toko" class="mt-4 flex items-center gap-3 rounded-2xl bg-lp-sidebar px-4 py-3 text-white">
            @include('partials.ikon-menu', ['nama' => 'buka-toko', 'class' => 'h-9 w-9'])
            <span class="flex-1 leading-tight"><span class="block text-sm font-semibold">Semua Toko</span>
            <span class="block text-[11px] text-white/70">Cari toko, saring kategori dan kota</span></span>
            <span>›</span>
        </a>
    </div>
</details>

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
    if (!panel || !pegangan) return;
    var kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)');
    var mulaiY = 0, geserY = 0, kecepatan = 0, menyeret = false, sampel = [];

    function aturPosisi(y) {
        panel.style.transform = 'translateY(' + y + 'px)';
        if (latar) latar.style.opacity = String(Math.max(0.15, 1 - y / 320));
    }
    function bersihkan() {
        panel.style.transform = '';
        panel.style.transition = '';
        if (latar) { latar.style.opacity = ''; latar.style.transition = ''; }
    }
    function tutup() {
        if (kurangiGerak.matches) { details.removeAttribute('open'); bersihkan(); return; }
        panel.style.transition = 'transform 240ms cubic-bezier(.32,.72,0,1)';
        if (latar) latar.style.transition = 'opacity 240ms ease';
        aturPosisi(panel.offsetHeight);
        window.setTimeout(function () { details.removeAttribute('open'); bersihkan(); }, 245);
    }
    function kembali() {
        if (kurangiGerak.matches) { bersihkan(); return; }
        panel.style.transition = 'transform 260ms cubic-bezier(.32,.72,0,1)';
        if (latar) latar.style.transition = 'opacity 260ms ease';
        aturPosisi(0);
        window.setTimeout(bersihkan, 265);
    }
    if (tombolTutup) tombolTutup.addEventListener('click', function (e) { e.stopPropagation(); tutup(); });
    pegangan.addEventListener('pointerdown', function (e) {
        if (window.innerWidth >= 768 || e.target.closest('[data-kategori-tutup]')) return;
        menyeret = true;
        mulaiY = e.clientY;
        geserY = 0; kecepatan = 0;
        sampel = [{ y: e.clientY, t: performance.now() }];
        panel.style.transition = 'none';
        if (latar) latar.style.transition = 'none';
        pegangan.setPointerCapture(e.pointerId);
    });
    pegangan.addEventListener('pointermove', function (e) {
        if (!menyeret) return;
        var kini = performance.now();
        sampel.push({ y: e.clientY, t: kini });
        while (sampel.length > 2 && kini - sampel[0].t > 100) sampel.shift();
        var awal = sampel[0];
        kecepatan = kini - awal.t >= 50 ? (e.clientY - awal.y) / (kini - awal.t) : 0;
        geserY = Math.max(0, e.clientY - mulaiY);
        aturPosisi(geserY);
    });
    function lepas() {
        if (!menyeret) return;
        menyeret = false;
        var ambang = Math.min(120, Math.max(72, panel.offsetHeight * 0.22));
        if (geserY > ambang || (geserY > 45 && kecepatan > 0.55)) tutup(); else kembali();
    }
    pegangan.addEventListener('pointerup', lepas);
    pegangan.addEventListener('pointercancel', lepas);
    details.addEventListener('toggle', function () { if (details.open) bersihkan(); });
})();
</script>
@endif
