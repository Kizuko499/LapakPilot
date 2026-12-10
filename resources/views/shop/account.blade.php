@extends('layouts.shop')
@section('content')
<p class="font-semibold text-lp-deep">Akun</p>
<div class="mt-3 rounded-xl border border-slate-200 p-4">
    <div class="flex items-center gap-3">
        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-lp-sidebar text-lg font-semibold text-lp-sky">{{ $nama ? mb_substr($nama, 0, 1) : '?' }}</span>
        <div>
            <p class="font-semibold">{{ $nama ?? 'Belum ada nama' }}</p>
            <p class="text-xs text-slate-400">Pembeli di LapakPilot</p>
        </div>
    </div>
    <form method="POST" action="/toko/akun" class="mt-4 flex gap-2">
        @csrf
        <input name="buyer_name" required value="{{ $nama }}" placeholder="Nama kamu" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button class="shrink-0 rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Simpan</button>
    </form>
    <p class="mt-2 text-xs text-slate-400">Di etalase demo ini identitas pembeli memakai nama, tanpa kata sandi. Nama yang sama dipakai untuk chat, checkout, pesanan, dan notifikasi.</p>
    @guest
        <p class="mt-3 border-t border-slate-100 pt-3 text-xs text-slate-500">Mau lebih rapi? <a href="/daftar?peran=pembeli" class="font-semibold text-lp-primary hover:underline">Daftar sebagai Pembeli</a> atau <a href="/masuk" class="font-semibold text-lp-primary hover:underline">Masuk</a> supaya akunmu tersimpan dengan kata sandi.</p>
    @endguest
</div>
<div class="mt-4 grid grid-cols-2 gap-3 text-center">
    <a href="/toko/pesanan" class="rounded-xl border border-slate-200 p-4">
        <p class="text-xl font-semibold text-lp-deep">{{ $jumlahPesanan }}</p>
        <p class="text-xs text-slate-500">Pesanan saya</p>
    </a>
    <a href="/toko/notifikasi" class="rounded-xl border border-slate-200 p-4">
        <p class="text-xl font-semibold text-lp-deep">{{ $jumlahChat }}</p>
        <p class="text-xs text-slate-500">Percakapan dengan agen</p>
    </a>
</div>
<div class="mt-4 rounded-xl border border-slate-200 p-4 text-sm">
    <p class="font-semibold text-lp-deep">Untuk pemilik toko</p>
    @auth
        @if (auth()->user()->store)
            <p class="mt-1 text-slate-500">Kamu masuk sebagai {{ auth()->user()->name }}, mengelola {{ auth()->user()->store->name }}.</p>
            <div class="mt-3 flex gap-2">
                <a href="/konsol" class="btn-press rounded-lg bg-lp-primary px-4 py-2 font-semibold text-white">Buka Konsol</a>
                <form method="POST" action="/keluar">@csrf<button class="btn-press rounded-lg border border-lp-primary px-4 py-2 font-semibold text-lp-primary">Keluar</button></form>
            </div>
        @else
            <p class="mt-1 text-slate-500">Kamu masuk sebagai {{ auth()->user()->name }} dengan akun Pembeli. Pesanan dan percakapanmu tercatat atas namamu.</p>
            <div class="mt-3 flex gap-2">
                <a href="/" class="btn-press rounded-lg bg-lp-primary px-4 py-2 font-semibold text-white">Mulai Belanja</a>
                <form method="POST" action="/keluar">@csrf<button class="btn-press rounded-lg border border-lp-primary px-4 py-2 font-semibold text-lp-primary">Keluar</button></form>
            </div>
        @endif
    @else
        <p class="mt-1 text-slate-500">Punya toko online? Daftarkan tokomu dan biarkan agen AI LapakPilot melayani pembeli, bernegosiasi di dalam pagarmu, dan meminta keputusanmu untuk hal sensitif.</p>
        <div class="mt-3 flex gap-2">
            <a href="/daftar?peran=pengusaha" class="btn-press rounded-lg bg-lp-primary px-4 py-2 font-semibold text-white">Daftar Toko</a>
            <a href="/masuk" class="btn-press rounded-lg border border-lp-primary px-4 py-2 font-semibold text-lp-primary">Masuk</a>
        </div>
    @endauth
</div>
<div class="mt-4 rounded-xl border border-slate-200 p-4 text-sm">
    <p class="font-semibold text-lp-deep">Tentang LapakPilot</p>
    <p class="mt-1 text-slate-500">LapakPilot adalah marketplace tempat tiap toko dilayani agen AI-nya sendiri. Keputusan sensitif seperti refund selalu oleh pemilik toko masing-masing.</p>
</div>
@endsection
