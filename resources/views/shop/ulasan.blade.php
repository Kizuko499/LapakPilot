@extends('layouts.shop')
@section('content')
@php
    $dasar = '/toko/produk/' . $product->id . '/ulasan';
    $tautan = function (array $ubah) use ($dasar, $rating, $kata, $denganFoto, $urut) {
        $q = array_filter(['rating' => $rating, 'kata' => $kata, 'foto' => $denganFoto ? 1 : null,
            'urut' => $urut !== 'terbaru' ? $urut : null], fn ($v) => $v !== null);
        foreach ($ubah as $k => $v) { if ($v === null) unset($q[$k]); else $q[$k] = $v; }
        return $dasar . ($q ? '?' . http_build_query($q) : '');
    };
    $chipKelas = fn ($aktif) => 'btn-press tnum shrink-0 rounded-full px-3.5 py-2 text-[13px] font-semibold transition '
        . ($aktif ? 'bg-lp-primary text-white' : 'bg-slate-100 text-slate-700 hover:bg-lp-sky/30');
@endphp
@include('partials.tombol-kembali', ['href' => '/toko/produk/' . $product->id, 'label' => 'Produk'])
<h1 class="font-display mt-4 text-center text-xl font-bold text-lp-ink">Ulasan ({{ $total }})</h1>
<p class="mt-1 text-center text-sm text-slate-500">{{ $product->name }} di {{ $store->name }}</p>
@if ($rataUlasan)
<div class="mt-3 flex items-center justify-center gap-2.5">
    <span class="tnum font-display text-3xl font-bold text-lp-ink">{{ number_format($rataUlasan, 1, ',', '.') }}</span>
    <span class="tnum text-sm text-slate-400">/5</span>
    @include('partials.bintang-ulasan', ['nilai' => $rataUlasan, 'ukuran' => 'text-xl'])
</div>
@endif
@if ($ringkasanUlasan)
<div class="mx-auto mt-4 max-w-2xl rounded-2xl bg-lp-bg p-4">
    <p class="flex items-center gap-1.5 text-sm font-bold text-lp-ink"><span class="text-lp-primary" aria-hidden="true">✦</span> Kata pembeli</p>
    <p class="mt-1.5 text-sm leading-relaxed text-slate-700">{{ $ringkasanUlasan }}</p>
    <p class="mt-2 text-[11px] text-slate-400">ⓘ Ringkasan otomatis dari ulasan pembeli</p>
</div>
@endif
<div class="mt-4 flex flex-wrap gap-1.5" aria-label="Filter ulasan">
    <a href="{{ $tautan(['rating' => null, 'kata' => null, 'foto' => null]) }}" class="{{ $chipKelas(! $rating && ! $kata && ! $denganFoto) }}">Semua ({{ $total }})</a>
    @if ($totalFoto > 0)
    <a href="{{ $tautan(['foto' => $denganFoto ? null : 1]) }}" class="{{ $chipKelas($denganFoto) }}">📷 Dengan foto ({{ $totalFoto }})</a>
    @endif
    @foreach ([5, 4, 3, 2, 1] as $bintang)
        <a href="{{ $tautan(['rating' => $rating === $bintang ? null : $bintang]) }}" class="{{ $chipKelas($rating === $bintang) }}"><span class="text-amber-400">★</span> {{ $bintang }} <span class="opacity-60">({{ $hitung[$bintang] ?? 0 }})</span></a>
    @endforeach
    @foreach ($chipUlasan as $chip)
        <a href="{{ $tautan(['kata' => $kata === $chip['label'] ? null : $chip['label']]) }}" class="{{ $chipKelas($kata === $chip['label']) }}">{{ $chip['label'] }} <span class="opacity-60">({{ $chip['jumlah'] }})</span></a>
    @endforeach
</div>
<div class="mt-3 flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5">
    <p class="tnum text-sm text-slate-500">{{ $ulasan->count() }} ulasan ditampilkan</p>
    <div class="flex flex-wrap items-center gap-1 text-[13px]" aria-label="Urutan ulasan">
        @foreach (['terbaru' => 'Terbaru', 'membantu' => 'Paling membantu', 'rating' => 'Rating tertinggi'] as $kunci => $label)
        <a href="{{ $tautan(['urut' => $kunci === 'terbaru' ? null : $kunci]) }}" class="btn-press rounded-full px-2.5 py-1.5 font-semibold transition {{ $urut === $kunci ? 'bg-lp-sky/35 text-lp-deep' : 'text-slate-500 hover:text-lp-deep' }}">{{ $label }}</a>
        @endforeach
    </div>
</div>
<div class="mt-2 rounded-2xl border border-slate-200 bg-white px-4 md:px-5">
@if ($ulasan->isEmpty())
    <div class="py-10 text-center">
        <p class="text-sm font-semibold text-lp-ink">Tidak ada ulasan yang cocok</p>
        <p class="mt-1 text-sm text-slate-500">Coba longgarkan filter bintang atau kata kuncinya.</p>
        <a href="{{ $dasar }}" class="btn-press mt-3 inline-flex rounded-full bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Lihat semua ulasan</a>
    </div>
@else
    <div class="divide-y divide-slate-100">
    @foreach ($ulasan as $u)
        @include('partials.kartu-ulasan', ['u' => $u])
    @endforeach
    </div>
@endif
</div>
@endsection
