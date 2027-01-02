@extends('layouts.console')
@section('content')
<div class="mx-auto max-w-md">
    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm shadow-slate-100">
        <h1 class="font-display text-xl font-bold text-lp-deep">Verifikasi kata sandi lagi</h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-500">
            Aksi sensitif{{ !empty($pending['label']) ? ' (' . $pending['label'] . ')' : '' }} wajib dibuktikan dengan kata sandi akun ini.
            Verifikasi berlaku 10 menit. Isian form sebelumnya tersimpan dan bisa dikirim ulang sesudah verifikasi.
        </p>
        @if(session('gagal'))<p class="mt-3 rounded-2xl bg-lp-sky/15 p-3 text-sm text-lp-deep">{{ session('gagal') }}</p>@endif
        <form method="POST" action="/verifikasi-segar" class="mt-5 space-y-4">
            @csrf
            <label class="block">
                <span class="text-sm font-semibold text-slate-800">Kata sandi akun</span>
                <input type="password" name="sandi" required autocomplete="current-password"
                    class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm outline-none focus:border-lp-primary focus:bg-white">
                @error('sandi')<span class="mt-1 block text-sm text-lp-deep">{{ $message }}</span>@enderror
            </label>
            @if($duaFaktor ?? false)
            <label class="block">
                <span class="text-sm font-semibold text-slate-800">Kode verifikasi dua langkah</span>
                <input type="text" name="kode_2fa" required autocomplete="one-time-code" inputmode="numeric"
                    class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm outline-none focus:border-lp-primary focus:bg-white">
            </label>
            @endif
            <button class="w-full rounded-full bg-lp-primary px-5 py-3 text-sm font-bold text-white">Verifikasi dan lanjutkan</button>
        </form>
        <a href="/konsol" class="mt-4 inline-block text-sm font-semibold text-lp-primary underline">Batal, kembali ke konsol</a>
    </div>
</div>
@endsection
