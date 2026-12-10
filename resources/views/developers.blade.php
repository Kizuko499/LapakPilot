@extends('layouts.shop')
@section('content')
<div class="mx-auto max-w-2xl px-4 py-6">
    <p class="font-display text-xl font-bold text-lp-deep">API Publik LapakPilot</p>
    <p class="teks-baca mt-1 text-sm text-slate-500">Katalog marketplace LapakPilot terbuka untuk dibaca mesin lain lewat API JSON baca-saja. Tanpa kunci, tanpa login, dibatasi 60 permintaan per menit. Yang dibuka hanya data yang memang tampil di etalase. Harga lantai, harga modal, dan data pribadi tidak pernah keluar lewat API.</p>

    <div class="mt-5 space-y-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <p class="font-mono text-sm font-semibold text-lp-deep">GET /api/v1/toko</p>
            <p class="mt-1 text-sm text-slate-500">Daftar semua toko: nama, slug, kota, kategori, deskripsi, dan jumlah produk aktif.</p>
            <a href="/api/v1/toko" class="mt-2 inline-block text-sm font-semibold text-lp-button">Coba langsung</a>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <p class="font-mono text-sm font-semibold text-lp-deep">GET /api/v1/toko/{slug}</p>
            <p class="mt-1 text-sm text-slate-500">Detail satu toko beserta semua produk aktifnya. Contoh: <span class="font-mono text-xs">/api/v1/toko/kickshub-semarang</span></p>
            <a href="/api/v1/toko/kickshub-semarang" class="mt-2 inline-block text-sm font-semibold text-lp-button">Coba langsung</a>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <p class="font-mono text-sm font-semibold text-lp-deep">GET /api/v1/produk/{id}</p>
            <p class="mt-1 text-sm text-slate-500">Detail satu produk: nama, harga, status bisa nego, stok, deskripsi, dan toko pemiliknya.</p>
        </div>
    </div>

    <p class="mt-5 text-sm font-semibold text-lp-deep">Contoh respons produk</p>
    <pre class="mt-2 overflow-x-auto rounded-2xl bg-lp-deep p-4 font-mono text-xs leading-relaxed text-white">{
  "data": {
    "id": 1,
    "nama": "Sepatu Runner X",
    "harga": 250000,
    "bisa_nego": true,
    "stok": 14,
    "toko": { "nama": "KicksHub Semarang",
              "kota": "Semarang" },
    "url": ".../toko/produk/1"
  }
}</pre>
    <p class="mt-4 text-xs text-slate-400">Negosiasi dan pembuatan pesanan tidak dibuka lewat API. Keduanya hanya berjalan lewat agen di etalase, di dalam pagar pemilik, dengan persetujuan manusia untuk hal sensitif.</p>
</div>
@endsection
