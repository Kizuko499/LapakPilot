@extends('layouts.shop')
@section('content')
<p class="font-semibold text-lp-deep">Akun</p>
<div class="mt-3 rounded-xl border border-slate-200 p-4">
    <div class="flex items-center gap-3">
        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-lp-sidebar text-lg font-semibold text-lp-sky">{{ $nama ? mb_substr($nama, 0, 1) : '?' }}</span>
        <div>
            <p class="font-semibold">{{ $nama ?? 'Belum ada nama' }}</p>
            <p class="text-xs text-slate-400">Pembeli di {{ $store->name }} · {{ $store->city }}</p>
        </div>
    </div>
    <form method="POST" action="/toko/akun" class="mt-4 flex gap-2">
        @csrf
        <input name="buyer_name" required value="{{ $nama }}" placeholder="Nama kamu" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button class="shrink-0 rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Simpan</button>
    </form>
    <p class="mt-2 text-xs text-slate-400">Di etalase demo ini identitas pembeli memakai nama, tanpa kata sandi. Nama yang sama dipakai untuk chat, checkout, pesanan, dan notifikasi.</p>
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
    <p class="font-semibold text-lp-deep">Tentang toko</p>
    <p class="mt-1 text-slate-500">{{ $store->name }} melayani lewat agen AI LapakPilot setiap hari jam {{ substr($store->agent_open_time, 0, 5) }} sampai {{ substr($store->agent_close_time, 0, 5) }}. Keputusan sensitif seperti refund selalu oleh pemilik toko.</p>
</div>
@endsection
