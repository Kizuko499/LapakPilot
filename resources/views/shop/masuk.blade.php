@extends('layouts.shop')
@section('content')
<div class="mx-auto grid w-full max-w-4xl items-center gap-8 pt-6 md:pt-12 lg:grid-cols-2"><div class="hidden text-center lg:block">@include('partials.ilustrasi-daftar')<p class="font-display mt-5 text-xl font-bold text-lp-ink">Jual Beli Mudah, Nego Dibantu Agen</p></div><div class="mx-auto w-full max-w-md">
    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
        <div class="flex justify-center">@include('partials.logo')</div>
        <p class="font-display mt-3 text-center text-xl font-bold text-lp-ink">Masuk Pembeli</p>
        <p class="mt-1 text-center text-sm text-slate-500">Pesanan, chat nego, dan notifikasi terikat ke akunmu.</p>
        {{-- Saklar peran: pembeli aktif, penjual polos --}}
        <div class="mt-5 flex rounded-full bg-lp-bg p-1 text-sm font-semibold">
            <span class="flex-1 rounded-full bg-white py-2 text-center text-lp-deep shadow-sm">Pembeli</span>
            <a href="/konsol/login" class="flex-1 rounded-full py-2 text-center text-slate-500 transition hover:text-lp-deep">Penjual</a>
        </div>
        @if ($errors->any())
            <div class="mt-4 rounded-xl border border-lp-deep/40 bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep" role="alert">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="/toko/masuk" class="mt-5 space-y-3.5">
            @csrf
            <label class="block">
                <span class="text-sm font-medium text-lp-ink">Email atau nomor WhatsApp</span>
                <input name="identitas" required value="{{ old('identitas') }}" placeholder="nama@email.com atau 0812xxxxxxx" autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
            </label>
            <label class="block">
                <span class="text-sm font-medium text-lp-ink">Kata sandi</span>
                <input type="password" name="password" required placeholder="Kata sandimu" autocomplete="current-password" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
            </label>
            <label class="flex items-center gap-2 text-sm text-slate-500">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 accent-lp-primary"> Ingat saya
            </label>
            <button class="btn-press w-full rounded-xl bg-lp-primary px-4 py-3 font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Masuk</button>
        </form>
        <div class="my-4 flex items-center gap-3 text-[11px] font-medium tracking-wide text-slate-400">
            <span class="h-px flex-1 bg-slate-200"></span>ATAU<span class="h-px flex-1 bg-slate-200"></span>
        </div>
        <form method="POST" action="/toko/masuk/demo">
            @csrf
            <button class="btn-press w-full rounded-xl border border-lp-primary px-4 py-3 font-semibold text-lp-deep transition hover:bg-lp-sky/15">Masuk Demo Pembeli</button>
        </form>
        <p class="mt-2.5 text-center text-xs leading-relaxed text-slate-400">Satu klik masuk sebagai Rani, pembeli contoh dengan riwayat pesanan dan chat. Kredensial manual demo: pembeli@contoh.id / password.</p>
    </div>
    <p class="mt-4 text-center text-sm text-slate-500">Belum punya akun? <a href="/toko/daftar" class="font-semibold text-lp-deep hover:underline">Daftar sebagai pembeli</a></p>
    <p class="mt-1.5 text-center text-sm text-slate-500">Pemilik toko? <a href="/konsol/login" class="font-semibold text-lp-deep hover:underline">Masuk Penjual</a></p>
</div>
</div>
@endsection
