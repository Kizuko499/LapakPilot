@extends('layouts.shop')
@section('content')
<div class="mx-auto max-w-md py-10">
    <p class="font-display text-xl font-semibold text-lp-ink">Verifikasi dua langkah</p>
    <p class="mt-1 text-sm text-slate-500">Masukkan kode 6 digit dari aplikasi authenticator, atau satu kode pemulihan.</p>
    <form method="POST" action="/toko/masuk/verifikasi" class="mt-5 space-y-3">
        @csrf
        <input name="kode" required autocomplete="one-time-code" inputmode="text" placeholder="123456"
            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-center text-lg tracking-[0.3em] outline-none focus:border-lp-primary">
        @if ($errors->any())<p class="rounded-xl bg-lp-bg px-3 py-2.5 text-sm font-medium text-lp-deep">{{ $errors->first() }}</p>@endif
        <button class="btn-press w-full rounded-xl bg-lp-primary px-4 py-3 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 hover:bg-lp-deep">Verifikasi dan Masuk</button>
    </form>
    <a href="/toko/masuk" class="mt-4 block text-center text-sm font-medium text-lp-deep">Batal, kembali masuk</a>
</div>
@endsection
