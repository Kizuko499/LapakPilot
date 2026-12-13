@extends('layouts.shop')
@section('content')
<div class="flex items-center gap-3">
    @include('partials.tombol-kembali', ['href' => '/toko/pengaturan', 'label' => 'Pengaturan'])
    <a href="/toko/pengaturan/profil" class="ml-auto text-sm font-semibold text-lp-deep">Ubah alamat</a>
</div>
<p class="font-display mt-2 text-xl font-semibold text-lp-ink">Daftar alamat</p>
@auth
    @if ($user->address)
    <div class="mt-4 rounded-2xl border border-lp-primary bg-lp-sky/10 p-4">
        <p class="flex items-center gap-2 text-sm font-semibold text-lp-ink">Alamat utama
            <span class="rounded-md bg-white px-2 py-0.5 text-[11px] font-semibold text-lp-deep">Utama</span>
            <svg class="ml-auto h-5 w-5 text-lp-deep" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        </p>
        <p class="font-display mt-2 font-semibold text-lp-ink">{{ $user->name }}</p>
        @if ($user->phone)<p class="tnum text-sm text-slate-600">{{ $user->phone }}</p>@endif
        <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $user->address }}@if ($user->city), {{ $user->city }}@endif</p>
        <p class="mt-2 inline-flex items-center gap-1 text-[13px] font-semibold text-lp-deep">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.5 7-11a7 7 0 10-14 0c0 5.5 7 11 7 11zM12 13a3 3 0 100-6 3 3 0 000 6z"/></svg>
            Kota terdeteksi untuk ongkir otomatis
        </p>
        <a href="/toko/pengaturan/profil" class="btn-press mt-3 block rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-center text-sm font-semibold text-slate-600">Ubah alamat</a>
    </div>
    <p class="mt-3 text-xs text-slate-400">LapakPilot menyimpan satu alamat utama dari profilmu. Alamat ini terisi otomatis saat checkout.</p>
    @else
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center">
        <p class="font-display font-semibold text-lp-ink">Belum ada alamat tersimpan</p>
        <p class="mx-auto mt-1 max-w-xs text-sm text-slate-500">Isi alamat dan kotamu di profil supaya checkout terisi otomatis dan ongkir terdeteksi.</p>
        <a href="/toko/pengaturan/profil" class="btn-press mt-4 inline-block rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-5 py-2.5 text-sm font-semibold text-white">Isi alamat</a>
    </div>
    @endif
@else
<div class="mt-6 rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center">
    <p class="font-display font-semibold text-lp-ink">Masuk dulu untuk menyimpan alamat</p>
    <p class="mx-auto mt-1 max-w-xs text-sm text-slate-500">Sebagai tamu, alamat diisi manual setiap checkout.</p>
    <a href="/toko/masuk" class="btn-press mt-4 inline-block rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-5 py-2.5 text-sm font-semibold text-white">Masuk</a>
</div>
@endauth
@endsection
