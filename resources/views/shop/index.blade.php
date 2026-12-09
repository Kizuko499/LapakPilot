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
{{-- Bar identitas toko ringkas, satu baris, supaya pembeli langsung kenal tokonya --}}
<div class="mb-3 flex items-center gap-2.5">
    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-lp-sky font-display text-sm font-bold text-lp-deep">{{ mb_substr($store->name, 0, 1) }}</span>
    <div class="min-w-0 leading-tight">
        <p class="font-display truncate text-sm font-semibold text-slate-900">{{ $store->name }}</p>
        <p class="flex items-center gap-1.5 text-xs text-slate-500">{{ $store->city }} <span class="inline-flex items-center gap-1 font-medium text-lp-deep"><span class="h-1.5 w-1.5 rounded-full bg-lp-green"></span>Agen AI aktif</span></p>
    </div>
    <a href="/konsol" class="ml-auto shrink-0 text-xs font-semibold whitespace-nowrap text-lp-primary hover:underline">Konsol Pemilik →</a>
</div>
{{-- Bilah pencarian, pola beranda marketplace --}}
<form method="GET" action="/" class="flex items-center gap-2">
    <label class="flex min-w-0 flex-1 items-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5">
        <svg class="h-5 w-5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.3-4.3M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"/></svg>
        <input name="q" value="{{ $q }}" placeholder="Cari produk di {{ $store->name }}..." class="min-w-0 flex-1 bg-transparent text-sm outline-none">
    </label>
    <button class="btn-press shrink-0 rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep">Cari</button>
</form>
{{-- Hero nego ramping dengan ikon agen, blok info agen dilipat ke sini supaya katalog cepat terlihat --}}
<div class="rise mt-3 flex items-center gap-3 rounded-2xl bg-lp-sidebar p-4 text-white">
    <div class="min-w-0 flex-1">
        <p class="font-display text-base font-bold leading-snug">Nego langsung sama agen AI</p>
        <p class="mt-0.5 text-[13px] leading-snug text-white/80">Agen AI aktif. Harga turun bertahap sampai batas harga terendah. Deal, pesanan langsung dibuatkan. Refund dan komplain diputuskan pemilik.</p>
        <a href="/?kategori=nego#katalog" class="btn-press mt-2 inline-block rounded-full bg-lp-sky px-3.5 py-1.5 text-[13px] font-semibold text-lp-deep">Lihat produk nego</a>
    </div>
    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-lp-sky/25">
        <svg class="h-8 w-8 text-lp-sky" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 11.5a8.38 8.38 0 01-8.5 8.5 8.5 8.5 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 018.5-8.5 8.38 8.38 0 013.8.9l.7.3a8.38 8.38 0 013 2.4 8.4 8.4 0 011 5.5z"/></svg>
    </span>
</div>
{{-- Chip info baru saja, tanpa pengulangan status agen --}}
<div class="mt-3 flex flex-wrap gap-2 text-xs font-medium">
    <span class="rounded-full bg-white px-3 py-1.5 text-lp-deep shadow-sm">COD tersedia</span>
    @if ($store->shipping_local_fee)<span class="tnum rounded-full bg-white px-3 py-1.5 text-lp-deep shadow-sm">Ongkir lokal Rp{{ number_format($store->shipping_local_fee, 0, ',', '.') }}</span>@endif
    <span class="rounded-full bg-white px-3 py-1.5 text-lp-deep shadow-sm">Harga bisa turun kalau nego</span>
</div>
{{-- Baris ikon kategori, label wajib satu baris --}}
<div class="mt-3 flex rounded-2xl bg-white px-2 py-3 shadow-sm">
    @foreach ($kategoriIkon as [$kunci, $label, $path])
        <a href="/?kategori={{ $kunci }}{{ $q !== '' ? '&q=' . urlencode($q) : '' }}" class="group min-w-0 flex-1 text-center">
            <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full {{ $kategori === $kunci ? 'bg-lp-primary text-white' : 'bg-lp-sky/20 text-lp-deep group-hover:bg-lp-sky/40' }}">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
            </span>
            <span class="mt-1 block whitespace-nowrap text-[10px] font-medium {{ $kategori === $kunci ? 'text-lp-deep' : 'text-slate-600' }}">{{ $label }}</span>
        </a>
    @endforeach
</div>
{{-- Umpan produk --}}
<div id="katalog" class="mt-4">
    @if ($q !== '')
        <p class="font-display font-semibold text-slate-900">Hasil untuk "{{ $q }}"</p>
    @elseif ($kategori !== 'semua')
        <p class="font-display font-semibold text-slate-900">{{ collect($kategoriIkon)->firstWhere(0, $kategori)[1] ?? 'Produk' }}</p>
    @else
        <p class="font-display font-semibold text-slate-900">Buat kamu</p>
    @endif
    <div class="mt-3 grid grid-cols-2 gap-3">
        @forelse ($products as $p)
            <div class="rise rounded-xl border border-slate-200 bg-white p-3 transition duration-200 hover:-translate-y-0.5 hover:shadow-md" style="--d: {{ $loop->index * 50 }}ms">
            <a href="/toko/produk/{{ $p->id }}" class="block hover:opacity-90">
                @if ($p->image && file_exists(public_path(ltrim($p->image, '/'))))
                    <img src="{{ $p->image }}" alt="{{ $p->name }}" class="aspect-square w-full rounded-lg object-cover" loading="lazy">
                @else
                    <div class="flex aspect-square items-center justify-center rounded-lg bg-lp-bg text-4xl font-bold text-lp-deep">{{ mb_substr($p->name, 0, 1) }}</div>
                @endif
                <p class="font-display mt-2 line-clamp-2 min-h-10 text-sm font-semibold leading-snug text-slate-900">{{ $p->name }}</p>
                <p class="tnum font-display mt-0.5 text-[15px] font-bold text-slate-900">Rp{{ number_format($p->price, 0, ',', '.') }}</p>
                <div class="mt-1 flex flex-wrap items-center gap-1">
                    @if ($p->negotiable)
                        <span class="rounded-full bg-lp-sky/20 px-2 py-0.5 text-[11px] font-medium text-lp-deep">Bisa Nego</span>
                    @else
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500">Harga Pas</span>
                    @endif
                    @if ($p->stock > 0 && $p->stock <= 3)<span class="text-[11px] font-medium text-lp-deep">Sisa {{ $p->stock }}</span>@endif
                </div>
                <p class="tnum mt-1 text-[11px] text-slate-400">Terjual {{ $p->sold_count }}</p>
            </a>
            @if ($p->stock > 0)
                <form method="POST" action="/toko/keranjang/{{ $p->id }}" class="mt-2">@csrf
                    <button class="btn-press w-full rounded-lg border border-lp-primary bg-white px-2 py-1.5 text-xs font-semibold text-lp-primary">+ Keranjang</button>
                </form>
            @else
                <p class="mt-2 rounded-lg bg-slate-100 px-2 py-1.5 text-center text-xs font-medium text-slate-500">Stok habis</p>
            @endif
            </div>
        @empty
            <p class="col-span-2 py-2 text-sm text-slate-500">@if ($q !== '' || $kategori !== 'semua')Tidak ada produk yang cocok. Coba kata kunci lain, kategori Semua, atau tanya langsung ke agen lewat halaman produk.@elseBelum ada produk yang dijual. Pemilik toko sedang menyiapkan katalognya.@endif</p>
        @endforelse
    </div>
</div>
@endsection
