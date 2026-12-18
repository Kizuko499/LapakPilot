@extends('layouts.shop')
@section('content')
<div class="mx-auto max-w-2xl">
@include('partials.tombol-kembali', ['href' => '/toko/pengaturan', 'label' => 'Pengaturan'])
<p class="font-display mt-2 text-xl font-semibold text-lp-ink">Bahasa</p>
<form method="POST" action="/toko/pengaturan/bahasa" class="mt-4">
    @csrf
    <div class="space-y-3">
        <label class="flex cursor-pointer items-center gap-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100 has-checked:border-lp-primary has-checked:bg-lp-sky/10">
            <span class="flex-1"><span class="block font-semibold text-lp-ink">Bahasa Indonesia</span><span class="text-[13px] text-slate-500">Bahasa utama LapakPilot</span></span>
            <input type="radio" name="bahasa" value="id" @checked($pref['bahasa'] === 'id') class="h-5 w-5 accent-lp-primary">
        </label>
        <label class="flex cursor-pointer items-center gap-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100 has-checked:border-lp-primary has-checked:bg-lp-sky/10">
            <span class="flex-1"><span class="block font-semibold text-lp-ink">English (US)</span><span class="text-[13px] text-slate-500">Main menus in English</span></span>
            <input type="radio" name="bahasa" value="en" @checked($pref['bahasa'] === 'en') class="h-5 w-5 accent-lp-primary">
        </label>
    </div>
    <p class="mt-2 text-xs leading-relaxed text-slate-400">Pilihan bahasa menerjemahkan menu utama aplikasi. Isi toko, chat agen, dan dokumen tetap Bahasa Indonesia.</p>
    <button class="btn-press mt-6 w-full rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-3 text-sm font-semibold text-white">Simpan</button>
</form>
</div>
@endsection
