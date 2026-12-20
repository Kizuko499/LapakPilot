<!DOCTYPE html>
<html lang="id" class="{{ (session('preferensi.mode_tampilan') ?? auth()->user()?->preferences['mode_tampilan'] ?? 'terang') === 'gelap' ? 'gelap' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Konsol' }} · LapakPilot</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#172554">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-lp-bg font-sans text-slate-800 antialiased">
@php
    // Satu set ikon garis 24px, stroke 1.8, warna mengikuti teks. Dipakai di semua baris menu agar label sejajar.
    $ikon = [
        '' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'kotak-masuk' => '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21l3.5-4"/>',
        'nego-lanjutan' => '<path d="M8 12h.01M12 12h.01M16 12h.01M21 11.5a8.38 8.38 0 01-8.5 8.5 8.5 8.5 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 018.5-8.5 8.38 8.38 0 013.8.9l.7.3a8.38 8.38 0 013 2.4 8.4 8.4 0 011 5.5z"/>',
        'persetujuan' => '<circle cx="12" cy="12" r="9"/><path d="M8.5 12.5l2.5 2.5 4.5-5"/>',
        'pesanan' => '<path d="M3 8l9-4.5L21 8v8l-9 4.5L3 16z"/><path d="M3 8l9 4.5L21 8"/><path d="M12 12.5V20"/>',
        'katalog' => '<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>',
        'statistik-agen' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'margin' => '<path d="M4 4v16h16"/><path d="M7 15l4-5 3 3 5-6"/>',
        'pemasok' => '<rect x="2" y="7" width="11" height="8"/><path d="M13 10h4.5L21 13.5V15h-8"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
        'pagar' => '<path d="M12 3l7 2.8V11c0 4.2-2.9 7-7 9-4.1-2-7-4.8-7-9V5.8z"/>',
        'asisten' => '<path d="M21 11.5a8.38 8.38 0 01-8.5 8.5 8.5 8.5 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 018.5-8.5 8.38 8.38 0 013.8.9l.7.3a8.38 8.38 0 013 2.4 8.4 8.4 0 011 5.5z"/>',
        'rekap' => '<path d="M4 20h16"/><path d="M6 20v-5"/><path d="M11 20V6"/><path d="M16 20v-8"/>',
        'digest' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'kupon' => '<path d="M4 8a2 2 0 012-2h12a2 2 0 012 2v2a2 2 0 100 4v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2a2 2 0 100-4z"/><path d="M13 6v2M13 11v2M13 16v2"/>',
        'ulasan' => '<path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8L3.5 9.7l5.9-.9z"/>',
        'cara-pakai' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 7.8h.01"/>',
    ];
    $menu = [
        ['konsol', 'Ringkasan'],
        ['kotak-masuk', 'Kotak Masuk'],
        ['asisten', 'Asisten Pemilik'],
        ['persetujuan', 'Persetujuan'],
        ['nego-lanjutan', 'Nego Lanjutan'],
        ['statistik-agen', 'Statistik Agen'],
        ['pesanan', 'Pesanan'],
        ['katalog', 'Katalog & Stok'],
        ['margin', 'Audit Margin'],
        ['pemasok', 'Pemasok'],
        ['pagar', 'Pagar Agen'],
        ['rekap', 'Rekap'],
        ['digest', 'Digest'],
        ['kupon', 'Kupon Promo'],
        ['ulasan', 'Ulasan Pembeli'],
        ['cara-pakai', 'Cara Pakai'],
    ];
    $aktif = function ($slug) {
        return request()->is($slug);
    };
@endphp
<div class="flex min-h-screen flex-col md:flex-row">
    {{-- Bilah atas + navigasi gulir untuk layar kecil --}}
    <div class="bg-lp-sidebar text-white md:hidden">
        <div class="flex items-center gap-2 px-4 pt-4 pb-2">
            @include('partials.logo')
            <div class="min-w-0">
                <p class="leading-tight font-display font-bold"><span class="text-white">Lapak</span><span class="text-lp-sky">Pilot</span></p>
                <p class="truncate text-xs text-white/60">{{ $lpStore->name ?? 'Toko' }} · {{ $lpStore->city ?? '' }}</p>
            </div>
            @auth
                <form method="POST" action="/keluar" class="ml-auto shrink-0">@csrf<button class="text-sm font-medium text-lp-sky">Keluar</button></form>
            @else
                <a href="/masuk" class="ml-auto shrink-0 text-sm font-medium text-lp-sky">Masuk</a>
            @endauth
        </div>
        <div class="relative">
            <nav id="nav-mobile" class="flex gap-1 overflow-x-auto px-3 pb-3 text-sm">
                @foreach ($menu as [$slug, $label])
                    <a href="/{{ $slug }}" @if ($aktif($slug)) data-aktif="1" @endif class="flex shrink-0 items-center gap-2 rounded-lg px-3 py-2 whitespace-nowrap {{ $aktif($slug) ? 'bg-white/10 font-medium text-white' : 'text-white/70' }}">
                        {{ $label }}
                        @if ($slug === 'persetujuan' && ($lpPending ?? 0) > 0)
                            <span class="tnum text-xs font-medium text-lp-sky">{{ $lpPending }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
            <span class="pointer-events-none absolute inset-y-0 right-0 w-10 bg-gradient-to-l from-lp-sidebar to-transparent" aria-hidden="true"></span>
        </div>
    </div>
    {{-- Sidebar untuk layar besar --}}
    <aside class="hidden w-64 shrink-0 flex-col bg-lp-sidebar text-white md:flex">
        <div class="flex items-center gap-2 px-5 pt-6 pb-2">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-lp-sky font-semibold text-lp-sidebar">L</span>
            <div>
                <p class="leading-tight font-display font-bold"><span class="text-white">Lapak</span><span class="text-lp-sky">Pilot</span></p>
                <p class="text-xs text-white/60">Agen AI toko kamu</p>
            </div>
        </div>
        <div class="mx-5 mt-4 border-b border-white/10 pb-4">
            <p class="text-sm font-medium">{{ $lpStore->name ?? 'Toko' }}</p>
            <p class="text-xs text-white/60">{{ $lpStore->city ?? '' }}</p>
        </div>
        <nav class="mt-4 flex flex-col gap-0.5 px-3 text-sm">
            @foreach ($menu as [$slug, $label])
                <a href="/{{ $slug }}"
                   class="flex h-9 items-center gap-2.5 rounded-lg px-3 {{ $aktif($slug) ? 'bg-white/10 font-medium text-white shadow-[inset_2px_0_0_0_var(--color-lp-sky)]' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-[18px] w-[18px] shrink-0 {{ $aktif($slug) ? 'text-lp-sky' : 'text-white/50' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikon[$slug] ?? '' !!}</svg>
                    <span class="flex-1">{{ $label }}</span>
                    @if ($slug === 'persetujuan' && ($lpPending ?? 0) > 0)
                        <span class="tnum text-xs font-medium text-lp-sky">{{ $lpPending }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
        <div class="mt-auto p-5">
            <div class="mb-4 border-t border-white/10 pt-4 text-xs">
                @auth
                    <p class="font-medium text-white">{{ auth()->user()->name }}</p>
                    <p class="mt-0.5 text-white/60">{{ auth()->user()->store ? 'Mengelola ' . auth()->user()->store->name : 'Akun pembeli' }}</p>
                    <form method="POST" action="/keluar" class="mt-2">@csrf<button class="font-medium text-lp-sky hover:underline">Keluar</button></form>
                @else
                    <p class="text-white/60">Mode demo, menampilkan toko contoh.</p>
                    <a href="/masuk" class="mt-1 inline-block font-medium text-lp-sky hover:underline">Masuk sebagai pemilik</a>
                @endauth
            </div>
            <div class="border-t border-white/10 pt-4 text-xs">
                <p class="flex items-center gap-2 font-medium"><span class="h-2 w-2 rounded-full {{ ($lpStore ?? null)?->agenAktif() ? 'bg-lp-green' : 'bg-lp-sky' }}"></span> {{ ($lpStore ?? null)?->agenAktif() ? 'Agen aktif' : 'Agen di luar jam kerja' }}</p>
                <p class="tnum mt-1 text-white/60">Jam kerja {{ ($lpStore ?? null)?->jamKerjaLabel() ?? '07:00 sampai 23:00 WIB' }} · Nada {{ $lpStore->tone ?? 'ramah' }}</p>
            </div>
        </div>
    </aside>
    <main class="min-w-0 flex-1">
        <header class="hidden items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-4 md:flex md:px-8">
            <h1 class="font-display truncate text-lg font-semibold text-slate-800">{{ $title ?? 'Konsol' }}</h1>
            <span class="hidden shrink-0 text-xs text-slate-400 sm:inline">Kotak masuk simulasi</span>
        </header>
        <div class="px-4 py-4 md:px-8 md:py-6">
            @if (session('sukses'))
                <div class="mb-4 rounded-lg border border-lp-green/60 bg-white px-4 py-3 text-sm font-medium text-lp-deep">{{ session('sukses') }}</div>
            @endif
            @if (session('gagal'))
                <div class="mb-4 rounded-lg border border-lp-deep/40 bg-white px-4 py-3 text-sm font-medium text-lp-deep">{{ session('gagal') }}</div>
            @endif
            @yield('content')
        </div>
    </main>
</div>
<script>
    // Tab aktif di navigasi mobile selalu digeser ke tengah saat halaman dibuka.
    document.querySelectorAll('#nav-mobile [data-aktif]').forEach(function (el) {
        el.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'instant' });
    });
</script>
    <script>if ("serviceWorker" in navigator) { navigator.serviceWorker.register("/sw.js").catch(function () {}); }</script>
</body>
</html>
