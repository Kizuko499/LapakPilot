@extends('layouts.shop')
@section('content')
<p class="font-display text-lg font-semibold text-slate-900">Masuk Penjual</p>
<p class="mt-1 text-sm text-slate-500">Konsol hanya untuk pemilik toko. Masuk untuk mengelola katalog, Pagar Agen, dan antrean persetujuan tokomu.</p>
@if (session('gagal'))
    <div class="mt-3 rounded-lg border border-lp-deep/40 bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep" role="alert">{{ session('gagal') }}</div>
@endif
@if ($errors->any())
    <div class="mt-3 rounded-lg border border-lp-deep/40 bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep" role="alert">{{ $errors->first() }}</div>
@endif
<form method="POST" action="/konsol/login" class="mt-4 space-y-3">
    @csrf
    <label class="block">
        <span class="text-sm font-medium">Email penjual</span>
        <input type="email" name="email" required value="{{ old('email') }}" placeholder="pemilik@tokoku.id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </label>
    <label class="block">
        <span class="text-sm font-medium">Kata sandi</span>
        <input type="password" name="password" required placeholder="Kata sandimu" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </label>
    <label class="flex items-center gap-2 text-sm text-slate-500">
        <input type="checkbox" name="remember" value="1" class="rounded border-slate-300"> Ingat saya
    </label>
    <button class="btn-press w-full rounded-lg bg-lp-primary px-4 py-2.5 font-semibold text-white hover:bg-lp-deep">Masuk ke Konsol</button>
</form>
<form method="POST" action="/konsol/login/demo" class="mt-3">
    @csrf
    <button class="btn-press w-full rounded-lg border border-lp-primary px-4 py-2.5 font-semibold text-lp-primary">Masuk sebagai Demo Pemilik</button>
</form>
<p class="mt-2 text-center text-xs text-slate-400">Satu klik masuk ke konsol toko contoh KicksHub Semarang, tanpa mengetik kredensial. Kredensial manual demo: pemilik@berkahsneakers.id / password.</p>
<p class="mt-4 text-center text-sm text-slate-500">Belum punya toko? <a href="/toko/daftar" class="font-semibold text-lp-primary hover:underline">Daftar dulu sebagai pembeli</a>, lalu buka toko dari menu Akun. Pembeli masuk di <a href="/toko/masuk" class="font-semibold text-lp-primary hover:underline">halaman pembeli</a>.</p>
@endsection
