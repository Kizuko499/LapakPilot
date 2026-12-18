@extends('layouts.shop')
@section('content')
@php
    $menu = [
        ['/toko/pengaturan/profil', 'Ubah profil', 'Atur identitas dan alamat pengiriman kamu', 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 20c1.5-3.5 4.5-5 8-5s6.5 1.5 8 5'],
        ['/toko/pengaturan/alamat', 'Daftar alamat', 'Atur alamat pengiriman belanjaan', 'M12 21s7-5.5 7-11a7 7 0 10-14 0c0 5.5 7 11 7 11zM12 13a3 3 0 100-6 3 3 0 000 6z'],
        ['/toko/pengaturan/keamanan', 'Keamanan akun', 'Kata sandi dan keamanan masuk akunmu', 'M7 11V8a5 5 0 0110 0v3M5 11h14v10H5zM12 16h.01'],
        ['/toko/pengaturan/bahasa', 'Bahasa', 'Pilih bahasa yang digunakan dalam aplikasi', 'M5 5h9M9.5 3v2c0 4-2.5 7.5-5.5 9M6 8c1.5 3 4.5 5.5 8 6.5M13 21l4.5-10L22 21M14.8 17h5.4'],
        ['/toko/pengaturan/notifikasi', 'Notifikasi', 'Atur segala jenis pesan notifikasi', 'M6 16v-4a6 6 0 1112 0v4l1 3H5zM10.3 21a1.9 1.9 0 003.4 0'],
        ['/toko/pengaturan/privasi', 'Privasi akun', 'Atur penggunaan data pribadimu di LapakPilot', 'M12 21a9 9 0 100-18 9 9 0 000 18zM3 12h18M12 3c2.5 2.6 3.8 5.7 3.8 9S14.5 18.4 12 21c-2.5-2.6-3.8-5.7-3.8-9S9.5 5.6 12 3z'],
    ];
    $seputar = [
        ['/cara-pakai', 'Kenali LapakPilot', 'M4 7l1.5-3h13L20 7M4 7h16M4 7v13h16V7M9 20v-6h6v6'],
        ['/toko/syarat', 'Syarat dan Ketentuan', 'M9 12h6M9 16h4M7 3h7l4 4v14H7zM14 3v4h4'],
        ['/toko/pemberitahuan-privasi', 'Pemberitahuan privasi', 'M12 3l7 3v5c0 4.6-3 7.7-7 9-4-1.3-7-4.4-7-9V6zM9.5 12l2 2 3.5-4'],
        ['/developers', 'API publik untuk pengembang', 'M8 6l-6 6 6 6M16 6l6 6-6 6'],
    ];
@endphp
<div class="mx-auto max-w-2xl">
@include('partials.tombol-kembali', ['href' => '/toko/akun', 'label' => 'Akun'])
<p class="font-display mt-2 text-xl font-semibold text-lp-ink">Pengaturan</p>
<div class="mt-4 divide-y divide-slate-100 rounded-3xl border border-slate-200/80 bg-white px-5 shadow-sm shadow-slate-100">
    @foreach ($menu as [$url, $judul, $sub, $path])
        <a href="{{ $url }}" class="flex items-center gap-4 py-4">
            <svg class="h-7 w-7 shrink-0 text-slate-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
            <span class="min-w-0 flex-1 leading-tight">
                <span class="block font-semibold text-lp-ink">{{ $judul }}</span>
                <span class="mt-0.5 block text-[13px] text-slate-500">{{ $sub }}</span>
            </span>
            <span class="text-slate-300">›</span>
        </a>
    @endforeach
</div>
{{-- Jualan --}}
<p class="font-display mt-6 text-base font-semibold text-lp-ink">Jualan di LapakPilot</p>
<a href="{{ auth()->check() ? '/buka-toko' : '/toko/daftar' }}" class="mt-2 flex items-center gap-4 rounded-3xl border border-lp-primary/40 bg-lp-sky/10 p-5 shadow-sm shadow-slate-100">
    <svg class="h-7 w-7 shrink-0 text-lp-deep" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7l1.5-3h13L20 7M4 7h16M4 7v13h16V7M12 11v6M9 14h6"/></svg>
    <span class="min-w-0 flex-1 leading-tight">
        <span class="block font-semibold text-lp-ink">Buka Toko</span>
        <span class="mt-0.5 block text-[13px] text-slate-500">Jualan sendiri, agen AI melayani pembelimu di dalam pagarmu.</span>
    </span>
    <span class="text-slate-400">›</span>
</a>
{{-- Pengaturan aplikasi --}}
<p class="font-display mt-4 text-base font-semibold text-lp-ink">Pengaturan aplikasi</p>
<div class="mt-2 divide-y divide-slate-100 rounded-3xl border border-slate-200/80 bg-white px-5 shadow-sm shadow-slate-100">
    <div class="flex items-center gap-4 py-4">
        <svg class="h-7 w-7 shrink-0 text-slate-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.6-3 7.7-7 9-4-1.3-7-4.4-7-9V6zM12 8v6M9 11h6"/></svg>
        <span class="min-w-0 flex-1 leading-tight">
            <span class="block font-semibold text-lp-ink">Safe mode</span>
            <span class="mt-0.5 block text-[13px] text-slate-500">Hanya tampilkan produk yang masih berstok.</span>
        </span>
        <form method="POST" action="/toko/pengaturan/saklar">@csrf
            <input type="hidden" name="safe_mode" value="{{ $pref['safe_mode'] ? 0 : 1 }}">
            <button role="switch" aria-checked="{{ $pref['safe_mode'] ? 'true' : 'false' }}" aria-label="Safe mode" class="relative h-8 w-14 shrink-0 rounded-full transition {{ $pref['safe_mode'] ? 'bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep' : 'bg-slate-300' }}">
                <span class="absolute top-1 h-6 w-6 rounded-full bg-white shadow transition-all {{ $pref['safe_mode'] ? 'left-7' : 'left-1' }}"></span>
            </button>
        </form>
    </div>
    <div class="flex items-center gap-4 py-4">
        <svg class="h-7 w-7 shrink-0 text-slate-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 17a5 5 0 100-10 5 5 0 000 10zM12 2v2M12 20v2M2 12h2M20 12h2M4.5 4.5l1.5 1.5M18 18l1.5 1.5M19.5 4.5L18 6M6 18l-1.5 1.5"/></svg>
        <span class="min-w-0 flex-1 leading-tight">
            <span class="block font-semibold text-lp-ink">Mode tampilan</span>
            <span class="mt-0.5 block text-[13px] text-slate-500">Pilih tampilan terang atau gelap untuk seluruh halaman pembeli.</span>
        </span>
        <form method="POST" action="/toko/pengaturan/saklar" class="flex shrink-0 rounded-full border border-slate-300 p-0.5 text-xs font-semibold">@csrf
            <button name="mode_tampilan" value="terang" class="rounded-full px-3 py-1.5 {{ $pref['mode_tampilan'] === 'terang' ? 'bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep text-white' : 'text-slate-500' }}">Terang</button>
            <button name="mode_tampilan" value="gelap" class="rounded-full px-3 py-1.5 {{ $pref['mode_tampilan'] === 'gelap' ? 'bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep text-white' : 'text-slate-500' }}">Gelap</button>
        </form>
    </div>
    <div class="flex items-center gap-4 py-4">
        <svg class="h-7 w-7 shrink-0 text-slate-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M6 21h12M8 21l1-9h6l1 9M10 12V7a2 2 0 014 0v5M5 7h14"/></svg>
        <span class="min-w-0 flex-1 leading-tight">
            <span class="block font-semibold text-lp-ink">Bersihkan cache</span>
            <span class="mt-0.5 block text-[13px] text-slate-500">Solusi cepat untuk atasi masalah aplikasi.</span>
        </span>
        <button id="bersih-cache" class="shrink-0 text-sm font-semibold text-lp-deep">Bersihkan</button>
    </div>
</div>
{{-- Seputar LapakPilot --}}
<p class="font-display mt-4 text-base font-semibold text-lp-ink">Seputar LapakPilot</p>
<div class="mt-2 divide-y divide-slate-100 rounded-3xl border border-slate-200/80 bg-white px-5 shadow-sm shadow-slate-100">
    @foreach ($seputar as [$url, $judul, $path])
        <a href="{{ $url }}" class="flex items-center gap-4 py-4">
            <svg class="h-7 w-7 shrink-0 text-slate-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
            <span class="min-w-0 flex-1 font-semibold text-lp-ink">{{ $judul }}</span>
            <span class="text-slate-300">›</span>
        </a>
    @endforeach
</div>
@auth
    <form method="POST" action="/keluar" class="py-4">@csrf
        <button class="flex items-center gap-4 font-semibold text-lp-ink">
            <svg class="h-7 w-7 text-slate-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M15 4h4v16h-4M10 8l4 4-4 4M14 12H3"/></svg>
            Keluar akun
        </button>
    </form>
@else
    <a href="/toko/masuk" class="flex items-center gap-4 py-4 font-semibold text-lp-ink">
        <svg class="h-7 w-7 text-slate-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M15 4h4v16h-4M10 8l4 4-4 4M14 12H3"/></svg>
        Masuk akun
    </a>
@endauth
<p class="pb-2 text-center text-xs text-slate-400">LapakPilot versi 1.0, demo Liga GDGoC</p>
</div>
<script>
document.getElementById('bersih-cache').addEventListener('click', async function () {
    this.textContent = 'Membersihkan...';
    try {
        if ('caches' in window) {
            const keys = await caches.keys();
            await Promise.all(keys.map(k => caches.delete(k)));
        }
        if ('serviceWorker' in navigator) {
            const regs = await navigator.serviceWorker.getRegistrations();
            await Promise.all(regs.map(r => r.unregister()));
        }
        this.textContent = 'Cache bersih, memuat ulang';
        setTimeout(() => location.reload(), 600);
    } catch (e) {
        this.textContent = 'Gagal, coba lagi';
    }
});
</script>
@endsection
