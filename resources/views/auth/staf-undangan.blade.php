@extends('layouts.shop')
@section('content')
<div class="mx-auto w-full max-w-md pt-6 md:pt-12">
    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
        <div class="flex justify-center">@include('partials.logo')</div>
        @if (! $baris)
            <p class="font-display mt-3 text-center text-xl font-bold text-lp-ink">Undangan tidak berlaku</p>
            <p class="mt-2 text-center text-sm leading-relaxed text-slate-500">Tautan undangan staf ini sudah dipakai, dicabut, atau kedaluwarsa. Minta tautan baru ke pemilik toko, tautan lama tidak bisa dipakai lagi.</p>
            <a href="/konsol/login" class="btn-press mt-5 block w-full rounded-xl bg-lp-primary px-4 py-3 text-center font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Ke halaman masuk konsol</a>
        @else
            <p class="font-display mt-3 text-center text-xl font-bold text-lp-ink">Undangan staf {{ $baris->store->name }}</p>
            <p class="mt-1 text-center text-sm leading-relaxed text-slate-500">Kamu diundang sebagai <b class="text-lp-deep">{{ $baris->peranLabel() }}</b> untuk email <b class="break-all text-lp-deep">{{ $baris->email }}</b>. Aksesmu hanya ke toko ini dan menu yang diizinkan pemilik.</p>
            @if (session('gagal'))
                <div class="mt-4 rounded-xl border border-lp-deep/40 bg-lp-bg px-3 py-2 text-sm font-medium break-words text-lp-deep" role="alert">{{ session('gagal') }}</div>
            @endif
            @if ($errors->any())
                <div class="mt-4 rounded-xl border border-lp-deep/40 bg-lp-bg px-3 py-2 text-sm font-medium break-words text-lp-deep" role="alert">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="/staf/undangan/{{ $token }}" class="mt-5 space-y-3.5">
                @csrf
                @if (! $akunAda)
                    <label class="block">
                        <span class="text-sm font-medium text-lp-ink">Namamu</span>
                        <input type="text" name="name" required maxlength="60" value="{{ old('name') }}" placeholder="Nama staf" autocomplete="name" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                    </label>
                @else
                    <p class="rounded-xl bg-lp-sky/10 px-3 py-2 text-sm leading-relaxed break-words text-slate-600">Email ini sudah punya akun LapakPilot. Masukkan kata sandi akun itu untuk menerima undangan. Sesudah diterima, akun ini menjadi akun staf toko ini.</p>
                @endif
                <label class="block">
                    <span class="text-sm font-medium text-lp-ink">Kata sandi {{ $akunAda ? 'akunmu' : 'baru' }}</span>
                    <input type="password" name="password" required placeholder="{{ $akunAda ? 'Kata sandi akunmu' : 'Minimal 10 karakter, ada angkanya' }}" autocomplete="{{ $akunAda ? 'current-password' : 'new-password' }}" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                </label>
                @if (! $akunAda)
                    <label class="block">
                        <span class="text-sm font-medium text-lp-ink">Ulangi kata sandi</span>
                        <input type="password" name="password_confirmation" required placeholder="Ulangi kata sandi baru" autocomplete="new-password" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                    </label>
                @endif
                <button class="btn-press w-full rounded-xl bg-lp-primary px-4 py-3 font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Terima undangan dan masuk konsol</button>
            </form>
            <p class="mt-3 text-center text-xs leading-relaxed text-slate-400">Tautan ini sekali pakai dan hangus sesudah diterima. Jangan teruskan tautan ini ke orang lain.</p>
        @endif
    </div>
</div>
@endsection
