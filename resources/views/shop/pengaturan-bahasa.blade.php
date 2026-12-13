@extends('layouts.shop')
@section('content')
@include('partials.tombol-kembali', ['href' => '/toko/pengaturan', 'label' => 'Pengaturan'])
<p class="font-display mt-2 text-xl font-semibold text-lp-ink">Bahasa</p>
<form method="POST" action="/toko/pengaturan/bahasa" class="mt-4">
    @csrf
    <div class="divide-y divide-slate-100">
        <label class="flex cursor-pointer items-center gap-4 py-4">
            <span class="flex-1 font-semibold text-lp-ink">Bahasa Indonesia</span>
            <input type="radio" name="bahasa" value="id" @checked($pref['bahasa'] === 'id') class="h-5 w-5 accent-lp-primary">
        </label>
        <label class="flex cursor-pointer items-center gap-4 py-4">
            <span class="flex-1 font-semibold text-lp-ink">English (US)</span>
            <input type="radio" name="bahasa" value="en" @checked($pref['bahasa'] === 'en') class="h-5 w-5 accent-lp-primary">
        </label>
    </div>
    <p class="mt-2 text-xs leading-relaxed text-slate-400">Pilihan bahasa menerjemahkan menu utama aplikasi. Isi toko, chat agen, dan dokumen tetap Bahasa Indonesia.</p>
    <button class="btn-press mt-6 w-full rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-3 text-sm font-semibold text-white">Simpan</button>
</form>
@endsection
