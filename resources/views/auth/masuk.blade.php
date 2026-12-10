@extends('layouts.shop')
@section('content')
<p class="font-display text-lg font-semibold text-slate-900">Masuk ke LapakPilot</p>
<p class="mt-1 text-sm text-slate-500">Pemilik toko langsung ke konsolnya. Pembeli langsung belanja dengan namanya tersimpan.</p>
@if ($errors->any())
    <div class="mt-3 rounded-lg border border-lp-deep/40 bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep" role="alert">{{ $errors->first() }}</div>
@endif
<form method="POST" action="/masuk" class="mt-4 space-y-3">
    @csrf
    <label class="block">
        <span class="text-sm font-medium">Email</span>
        <input type="email" name="email" required value="{{ old('email') }}" placeholder="nama@email.com" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </label>
    <label class="block">
        <span class="text-sm font-medium">Kata sandi</span>
        <input type="password" name="password" required placeholder="Kata sandimu" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </label>
    <label class="flex items-center gap-2 text-sm text-slate-500">
        <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded">
        Ingat saya di perangkat ini
    </label>
    <button class="btn-press w-full rounded-lg bg-lp-primary px-4 py-2.5 font-semibold text-white hover:bg-lp-deep">Masuk</button>
</form>
<p class="mt-4 text-center text-sm text-slate-500">Belum punya akun? <a href="/daftar" class="font-semibold text-lp-primary hover:underline">Daftar sebagai pembeli atau pengusaha</a></p>
<p class="mt-2 text-center text-xs text-slate-400">Tanpa akun pun kamu tetap bisa melihat konsol toko demo KicksHub Semarang lewat tautan Konsol Pemilik di etalase.</p>
@endsection
