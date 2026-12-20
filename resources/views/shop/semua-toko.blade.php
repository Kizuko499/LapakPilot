@extends('layouts.shop')
@section('content')
<div class="mx-auto w-full max-w-5xl">
    @include('partials.tombol-kembali', ['href' => '/', 'label' => 'Beranda'])

    <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
        <div class="min-w-0">
            <h1 class="font-display text-2xl font-bold tracking-tight text-lp-ink">Semua Toko</h1>
            <p class="mt-1 max-w-xl text-sm leading-relaxed text-slate-500">Tiap toko dilayani agen AI-nya sendiri, nego di dalam pagar pemilik.</p>
            <p class="mt-1.5 flex items-center gap-1.5 text-xs text-slate-500">
                <svg class="h-4 w-4 shrink-0 text-lp-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
                <span>Ikuti toko untuk kabar produk baru di Notifikasi.</span>
            </p>
        </div>
        <span class="tnum shrink-0 rounded-full bg-lp-sky/15 px-3 py-1.5 text-xs font-semibold text-lp-deep">{{ $toko->count() }} toko ditemukan</span>
    </div>

    <form method="GET" action="/semua-toko" class="mt-5 rounded-[1.75rem] border border-slate-200/80 bg-white p-3.5 shadow-sm shadow-slate-100 sm:p-4">
        <div class="flex gap-2">
            <label class="relative min-w-0 flex-1">
                <span class="sr-only">Cari toko</span>
                <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input name="q" value="{{ $q }}" placeholder="Cari toko, kategori, kota" class="h-11 w-full rounded-full border border-slate-200 bg-slate-50 pl-11 pr-4 text-sm text-lp-ink outline-none transition placeholder:text-slate-400 focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/20">
            </label>
            <button class="btn-press h-11 shrink-0 rounded-full bg-lp-primary px-5 text-sm font-semibold text-white transition hover:bg-lp-deep">Cari</button>
        </div>

        <div class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-3">
            <label class="min-w-0">
                <span class="mb-1.5 block px-1 text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-400">Kategori</span>
                <select name="kategori" onchange="this.form.submit()" class="h-11 w-full min-w-0 rounded-2xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 outline-none transition focus:border-lp-primary focus:ring-4 focus:ring-lp-sky/20">
                    <option value="semua">Semua kategori</option>
                    @foreach ($daftarKategori as $k)<option value="{{ $k }}" @selected($kategori === $k)>{{ $k }}</option>@endforeach
                </select>
            </label>
            <label class="min-w-0">
                <span class="mb-1.5 block px-1 text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-400">Kota</span>
                <select name="kota" onchange="this.form.submit()" class="h-11 w-full min-w-0 rounded-2xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 outline-none transition focus:border-lp-primary focus:ring-4 focus:ring-lp-sky/20">
                    <option value="semua">Semua kota</option>
                    @foreach ($daftarKota as $k)<option value="{{ $k }}" @selected($kota === $k)>{{ $k }}</option>@endforeach
                </select>
            </label>
            <label class="col-span-2 min-w-0 sm:col-span-1">
                <span class="mb-1.5 block px-1 text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-400">Urutkan</span>
                <select name="urut" onchange="this.form.submit()" class="h-11 w-full min-w-0 rounded-2xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 outline-none transition focus:border-lp-primary focus:ring-4 focus:ring-lp-sky/20">
                    <option value="terlaris" @selected($urut === 'terlaris')>Terlaris</option>
                    <option value="rating" @selected($urut === 'rating')>Rating tertinggi</option>
                </select>
            </label>
        </div>

        @if ($q !== '' || $kategori !== 'semua' || $kota !== 'semua' || $urut !== 'terlaris')
            <div class="mt-3 flex justify-end px-1">
                <a href="/semua-toko" class="text-xs font-semibold text-lp-deep hover:underline">Reset saringan</a>
            </div>
        @endif
    </form>

    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($toko as $s)
            <div class="relative flex min-w-0 flex-col rounded-[1.75rem] border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-100 kartu-tautan">
            <a href="/toko/{{ $s->slug }}" class="group flex min-w-0 flex-col">
                <span class="flex min-w-0 items-start gap-3">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-lp-sidebar font-display text-lg font-bold text-lp-sky">{{ substr($s->name, 0, 1) }}</span>
                    <span class="min-w-0 flex-1 pt-0.5">
                        <span class="block break-words font-display text-[15px] font-semibold leading-snug text-lp-ink">{{ $s->name }}</span>
                        <span class="mt-1 block break-words text-[13px] leading-snug text-slate-500">{{ $s->category }} · {{ $s->city }}</span>
                    </span>
                </span>

                <span class="tnum mt-4 flex flex-wrap gap-1.5 text-[12px] font-medium text-slate-600">
                    @if ($s->rating)
                        <span class="rounded-full bg-slate-50 px-2.5 py-1">★ {{ number_format($s->rating, 1, ',', '.') }} ({{ $s->jumlah_ulasan }})</span>
                    @endif
                    <span class="rounded-full bg-slate-50 px-2.5 py-1">{{ $s->jumlah_produk }} produk</span>
                    <span class="rounded-full bg-slate-50 px-2.5 py-1">Terjual {{ $s->total_terjual }}</span>
                </span>

                <span class="mt-4 flex items-center justify-between gap-2 border-t border-slate-100 pt-3">
                    <span class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                        <span class="h-2 w-2 shrink-0 rounded-full bg-lp-green"></span>
                        Agen aktif
                    </span>
                    @if ($s->bisa_nego)
                        <span class="shrink-0 rounded-full bg-lp-sky/20 px-2.5 py-1 text-[11px] font-semibold text-lp-deep">Bisa Nego</span>
                    @endif
                </span>
            </a>
            @auth
            <form method="POST" action="/toko/toko/{{ $s->id }}/ikuti" class="mt-3">@csrf
                <button class="btn-press inline-flex w-full items-center justify-center gap-1.5 rounded-full border {{ in_array($s->id, $diikuti ?? [], true) ? 'border-lp-green bg-lp-green/10 text-lp-deep' : 'border-lp-primary bg-white text-lp-deep' }} py-2 text-xs font-semibold" title="Kabar produk baru toko ini muncul di Notifikasi">
                    @if (in_array($s->id, $diikuti ?? [], true))
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>Mengikuti
                    @else
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>Ikuti toko
                    @endif
                </button>
            </form>
            @endauth
            </div>
        @empty
            <div class="rounded-[1.75rem] border border-slate-200/80 bg-white p-8 text-center sm:col-span-2 lg:col-span-3">
                <p class="font-display font-semibold text-lp-ink">Tidak ada toko yang cocok</p>
                <p class="mt-1 text-sm text-slate-500">Coba longgarkan kata cari atau saringannya.</p>
                <a href="/semua-toko" class="mt-4 inline-flex rounded-full bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep">Lihat semua toko</a>
            </div>
        @endforelse
    </div>
</div>
@endsection
