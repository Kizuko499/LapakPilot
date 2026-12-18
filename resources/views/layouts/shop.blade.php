<!DOCTYPE html>
<html lang="id" class="{{ (session('preferensi.mode_tampilan') ?? auth()->user()?->preferences['mode_tampilan'] ?? 'terang') === 'gelap' ? 'gelap' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $store->name ?? 'LapakPilot' }}{{ ($store ?? null) ? ' · LapakPilot' : '' }}</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#172554">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-lp-bg font-sans text-slate-800 antialiased">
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
        $jumlahNotif = auth()->check() ? \App\Models\Order::where('user_id', auth()->id())->whereIn('status', ['created','waiting_approval'])->count() : 0;
        // Bahasa dari Pengaturan menerjemahkan menu utama.
        $bahasaEn = (session('preferensi.bahasa') ?? auth()->user()?->preferences['bahasa'] ?? 'id') === 'en';
        $labelEn = ['Beranda' => 'Home', 'Keranjang' => 'Cart', 'Pesanan' => 'Orders', 'Asisten' => 'Assistant', 'Notifikasi' => 'Notifications', 'Wishlist' => 'Wishlist', 'Akun' => 'Account'];
    @endphp
    <header class="sticky top-0 z-20 flex items-center gap-2 border-b border-slate-200/70 bg-white/90 px-5 py-2.5 backdrop-blur-md md:hidden">
        <a href="/" class="flex items-center gap-2">
            @include('partials.logo')
            <span class="font-display text-base font-bold text-lp-ink">LapakPilot</span>
        </a>
        <span class="ml-auto flex items-center gap-1">
            <a href="/toko/notifikasi" aria-label="Notifikasi" class="relative flex h-10 w-10 items-center justify-center rounded-full {{ request()->is('toko/notifikasi') ? 'bg-lp-sky/25 text-lp-deep' : 'text-slate-500' }}">
                <svg class="h-5.5 w-5.5 h-[22px] w-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikonToko['Notifikasi'] !!}</svg>
                @if ($jumlahNotif > 0)
                    <span class="tnum absolute top-0.5 right-0.5 rounded-full bg-lp-primary px-1.5 py-px text-[10px] font-semibold text-white">{{ $jumlahNotif }}</span>
                @endif
            </a>
            <a href="/toko/wishlist" aria-label="Wishlist" class="flex h-10 w-10 items-center justify-center rounded-full {{ request()->is('toko/wishlist') ? 'bg-lp-sky/25 text-lp-deep' : 'text-slate-500' }}">
                <svg class="h-[22px] w-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikonToko['Wishlist'] !!}</svg>
            </a>
            @auth
                <a href="/toko/akun" aria-label="Akun {{ auth()->user()->name }}" class="ml-1 flex h-8 w-8 items-center justify-center rounded-full bg-lp-sidebar font-display text-xs font-bold text-lp-sky">{{ substr(auth()->user()->name, 0, 1) }}</a>
            @else
                <a href="/toko/masuk" class="ml-1 rounded-full border border-lp-primary px-3.5 py-1.5 text-[13px] font-semibold text-lp-deep">Masuk</a>
            @endauth
        </span>
    </header>
    <header class="sticky top-0 z-20 hidden border-b border-slate-200/70 bg-white/85 backdrop-blur-md md:block">
        <div class="flex items-center gap-6 px-8 py-3">
            <a href="/" class="flex items-center gap-2.5">
                @include('partials.logo')
                <span class="font-display text-lg font-bold text-lp-ink">LapakPilot</span>
            </a>
            <details class="relative">
                <summary class="cursor-pointer list-none rounded-xl px-3.5 py-2 text-sm font-medium text-slate-600 transition hover:bg-white hover:text-lp-deep">Kategori</summary>
                <div class="absolute left-0 z-30 mt-2 w-64 rounded-2xl border border-slate-200 bg-white p-2 shadow-lg">
                    <p class="px-3 pt-1.5 pb-1 text-[11px] font-bold tracking-wide text-slate-400">KATEGORI PRODUK</p>
                    <a href="/?kategori=elektronik#katalog" class="block rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-lp-bg">Elektronik</a>
                    <a href="/?kategori=fashion#katalog" class="block rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-lp-bg">Fashion</a>
                    <a href="/?kategori=olahraga#katalog" class="block rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-lp-bg">Olahraga</a>
                    <a href="/?kategori=rumah-tangga#katalog" class="block rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-lp-bg">Rumah Tangga</a>
                    <div class="my-1.5 border-t border-slate-100"></div>
                    <p class="px-3 pt-1 pb-1 text-[11px] font-bold tracking-wide text-slate-400">JELAJAHI</p>
                    <a href="/?kategori=nego#katalog" class="block rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-lp-bg">Bisa Nego ke Agen</a>
                    <a href="/?kategori=pas#katalog" class="block rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-lp-bg">Harga Pas</a>
                    <a href="/?kategori=menipis#katalog" class="block rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-lp-bg">Stok Menipis</a>
                    <a href="/?kategori=laris#katalog" class="block rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-lp-bg">Terlaris</a>
                    <div class="my-1.5 border-t border-slate-100"></div>
                    <p class="px-3 pt-1 pb-1 text-[11px] font-bold tracking-wide text-slate-400">TOKO</p>
                    @foreach (\App\Models\Store::where('is_active', true)->orderBy('name')->get() as $tokoNav)
                        <a href="/toko/{{ $tokoNav->slug }}" class="block rounded-xl px-3 py-2 text-sm text-slate-700 hover:bg-lp-bg">{{ $tokoNav->name }} <span class="text-xs text-slate-400">{{ $tokoNav->category }}</span></a>
                    @endforeach
                </div>
            </details>
            <nav class="ml-auto flex items-center gap-1">
                @foreach ($nav as [$url, $label, $aktif])
                    <a href="{{ $url }}" class="relative rounded-xl px-3.5 py-2 text-sm {{ $aktif ? 'bg-lp-sky/20 font-semibold text-lp-deep' : 'font-medium text-slate-500 hover:bg-white hover:text-lp-deep' }}">
                        {{ $bahasaEn ? $labelEn[$label] : $label }}
                        @if ($label === 'Keranjang' && $isiKeranjang > 0)
                            <span data-badge-keranjang class="tnum absolute -top-1 -right-1 rounded-full bg-lp-primary px-1.5 py-px text-[10px] font-semibold text-white">{{ $isiKeranjang }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
            @auth
                <a href="/toko/akun" class="flex items-center gap-2 text-sm font-semibold text-lp-deep">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-lp-sidebar font-display text-xs font-bold text-lp-sky">{{ substr(auth()->user()->name, 0, 1) }}</span>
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
    <main class="px-5 py-4 pb-28 md:px-8 md:pb-12">
        @if (session('sukses'))
            <div class="mb-3 rounded-lg border border-lp-green/60 bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep">{{ session('sukses') }}</div>
        @endif
        @if (session('gagal'))
            <div class="mb-3 rounded-lg border border-lp-deep/40 bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep">{{ session('gagal') }}</div>
        @endif
        @yield('content')
    </main>
    <footer class="px-5 pb-28 md:pb-10 text-center text-[11px] text-slate-400">Ditenagai LapakPilot · Agen AI toko ini bisa membuat pesanan, keputusan sensitif selalu oleh pemilik. · <a href="/developers" class="font-semibold text-lp-primary">API Publik</a></footer>
    <nav class="fixed bottom-0 left-1/2 z-10 flex w-full max-w-md -translate-x-1/2 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-md md:hidden">
        @foreach ($navBawah as [$url, $label, $aktif])
            <a href="{{ $url }}" class="relative flex min-h-[56px] flex-1 flex-col items-center justify-center gap-1 py-2 text-xs {{ $aktif ? 'font-semibold text-lp-primary' : 'font-medium text-slate-400' }}">
                @if ($aktif)<span class="absolute top-0 h-0.5 w-8 rounded-full bg-lp-primary"></span>@endif
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikonToko[$label] !!}</svg>
                {{ $bahasaEn ? $labelEn[$label] : $label }}
                @if ($label === 'Keranjang' && $isiKeranjang > 0)
                    <span data-badge-keranjang class="tnum absolute top-1.5 right-1/2 translate-x-6 rounded-full bg-lp-primary px-1.5 py-px text-[10px] font-semibold text-white">{{ $isiKeranjang }}</span>
                @endif
            </a>
        @endforeach
    </nav>
</div>
    <div id="toast-keranjang" class="pointer-events-none fixed bottom-24 left-1/2 z-30 hidden -translate-x-1/2 rounded-full bg-lp-sidebar px-4 py-2.5 text-sm font-medium text-white shadow-lg md:bottom-8" role="status">Ditambahkan ke keranjang</div>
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
