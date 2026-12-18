@extends('layouts.shop')
@section('content')
<div class="mx-auto max-w-2xl">
    @include('partials.tombol-kembali', ['href' => '/', 'label' => 'Kembali ke Beranda'])
    <p class="font-display mt-3 text-xl font-bold text-lp-deep">API Publik LapakPilot</p>
    <p class="teks-baca mt-1 text-sm text-slate-500">Katalog marketplace LapakPilot terbuka untuk dibaca mesin lain lewat API JSON baca-saja. Tanpa kunci, tanpa login, dibatasi 60 permintaan per menit dan di-cache 60 detik. Daftar memakai pagination lewat parameter page dan per_page, maksimal 50 per halaman. Yang dibuka hanya data yang memang tampil di etalase. Batas harga terendah, harga modal, dan data pribadi tidak pernah keluar lewat API.</p>

    <div class="mt-5 space-y-4">
        <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
            <p class="font-mono text-sm font-semibold text-lp-deep">GET /api/v1/toko</p>
            <p class="mt-1 text-sm text-slate-500">Daftar semua toko: nama, slug, kota, kategori, deskripsi, dan jumlah produk aktif.</p>
            <a href="/api/v1/toko" target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-semibold text-lp-primary underline decoration-lp-sky decoration-2 underline-offset-4">Coba langsung →</a>
        </div>
        <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
            <p class="font-mono text-sm font-semibold text-lp-deep">GET /api/v1/toko/{slug}</p>
            <p class="mt-1 text-sm text-slate-500">Detail satu toko beserta produk aktifnya per halaman. Contoh: <span class="font-mono text-xs">/api/v1/toko/kickshub-semarang</span></p>
            <a href="/api/v1/toko/kickshub-semarang" target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-semibold text-lp-primary underline decoration-lp-sky decoration-2 underline-offset-4">Coba langsung →</a>
        </div>
        <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
            <p class="font-mono text-sm font-semibold text-lp-deep">GET /api/v1/produk/{id}</p>
            <p class="mt-1 text-sm text-slate-500">Detail satu produk: nama, harga, status bisa nego, status stok kasar (tersedia, menipis, atau habis), deskripsi, dan toko pemiliknya. Contoh: <span class="font-mono text-xs">/api/v1/produk/1</span></p>
            <a href="/api/v1/produk/1" target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-semibold text-lp-primary underline decoration-lp-sky decoration-2 underline-offset-4">Coba langsung →</a>
        </div>
    </div>

    <p class="mt-5 text-sm font-semibold text-lp-deep">Contoh respons produk</p>
    <pre class="mt-2 overflow-x-auto rounded-3xl bg-lp-sidebar p-5 font-mono text-xs leading-relaxed text-white">{
  "data": {
    "id": 1,
    "nama": "Sepatu Runner X",
    "harga": 250000,
    "bisa_nego": true,
    "status_stok": "tersedia",
    "toko": { "nama": "KicksHub Semarang",
              "kota": "Semarang" },
    "url": ".../toko/produk/1"
  }
}</pre>
    <p class="mt-4 text-xs text-slate-400">Negosiasi dan pembuatan pesanan tidak dibuka lewat API. Keduanya hanya berjalan lewat agen di etalase, di dalam pagar pemilik, dengan persetujuan manusia untuk hal sensitif.</p>
</div>
@endsection
