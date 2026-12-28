@extends('layouts.shop')
@section('content')
<div class="mx-auto grid w-full max-w-4xl items-center gap-8 pt-6 md:pt-12 lg:grid-cols-2">
    {{-- Sisi ilustrasi desktop pola halaman daftar marketplace --}}
    <div class="hidden text-center lg:block">
        @include('partials.ilustrasi-register')
        <p class="font-display mt-6 text-2xl font-bold text-lp-ink">Jual Beli Mudah, Nego Dibantu Agen</p>
        <p class="mx-auto mt-2 max-w-sm text-sm leading-relaxed text-slate-500">Satu akun untuk semua toko LapakPilot. Tawar harga ke agen AI toko, agen membalas saat itu juga di dalam pagar pemiliknya.</p>
    </div>
    <div class="mx-auto w-full max-w-md rounded-3xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
        <p class="font-display text-center text-xl font-bold text-lp-ink">{{ ($peran ?? 'pembeli') === 'penjual' ? 'Daftar Penjual' : 'Daftar Pembeli' }}</p>
        <p class="mt-1 text-center text-sm text-slate-500">Sudah punya akun LapakPilot? <a href="/toko/masuk" class="font-semibold text-lp-deep hover:underline">Masuk</a></p>
        <div class="mt-5 grid grid-cols-2 rounded-full bg-lp-bg p-1 text-sm font-semibold">
            <a href="/toko/daftar" class="rounded-full py-2 text-center {{ ($peran ?? 'pembeli') === 'pembeli' ? 'bg-white text-lp-deep shadow-sm' : 'text-slate-500' }}">Pembeli</a>
            <a href="/toko/daftar?peran=penjual" class="rounded-full py-2 text-center {{ ($peran ?? 'pembeli') === 'penjual' ? 'bg-white text-lp-deep shadow-sm' : 'text-slate-500' }}">Penjual</a>
        </div>
        @if (($peran ?? 'pembeli') === 'penjual')
            <p class="mt-3 rounded-xl bg-lp-sky/15 px-3.5 py-2.5 text-[13px] leading-snug text-lp-deep">Daftar sebagai penjual: sesudah akun jadi kamu langsung diarahkan membuka tokomu, lengkap dengan Nara dan Pagar Nara bawaan.</p>
        @endif
@if ($errors->any())
    <div class="mt-3 rounded-lg border border-lp-deep/40 bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep" role="alert">{{ $errors->first() }}</div>
@endif
<form method="POST" action="/toko/daftar" class="mt-5 space-y-3.5">
    @csrf
            <input type="hidden" name="peran" value="{{ $peran ?? 'pembeli' }}">
    <label class="block">
        <span class="text-sm font-medium text-lp-ink">Nama kamu</span>
        <input name="name" required autocomplete="name" value="{{ old('name') }}" placeholder="Nama lengkap" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
    </label>
    <label class="block">
        <span class="text-sm font-medium text-lp-ink">Email</span>
        <input type="email" name="email" required autocomplete="email" inputmode="email" autocapitalize="none" value="{{ old('email') }}" placeholder="nama@email.com" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
    </label>
    <label class="block">
        <span class="text-sm font-medium text-lp-ink">Nomor WhatsApp (opsional)</span>
        <input type="tel" name="phone" autocomplete="tel" inputmode="tel" value="{{ old('phone') }}" placeholder="0812xxxxxxx, bisa dipakai untuk masuk" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
    </label>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <label class="block">
            <span class="text-sm font-medium text-lp-ink">Kata sandi</span>
            <input type="password" name="password" required minlength="10" autocomplete="new-password" placeholder="Minimal 10 karakter dan ada angka" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
        </label>
        <label class="block">
            <span class="text-sm font-medium text-lp-ink">Ulangi kata sandi</span>
            <input type="password" name="password_confirmation" required minlength="10" autocomplete="new-password" placeholder="Ketik lagi" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
        </label>
    </div>
    <button class="btn-press w-full rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-3 font-semibold text-white">{{ ($peran ?? 'pembeli') === 'penjual' ? 'Daftar dan Buka Toko' : 'Buat Akun Pembeli' }}</button>
</form>
        <p class="mt-4 text-center text-xs leading-relaxed text-slate-400">Dengan mendaftar, kamu menyetujui <a href="/toko/syarat" class="font-semibold text-lp-deep hover:underline">Syarat dan Ketentuan</a> serta <a href="/toko/pemberitahuan-privasi" class="font-semibold text-lp-deep hover:underline">Pemberitahuan Privasi</a> LapakPilot.</p>
    </div>
</div>
<p class="mt-5 text-center text-sm text-slate-500">Mau jualan? Sesudah punya akun pembeli, buka tokomu sendiri dari menu Akun lewat tombol Buka Toko.</p>
@endsection
