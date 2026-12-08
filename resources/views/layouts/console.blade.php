<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Konsol' }} · LapakPilot</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-lp-bg font-sans text-slate-800 antialiased">
@php
    $menu = [
        ['', 'Ringkasan'],
        ['kotak-masuk', 'Kotak Masuk'],
        ['persetujuan', 'Persetujuan'],
        ['katalog', 'Katalog & Stok'],
        ['pagar', 'Pagar Agen'],
        ['rekap', 'Rekap'],
        ['cara-pakai', 'Cara Pakai'],
    ];
    $aktif = function ($slug) {
        return $slug === '' ? request()->path() === '/' : request()->is($slug);
    };
@endphp
<div class="flex min-h-screen flex-col md:flex-row">
    {{-- Bilah atas + navigasi gulir untuk layar kecil --}}
    <div class="bg-lp-sidebar text-white md:hidden">
        <div class="flex items-center gap-2 px-4 pt-4 pb-2">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-lp-sky font-bold text-lp-sidebar">L</span>
            <div class="min-w-0">
                <p class="leading-tight font-semibold">LapakPilot</p>
                <p class="truncate text-xs text-lp-sky">{{ $lpStore->name ?? 'Toko' }} · {{ $lpStore->city ?? '' }} · Agen aktif</p>
            </div>
        </div>
        <nav class="flex gap-1 overflow-x-auto px-3 pb-3 text-sm">
            @foreach ($menu as [$slug, $label])
                <a href="/{{ $slug }}" class="flex shrink-0 items-center gap-2 rounded-lg px-3 py-2 whitespace-nowrap {{ $aktif($slug) ? 'bg-lp-primary font-semibold text-white' : 'text-white/80' }}">
                    {{ $label }}
                    @if ($slug === 'persetujuan' && ($lpPending ?? 0) > 0)
                        <span class="rounded-full bg-lp-sky px-2 py-0.5 text-xs font-bold text-lp-sidebar">{{ $lpPending }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
    </div>
    {{-- Sidebar untuk layar besar --}}
    <aside class="hidden w-64 shrink-0 flex-col bg-lp-sidebar text-white md:flex">
        <div class="flex items-center gap-2 px-5 pt-6 pb-2">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-lp-sky font-bold text-lp-sidebar">L</span>
            <div>
                <p class="leading-tight font-semibold">LapakPilot</p>
                <p class="text-xs text-lp-sky">Agen AI toko kamu</p>
            </div>
        </div>
        <div class="mx-5 mt-3 rounded-lg bg-white/10 px-3 py-2">
            <p class="text-sm font-medium">{{ $lpStore->name ?? 'Toko' }}</p>
            <p class="text-xs text-white/70">{{ $lpStore->city ?? '' }}</p>
        </div>
        <nav class="mt-5 flex flex-col gap-1 px-3 text-sm">
            @foreach ($menu as [$slug, $label])
                <a href="/{{ $slug }}"
                   class="flex items-center justify-between rounded-lg px-3 py-2 {{ $aktif($slug) ? 'bg-lp-primary font-semibold text-white' : 'text-white/80 hover:bg-white/10' }}">
                    <span>{{ $label }}</span>
                    @if ($slug === 'persetujuan' && ($lpPending ?? 0) > 0)
                        <span class="rounded-full bg-lp-sky px-2 py-0.5 text-xs font-bold text-lp-sidebar">{{ $lpPending }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
        <div class="mt-auto p-5">
            <div class="rounded-lg bg-white/10 px-3 py-2 text-xs">
                <p class="flex items-center gap-2 font-medium"><span class="h-2 w-2 rounded-full bg-lp-green"></span> Agen aktif</p>
                <p class="mt-1 text-white/70">Jam kerja {{ substr($lpStore->agent_open_time ?? '07:00', 0, 5) }}–{{ substr($lpStore->agent_close_time ?? '23:00', 0, 5) }} · Nada {{ $lpStore->tone ?? 'ramah' }}</p>
            </div>
        </div>
    </aside>
    <main class="min-w-0 flex-1">
        <header class="flex items-center justify-between gap-3 border-b border-lp-sky/40 bg-white px-4 py-4 md:px-8">
            <h1 class="truncate text-lg font-semibold text-lp-deep">{{ $title ?? 'Konsol' }}</h1>
            <span class="hidden shrink-0 rounded-full bg-lp-bg px-3 py-1 text-xs font-medium text-lp-deep sm:inline">Kotak masuk simulasi</span>
        </header>
        <div class="px-4 py-4 md:px-8 md:py-6">
            @if (session('sukses'))
                <div class="mb-4 rounded-lg border border-lp-green bg-white px-4 py-3 text-sm font-medium text-lp-deep">{{ session('sukses') }}</div>
            @endif
            @yield('content')
        </div>
    </main>
</div>
</body>
</html>
