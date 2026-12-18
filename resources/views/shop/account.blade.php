@extends('layouts.shop')
@section('content')
@php
    $transaksi = [
        ['created', 'Menunggu bayar', 'M9 12h6M9 16h4M7 3h7l4 4v14H7zM14 3v4h4'],
        ['paid', 'Dibayar', 'M3 8a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2zM3 10h18'],
        ['packed', 'Dikemas', 'M21 8l-9-5-9 5v8l9 5 9-5V8zM3 8l9 5 9-5M12 13v8'],
        ['shipped', 'Dikirim', 'M3 7h11v10H3zM14 10h4l3 3v4h-7zM5.5 20a1.8 1.8 0 100-3.6 1.8 1.8 0 000 3.6zM17.5 20a1.8 1.8 0 100-3.6 1.8 1.8 0 000 3.6z'],
        ['done', 'Selesai', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
    ];
@endphp
<div class="mx-auto max-w-2xl">
{{-- Kepala akun pola marketplace --}}
<div class="flex items-center gap-3">
    @auth
        @include('partials.avatar', ['user' => $user, 'class' => 'h-14 w-14 text-xl'])
        <div class="min-w-0 leading-tight">
            <p class="font-display truncate text-base font-semibold text-lp-ink">{{ $user->name }}</p>
            <p class="truncate text-xs text-slate-500">{{ $user->email }} · {{ $user->penjual() ? 'Penjual' : 'Pembeli' }} di LapakPilot</p>
        </div>
    @else
        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-lp-sidebar font-display text-xl font-bold text-lp-sky">{{ $nama ? substr($nama, 0, 1) : '?' }}</span>
        <div class="min-w-0 leading-tight">
            <p class="font-display truncate text-base font-semibold text-lp-ink">{{ $nama ?? 'Belum ada nama' }}</p>
            <p class="text-xs text-slate-500">Tamu di LapakPilot</p>
        </div>
    @endauth
    <a href="/toko/pengaturan" aria-label="Pengaturan" class="ml-auto flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 text-lp-deep">
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15a3 3 0 100-6 3 3 0 000 6zM19.4 15a1.7 1.7 0 00.3 1.9l.1.1a2 2 0 11-2.9 2.9l-.1-.1a1.7 1.7 0 00-1.9-.3 1.7 1.7 0 00-1 1.5V21a2 2 0 11-4 0v-.1a1.7 1.7 0 00-1.1-1.6 1.7 1.7 0 00-1.9.3l-.1.1a2 2 0 11-2.9-2.9l.1-.1a1.7 1.7 0 00.3-1.9 1.7 1.7 0 00-1.5-1H3a2 2 0 110-4h.1a1.7 1.7 0 001.6-1.1 1.7 1.7 0 00-.3-1.9l-.1-.1a2 2 0 112.9-2.9l.1.1a1.7 1.7 0 001.9.3h0a1.7 1.7 0 001-1.5V3a2 2 0 114 0v.1a1.7 1.7 0 001 1.5h0a1.7 1.7 0 001.9-.3l.1-.1a2 2 0 112.9 2.9l-.1.1a1.7 1.7 0 00-.3 1.9v0a1.7 1.7 0 001.5 1h.1a2 2 0 110 4h-.1a1.7 1.7 0 00-1.5 1z"/></svg>
    </a>
</div>
{{-- Kartu hemat dari nego, keunggulan yang tidak ada di marketplace biasa --}}
<div class="mt-4 rounded-3xl bg-lp-sidebar p-5 shadow-sm text-white">
    <p class="text-[11px] font-bold tracking-[0.14em] text-lp-sky">HEMATMU DARI NEGO AGEN</p>
    <p class="tnum font-display mt-1 text-3xl font-bold text-white">Rp{{ number_format($hematNego ?? 0, 0, ',', '.') }}</p>
    <p class="mt-1 text-[13px] leading-snug text-white/80">Selisih harga katalog dan harga final pada pesanan selesai yang kamu bayar. Di LapakPilot harga turun karena kamu menawar, bukan karena voucher.</p>
    <div class="mt-3 grid grid-cols-3 divide-x divide-white/15 border-t border-white/15 pt-3 text-center">
        <a href="/toko/pesanan" class="px-1">
            <p class="tnum font-display text-lg font-bold text-white">{{ $jumlahPesanan }}</p>
            <p class="text-[11px] text-white/70">Pesanan saya</p>
        </a>
        <a href="/toko/notifikasi" class="px-1">
            <p class="tnum font-display text-lg font-bold text-white">{{ $jumlahChat }}</p>
            <p class="text-[11px] text-white/70">Chat dengan agen</p>
        </a>
        <a href="/" class="px-1">
            <p class="tnum font-display text-lg font-bold text-white">{{ $statusCounts['done'] ?? 0 }}</p>
            <p class="text-[11px] text-white/70">Pesanan selesai</p>
        </a>
    </div>
</div>
<div class="mt-4">@include('partials.lencana-level')</div>
<div class="mt-4">@include('partials.statistik-akun')</div>
{{-- Baris status transaksi pola marketplace --}}
<div class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
    <div class="flex items-baseline justify-between">
        <p class="font-display text-sm font-semibold text-lp-ink">Transaksi</p>
        <a href="/toko/pesanan" class="text-xs font-semibold text-lp-deep">Lihat semua</a>
    </div>
    <div class="mt-3 flex">
        @foreach ($transaksi as [$kunci, $label, $path])
            <a href="/toko/pesanan?status={{ $kunci }}" class="group relative min-w-0 flex-1 text-center">
                <svg class="mx-auto h-7 w-7 text-lp-deep" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                <span class="mt-1 block text-[11px] font-medium text-slate-600 group-hover:text-lp-deep">{{ $label }}</span>
                @if (($statusCounts[$kunci] ?? 0) > 0)
                    <span class="tnum absolute top-0 right-1/2 translate-x-6 rounded-full bg-lp-deep px-1.5 py-px text-[10px] font-bold text-white">{{ $statusCounts[$kunci] }}</span>
                @endif
            </a>
        @endforeach
    </div>
</div>
{{-- Menu lainnya --}}
<div class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
    <p class="font-display text-sm font-semibold text-lp-ink">Menu lainnya</p>
    <div class="mt-3 grid grid-cols-4 gap-y-4 text-center">
        @auth
            @if ($user->store)
                <a href="/konsol" class="group">
                    <svg class="mx-auto h-7 w-7 text-lp-deep" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7l1.5-3h13L20 7M4 7h16M4 7v13h16V7M9 20v-6h6v6"/></svg>
                    <span class="mt-1 block text-[11px] font-medium text-slate-600">Konsol toko</span>
                </a>
            @else
                <a href="/toko/pengaturan" class="group">
                    <svg class="mx-auto h-7 w-7 text-lp-deep" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15a3 3 0 100-6 3 3 0 000 6zM19 12a7 7 0 00-.1-1.2l2-1.6-2-3.4-2.4 1a7 7 0 00-2-1.2L14 3h-4l-.5 2.6a7 7 0 00-2 1.2l-2.4-1-2 3.4 2 1.6A7 7 0 005 12c0 .4 0 .8.1 1.2l-2 1.6 2 3.4 2.4-1a7 7 0 002 1.2L10 21h4l.5-2.6a7 7 0 002-1.2l2.4 1 2-3.4-2-1.6c.1-.4.1-.8.1-1.2z"/></svg>
                    <span class="mt-1 block text-[11px] font-medium text-slate-600">Pengaturan</span>
                </a>
            @endif
        @else
            <a href="/toko/pengaturan" class="group">
                <svg class="mx-auto h-7 w-7 text-lp-deep" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15a3 3 0 100-6 3 3 0 000 6zM19 12a7 7 0 00-.1-1.2l2-1.6-2-3.4-2.4 1a7 7 0 00-2-1.2L14 3h-4l-.5 2.6a7 7 0 00-2 1.2l-2.4-1-2 3.4 2 1.6A7 7 0 005 12c0 .4 0 .8.1 1.2l-2 1.6 2 3.4 2.4-1a7 7 0 002 1.2L10 21h4l.5-2.6a7 7 0 002-1.2l2.4 1 2-3.4-2-1.6c.1-.4.1-.8.1-1.2z"/></svg>
                <span class="mt-1 block text-[11px] font-medium text-slate-600">Pengaturan</span>
            </a>
        @endauth
        <a href="/toko/keranjang" class="group">
            <svg class="mx-auto h-7 w-7 text-lp-deep" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4h2l2.4 11.2a1.5 1.5 0 001.5 1.2h7.9a1.5 1.5 0 001.5-1.2L20 8H6"/><circle cx="9.5" cy="20" r="1.3"/><circle cx="17" cy="20" r="1.3"/></svg>
            <span class="mt-1 block text-[11px] font-medium text-slate-600">Keranjang</span>
        </a>
        <a href="/toko/notifikasi" class="group">
            <svg class="mx-auto h-7 w-7 text-lp-deep" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M6 16v-4a6 6 0 1112 0v4l1 3H5zM10.3 21a1.9 1.9 0 003.4 0"/></svg>
            <span class="mt-1 block text-[11px] font-medium text-slate-600">Notifikasi</span>
        </a>
        <a href="/toko/wishlist" class="group">
            <svg class="mx-auto h-7 w-7 text-lp-deep" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20.5s-7-4.3-9.2-8.4C1.3 8.6 3.1 5 6.4 5c1.9 0 3.2 1 4 2.2h3.2C14.4 6 15.7 5 17.6 5c3.3 0 5.1 3.6 3.6 7.1C19 16.2 12 20.5 12 20.5z"/></svg>
            <span class="mt-1 block text-[11px] font-medium text-slate-600">Wishlist</span>
        </a>
        <a href="/cara-pakai" class="group">
            <svg class="mx-auto h-7 w-7 text-lp-deep" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8h.01M12 11v5M12 21a9 9 0 100-18 9 9 0 000 18z"/></svg>
            <span class="mt-1 block text-[11px] font-medium text-slate-600">Cara Pakai</span>
        </a>
    </div>
</div>
@if ($chatAktif->isNotEmpty())
<div class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100 text-sm">
    <div class="flex flex-wrap items-center gap-2">
        <p class="font-display text-sm font-semibold text-lp-ink">Chat Nego Aktif <span class="tnum text-xs font-medium text-slate-400">{{ $chatAktif->count() }}</span></p>
        <span class="ml-auto flex rounded-full bg-lp-bg p-0.5 text-xs font-semibold">
            <a href="/toko/akun?urutChat=terbaru" class="rounded-full px-3 py-1.5 {{ ($urutChat ?? 'terbaru') === 'terbaru' ? 'bg-white text-lp-deep shadow-sm' : 'text-slate-400' }}">Terbaru</a>
            <a href="/toko/akun?urutChat=terlama" class="rounded-full px-3 py-1.5 {{ ($urutChat ?? '') === 'terlama' ? 'bg-white text-lp-deep shadow-sm' : 'text-slate-400' }}">Terlama</a>
        </span>
    </div>
    <div class="mt-2 max-h-[340px] space-y-2 overflow-y-auto pr-1 [scrollbar-width:thin]">
        @foreach ($chatAktif as $c)
            <div class="flex items-center gap-1 rounded-xl border border-slate-100 px-3 py-2.5 hover:border-lp-sky">
                <a href="/toko/chat/{{ $c->id }}" class="flex min-w-0 flex-1 items-center justify-between gap-2">
                    <span class="min-w-0">
                        <span class="block truncate font-medium">{{ $c->product->name ?? 'Chat toko' }}</span>
                        <span class="block text-xs text-slate-400">{{ $c->store->name }} · {{ $c->store->city }} · {{ $c->created_at->translatedFormat('d M Y H:i') }}</span>
                    </span>
                    <span class="shrink-0 text-xs font-semibold {{ $c->status === 'agent' ? 'text-lp-deep' : 'text-slate-400' }}">{{ $c->status === 'agent' ? 'Dilayani agen' : 'Menunggu pemilik' }}</span>
                </a>
                <form method="POST" action="/toko/chat/{{ $c->id }}/hapus" onsubmit="return confirm('Hapus chat nego ini dari daftarmu? Pesanan yang sudah jadi tidak ikut terhapus.')">@csrf
                    <button aria-label="Hapus chat" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-slate-400 transition hover:bg-lp-bg hover:text-lp-deep">
                        <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M9 7V5h6v2m-8 0l1 13h8l1-13"/></svg>
                    </button>
                </form>
            </div>
        @endforeach
    </div>
</div>
@endif
{{-- Profil dan alamat --}}
@auth
<div class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
    <p class="font-display text-sm font-semibold text-lp-ink">Profil dan alamat</p>
    <form method="POST" action="/toko/akun/profil" class="mt-3 space-y-3">
        @csrf
        <label class="block">
            <span class="text-xs font-medium text-slate-500">Nama</span>
            <input name="name" required value="{{ old('name', $user->name) }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        </label>
        <label class="block">
            <span class="text-xs font-medium text-slate-500">Nomor WhatsApp</span>
            <input name="phone" value="{{ old('phone', $user->phone) }}" placeholder="0812xxxxxxx" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        </label>
        <label class="block">
            <span class="text-xs font-medium text-slate-500">Kota atau kabupaten</span>
            <input name="city" value="{{ old('city', $user->city) }}" placeholder="Misalnya: Semarang" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        </label>
        <label class="block">
            <span class="text-xs font-medium text-slate-500">Alamat lengkap pengiriman</span>
            <textarea name="address" rows="2" placeholder="Jalan, nomor rumah, RT/RW, kelurahan, kecamatan" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">{{ old('address', $user->address) }}</textarea>
        </label>
        <button class="btn-press w-full rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-2.5 text-sm font-semibold text-white">Simpan Profil</button>
    </form>
    <p class="mt-2 text-xs text-slate-400">Kota dan alamatmu terisi otomatis saat checkout, dan ongkir dalam atau luar kota terdeteksi dari kotamu.</p>
</div>
@else
<div class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
    <p class="font-display text-sm font-semibold text-lp-ink">Nama kamu sebagai tamu</p>
    <form method="POST" action="/toko/akun" class="mt-3 flex gap-2">
        @csrf
        <input name="buyer_name" required value="{{ $nama }}" placeholder="Nama kamu" class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <button class="btn-press shrink-0 rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-2.5 text-sm font-semibold text-white">Simpan</button>
    </form>
    <p class="mt-2 text-xs text-slate-400">Sebagai tamu, identitasmu hanya nama di perangkat ini. Nama yang sama dipakai untuk chat, checkout, pesanan, dan notifikasi.</p>
    <div class="mt-3 flex gap-2 border-t border-slate-100 pt-3">
        <a href="/toko/masuk" class="btn-press flex-1 rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-2.5 text-center text-sm font-semibold text-white">Masuk</a>
        <a href="/toko/daftar" class="btn-press flex-1 rounded-xl border border-lp-primary px-4 py-2.5 text-center text-sm font-semibold text-lp-deep">Daftar Pembeli</a>
    </div>
    <form method="POST" action="/toko/masuk/demo" class="mt-2">
        @csrf
        <button class="w-full text-center text-xs font-medium text-slate-500 underline">Masuk Demo Pembeli (1 klik, sebagai Rani)</button>
    </form>
</div>
@endauth
<div class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100 text-sm">
    <p class="font-display text-sm font-semibold text-lp-ink">Untuk pemilik toko</p>
    @auth
        @if ($user->store)
            <p class="mt-1 text-slate-500">Kamu masuk sebagai penjual, mengelola {{ $user->store->name }}.</p>
            <div class="mt-3 flex gap-2">
                <a href="/konsol" class="btn-press rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-2.5 font-semibold text-white">Buka Konsol</a>
                <form method="POST" action="/keluar">@csrf<button class="btn-press rounded-xl border border-lp-primary px-4 py-2.5 font-semibold text-lp-deep">Keluar</button></form>
            </div>
        @else
            <p class="mt-1 text-slate-500">Mau jualan juga? Opsi Buka Toko ada di Pengaturan.</p>
            <div class="mt-3 flex gap-2">
                <a href="/toko/pengaturan" class="btn-press rounded-xl border border-lp-primary px-4 py-2.5 font-semibold text-lp-deep">Ke Pengaturan</a>
                <form method="POST" action="/keluar">@csrf<button class="btn-press rounded-xl border border-lp-primary px-4 py-2.5 font-semibold text-lp-deep">Keluar</button></form>
            </div>
        @endif
    @else
        <p class="mt-1 text-slate-500">Punya toko online? Buat akun dulu, lalu buka tokomu dari sini. Konsol penjual hanya bisa dibuka sesudah masuk sebagai penjual.</p>
        <div class="mt-3 flex gap-2">
            <a href="/toko/daftar" class="btn-press rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-2.5 font-semibold text-white">Daftar dan Buka Toko</a>
            <a href="/konsol/login" class="btn-press rounded-xl border border-lp-primary px-4 py-2.5 font-semibold text-lp-deep">Masuk Penjual</a>
        </div>
    @endauth
</div>
<div class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100 text-sm">
    <p class="font-display text-sm font-semibold text-lp-ink">Tentang LapakPilot</p>
    <p class="mt-1 text-slate-500">LapakPilot adalah marketplace tempat tiap toko dilayani agen AI-nya sendiri. Keputusan sensitif seperti refund selalu oleh pemilik toko masing-masing.</p>
</div>
</div>
@endsection
