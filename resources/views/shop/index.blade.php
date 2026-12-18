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
@endphp
{{-- Bar platform: halaman utama adalah marketplace banyak toko, bukan satu toko --}}
<div class="mb-3 flex items-center gap-2.5 md:hidden">
    @include('partials.logo')
    <p class="font-display truncate text-lg font-bold"><span class="text-[#1E40AF]">Lapak</span><span class="text-[#38BDF8]">Pilot</span></p>
    @auth
        @if (auth()->user()->store)
            <a href="/konsol" class="btn-press ml-auto shrink-0 rounded-full bg-lp-primary px-3.5 py-1.5 text-xs font-semibold whitespace-nowrap text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Konsolku</a>
        @else
            <a href="/buka-toko" class="btn-press ml-auto shrink-0 rounded-full bg-lp-primary px-3.5 py-1.5 text-xs font-semibold whitespace-nowrap text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Buka Toko</a>
        @endif
    @else
        {{-- Bar masuk minimalis: satu pill, Masuk terisi, Penjual polos --}}
        <span class="ml-auto flex shrink-0 items-center rounded-full border border-slate-200 bg-white p-1 shadow-sm">
            <a href="/toko/masuk" class="btn-press rounded-full bg-lp-primary px-3.5 py-1.5 text-xs font-semibold whitespace-nowrap text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Masuk</a>
            <a href="/konsol/login" class="btn-press rounded-full px-3 py-1.5 text-xs font-semibold whitespace-nowrap text-lp-deep transition hover:bg-lp-sky/20">Penjual</a>
        </span>
    @endauth
</div>
{{-- Bilah pencarian, pola beranda marketplace --}}
<form method="GET" action="/" class="flex items-center gap-2">
    <label class="flex min-w-0 flex-1 items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5">
        <svg class="h-5 w-5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.3-4.3M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"/></svg>
        <input name="q" value="{{ $q }}" placeholder="Cari produk di LapakPilot..." class="min-w-0 flex-1 bg-transparent text-sm outline-none">
    </label>
    <button class="btn-press shrink-0 rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-2.5 text-sm font-semibold text-white">Cari</button>
</form>
{{-- Hero keunggulan: layar pertama membuktikan ide produk, contoh nego nyata sampai deal --}}
<div class="rise mt-3 rounded-2xl bg-lp-sidebar p-3.5 text-white lg:grid lg:grid-cols-12 lg:items-center lg:gap-6 lg:p-6">
    <div class="lg:col-span-6">
    <p class="text-[11px] font-bold tracking-[0.14em] text-lp-sky">AGEN TOKO 24 JAM</p>
    <p class="font-display mt-1 text-xl font-bold leading-snug text-white">Tawar langsung, agen toko yang menjawab.</p>
    <p class="mt-1 text-[13px] leading-snug text-white/80">Setiap toko punya agen AI yang bernegosiasi di dalam pagar harga pemiliknya. Kamu menawar, agen membalas saat itu juga.</p>
        <a href="/?kategori=nego#katalog" class="btn-press mt-3 inline-block rounded-full bg-lp-sky px-4 py-2 text-[13px] font-semibold text-lp-deep">Lihat produk yang bisa ditawar</a>
    </div>
    <div class="mt-3 rounded-2xl bg-white p-3 text-slate-800 lg:col-span-6 lg:mt-0">
        <div class="flex"><p class="ml-auto max-w-[85%] rounded-xl rounded-br-sm bg-lp-sky/20 px-3 py-2 text-[13px] text-lp-deep">Kak, Runner X bisa <b class="tnum">Rp180.000</b>?</p></div>
        <div class="mt-1.5 flex"><p class="max-w-[85%] rounded-xl rounded-bl-sm bg-lp-bg px-3 py-2 text-[13px]">Belum bisa segitu kak, saya kasih <b class="tnum">Rp215.000</b> ya.</p></div>
        <div class="mt-2.5 flex items-center gap-2 border-t border-dashed border-slate-200 pt-2.5 text-[13px]">
            <span>Sepatu Runner X</span>
            <b class="tnum font-display text-lp-sidebar">Rp200.000</b>
            <span class="ml-auto rounded-full bg-lp-green/25 px-2.5 py-0.5 text-[11px] font-bold text-lp-deep">DEAL</span>
        </div>
    </div>
</div>
{{-- Chip keunggulan platform, semuanya benar-benar jalan di produk ini --}}
<div class="mt-3 flex flex-wrap gap-2 text-xs font-medium">
    <span class="rounded-full bg-white px-3 py-1.5 text-lp-deep shadow-sm">COD tersedia</span>
    <span class="rounded-full bg-white px-3 py-1.5 text-lp-deep shadow-sm">Harga turun bertahap saat nego</span>
    <span class="rounded-full bg-white px-3 py-1.5 text-lp-deep shadow-sm">Agen AI di setiap toko</span>
</div>
{{-- Toko pilihan: kartu toko yang bisa digeser, pola strip toko marketplace --}}
<div class="mt-5 flex items-baseline gap-2">
    <p class="font-display text-base font-semibold text-lp-ink">Toko pilihan</p>
    <span class="text-xs text-slate-400">semua dilayani agen AI</span>
</div>
<div class="mt-3 flex gap-3 overflow-x-auto pb-1">
    @foreach ($stores as $t)
        <a href="/toko/{{ $t->slug }}" class="w-36 shrink-0 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm transition hover:shadow-md">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-lp-sky font-display text-base font-bold text-lp-deep">{{ substr($t->name, 0, 1) }}</span>
            <p class="mt-2 truncate text-sm font-semibold text-lp-ink">{{ $t->name }}</p>
            <p class="truncate text-[11px] text-slate-500">{{ $t->city }}@if ($t->category) · {{ $t->category }}@endif</p>
            <p class="mt-1.5 inline-flex items-center gap-1 text-[11px] font-medium text-lp-deep"><span class="h-1.5 w-1.5 rounded-full bg-lp-green"></span>Agen aktif</p>
        </a>
    @endforeach
</div>
{{-- Baris ikon kategori, label wajib satu baris --}}
<div class="mt-4 flex rounded-2xl bg-white px-2 py-3 shadow-sm">
    @foreach ($kategoriIkon as [$kunci, $label, $path])
        <a href="/?kategori={{ $kunci }}{{ $q !== '' ? '&q=' . urlencode($q) : '' }}" class="group min-w-0 flex-1 text-center">
            <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full {{ $kategori === $kunci ? 'bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep text-white' : 'bg-lp-sky/20 text-lp-deep group-hover:bg-lp-sky/40' }}">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
            </span>
            <span class="mt-1 block whitespace-nowrap text-[11px] font-medium {{ $kategori === $kunci ? 'text-lp-deep' : 'text-slate-600' }}">{{ $label }}</span>
        </a>
    @endforeach
</div>
@include('shop._grid', ['tampilToko' => true, 'judulKategori' => collect($kategoriIkon)->firstWhere(0, $kategori)[1] ?? ['elektronik' => 'Elektronik', 'fashion' => 'Fashion', 'olahraga' => 'Olahraga', 'rumah-tangga' => 'Rumah Tangga'][$kategori] ?? 'Produk'])
@endsection
