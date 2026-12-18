@extends('layouts.shop')
@section('content')
<p class="font-display text-xl font-semibold text-lp-ink">Wishlist</p>
<p class="mt-1 text-sm text-slate-500">Produk yang kamu simpan dengan tombol hati.</p>
@if ($wishlist->isEmpty())
<p class="mt-4 rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center text-sm text-slate-500">Wishlist masih kosong. Buka halaman produk lalu ketuk Wishlist.</p>
@else
<div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
@foreach ($wishlist as $p)
    <a href="/toko/produk/{{ $p->id }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        @if ($p->image && file_exists(public_path(ltrim($p->image, '/'))))<img src="{{ $p->image }}" alt="{{ $p->name }}" class="aspect-square w-full object-cover">@else<div class="flex aspect-square items-center justify-center bg-lp-bg text-4xl font-bold text-lp-deep">{{ substr($p->name, 0, 1) }}</div>@endif
        <div class="p-3"><p class="line-clamp-2 text-sm text-slate-800">{{ $p->name }}</p>
        <p class="tnum font-display mt-1 font-bold text-lp-ink">Rp{{ number_format($p->price, 0, ',', '.') }}</p>
        <p class="mt-0.5 text-[11px] text-slate-400">{{ $p->store->name ?? '' }} · stok {{ $p->stock }}</p></div>
    </a>
@endforeach
</div>
@endif
<p class="font-display mt-8 text-xl font-semibold text-lp-ink">Terakhir dilihat</p>
<p class="mt-1 text-sm text-slate-500">Produk yang baru kamu buka, paling baru di depan.</p>
@if ($terakhir->isEmpty())
<p class="mt-4 rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center text-sm text-slate-500">Belum ada produk yang dilihat.</p>
@else
<div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
@foreach ($terakhir as $p)
    <a href="/toko/produk/{{ $p->id }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        @if ($p->image && file_exists(public_path(ltrim($p->image, '/'))))<img src="{{ $p->image }}" alt="{{ $p->name }}" class="aspect-square w-full object-cover">@else<div class="flex aspect-square items-center justify-center bg-lp-bg text-4xl font-bold text-lp-deep">{{ substr($p->name, 0, 1) }}</div>@endif
        <div class="p-3"><p class="line-clamp-2 text-sm text-slate-800">{{ $p->name }}</p>
        <p class="tnum font-display mt-1 font-bold text-lp-ink">Rp{{ number_format($p->price, 0, ',', '.') }}</p>
        <p class="mt-0.5 text-[11px] text-slate-400">{{ $p->store->name ?? '' }} · stok {{ $p->stock }}</p></div>
    </a>
@endforeach
</div>
@endif
@endsection
