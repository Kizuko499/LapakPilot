@extends('layouts.shop')
@section('content')
<a href="/toko/produk/{{ $product->id }}" class="btn-press inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white py-1.5 pr-3.5 pl-2.5 text-[13px] font-semibold text-lp-deep shadow-sm">‹ Kembali ke produk</a>
<p class="font-display mt-4 flex items-center gap-2.5 text-xl font-semibold text-lp-ink">@include('partials.ikon-pengaturan', ['nama' => 'ulasan', 'class' => 'h-10 w-10'])Ulasan Pembeli</p>
<p class="mt-1 text-sm text-slate-500">{{ $product->name }} di {{ $store->name }}</p>
@if ($rataUlasan)
<p class="tnum mt-2 text-sm font-semibold text-lp-deep">{{ number_format($rataUlasan, 1, ',', '.') }} dari 5 · {{ $total }} ulasan</p>
@endif
<div class="mt-3 flex flex-wrap gap-1.5" aria-label="Filter rating">
    <a href="/toko/produk/{{ $product->id }}/ulasan" class="btn-press rounded-full px-3 py-1.5 text-xs font-semibold {{ $rating === null ? 'bg-lp-primary text-white' : 'border border-slate-300 text-slate-600' }}">Semua ({{ $total }})</a>
    @foreach ([5, 4, 3, 2, 1] as $bintang)
        <a href="/toko/produk/{{ $product->id }}/ulasan?rating={{ $bintang }}" class="btn-press tnum rounded-full px-3 py-1.5 text-xs font-semibold {{ $rating === $bintang ? 'bg-lp-primary text-white' : 'border border-slate-300 text-slate-600' }}">{{ $bintang }} bintang ({{ $hitung[$bintang] ?? 0 }})</a>
    @endforeach
</div>
<div class="mt-4 rounded-2xl border border-slate-200 bg-white px-4 md:px-5">
@if ($ulasan->isEmpty())
    <p class="py-8 text-center text-sm text-slate-500">Belum ada ulasan{{ $rating ? ' bintang ' . $rating : '' }} untuk produk ini.</p>
@else
    <div class="divide-y divide-slate-100">
    @foreach ($ulasan as $u)
        <article class="py-3.5">
            <div class="flex items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-lp-sky/25 font-display text-xs font-bold text-lp-deep">{{ substr($u->buyer_name, 0, 1) }}</span>
                <span class="text-sm font-semibold text-lp-ink">{{ $u->buyer_name }}</span>
                <span class="tnum ml-auto text-xs text-slate-400">{{ $u->created_at->translatedFormat('d M Y') }}</span>
            </div>
            <p class="mt-1.5 text-sm tracking-wide text-amber-500">{{ str_repeat('★', $u->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $u->rating) }}</span></p>
            <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $u->body }}</p>
            @if ($u->balasan_toko)
            <div class="mt-2.5 rounded-xl bg-lp-bg px-3.5 py-2.5">
                <p class="text-xs font-bold text-lp-deep">Balasan {{ $store->name }}</p>
                <p class="mt-0.5 text-sm text-slate-600">{{ $u->balasan_toko }}</p>
            </div>
            @endif
        </article>
    @endforeach
    </div>
@endif
</div>
@endsection
