@extends('layouts.shop')
@section('content')
<div class="mx-auto max-w-md rounded-3xl border border-slate-200 bg-white px-6 py-12 text-center shadow-sm">
    <p class="font-display text-5xl font-bold text-lp-primary">404</p>
    <p class="font-display mt-3 text-lg font-semibold text-lp-ink">Halaman tidak ditemukan</p>
    <p class="mx-auto mt-1 max-w-xs text-sm text-slate-500">Produk atau halaman ini mungkin sudah diarsipkan, dipindah, atau tautannya salah ketik.</p>
    <a href="/" class="btn-press mt-5 inline-block rounded-full bg-lp-primary px-6 py-2.5 text-sm font-semibold text-white">Kembali ke Beranda</a>
    <a href="/semua-toko" class="btn-press mt-5 ml-2 inline-block rounded-full border border-lp-primary px-6 py-2.5 text-sm font-semibold text-lp-deep">Semua Toko</a>
</div>
@endsection
