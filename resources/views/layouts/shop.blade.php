<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $store->name }} · LapakPilot</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-lp-bg font-sans text-slate-800 antialiased">
<div class="mx-auto min-h-screen w-full max-w-md bg-white shadow-sm">
    <header class="bg-lp-sidebar px-5 py-4 text-white">
        <div class="flex items-center justify-between">
            <div>
                <p class="font-semibold">{{ $store->name }}</p>
                <p class="text-xs text-white/60">{{ $store->city }} · Toko online</p>
            </div>
            @if (session('buyer_name'))
                <span class="tnum text-xs text-white/60">{{ session('buyer_name') }}</span>
            @endif
        </div>
        <p class="mt-3 inline-flex items-center gap-2 text-xs text-white/80">
            <span class="h-2 w-2 rounded-full bg-lp-green"></span> Agen AI aktif · balas ±8 detik
        </p>
    </header>
    <main class="px-5 py-4 pb-28">
        @if (session('sukses'))
            <div class="mb-3 rounded-lg border border-lp-green/60 bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep">{{ session('sukses') }}</div>
        @endif
        @if (session('gagal'))
            <div class="mb-3 rounded-lg border border-lp-deep/40 bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep">{{ session('gagal') }}</div>
        @endif
        @yield('content')
    </main>
    <footer class="px-5 pb-28 text-center text-[11px] text-slate-400">Ditenagai LapakPilot · Agen AI toko ini bisa membuat pesanan, keputusan sensitif selalu oleh pemilik.</footer>
    @php
        // Satu set ikon garis yang sama dengan konsol penjual.
        $ikonToko = [
            'Beranda' => '<path d="M4 11l8-7 8 7"/><path d="M6 9.5V20h12V9.5"/>',
            'Keranjang' => '<path d="M3 4h2l2.4 11.2a1.5 1.5 0 0 0 1.5 1.2h7.9a1.5 1.5 0 0 0 1.5-1.2L20 8H6"/><circle cx="9.5" cy="20" r="1.3"/><circle cx="17" cy="20" r="1.3"/>',
            'Pesanan' => '<path d="M3 8l9-4.5L21 8v8l-9 4.5L3 16z"/><path d="M3 8l9 4.5L21 8"/><path d="M12 12.5V20"/>',
            'Notifikasi' => '<path d="M6 16v-4a6 6 0 1112 0v4l1 3H5z"/><path d="M10.3 21a1.9 1.9 0 003.4 0"/>',
            'Akun' => '<circle cx="12" cy="8" r="3.6"/><path d="M5 20c1.2-3.4 3.8-5 7-5s5.8 1.6 7 5"/>',
        ];
        $nav = [
            ['/toko', 'Beranda', request()->is('toko')],
            ['/toko/keranjang', 'Keranjang', request()->is('toko/keranjang') || request()->is('toko/checkout')],
            ['/toko/pesanan', 'Pesanan', request()->is('toko/pesanan')],
            ['/toko/notifikasi', 'Notifikasi', request()->is('toko/notifikasi')],
            ['/toko/akun', 'Akun', request()->is('toko/akun')],
        ];
        $isiKeranjang = collect(session('cart', []))->sum();
    @endphp
    <nav class="fixed bottom-0 left-1/2 z-10 flex w-full max-w-md -translate-x-1/2 border-t border-slate-200 bg-white">
        @foreach ($nav as [$url, $label, $aktif])
            <a href="{{ $url }}" class="relative flex flex-1 flex-col items-center gap-1 py-2.5 text-[11px] {{ $aktif ? 'font-medium text-lp-primary' : 'text-slate-400' }}">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikonToko[$label] !!}</svg>
                {{ $label }}
                @if ($label === 'Keranjang' && $isiKeranjang > 0)
                    <span class="tnum absolute top-1.5 right-1/2 translate-x-6 rounded-full bg-lp-primary px-1.5 py-px text-[10px] font-semibold text-white">{{ $isiKeranjang }}</span>
                @endif
            </a>
        @endforeach
    </nav>
</div>
</body>
</html>
