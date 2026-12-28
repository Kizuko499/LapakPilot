@extends('layouts.shop')
@section('content')
<div class="mx-auto max-w-2xl">
    <p class="flex items-center gap-2 font-display text-xl font-semibold text-lp-ink">@include('partials.ikon-pengaturan', ['nama' => 'bantuan', 'class' => 'h-9 w-9'])Bantuan</p>
    <p class="mt-1 text-sm text-slate-500">Pintasan ke panduan dan tempat menyelesaikan masalah belanjamu.</p>
    <div class="mt-4 space-y-3">
        @foreach ([
            ['/cara-pakai', 'Cara Pakai', 'Panduan nego, checkout harga deal, dan Asisten Belanja.'],
            ['/toko/asisten', 'Tanya Asisten Belanja', 'Cari produk, cek status pesanan, dan minta rekomendasi.'],
            ['/toko/pesanan', 'Pesanan Saya', 'Lacak, bayar, batalkan, dan beri ulasan pesananmu.'],
            ['/toko/kupon', 'Kupon Promo', 'Lihat kupon aktif dari toko untuk dipakai saat checkout.'],
            ['/toko/pengaturan/keamanan', 'Keamanan Akun', 'Kata sandi, verifikasi dua langkah, email, dan nomor.'],
            ['/banding', 'Banding Moderasi', 'Ajukan banding bila toko, produk, atau akunmu ditindak admin platform.'],
            ['/toko/pengaturan/izin-ai', 'Izin Asisten AI', 'Atur apa saja yang boleh dilakukan asisten untuk akunmu.'],
        ] as [$url, $judul, $ket])
            <a href="{{ $url }}" class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 kartu-tautan">
                <span class="min-w-0 flex-1">
                    <span class="block font-display text-sm font-semibold text-lp-ink">{{ $judul }}</span>
                    <span class="mt-0.5 block text-xs text-slate-500">{{ $ket }}</span>
                </span>
                <span aria-hidden="true" class="shrink-0 text-slate-300">@include('partials.ikon-dropdown', ['nama' => 'kanan', 'kelas' => 'ikon-chevron-tautan'])</span>
            </a>
        @endforeach
    </div>
</div>
@endsection
