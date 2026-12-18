@extends('layouts.shop')
@section('content')
<div class="mx-auto max-w-4xl">
    @include('partials.tombol-kembali', ['href' => '/', 'label' => 'Beranda'])
    <p class="font-display mt-3 text-xl font-semibold text-lp-ink">Semua Toko</p>
    <p class="mt-1 text-sm text-slate-500">Tiap toko dilayani agen AI-nya sendiri, nego di dalam pagar pemilik.</p>
    <form method="GET" action="/semua-toko" class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-100">
        <input name="q" value="{{ $q }}" placeholder="Cari nama toko, kategori, atau kota" class="w-full rounded-full border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm outline-none focus:border-lp-primary focus:bg-white">
        <div class="mt-3 grid grid-cols-3 gap-2">
            <select name="kategori" class="min-w-0 rounded-full border border-slate-200 bg-white px-3 py-2 text-[13px] font-medium text-slate-600">
                <option value="semua">Semua kategori</option>
                @foreach ($daftarKategori as $k)<option value="{{ $k }}" @selected($kategori === $k)>{{ $k }}</option>@endforeach
            </select>
            <select name="kota" class="min-w-0 rounded-full border border-slate-200 bg-white px-3 py-2 text-[13px] font-medium text-slate-600">
                <option value="semua">Semua kota</option>
                @foreach ($daftarKota as $k)<option value="{{ $k }}" @selected($kota === $k)>{{ $k }}</option>@endforeach
            </select>
            <select name="urut" class="min-w-0 rounded-full border border-slate-200 bg-white px-3 py-2 text-[13px] font-medium text-slate-600">
                <option value="terlaris" @selected($urut === 'terlaris')>Terlaris</option>
                <option value="rating" @selected($urut === 'rating')>Rating</option>
            </select>
        </div>
        <button class="btn-press mt-3 w-full rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep sm:w-auto sm:px-8">Terapkan</button>
    </form>
    <p class="tnum mt-4 text-[13px] text-slate-500">{{ $toko->count() }} toko ditemukan</p>
    <div class="mt-2 grid gap-3 sm:grid-cols-2">
        @forelse ($toko as $s)
            <a href="/toko/{{ $s->slug }}" class="flex items-center gap-3.5 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-100 transition hover:border-lp-sky">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-lp-sidebar font-display text-lg font-bold text-lp-sky">{{ substr($s->name, 0, 1) }}</span>
                <span class="min-w-0 flex-1 leading-tight">
                    <span class="block truncate font-display font-semibold text-lp-ink">{{ $s->name }}</span>
                    <span class="mt-0.5 block text-[13px] text-slate-500">{{ $s->category }} · {{ $s->city }}</span>
                    <span class="tnum mt-1 block text-[12px] text-slate-500">
                        @if ($s->rating)★ {{ number_format($s->rating, 1, ',', '.') }} ({{ $s->jumlah_ulasan }}) · @endif
                        {{ $s->jumlah_produk }} produk · terjual {{ $s->total_terjual }}
                    </span>
                </span>
                @if ($s->bisa_nego)<span class="shrink-0 rounded-full bg-lp-sky/20 px-2.5 py-1 text-[11px] font-semibold text-lp-deep">Bisa Nego</span>@endif
            </a>
        @empty
            <div class="rounded-3xl border border-slate-200/80 bg-white p-8 text-center sm:col-span-2">
                <p class="font-display font-semibold text-lp-ink">Tidak ada toko yang cocok</p>
                <p class="mt-1 text-sm text-slate-500">Coba longgarkan kata cari atau saringannya.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
