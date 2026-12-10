@extends('layouts.shop')
@section('content')
<p class="font-display text-lg font-semibold text-slate-900">Daftar akun LapakPilot</p>
<p class="mt-1 text-sm text-slate-500">Pilih dulu kamu mau memakai LapakPilot sebagai apa. Keduanya gratis dan bisa langsung dipakai.</p>
@if ($errors->any())
    <div class="mt-3 rounded-lg border border-lp-deep/40 bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep" role="alert">{{ $errors->first() }}</div>
@endif
<form method="POST" action="/daftar" class="mt-4 space-y-3">
    @csrf
    <div class="grid grid-cols-2 gap-3" role="radiogroup" aria-label="Daftar sebagai">
        <label class="cursor-pointer">
            <input type="radio" name="role" value="pengusaha" class="peer sr-only" {{ old('role', $peran) === 'pengusaha' ? 'checked' : '' }} onchange="document.getElementById('kolom-toko').classList.toggle('hidden', !this.checked)">
            <span class="block h-full rounded-xl border border-slate-300 p-3 peer-checked:border-lp-primary peer-checked:bg-lp-sky/15">
                <span class="font-display block text-sm font-semibold text-slate-900">Pengusaha</span>
                <span class="mt-0.5 block text-xs leading-snug text-slate-500">Punya toko online. Tokomu dibuatkan agen AI dengan pagar aman.</span>
            </span>
        </label>
        <label class="cursor-pointer">
            <input type="radio" name="role" value="pembeli" class="peer sr-only" {{ old('role', $peran) === 'pembeli' ? 'checked' : '' }} onchange="document.getElementById('kolom-toko').classList.add('hidden')">
            <span class="block h-full rounded-xl border border-slate-300 p-3 peer-checked:border-lp-primary peer-checked:bg-lp-sky/15">
                <span class="font-display block text-sm font-semibold text-slate-900">Pembeli</span>
                <span class="mt-0.5 block text-xs leading-snug text-slate-500">Belanja dari banyak toko. Chat, pesanan, dan notifikasi tercatat di akunmu.</span>
            </span>
        </label>
    </div>
    <label class="block">
        <span class="text-sm font-medium">Nama kamu</span>
        <input name="name" required value="{{ old('name') }}" placeholder="Nama lengkap" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </label>
    <label class="block">
        <span class="text-sm font-medium">Email</span>
        <input type="email" name="email" required value="{{ old('email') }}" placeholder="nama@email.com" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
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
    <div id="kolom-toko" class="space-y-3 {{ old('role', $peran) === 'pengusaha' ? '' : 'hidden' }}">
        <label class="block">
            <span class="text-sm font-medium">Nama toko</span>
            <input name="store_name" value="{{ old('store_name') }}" placeholder="Misalnya: Toko Ayu" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="block">
            <span class="text-sm font-medium">Kota</span>
            <input name="city" value="{{ old('city') }}" placeholder="Misalnya: Semarang" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </label>
        <p class="text-xs text-slate-400">Toko langsung dibuat dengan Pagar Agen bawaan yang aman. Harga lantai dan aturan lain bisa diubah kapan pun di Pagar Agen.</p>
    </div>
    <button class="btn-press w-full rounded-lg bg-lp-primary px-4 py-2.5 font-semibold text-white hover:bg-lp-deep">Buat Akun Saya</button>
</form>
<p class="mt-4 text-center text-sm text-slate-500">Sudah punya akun? <a href="/masuk" class="font-semibold text-lp-primary hover:underline">Masuk di sini</a></p>
@endsection
