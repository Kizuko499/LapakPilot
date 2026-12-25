@extends('layouts.shop')
@section('content')
@php
    $transaksi = [
        ['created', 'Menunggu bayar', 'menunggu-bayar'],
        ['paid', 'Dibayar', 'dibayar'],
        ['packed', 'Dikemas', 'dikemas'],
        ['shipped', 'Dikirim', 'dikirim'],
        ['done', 'Selesai', 'selesai'],
    ];
@endphp
<style>
.menu-ikon-item{display:flex;min-width:0;flex-direction:column;align-items:center}
.menu-ikon-label{display:flex;min-height:2.5em;align-items:flex-start;justify-content:center;padding-inline:.1rem;text-align:center;line-height:1.25;overflow-wrap:anywhere}
</style>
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
    <a href="/toko/pengaturan" aria-label="Pengaturan" class="ml-auto shrink-0">@include('partials.ikon-menu', ['nama' => 'pengaturan', 'class' => 'h-10 w-10'])</a>
</div>
{{-- Kartu hemat dari nego, keunggulan yang tidak ada di marketplace biasa --}}
<div class="relative mt-4 overflow-hidden rounded-3xl bg-lp-sidebar p-5 text-white shadow-sm sm:p-6">
    <img src="/images/latar-kartu-statistik.svg" alt="" aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full object-cover object-right">
    <span aria-hidden="true" class="pointer-events-none absolute inset-0 bg-gradient-to-r from-lp-sidebar/70 via-lp-sidebar/25 to-transparent"></span>
    <div class="relative">
        <div class="flex items-center justify-between gap-3">
            <p class="text-[11px] font-bold tracking-[0.14em] text-lp-sky">HEMATMU DARI NEGO AGEN</p>
            <span class="shrink-0 rounded-full bg-white/10 p-1 ring-1 ring-white/15">@include('partials.ikon-menu', ['nama' => 'nego', 'class' => 'h-8 w-8'])</span>
        </div>
        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-2">
            <p id="nominal-hemat" data-hemat="{{ (int) ($hematNego ?? 0) }}" class="tnum font-display whitespace-nowrap text-4xl font-bold leading-none tracking-tight text-white sm:text-[42px]" title="{{ \App\Support\Uang::penuh($hematNego ?? 0) }}">{{ \App\Support\Uang::ringkas($hematNego ?? 0) }}</p>
            @if (($statistik['persenHemat'] ?? 0) > 0)
                <span class="rounded-full bg-lp-green/15 px-2.5 py-1 text-[11px] font-bold text-lp-green ring-1 ring-lp-green/30">Hemat {{ rtrim(rtrim(number_format($statistik['persenHemat'], 1, ',', '.'), '0'), ',') }}% dari harga katalog</span>
            @endif
        </div>
        <script>
        (function(){var el=document.getElementById('nominal-hemat');if(!el||matchMedia('(prefers-reduced-motion: reduce)').matches)return;var target=parseInt(el.dataset.hemat||'0',10);if(!target||target>=1000000)return;var mulai=null;function langkah(w){if(!mulai)mulai=w;var t=Math.min(1,(w-mulai)/900);var nilai=Math.round(target*(1-Math.pow(1-t,3)));el.textContent='Rp'+nilai.toLocaleString('id-ID');if(t<1)requestAnimationFrame(langkah);}requestAnimationFrame(langkah);})();
        </script>
        @if (\App\Support\Uang::ringkas($hematNego ?? 0) !== \App\Support\Uang::penuh($hematNego ?? 0))
            <p class="tnum mt-1.5 whitespace-nowrap text-xs text-white/60">{{ \App\Support\Uang::penuh($hematNego ?? 0) }}</p>
        @endif
        <p class="mt-2 max-w-md text-[13px] leading-relaxed text-white/75">Selisih harga katalog dan harga final pesanan selesai. Harga turun karena kamu menawar, bukan voucher.</p>
        <div class="mt-4 grid grid-cols-3 gap-2 text-center sm:gap-3">
            <a href="/toko/pesanan" class="rounded-2xl bg-white/[0.07] px-1 py-3 ring-1 ring-white/10 transition hover:bg-white/[0.12]">
                @include('partials.ikon-menu', ['nama' => 'pesanan', 'class' => 'mx-auto h-8 w-8'])
                <p class="tnum font-display mt-1.5 text-lg font-bold leading-none text-white">{{ $jumlahPesanan }}</p>
                <p class="mt-1 text-[11px] leading-tight text-white/70">Pesanan saya</p>
            </a>
            <a href="/toko/notifikasi" class="rounded-2xl bg-white/[0.07] px-1 py-3 ring-1 ring-white/10 transition hover:bg-white/[0.12]">
                @include('partials.ikon-menu', ['nama' => 'asisten', 'class' => 'mx-auto h-8 w-8'])
                <p class="tnum font-display mt-1.5 text-lg font-bold leading-none text-white">{{ $jumlahChat }}</p>
                <p class="mt-1 text-[11px] leading-tight text-white/70">Chat dengan agen</p>
            </a>
            <a href="/toko/pesanan?status=done" class="rounded-2xl bg-white/[0.07] px-1 py-3 ring-1 ring-white/10 transition hover:bg-white/[0.12]">
                @include('partials.ikon-transaksi', ['nama' => 'selesai', 'class' => 'mx-auto h-8 w-8'])
                <p class="tnum font-display mt-1.5 text-lg font-bold leading-none text-white">{{ $statusCounts['done'] ?? 0 }}</p>
                <p class="mt-1 text-[11px] leading-tight text-white/70">Pesanan selesai</p>
            </a>
        </div>
    </div>
</div>
<div class="mt-4">@include('partials.lencana-level')</div>
<div class="mt-4">@include('partials.statistik-akun')</div>
@auth
<a href="/toko/kupon" class="mt-3 flex items-center justify-between gap-3 rounded-3xl border border-lp-sky bg-lp-sky/10 p-4">
    <span><span class="font-display block font-bold text-lp-ink">Poin Hemat Nego</span><span class="text-xs text-slate-500">Dari pesanan selesai berkupon toko peserta, tukar kupon aktif toko.</span></span>
    <b class="tnum shrink-0 rounded-full bg-white px-3 py-1.5 text-sm text-lp-deep">{{ $statistik['poin']['saldo'] ?? 0 }} poin</b>
</a>
@endauth
{{-- Baris status transaksi pola marketplace --}}
<div class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
    <div class="flex items-baseline justify-between">
        <p class="font-display text-sm font-semibold text-lp-ink">Transaksi</p>
        <a href="/toko/pesanan" class="text-xs font-semibold text-lp-deep">Lihat semua</a>
    </div>
    <div class="mt-3 flex">
        @foreach ($transaksi as [$kunci, $label, $ikon])
            <a href="/toko/pesanan?status={{ $kunci }}" class="menu-ikon-item group relative min-w-0 flex-1 text-center">
                <span class="block transition group-hover:scale-105">@include('partials.ikon-transaksi', ['nama' => $ikon, 'alt' => 'Ikon ' . $label, 'class' => 'mx-auto h-12 w-12'])</span>
                <span class="menu-ikon-label mt-1 text-[11px] font-medium text-slate-600 group-hover:text-lp-deep">{{ $label }}</span>
                @if (($statusCounts[$kunci] ?? 0) > 0)
                    <span class="tnum absolute top-0 right-1/2 translate-x-7 rounded-full bg-lp-deep px-1.5 py-px text-[10px] font-bold text-white ring-2 ring-white">{{ $statusCounts[$kunci] }}</span>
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
                <a href="/konsol" class="menu-ikon-item group">
                    @include('partials.ikon-menu', ['nama' => 'buka-toko', 'class' => 'mx-auto h-11 w-11'])
                    <span class="menu-ikon-label mt-1 text-[11px] font-medium text-slate-600">Konsol toko</span>
                </a>
            @else
                <a href="/toko/pengaturan" class="menu-ikon-item group">
                    @include('partials.ikon-menu', ['nama' => 'pengaturan', 'class' => 'mx-auto h-11 w-11'])
                    <span class="menu-ikon-label mt-1 text-[11px] font-medium text-slate-600">Pengaturan</span>
                </a>
            @endif
        @else
            <a href="/toko/pengaturan" class="menu-ikon-item group">
                @include('partials.ikon-menu', ['nama' => 'pengaturan', 'class' => 'mx-auto h-11 w-11'])
                <span class="menu-ikon-label mt-1 text-[11px] font-medium text-slate-600">Pengaturan</span>
            </a>
        @endauth
        <a href="/toko/keranjang" class="menu-ikon-item group">
            @include('partials.ikon-menu', ['nama' => 'keranjang', 'class' => 'mx-auto h-11 w-11'])
            <span class="menu-ikon-label mt-1 text-[11px] font-medium text-slate-600">Keranjang</span>
        </a>
        <a href="/toko/notifikasi" class="menu-ikon-item group">
            @include('partials.ikon-menu', ['nama' => 'notifikasi', 'class' => 'mx-auto h-11 w-11'])
            <span class="menu-ikon-label mt-1 text-[11px] font-medium text-slate-600">Notifikasi</span>
        </a>
        <a href="/toko/wishlist" class="menu-ikon-item group">
            @include('partials.ikon-menu', ['nama' => 'wishlist', 'class' => 'mx-auto h-11 w-11'])
            <span class="menu-ikon-label mt-1 text-[11px] font-medium text-slate-600">Wishlist</span>
        </a>
        <a href="/cara-pakai" class="menu-ikon-item group">
            @include('partials.ikon-menu', ['nama' => 'cara-pakai', 'class' => 'mx-auto h-11 w-11'])
            <span class="menu-ikon-label mt-1 text-[11px] font-medium text-slate-600">Cara Pakai</span>
        </a>
        <a href="/toko/kupon" class="menu-ikon-item group">
            @include('partials.ikon-pengaturan', ['nama' => 'kupon', 'class' => 'mx-auto h-11 w-11'])
            <span class="menu-ikon-label mt-1 text-[11px] font-medium text-slate-600">Kuponku</span>
        </a>
        <a href="/toko/nego-lanjutan" class="menu-ikon-item group">
            @include('partials.ikon-menu', ['nama' => 'nego', 'class' => 'mx-auto h-11 w-11'])
            <span class="menu-ikon-label mt-1 text-[11px] font-medium text-slate-600">Nego Lanjutan</span>
        </a>
        <a href="/toko/bantuan" class="menu-ikon-item group">
            @include('partials.ikon-pengaturan', ['nama' => 'bantuan', 'class' => 'mx-auto h-11 w-11'])
            <span class="menu-ikon-label mt-1 text-[11px] font-medium text-slate-600">Bantuan</span>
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
                    @include('partials.avatar-toko', ['toko' => $c->store, 'class' => 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-lp-sidebar text-sm font-bold text-lp-sky'])
                    <span class="min-w-0 flex-1">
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
                
            </div>
        @else
            <p class="mt-1 text-slate-500">Mau jualan juga? Opsi Buka Toko ada di Pengaturan.</p>
            <div class="mt-3 flex gap-2">
                <a href="/toko/pengaturan" class="btn-press rounded-xl border border-lp-primary px-4 py-2.5 font-semibold text-lp-deep">Ke Pengaturan</a>
                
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
@auth
    @include('partials.bar-keluar')
@endauth
<div class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100 text-sm">
    <p class="font-display text-sm font-semibold text-lp-ink">Tentang LapakPilot</p>
    <p class="mt-1 text-slate-500">LapakPilot adalah marketplace tempat tiap toko dilayani agen AI-nya sendiri. Keputusan sensitif seperti refund selalu oleh pemilik toko masing-masing.</p>
</div>
</div>
@endsection
