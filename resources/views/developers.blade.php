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

    <div class="mt-8 rounded-3xl border border-lp-sky/50 bg-white p-5 shadow-sm">
        <p class="font-display text-lg font-bold text-lp-deep">API Toko dan MCP Server untuk Agen AI</p>
        <p class="mt-1 text-sm leading-relaxed text-slate-500">Sambungkan agen AI luar ke tokomu dengan API key izin sempit. Baca katalog, stok, pesanan, dan ringkasan. Usul aksi masuk antrean persetujuan, tidak pernah dieksekusi langsung. Harga lantai, modal, alamat, dan data pribadi tidak dibuka.</p>
        <div class="mt-4 space-y-2 font-mono text-xs text-lp-deep">
            <p>GET /api/v1/toko-saya/katalog</p><p>GET /api/v1/toko-saya/stok</p>
            <p>GET /api/v1/toko-saya/pesanan</p><p>GET /api/v1/toko-saya/ringkasan</p>
            <p>POST /api/v1/toko-saya/usul</p><p>POST /api/mcp</p>
        </div>
        <p class="mt-3 text-xs text-slate-500">Header: <span class="font-mono">Authorization: Bearer API_KEY</span>. MCP tools: katalog_baca, stok_baca, pesanan_baca, ringkasan_toko, usul_aksi.</p>
        @if(session('api_key_baru'))
            <div class="mt-4 rounded-2xl bg-lp-deep p-4 text-white"><p class="text-xs font-bold">API key baru, salin sekarang, hanya tampil sekali</p>
            <p class="mt-1 break-all font-mono text-sm">{{ session('api_key_baru') }}</p></div>
        @endif
        @if($pemilik ?? false)
            <form method="POST" action="/developers/api-key" class="mt-5 space-y-3">@csrf
                <input name="nama" required maxlength="80" placeholder="Nama agen, contoh Agen Toko Saya" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                <div class="flex flex-wrap gap-2">@foreach($izinApi as $izin)
                    <label class="rounded-full border border-slate-300 px-3 py-1.5 text-xs font-semibold"><input type="checkbox" name="izin[]" value="{{ $izin }}" checked> {{ $izin }}</label>
                @endforeach</div>
                <button class="rounded-full bg-lp-primary px-5 py-2.5 text-sm font-bold text-white">Buat API key</button>
            </form>
            <div class="mt-5 space-y-2">@forelse($apiKeys as $key)
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-slate-200 p-3 text-sm">
                    <span><b>{{ $key->nama }}</b> <span class="font-mono text-xs text-slate-500">{{ $key->prefix }}...</span><br>
                    <span class="text-xs text-slate-500">{{ $key->dicabut_pada ? 'Dicabut' : 'Aktif' }} · {{ implode(', ', $key->izin ?? []) }} · terakhir {{ $key->terakhir_dipakai_pada?->diffForHumans() ?? 'belum dipakai' }}</span></span>
                    @unless($key->dicabut_pada)<form method="POST" action="/developers/api-key/{{ $key->id }}/cabut">@csrf
                    <button class="rounded-full border border-lp-primary px-4 py-1.5 text-xs font-bold text-lp-deep">Cabut</button></form>@endunless
                </div>@empty<p class="text-sm text-slate-500">Belum ada API key.</p>@endforelse
            </div>
        @else
            <p class="mt-4 rounded-2xl bg-lp-sky/15 p-3 text-sm text-lp-deep">Masuk sebagai pemilik toko untuk membuat dan mencabut API key di menu ini.</p>
        @endif
    </div>
    <p class="mt-4 text-xs text-slate-400">Negosiasi dan pembuatan pesanan tidak dibuka lewat API. Keduanya hanya berjalan lewat agen di etalase, di dalam pagar pemilik, dengan persetujuan manusia untuk hal sensitif.</p>
</div>
@endsection
