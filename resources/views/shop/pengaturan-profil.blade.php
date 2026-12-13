@extends('layouts.shop')
@section('content')
@include('partials.tombol-kembali', ['href' => '/toko/pengaturan', 'label' => 'Pengaturan'])
<p class="font-display mt-2 text-xl font-semibold text-lp-ink">Profil</p>
@auth
<div class="mt-5 text-center">
    <span class="mx-auto flex h-24 w-24 items-center justify-center rounded-full bg-lp-sidebar font-display text-4xl font-bold text-lp-sky">{{ substr($user->name, 0, 1) }}</span>
    <p class="mt-2 text-sm font-semibold text-lp-deep">{{ $user->penjual() ? 'Penjual' : 'Pembeli' }} di LapakPilot</p>
</div>
<p class="font-display mt-6 text-base font-semibold text-lp-ink">Info profil</p>
<form method="POST" action="/toko/akun/profil" class="mt-2">
    @csrf
    <div class="divide-y divide-slate-100">
        <label class="flex items-center gap-4 py-3.5">
            <span class="w-28 shrink-0 text-sm text-slate-500">Nama</span>
            <input name="name" required value="{{ old('name', $user->name) }}" class="min-w-0 flex-1 bg-transparent text-sm font-medium outline-none">
        </label>
        <label class="flex items-center gap-4 py-3.5">
            <span class="w-28 shrink-0 text-sm text-slate-500">Nomor WhatsApp</span>
            <input name="phone" value="{{ old('phone', $user->phone) }}" placeholder="0812xxxxxxx" class="tnum min-w-0 flex-1 bg-transparent text-sm font-medium outline-none">
        </label>
        <label class="flex items-center gap-4 py-3.5">
            <span class="w-28 shrink-0 text-sm text-slate-500">Kota</span>
            <input name="city" value="{{ old('city', $user->city) }}" placeholder="Misalnya: Semarang" class="min-w-0 flex-1 bg-transparent text-sm font-medium outline-none">
        </label>
        <label class="flex items-start gap-4 py-3.5">
            <span class="w-28 shrink-0 pt-0.5 text-sm text-slate-500">Alamat</span>
            <textarea name="address" rows="2" placeholder="Jalan, nomor rumah, RT/RW, kelurahan, kecamatan" class="min-w-0 flex-1 bg-transparent text-sm font-medium outline-none">{{ old('address', $user->address) }}</textarea>
        </label>
    </div>
    <button class="btn-press mt-4 w-full rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-3 text-sm font-semibold text-white">Simpan Profil</button>
</form>
<p class="font-display mt-7 text-base font-semibold text-lp-ink">Info pribadi</p>
<div class="mt-2 divide-y divide-slate-100 text-sm">
    <div class="flex items-center gap-4 py-3.5">
        <span class="w-28 shrink-0 text-slate-500">Email</span>
        <span class="min-w-0 flex-1 truncate font-medium">{{ $user->email }}</span>
    </div>
    <div class="flex items-center gap-4 py-3.5">
        <span class="w-28 shrink-0 text-slate-500">Peran</span>
        <span class="font-medium">{{ $user->penjual() ? 'Penjual, mengelola ' . $user->store->name : 'Pembeli' }}</span>
    </div>
    <div class="flex items-center gap-4 py-3.5">
        <span class="w-28 shrink-0 text-slate-500">Bergabung</span>
        <span class="tnum font-medium">{{ $user->created_at->translatedFormat('d M Y') }}</span>
    </div>
</div>
<p class="mt-4 text-xs text-slate-400">Kota dan alamatmu terisi otomatis saat checkout, dan ongkir dalam atau luar kota terdeteksi dari kotamu.</p>
@else
<div class="mt-6 rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center">
    <p class="font-display font-semibold text-lp-ink">Masuk dulu untuk mengubah profil</p>
    <p class="mx-auto mt-1 max-w-xs text-sm text-slate-500">Sebagai tamu identitasmu hanya nama di perangkat ini{{ $nama ? ', saat ini "' . $nama . '"' : '' }}.</p>
    <div class="mt-4 flex justify-center gap-2">
        <a href="/toko/masuk" class="btn-press rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-5 py-2.5 text-sm font-semibold text-white">Masuk</a>
        <a href="/toko/daftar" class="btn-press rounded-xl border border-lp-primary px-5 py-2.5 text-sm font-semibold text-lp-deep">Daftar</a>
    </div>
</div>
@endauth
@endsection
