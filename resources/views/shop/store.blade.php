@extends('layouts.shop')
@section('content')
@php
    $kategoriIkon = [
        ['semua', 'Semua', 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z'],
        ['nego', 'Bisa Nego', 'M8 12h.01M12 12h.01M16 12h.01M21 11.5a8.38 8.38 0 01-8.5 8.5 8.5 8.5 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 018.5-8.5 8.38 8.38 0 013.8.9l.7.3a8.38 8.38 0 013 2.4 8.4 8.4 0 011 5.5z'],
        ['pas', 'Harga Pas', 'M7 7h.01M7 3h5c.5 0 1 .2 1.4.6l7 7a2 2 0 010 2.8l-5 5a2 2 0 01-2.8 0l-7-7A2 2 0 013 10V5c0-1.1.9-2 2-2h2z'],
        ['menipis', 'Stok Menipis', 'M12 3L2 20h20L12 3zM12 10v4M12 17.5h.01'],
        ['laris', 'Terlaris', 'M13 2L4.5 13.5H11L9.5 22 19 10h-6.5L13 2z'],
    ];
    $dasar = '/toko/' . $store->slug;
@endphp
@include('partials.tombol-kembali', ['href' => '/', 'label' => 'Semua toko'])
{{-- Kepala toko --}}
<section class="mt-3 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
    <div class="flex items-start gap-3 p-4 sm:gap-4 sm:p-5">
        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-lp-sky font-display text-xl font-bold text-lp-deep shadow-sm sm:h-16 sm:w-16 sm:text-2xl">{{ substr($store->name, 0, 1) }}</span>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <h1 class="font-display min-w-0 text-lg font-bold leading-tight text-lp-ink sm:text-xl">{{ $store->name }}</h1>
                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-lp-green/15 px-2 py-0.5 text-[11px] font-semibold text-lp-deep"><span class="h-1.5 w-1.5 rounded-full bg-lp-green"></span>Agen AI aktif</span>
            </div>
            <div class="mt-2 flex flex-wrap gap-1.5 text-[11px] font-medium text-slate-600">
                <span class="rounded-full bg-slate-100 px-2.5 py-1">{{ $store->city }}</span>
                @if ($store->category)<span class="rounded-full bg-slate-100 px-2.5 py-1">{{ $store->category }}</span>@endif
                <span class="rounded-full bg-slate-100 px-2.5 py-1">Jam agen {{ substr($store->agent_open_time, 0, 5) }}–{{ substr($store->agent_close_time, 0, 5) }}</span>
            </div>
            @if ($store->description)<p class="mt-2.5 max-w-2xl text-sm leading-relaxed text-slate-500">{{ $store->description }}</p>@endif
            <p class="mt-1.5 text-xs font-medium text-lp-deep">Nego di dalam pagar pemilik, harga final dari server.</p>
        </div>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 border-t border-slate-100 px-4 py-3 sm:px-5">
        <p class="flex min-w-0 items-center gap-1.5 text-xs leading-snug text-slate-500" title="Kabar produk baru toko ini muncul di Notifikasi">
            <svg class="h-4 w-4 shrink-0 text-lp-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
            <span><span class="tnum font-semibold text-slate-600">{{ $pengikut ?? 0 }} pengikut</span><span class="hidden sm:inline"> · kabar produk baru di Notifikasi</span></span>
        </p>
        @auth
        <form method="POST" action="/toko/toko/{{ $store->id }}/ikuti" class="shrink-0">@csrf
            <button class="btn-press inline-flex min-h-10 items-center gap-1.5 rounded-full border {{ ($diikuti ?? false) ? 'border-lp-green bg-lp-green/10 text-lp-deep' : 'border-lp-primary bg-white text-lp-deep' }} px-4 py-2 text-sm font-semibold">
                @if ($diikuti ?? false)
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>Mengikuti
                @else
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>Ikuti toko
                @endif
            </button>
        </form>
        @else
        <a href="/toko/masuk" class="btn-press inline-flex min-h-10 shrink-0 items-center rounded-full border border-lp-primary bg-white px-4 py-2 text-sm font-semibold text-lp-deep">Masuk untuk mengikuti</a>
        @endauth
    </div>
</section>
{{-- Cari dan saringan khusus toko ini --}}
<section class="mt-3 rounded-3xl border border-slate-200 bg-white p-3 shadow-sm sm:p-4">
    <form method="GET" action="{{ $dasar }}" class="flex items-center gap-2">
        <label class="kotak-cari flex min-h-11 min-w-0 flex-1 items-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 transition">
            <svg class="h-5 w-5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.3-4.3M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"/></svg>
            <input name="q" value="{{ $q }}" placeholder="Cari produk di {{ $store->name }}..." class="min-w-0 flex-1 bg-transparent text-sm outline-none">
        </label>
        <button class="btn-press min-h-11 shrink-0 rounded-full bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Cari</button>
    </form>
    <nav aria-label="Saringan produk toko" class="mt-3 grid grid-cols-5 gap-1 border-t border-slate-100 pt-3 sm:gap-2">
        @foreach ($kategoriIkon as [$kunci, $label, $path])
            <a href="{{ $dasar }}?kategori={{ $kunci }}{{ $q !== '' ? '&q=' . urlencode($q) : '' }}" @if ($kategori === $kunci) aria-current="page" @endif class="group min-w-0 rounded-2xl px-1 py-1.5 text-center transition hover:bg-slate-50">
                <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full {{ $kategori === $kunci ? 'bg-lp-primary text-white shadow-sm shadow-blue-600/20' : 'bg-lp-sky/20 text-lp-deep group-hover:bg-lp-sky/40' }} sm:h-11 sm:w-11">
                    <svg class="h-5 w-5 sm:h-6 sm:w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                </span>
                <span class="mt-1 block text-[11px] font-medium leading-tight {{ $kategori === $kunci ? 'text-lp-deep' : 'text-slate-600' }}">{{ $label }}</span>
            </a>
        @endforeach
    </nav>
</section>
@include('shop._grid', ['tampilToko' => false, 'judulUmpan' => 'Produk ' . $store->name, 'judulKategori' => collect($kategoriIkon)->firstWhere(0, $kategori)[1] ?? 'Produk'])
@endsection
