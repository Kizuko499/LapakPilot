@extends('layouts.shop')
@section('content')
<p class="font-display text-lg font-semibold text-lp-ink">Daftar Pembeli</p>
<p class="mt-1 text-sm text-slate-500">Satu akun untuk belanja di semua toko LapakPilot. Pesanan dan chat negomu tersimpan rapi dan tidak tertukar dengan pembeli lain.</p>
@if ($errors->any())
    <div class="mt-3 rounded-lg border border-lp-deep/40 bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep" role="alert">{{ $errors->first() }}</div>
@endif
<form method="POST" action="/toko/daftar" class="mt-4 space-y-3">
    @csrf
    <label class="block">
        <span class="text-sm font-medium">Nama kamu</span>
        <input name="name" required value="{{ old('name') }}" placeholder="Nama lengkap" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </label>
    <label class="block">
        <span class="text-sm font-medium">Email</span>
        <input type="email" name="email" required value="{{ old('email') }}" placeholder="nama@email.com" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </label>
    <label class="block">
        <span class="text-sm font-medium">Nomor WhatsApp (opsional)</span>
        <input name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxx, bisa dipakai untuk masuk" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </label>
    <div class="grid grid-cols-2 gap-3">
        <label class="block">
            <span class="text-sm font-medium">Kata sandi</span>
            <input type="password" name="password" required placeholder="Minimal 8 karakter" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="block">
            <span class="text-sm font-medium">Ulangi kata sandi</span>
            <input type="password" name="password_confirmation" required placeholder="Ketik lagi" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </label>
    </div>
    <button class="btn-press w-full rounded-lg bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-2.5 font-semibold text-white hover:bg-lp-deep">Buat Akun Pembeli</button>
</form>
<p class="mt-4 text-center text-sm text-slate-500">Sudah punya akun? <a href="/toko/masuk" class="font-semibold text-lp-deep hover:underline">Masuk di sini</a></p>
<p class="mt-2 text-center text-sm text-slate-500">Mau jualan? Sesudah punya akun pembeli, buka tokomu sendiri dari menu Akun lewat tombol Buka Toko.</p>
@endsection
