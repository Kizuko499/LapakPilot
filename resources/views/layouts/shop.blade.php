<!DOCTYPE html>
<html lang="id" class="{{ (session('preferensi.mode_tampilan') ?? auth()->user()?->preferences['mode_tampilan'] ?? 'terang') === 'gelap' ? 'gelap' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $store->name ?? 'LapakPilot' }}{{ ($store ?? null) ? ' · LapakPilot' : '' }}</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#172554">
    @yield('meta')
    <style>html{scroll-padding-top:170px;scroll-padding-bottom:104px}</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $jalurFokus = request()->path();
    $halamanFokus = (bool) preg_match('#^toko/(produk/\d+|checkout|chat/\d+|pesanan/\d+/checkout)$#', $jalurFokus);
@endphp
<body class="bg-lp-bg font-sans text-slate-800 antialiased {{ $halamanFokus ? 'halaman-fokus' : '' }}" @if ($halamanFokus) data-halaman-fokus @endif>
<div class="mx-auto min-h-screen w-full max-w-md bg-lp-bg shadow-sm md:max-w-3xl lg:max-w-6xl xl:max-w-[1400px]">
    @php
        // Satu set ikon garis yang sama dengan konsol penjual.
        $ikonToko = [
            'Beranda' => '<path d="M4 11l8-7 8 7"/><path d="M6 9.5V20h12V9.5"/>',
            'Keranjang' => '<path d="M3 4h2l2.4 11.2a1.5 1.5 0 0 0 1.5 1.2h7.9a1.5 1.5 0 0 0 1.5-1.2L20 8H6"/><circle cx="9.5" cy="20" r="1.3"/><circle cx="17" cy="20" r="1.3"/>',
            'Pesanan' => '<path d="M3 8l9-4.5L21 8v8l-9 4.5L3 16z"/><path d="M3 8l9 4.5L21 8"/><path d="M12 12.5V20"/>',
            'Notifikasi' => '<path d="M6 16v-4a6 6 0 1112 0v4l1 3H5z"/><path d="M10.3 21a1.9 1.9 0 003.4 0"/>',
            'Asisten' => '<path d="M21 11.5a8.38 8.38 0 01-8.5 8.5 8.5 8.5 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 018.5-8.5 8.38 8.38 0 013.8.9l.7.3a8.38 8.38 0 013 2.4 8.4 8.4 0 011 5.5z"/>',
            'Wishlist' => '<path d="M12 20.5s-7-4.3-9.2-8.4C1.3 8.6 3.1 5 6.4 5c1.9 0 3.2 1 4 2.2h3.2C14.4 6 15.7 5 17.6 5c3.3 0 5.1 3.6 3.6 7.1C19 16.2 12 20.5 12 20.5z"/>',
            'Akun' => '<circle cx="12" cy="8" r="3.6"/><path d="M5 20c1.2-3.4 3.8-5 7-5s5.8 1.6 7 5"/>',
        ];
        $nav = [
            ['/', 'Beranda', request()->is('/')],
            ['/toko/keranjang', 'Keranjang', request()->is('toko/keranjang') || request()->is('toko/checkout')],
            ['/toko/pesanan', 'Pesanan', request()->is('toko/pesanan')],
            ['/toko/asisten', 'Asisten', request()->is('toko/asisten')],
            ['/toko/notifikasi', 'Notifikasi', request()->is('toko/notifikasi')],
            ['/toko/wishlist', 'Wishlist', request()->is('toko/wishlist')],
            ['/toko/akun', 'Akun', request()->is('toko/akun')],
        ];
        $isiKeranjang = collect(session('cart', []))->sum();
        $navBawah = array_values(array_filter($nav, fn ($n) => in_array($n[1], ['Beranda','Keranjang','Pesanan','Asisten','Akun'], true)));
        $jumlahNotif = 0;
        if (auth()->check()) {
            $sejak = session('notif_terakhir_dibaca');
            $jumlahNotif = $sejak
                ? \App\Models\Order::where('user_id', auth()->id())->where('updated_at', '>', $sejak)->count()
                    + \App\Models\Message::where('sender', 'agent')->where('created_at', '>', $sejak)
                        ->whereHas('conversation', fn ($q) => $q->where('user_id', auth()->id()))->count()
                : \App\Models\Order::where('user_id', auth()->id())->whereIn('status', ['created','waiting_approval'])->count();
        }
        // Bahasa dari Pengaturan menerjemahkan menu utama.
        $bahasaEn = (session('preferensi.bahasa') ?? auth()->user()?->preferences['bahasa'] ?? 'id') === 'en';
        $labelEn = ['Beranda' => 'Home', 'Keranjang' => 'Cart', 'Pesanan' => 'Orders', 'Asisten' => 'Assistant', 'Notifikasi' => 'Notifications', 'Wishlist' => 'Wishlist', 'Akun' => 'Account'];
        $namaIkonMenu = ['Beranda' => 'beranda', 'Keranjang' => 'keranjang', 'Pesanan' => 'pesanan', 'Asisten' => 'asisten', 'Notifikasi' => 'notifikasi', 'Wishlist' => 'wishlist', 'Akun' => 'akun'];
    @endphp
    <header class="sticky top-0 z-20 flex items-center gap-2 border-b border-slate-200/70 bg-white/90 px-5 py-2.5 backdrop-blur-md md:hidden">
        <a href="/" class="flex items-center gap-2">
            @include('partials.logo')
            <span class="font-display text-base font-bold"><span class="text-lp-deep">Lapak</span><span class="text-lp-sky">Pilot</span></span>
        </a>
        <span class="ml-auto flex items-center gap-1">
            <a href="/toko/notifikasi" aria-label="Notifikasi" class="relative flex h-10 w-10 items-center justify-center rounded-full {{ request()->is('toko/notifikasi') ? 'bg-lp-sky/25 text-lp-deep' : 'text-slate-500' }}">
                @include('partials.ikon-menu', ['nama' => 'notifikasi', 'class' => 'h-9 w-9' . (request()->is('toko/notifikasi') ? ' ring-2 ring-lp-primary' : '')])
                @if ($jumlahNotif > 0)
                    <span class="tnum absolute top-0.5 right-0.5 rounded-full bg-lp-primary px-1.5 py-px text-[10px] font-semibold text-white">{{ $jumlahNotif }}</span>
                @endif
            </a>
            <a href="/toko/wishlist" aria-label="Wishlist" class="flex h-10 w-10 items-center justify-center rounded-full {{ request()->is('toko/wishlist') ? 'bg-lp-sky/25 text-lp-deep' : 'text-slate-500' }}">
                @include('partials.ikon-menu', ['nama' => 'wishlist', 'class' => 'h-9 w-9' . (request()->is('toko/wishlist') ? ' ring-2 ring-lp-primary' : '')])
            </a>
            @auth
                <a href="/toko/akun" aria-label="Akun {{ auth()->user()->name }}" class="ml-1">@include('partials.avatar', ['user' => auth()->user(), 'class' => 'h-8 w-8 text-xs'])</a>
            @else
                <a href="/toko/masuk" class="ml-1 rounded-full border border-lp-primary px-3.5 py-1.5 text-[13px] font-semibold text-lp-deep">Masuk</a>
            @endauth
        </span>
    </header>
    <div id="bar-kategori" class="sticky top-[57px] z-10 flex items-center gap-2 overflow-x-auto border-b border-slate-200/70 bg-white/90 px-5 py-2 backdrop-blur-md [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden md:hidden">
        @include('partials.kategori-menu', ['sheet' => true])
        <a href="/semua-toko" class="flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1 text-sm font-medium whitespace-nowrap text-slate-600 shadow-sm transition hover:border-lp-sky hover:text-lp-deep">@include('partials.ikon-menu', ['nama' => 'buka-toko', 'class' => 'h-6 w-6'])Semua Toko</a>
        <a href="/?kategori=nego#katalog" class="flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1 text-sm font-medium whitespace-nowrap text-slate-600 shadow-sm transition hover:border-lp-sky hover:text-lp-deep">@include('partials.ikon-menu', ['nama' => 'nego', 'class' => 'h-6 w-6'])Bisa Nego</a>
    </div>
    <header class="sticky top-0 z-20 hidden border-b border-slate-200/70 bg-white/85 backdrop-blur-md md:block">
        <div class="flex items-center gap-6 px-8 py-3">
            <a href="/" class="flex items-center gap-2.5">
                @include('partials.logo')
                <span class="font-display text-lg font-bold"><span class="text-lp-deep">Lapak</span><span class="text-lp-sky">Pilot</span></span>
            </a>
            @include('partials.kategori-menu')
            <nav class="ml-auto flex items-center gap-1">
                @foreach ($nav as [$url, $label, $aktif])
                    <a href="{{ $url }}" class="relative flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-sm {{ $aktif ? 'bg-lp-sky/20 font-semibold text-lp-deep' : 'font-medium text-slate-500 hover:bg-white hover:text-lp-deep' }}">
                        @include('partials.ikon-menu', ['nama' => $namaIkonMenu[$label], 'class' => 'h-6 w-6' . ($aktif ? ' ring-2 ring-lp-primary' : ' opacity-80')])
                        {{ $bahasaEn ? $labelEn[$label] : $label }}
                        @if ($label === 'Keranjang' && $isiKeranjang > 0)
                            <span data-badge-keranjang class="tnum absolute -top-1 -right-1 rounded-full bg-lp-primary px-1.5 py-px text-[10px] font-semibold text-white">{{ $isiKeranjang }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
            @auth
                <a href="/toko/akun" class="flex items-center gap-2 text-sm font-semibold text-lp-deep">
                    @include('partials.avatar', ['user' => auth()->user(), 'class' => 'h-8 w-8 text-xs'])
                    {{ auth()->user()->name }}
                </a>
            @else
                <span class="flex items-center gap-2">
                    <a href="/toko/masuk" class="rounded-xl border border-lp-primary px-4 py-2 text-sm font-semibold text-lp-deep transition hover:bg-lp-sky/15">Masuk</a>
                    <a href="/toko/daftar" class="rounded-xl bg-lp-primary px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Daftar</a>
                </span>
            @endauth
        </div>
    </header>
    <main class="px-5 py-4 {{ $halamanFokus ? 'pb-28' : 'pb-32' }} md:px-8 md:pb-12">
        @if (session('sukses'))
            <div class="mb-3 rounded-lg border border-lp-green/60 bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep">{{ session('sukses') }}</div>
        @endif
        @if (session('gagal'))
            <div class="mb-3 rounded-lg border border-lp-deep/40 bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep">{{ session('gagal') }}</div>
        @endif
        @yield('content')
    </main>
    <footer class="mt-10 border-t border-slate-200/70 px-5 pt-6 {{ $halamanFokus ? 'pb-28' : 'pb-44' }} md:px-8 md:pb-10">
        <div class="mx-auto flex max-w-4xl flex-col items-center gap-3 text-center">
            <a href="/" class="flex items-center gap-2">@include('partials.logo')<span class="font-display text-sm font-bold"><span class="text-lp-deep">Lapak</span><span class="text-lp-sky">Pilot</span></span></a>
            <nav class="flex flex-wrap justify-center gap-x-5 gap-y-2 text-xs font-semibold text-lp-deep">
                <a href="/cara-pakai">Cara Pakai</a><a href="/developers">API Publik</a>
                <a href="/toko/pemberitahuan-privasi">Privasi</a><a href="/toko/syarat">Syarat</a>
            </nav>
            <p class="text-[11px] leading-relaxed text-slate-400">Ditenagai LapakPilot. Agen AI tiap toko bisa membuat pesanan, keputusan sensitif selalu oleh pemilik.</p>
        </div>
    </footer>
    @php
        $indeksAktifBawah = null;
        foreach ($navBawah as $i => $n) {
            if ($n[2]) { $indeksAktifBawah = $i; break; }
        }
    @endphp
    <nav id="bar-bawah" data-indeks-aktif="{{ $indeksAktifBawah ?? '' }}" aria-label="Menu utama" class="bar-bawah fixed z-10 md:hidden">
        <span id="pill-bar-bawah" class="pill-bar-bawah" aria-hidden="true" style="transform: translateX({{ ($indeksAktifBawah ?? 0) * 100 }}%);{{ $indeksAktifBawah === null ? ' opacity: 0;' : '' }}"></span>
        @foreach ($navBawah as $i => [$url, $label, $aktif])
            <a href="{{ $url }}" data-indeks-bar="{{ $i }}" @if ($aktif) aria-current="page" @endif class="item-bar-bawah {{ $aktif ? 'aktif' : '' }}">
                <svg viewBox="0 0 24 24" aria-hidden="true">{!! $ikonToko[$label] !!}</svg>
                <span>{{ $bahasaEn ? $labelEn[$label] : $label }}</span>
                <span class="titik-bar-bawah" aria-hidden="true"></span>
                @if ($label === 'Keranjang' && $isiKeranjang > 0)
                    <span data-badge-keranjang class="tnum badge-bar-bawah">{{ $isiKeranjang }}</span>
                @endif
            </a>
        @endforeach
    </nav>
    <script>
    (function () {
        var bar = document.getElementById('bar-bawah');
        if (!bar) return;
        var pill = document.getElementById('pill-bar-bawah');
        var items = bar.querySelectorAll('[data-indeks-bar]');
        var aktif = bar.dataset.indeksAktif === '' ? null : Number(bar.dataset.indeksAktif);
        var kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        function geserKe(indeks) {
            pill.style.opacity = '1';
            pill.style.transform = 'translateX(' + (indeks * 100) + '%)';
            items.forEach(function (item, i) {
                item.classList.toggle('aktif', i === indeks);
                if (i === indeks) item.setAttribute('aria-current', 'page');
                else item.removeAttribute('aria-current');
            });
        }
        try {
            var sebelum = sessionStorage.getItem('lp-bar-indeks');
            if (!kurangiGerak && aktif !== null && sebelum !== null && Number(sebelum) !== aktif) {
                pill.style.transition = 'none';
                pill.style.transform = 'translateX(' + (Number(sebelum) * 100) + '%)';
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        pill.style.transition = '';
                        bar.classList.add('meluncur');
                        geserKe(aktif);
                        setTimeout(function () { bar.classList.remove('meluncur'); }, 340);
                    });
                });
            }
            if (aktif !== null) sessionStorage.setItem('lp-bar-indeks', String(aktif));
        } catch (e) {}
        items.forEach(function (item) {
            item.addEventListener('click', function (e) {
                var tujuan = Number(item.dataset.indeksBar);
                try { sessionStorage.setItem('lp-bar-indeks', String(tujuan)); } catch (err) {}
                if (kurangiGerak || tujuan === aktif || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                e.preventDefault();
                bar.classList.add('meluncur');
                geserKe(tujuan);
                setTimeout(function () { window.location.href = item.href; }, 330);
            });
        });
    })();
    </script>
</div>
    <div id="toast-keranjang" class="pointer-events-none fixed bottom-44 left-1/2 z-30 hidden -translate-x-1/2 rounded-full bg-lp-sidebar px-4 py-2.5 text-sm font-medium text-white shadow-lg md:bottom-8" role="status">Ditambahkan ke keranjang</div>
    <script>
    document.querySelectorAll('form[data-keranjang]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            fetch(form.action, {method: 'POST', headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}, body: new FormData(form)})
                .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
                .then(function (data) {
                    document.querySelectorAll('[data-badge-keranjang]').forEach(function (b) { b.textContent = data.total; });
                    var toast = document.getElementById('toast-keranjang');
                    toast.textContent = data.pesan || 'Ditambahkan ke keranjang';
                    toast.classList.remove('hidden');
                    clearTimeout(window.__toastTimer);
                    window.__toastTimer = setTimeout(function () { toast.classList.add('hidden'); }, 2200);
                })
                .catch(function () { form.submit(); });
        });
    });
    </script>
    <script>if ("serviceWorker" in navigator) { navigator.serviceWorker.register("/sw.js").catch(function () {}); }</script>
</body>
</html>
