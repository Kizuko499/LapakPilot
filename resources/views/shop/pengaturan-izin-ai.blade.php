@extends('layouts.shop')
@section('content')
@php
    $ikon = [
        'ai_cari_produk' => 'M11 5a6 6 0 104.2 10.2L20 20M11 8v3l2 2',
        'ai_riwayat_pesanan' => 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h6M9 17h6',
        'ai_rekomendasi_personal' => 'M12 3l1.8 4.6L18 9l-4.2 1.4L12 15l-1.8-4.6L6 9l4.2-1.4zM19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z',
        'ai_alamat_ongkir' => 'M12 21s7-5.5 7-11a7 7 0 10-14 0c0 5.5 7 11 7 11zM12 13a3 3 0 100-6 3 3 0 000 6z',
        'ai_keranjang' => 'M3 4h2l2.4 11.2a1.5 1.5 0 001.5 1.2h7.9a1.5 1.5 0 001.5-1.2L20 8H6M9.5 20h.01M17 20h.01',
        'ai_nego' => 'M7 7h.01M7 3h5c.5 0 1 .2 1.4.6l7 7a2 2 0 010 2.8l-5 5a2 2 0 01-2.8 0l-7-7A2 2 0 013 10V5c0-1.1.9-2 2-2h2z',
        'ai_peringatan_harga' => 'M6 16v-4a6 6 0 1112 0v4l1 3H5zM10.3 21a1.9 1.9 0 003.4 0',
        'ai_bandingkan_produk' => 'M8 3v18M8 3L5 6M8 3l3 3M16 21V3M16 21l3-3M16 21l-3-3',
        'ai_paket_hemat' => 'M21 8l-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5M12 13v8',
        'ai_baca_ulasan' => 'M12 3l2.7 5.6 6.1.8-4.5 4.2 1.1 6-5.4-3-5.4 3 1.1-6L3.2 9.4l6.1-.8z',
        'ai_ingatkan_ulasan' => 'M12 20s-7-4.3-9-9a5 5 0 019-3 5 5 0 019 3c-2 4.7-9 9-9 9zM9 12h6M12 9v6',
        'ai_ringkasan_checkout' => 'M5 3h14v18l-2.3-1.6L14.4 21l-2.4-1.6L9.6 21l-2.3-1.6L5 21zM9 8h6M9 12h6',
        'ai_wishlist' => 'M12 20s-7-4.3-9-9a5 5 0 019-3 5 5 0 019 3c-2 4.7-9 9-9 9z',
        'ai_kupon_promo' => 'M3 9V7a2 2 0 012-2h14a2 2 0 012 2v2a3 3 0 000 6v2a2 2 0 01-2 2H5a2 2 0 01-2-2v-2a3 3 0 000-6zM13 5v2M13 11v2M13 17v2',
        'ai_batal_pesanan' => 'M12 21a9 9 0 100-18 9 9 0 000 18zM9 9l6 6M15 9l-6 6',
        'ai_mode_hemat' => 'M12 3v18M7 7c0-1.7 2.2-3 5-3s5 1.3 5 3-2.2 3-5 3-5 1.3-5 3 2.2 3 5 3 5-1.3 5-3',
        'ai_beli_ulang' => 'M4 9a8 8 0 0114-3l2 2M20 15a8 8 0 01-14 3l-2-2M20 4v4h-4M4 20v-4h4',
        'ai_cari_foto' => 'M4 8h3l2-3h6l2 3h3v11H4zM12 17a3.5 3.5 0 100-7 3.5 3.5 0 000 7z',
    ];
    $penjualIzin = $user?->penjual();
    $mode = [
        ['tertentu', 'Minta izin untuk aksi tertentu', 'Bila meminta persetujuan di chat sebelum aksi yang mengubah data, seperti memasukkan ke keranjang, mengelola wishlist, memakai kupon, memulai nego, menyimpan peringatan harga, dan membatalkan pesanan.'],
        ['selalu', 'Selalu minta izin', 'Bila meminta persetujuan di chat sebelum setiap aksi, termasuk mencari produk dan membaca riwayat pesananmu.'],
    ];
@endphp
<div class="mx-auto max-w-2xl">
@include('partials.tombol-kembali', ['href' => '/toko/pengaturan', 'label' => 'Pengaturan'])
<p class="font-display mt-2 text-xl font-semibold text-lp-ink">Izin Asisten AI</p>
<p class="mt-1 text-sm leading-relaxed text-slate-500">{{ $penjualIzin
    ? 'Satu tempat untuk semua izin Asisten Nara di tokomu. Saklar yang mati ditegakkan server, bukan hanya disembunyikan di layar.'
    : 'Satu tempat untuk Asisten Bila dan semua izin kemampuan belanja akunmu. Saklar yang mati membuat Bila menolak sopan dan tidak menjalankan kemampuan itu. Harga dan stok selalu dari server, batas harga terendah toko tidak pernah dibuka.' }}</p>

<form method="POST" action="{{ $penjualIzin ? '/toko/pengaturan/profil/nara' : '/toko/pengaturan/izin-ai/simpan' }}" data-izin-asisten-form>
@csrf
@include('partials.batasan-nara-profil', ['konteksNara' => 'izin-ai'])

@unless ($penjualIzin)
<style>.lp-mode-izin:has(input:checked){background:rgb(125 211 252/.12)}.lp-mode-izin .lp-mode-cek{display:none}.lp-mode-izin:has(input:checked) .lp-mode-cek{display:flex}</style>
<p class="font-display mt-6 text-base font-semibold text-lp-ink">Cara Bila meminta izin</p>
<div class="mt-2 overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm shadow-slate-100">
    @foreach ($mode as [$nilai, $judul, $sub])
        <label class="lp-mode-izin flex cursor-pointer items-start gap-4 px-5 py-4 {{ $loop->first ? '' : 'border-t border-slate-100' }}">
            <input type="radio" name="ai_mode_izin" value="{{ $nilai }}" class="peer sr-only" @checked($pref['ai_mode_izin'] === $nilai)>
            <span class="min-w-0 flex-1 leading-tight">
                <span class="block font-semibold text-lp-ink">{{ $judul }}</span>
                <span class="mt-0.5 block text-[13px] leading-relaxed text-slate-500">{{ $sub }}</span>
            </span>
            <span class="lp-mode-cek mt-0.5 h-6 w-6 shrink-0 items-center justify-center rounded-full bg-lp-primary text-sm font-bold text-white" aria-hidden="true">✓</span>
        </label>
    @endforeach
</div>

@foreach ([false => 'Membaca dan mencari', true => 'Mengubah data, selalu minta izin di mode tertentu'] as $mengubah => $judulGrup)
    <p class="font-display mt-6 text-base font-semibold text-lp-ink">{{ $judulGrup }}</p>
    <div class="mt-2 divide-y divide-slate-100 rounded-3xl border border-slate-200/80 bg-white px-5 shadow-sm shadow-slate-100">
        @foreach ($kemampuan as $kunci => [$judul, $sub, $ubahData])
            @if ($ubahData == $mengubah)
                <label class="flex cursor-pointer items-center gap-4 py-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-lp-sky/15">
                        <svg class="h-5 w-5 text-lp-deep" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikon[$kunci] ?? $ikon['ai_cari_produk'] }}"/></svg>
                    </span>
                    <span class="min-w-0 flex-1 leading-tight">
                        <span class="block font-semibold text-lp-ink">{{ $judul }}</span>
                        <span class="mt-0.5 block text-[13px] leading-relaxed text-slate-500">{{ $sub }}</span>
                    </span>
                    <input type="hidden" name="{{ $kunci }}" value="0">
                    <input type="checkbox" name="{{ $kunci }}" value="1" role="switch" aria-label="{{ $judul }}"
                        class="nara-batas-saklar" @checked($pref[$kunci])>
                </label>
            @endif
        @endforeach
    </div>
@endforeach
@endunless

<button class="btn-press mt-5 block w-full rounded-2xl bg-lp-primary px-4 py-3 text-center text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">
    {{ $penjualIzin ? 'Simpan Asisten Nara' : 'Simpan Izin Asisten AI' }}
</button>
</form>

@if ($penjualIzin)
<a href="/pengaturan-nara?tab=lanjutan" class="btn-press mt-3 block rounded-2xl border border-lp-primary/40 bg-lp-sky/10 px-4 py-3 text-center text-sm font-semibold text-lp-deep">Buka Pengaturan Nara terpadu, pagar, margin, dan pemasok</a>
@else
<a href="/toko/asisten" class="btn-press mt-3 block rounded-2xl border border-lp-primary/40 bg-lp-sky/10 px-4 py-3 text-center text-sm font-semibold text-lp-deep">Buka Asisten Bila</a>
@endif
<p class="mt-3 pb-2 text-center text-xs leading-relaxed text-slate-400">Semua pilihan di halaman ini tersimpan sekali dan langsung berlaku berikutnya.</p>
</div>
@endsection
