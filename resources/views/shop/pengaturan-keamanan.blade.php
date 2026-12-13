@extends('layouts.shop')
@section('content')
@include('partials.tombol-kembali', ['href' => '/toko/pengaturan', 'label' => 'Pengaturan'])
<p class="font-display mt-2 text-xl font-semibold text-lp-ink">Keamanan akun</p>
@auth
<div class="mt-2 divide-y divide-slate-100 text-sm">
    <div class="flex items-center gap-4 py-4">
        <span class="min-w-0 flex-1">
            <span class="block font-semibold text-lp-ink">Email masuk</span>
            <span class="mt-0.5 block truncate text-[13px] text-slate-500">{{ $user->email }}</span>
        </span>
    </div>
    <div class="flex items-center gap-4 py-4">
        <span class="min-w-0 flex-1">
            <span class="block font-semibold text-lp-ink">Peran akun</span>
            <span class="mt-0.5 block text-[13px] text-slate-500">{{ $user->penjual() ? 'Penjual. Konsol toko hanya bisa dibuka akun ini.' : 'Pembeli. Buka toko untuk menjadi penjual.' }}</span>
        </span>
    </div>
</div>
<p class="font-display mt-5 text-base font-semibold text-lp-ink">Ubah kata sandi</p>
<form method="POST" action="/toko/pengaturan/keamanan/sandi" class="mt-3 space-y-3">
    @csrf
    <label class="block">
        <span class="text-xs font-medium text-slate-500">Kata sandi lama</span>
        <input type="password" name="sandi_lama" required autocomplete="current-password" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
    </label>
    <label class="block">
        <span class="text-xs font-medium text-slate-500">Kata sandi baru, minimal 8 karakter</span>
        <input type="password" name="sandi_baru" required minlength="8" autocomplete="new-password" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
    </label>
    <label class="block">
        <span class="text-xs font-medium text-slate-500">Ulangi kata sandi baru</span>
        <input type="password" name="sandi_baru_confirmation" required minlength="8" autocomplete="new-password" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
    </label>
    @if ($errors->any())
        <p class="rounded-xl bg-lp-bg px-3 py-2.5 text-sm font-medium text-lp-deep">{{ $errors->first() }}</p>
    @endif
    <button class="btn-press w-full rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-3 text-sm font-semibold text-white">Simpan Kata Sandi Baru</button>
</form>
<p class="mt-4 text-xs leading-relaxed text-slate-400">LapakPilot tidak memakai PIN atau sidik jari. Keamanan akunmu bertumpu pada kata sandi ini, dan keputusan sensitif toko seperti refund selalu menunggu persetujuan pemilik, bukan agen.</p>
@else
<div class="mt-6 rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center">
    <p class="font-display font-semibold text-lp-ink">Masuk dulu untuk mengatur keamanan</p>
    <p class="mx-auto mt-1 max-w-xs text-sm text-slate-500">Akun tamu tidak punya kata sandi.</p>
    <a href="/toko/masuk" class="btn-press mt-4 inline-block rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-5 py-2.5 text-sm font-semibold text-white">Masuk</a>
</div>
@endauth
@endsection
