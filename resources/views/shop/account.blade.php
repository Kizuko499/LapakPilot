@extends('layouts.shop')
@section('content')
<p class="font-semibold text-lp-deep">Akun</p>
@auth
<div class="mt-3 rounded-xl border border-slate-200 p-4">
    <div class="flex items-center gap-3">
        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-lp-sidebar text-lg font-semibold text-lp-sky">{{ mb_substr($user->name, 0, 1) }}</span>
        <div>
            <p class="font-semibold">{{ $user->name }}</p>
            <p class="text-xs text-slate-400">{{ $user->email }} · {{ $user->penjual() ? 'Penjual' : 'Pembeli' }} di LapakPilot</p>
        </div>
    </div>
    <form method="POST" action="/toko/akun/profil" class="mt-4 space-y-3">
        @csrf
        <label class="block">
            <span class="text-xs font-medium text-slate-500">Nama</span>
            <input name="name" required value="{{ old('name', $user->name) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="block">
            <span class="text-xs font-medium text-slate-500">Nomor WhatsApp</span>
            <input name="phone" value="{{ old('phone', $user->phone) }}" placeholder="0812xxxxxxx" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="block">
            <span class="text-xs font-medium text-slate-500">Kota atau kabupaten</span>
            <input name="city" value="{{ old('city', $user->city) }}" placeholder="Misalnya: Semarang" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="block">
            <span class="text-xs font-medium text-slate-500">Alamat lengkap pengiriman</span>
            <textarea name="address" rows="2" placeholder="Jalan, nomor rumah, RT/RW, kelurahan, kecamatan" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('address', $user->address) }}</textarea>
        </label>
        <button class="btn-press w-full rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Simpan Profil</button>
    </form>
    <p class="mt-2 text-xs text-slate-400">Kota dan alamatmu terisi otomatis saat checkout, dan ongkir dalam atau luar kota terdeteksi dari kotamu.</p>
</div>
@else
<div class="mt-3 rounded-xl border border-slate-200 p-4">
    <div class="flex items-center gap-3">
        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-lp-sidebar text-lg font-semibold text-lp-sky">{{ $nama ? mb_substr($nama, 0, 1) : '?' }}</span>
        <div>
            <p class="font-semibold">{{ $nama ?? 'Belum ada nama' }}</p>
            <p class="text-xs text-slate-400">Tamu di LapakPilot</p>
        </div>
    </div>
    <form method="POST" action="/toko/akun" class="mt-4 flex gap-2">
        @csrf
        <input name="buyer_name" required value="{{ $nama }}" placeholder="Nama kamu" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button class="shrink-0 rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Simpan</button>
    </form>
    <p class="mt-2 text-xs text-slate-400">Sebagai tamu, identitasmu hanya nama di perangkat ini. Nama yang sama dipakai untuk chat, checkout, pesanan, dan notifikasi.</p>
    <div class="mt-3 flex gap-2 border-t border-slate-100 pt-3">
        <a href="/toko/masuk" class="btn-press flex-1 rounded-lg bg-lp-primary px-4 py-2 text-center text-sm font-semibold text-white">Masuk</a>
        <a href="/toko/daftar" class="btn-press flex-1 rounded-lg border border-lp-primary px-4 py-2 text-center text-sm font-semibold text-lp-primary">Daftar Pembeli</a>
    </div>
    <form method="POST" action="/toko/masuk/demo" class="mt-2">
        @csrf
        <button class="w-full text-center text-xs font-medium text-slate-500 underline">Masuk Demo Pembeli (1 klik, sebagai Rani)</button>
    </form>
</div>
@endauth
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
@if ($chatAktif->isNotEmpty())
<div class="mt-4 rounded-xl border border-slate-200 p-4 text-sm">
    <p class="font-semibold text-lp-deep">Chat Nego Aktif</p>
    <div class="mt-2 space-y-2">
        @foreach ($chatAktif as $c)
            <a href="/toko/chat/{{ $c->id }}" class="flex items-center justify-between gap-2 rounded-lg border border-slate-100 px-3 py-2 hover:border-lp-sky">
                <span>
                    <span class="block font-medium">{{ $c->product->name ?? 'Chat toko' }}</span>
                    <span class="block text-xs text-slate-400">{{ $c->store->name }} · {{ $c->store->city }}</span>
                </span>
                <span class="shrink-0 text-xs font-medium {{ $c->status === 'agent' ? 'text-lp-primary' : 'text-slate-400' }}">{{ $c->status === 'agent' ? 'Dilayani agen' : 'Diambil alih pemilik' }}</span>
            </a>
        @endforeach
    </div>
</div>
@endif
<div class="mt-4 rounded-xl border border-slate-200 p-4 text-sm">
    <p class="font-semibold text-lp-deep">Untuk pemilik toko</p>
    @auth
        @if ($user->store)
            <p class="mt-1 text-slate-500">Kamu masuk sebagai penjual, mengelola {{ $user->store->name }}.</p>
            <div class="mt-3 flex gap-2">
                <a href="/konsol" class="btn-press rounded-lg bg-lp-primary px-4 py-2 font-semibold text-white">Buka Konsol</a>
                <form method="POST" action="/keluar">@csrf<button class="btn-press rounded-lg border border-lp-primary px-4 py-2 font-semibold text-lp-primary">Keluar</button></form>
            </div>
        @else
            <p class="mt-1 text-slate-500">Kamu masuk sebagai pembeli. Mau jualan juga? Buka tokomu sendiri dan biarkan agen AI melayani pembelimu di dalam pagarmu.</p>
            <div class="mt-3 flex gap-2">
                <a href="/buka-toko" class="btn-press rounded-lg bg-lp-primary px-4 py-2 font-semibold text-white">Buka Toko</a>
                <form method="POST" action="/keluar">@csrf<button class="btn-press rounded-lg border border-lp-primary px-4 py-2 font-semibold text-lp-primary">Keluar</button></form>
            </div>
        @endif
    @else
        <p class="mt-1 text-slate-500">Punya toko online? Buat akun dulu, lalu buka tokomu dari sini. Konsol penjual hanya bisa dibuka sesudah masuk sebagai penjual.</p>
        <div class="mt-3 flex gap-2">
            <a href="/toko/daftar" class="btn-press rounded-lg bg-lp-primary px-4 py-2 font-semibold text-white">Daftar & Buka Toko</a>
            <a href="/konsol/login" class="btn-press rounded-lg border border-lp-primary px-4 py-2 font-semibold text-lp-primary">Masuk Penjual</a>
        </div>
    @endauth
</div>
<div class="mt-4 rounded-xl border border-slate-200 p-4 text-sm">
    <p class="font-semibold text-lp-deep">Tentang LapakPilot</p>
    <p class="mt-1 text-slate-500">LapakPilot adalah marketplace tempat tiap toko dilayani agen AI-nya sendiri. Keputusan sensitif seperti refund selalu oleh pemilik toko masing-masing.</p>
</div>
@endsection
