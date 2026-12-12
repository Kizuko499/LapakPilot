@extends('layouts.shop')
@section('content')
<p class="font-display text-lg font-semibold text-lp-ink">Masuk Pembeli</p>
<p class="mt-1 text-sm text-slate-500">Masuk dengan email atau nomor WhatsApp yang terdaftar. Pesanan, chat nego, dan notifikasi akan terikat ke akunmu.</p>
@if ($errors->any())
    <div class="mt-3 rounded-lg border border-lp-deep/40 bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep" role="alert">{{ $errors->first() }}</div>
@endif
<form method="POST" action="/toko/masuk" class="mt-4 space-y-3">
    @csrf
    <label class="block">
        <span class="text-sm font-medium">Email atau nomor WhatsApp</span>
        <input name="identitas" required value="{{ old('identitas') }}" placeholder="nama@email.com atau 0812xxxxxxx" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </label>
    <label class="block">
        <span class="text-sm font-medium">Kata sandi</span>
        <input type="password" name="password" required placeholder="Kata sandimu" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </label>
    <label class="flex items-center gap-2 text-sm text-slate-500">
        <input type="checkbox" name="remember" value="1" class="rounded border-slate-300"> Ingat saya
    </label>
    <button class="btn-press w-full rounded-lg bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-2.5 font-semibold text-white hover:bg-lp-deep">Masuk</button>
</form>
<form method="POST" action="/toko/masuk/demo" class="mt-3">
    @csrf
    <button class="btn-press w-full rounded-lg border border-lp-primary px-4 py-2.5 font-semibold text-lp-deep">Masuk Demo Pembeli</button>
</form>
<p class="mt-2 text-center text-xs text-slate-400">Satu klik masuk sebagai Rani, pembeli contoh dengan riwayat pesanan dan chat. Kredensial manual demo: pembeli@contoh.id / password.</p>
<p class="mt-4 text-center text-sm text-slate-500">Belum punya akun? <a href="/toko/daftar" class="font-semibold text-lp-deep hover:underline">Daftar sebagai pembeli</a>. Tanpa akun pun kamu tetap bisa belanja dan chat agen sebagai tamu dari halaman produk.</p>
<p class="mt-2 text-center text-sm text-slate-500">Pemilik toko? <a href="/konsol/login" class="font-semibold text-lp-deep hover:underline">Masuk Penjual</a></p>
@endsection
