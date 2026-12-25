@extends('layouts.shop')
@section('content')
<div class="mx-auto max-w-2xl">
@include('partials.tombol-kembali', ['href' => ($user?->penjual() ? '/konsol' : ($user?->akunPenjual() ? '/buka-toko' : '/toko/pengaturan')), 'label' => ($user?->penjual() ? 'Konsol' : ($user?->akunPenjual() ? 'Buka toko' : 'Pengaturan'))])
<p class="font-display mt-3 text-xl font-semibold text-lp-ink">Profil</p>
@auth
<div class="mt-4">
    {{-- Kepala profil ringkas --}}
    <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
      <div class="flex items-center gap-4">
        <span class="relative shrink-0">
            @include('partials.avatar', ['user' => $user, 'class' => 'h-16 w-16 text-2xl'])
            <button type="button" id="tombol-edit-avatar" aria-expanded="false" aria-controls="panel-avatar" aria-label="Edit foto profil"
                class="btn-press absolute -bottom-1 -right-1 flex h-7 w-7 items-center justify-center rounded-full bg-lp-primary text-white ring-2 ring-white">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.9 4.6a2.1 2.1 0 013 3L8 19.5 3.5 21l1.5-4.5Z"/></svg>
            </button>
        </span>
        <div class="min-w-0">
            <p class="font-display truncate text-lg font-semibold text-lp-ink">{{ $user->name }}</p>
            <p class="mt-0.5 flex flex-wrap items-center gap-2 text-[13px] text-slate-500">
                <span class="rounded-full bg-lp-sky/20 px-2.5 py-0.5 text-xs font-semibold text-lp-deep">{{ $user->akunPenjual() ? 'Penjual' : 'Pembeli' }} di LapakPilot</span>
                <span class="truncate">{{ $user->email }}</span>
            </p>
            <button type="button" id="tombol-ganti-foto" class="btn-press mt-2.5 rounded-full bg-lp-sky/15 px-3.5 py-1.5 text-xs font-semibold text-lp-deep">Ganti foto profil</button>
        </div>
      </div>
      <div id="panel-avatar" class="hidden overflow-hidden transition-all duration-300">
        <div class="mt-5 border-t border-slate-100 pt-4">
            <p class="text-sm font-semibold text-lp-ink">Pilih karakter bawaan</p>
            <p class="mt-0.5 text-[13px] text-slate-500">Ketuk karakter untuk langsung memakai.</p>
            <div class="mt-3 grid grid-cols-4 gap-3 sm:grid-cols-8">
                @foreach (\App\Support\AvatarPreset::karakter() as $id => $preset)
                    <form method="POST" action="/toko/akun/avatar">@csrf
                        <input type="hidden" name="preset" value="{{ $id }}">
                        <button class="group w-full text-center" aria-label="Pakai avatar {{ $preset['nama'] }}">
                            <span class="mx-auto block h-14 w-14 overflow-hidden rounded-full ring-2 {{ \App\Support\AvatarPreset::idResmi(str_starts_with($user->avatar ?? '', 'preset:') ? substr($user->avatar, 7) : null) === $id ? 'ring-lp-primary' : 'ring-transparent group-hover:ring-lp-sky' }}">
                                @include('partials.avatar', ['user' => (object) ['name' => $preset['nama'], 'avatar' => 'preset:' . $id], 'class' => 'h-14 w-14'])
                            </span>
                            <span class="mt-1 block text-[11px] font-medium text-slate-500">{{ $preset['nama'] }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
            <p class="mt-5 text-sm font-semibold text-lp-ink">Pilih avatar anonim</p>
            <p class="mt-0.5 text-[13px] text-slate-500">Tanpa foto pun profilmu memakai avatar anonim, bukan huruf awal.</p>
            <div class="mt-3 grid grid-cols-4 gap-3 sm:grid-cols-8">
                @foreach (\App\Support\AvatarPreset::anonim() as $id => $preset)
                    <form method="POST" action="/toko/akun/avatar">@csrf
                        <input type="hidden" name="preset" value="{{ $id }}">
                        <button class="group w-full text-center" aria-label="Pakai avatar {{ $preset['nama'] }}">
                            <span class="mx-auto block h-14 w-14 overflow-hidden rounded-full ring-2 {{ \App\Support\AvatarPreset::idResmi(str_starts_with($user->avatar ?? '', 'preset:') ? substr($user->avatar, 7) : null) === $id ? 'ring-lp-primary' : 'ring-transparent group-hover:ring-lp-sky' }}">
                                @include('partials.avatar', ['user' => (object) ['name' => $preset['nama'], 'avatar' => 'preset:' . $id], 'class' => 'h-14 w-14'])
                            </span>
                            <span class="mt-1 block text-[11px] font-medium text-slate-500">{{ str_replace('Anonim ', '', $preset['nama']) }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
            <div class="mt-5 rounded-3xl border border-lp-sky/40 bg-lp-sky/10 p-4">
                <p class="flex items-center gap-2 text-sm font-semibold text-lp-ink">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white text-lp-deep shadow-sm">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.9 4.6a2.1 2.1 0 013 3L8 19.5 3.5 21l1.5-4.5Z"/></svg>
                    </span>
                    Custom avatar sendiri
                </p>
                <p class="mt-1.5 text-[13px] leading-relaxed text-slate-500">Pakai fotomu sendiri dari album, atau ambil foto sekarang lewat kamera.</p>
                <div class="mt-3 grid grid-cols-2 gap-2.5">
                    <form method="POST" action="/toko/akun/avatar" enctype="multipart/form-data">@csrf
                        <label class="btn-press flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-3 py-3 text-center text-[13px] font-semibold text-lp-deep shadow-sm transition hover:border-lp-sky">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-9 9"/></svg>
                            Dari album foto
                            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="hidden" style="display:none" onchange="this.form.submit()">
                        </label>
                    </form>
                    <form method="POST" action="/toko/akun/avatar" enctype="multipart/form-data">@csrf
                        <label class="btn-press flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-2xl bg-lp-primary px-3 py-3 text-center text-[13px] font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8h3l2-3h6l2 3h3a1 1 0 011 1v10a1 1 0 01-1 1H4a1 1 0 01-1-1V9a1 1 0 011-1z"/><circle cx="12" cy="14" r="3.5"/></svg>
                            Ambil foto sekarang
                            <input type="file" name="foto" accept="image/*" capture="user" class="hidden" style="display:none" onchange="this.form.submit()">
                        </label>
                    </form>
                </div>
                <p class="mt-2.5 text-xs leading-relaxed text-slate-400">JPG, PNG, atau WebP, maksimal 2 MB. Di desktop pilihan kamera biasanya membuka penjelajah berkas.</p>
            </div>
        </div>
      </div>
    </div>
    <script>
    (function () {
        var tombol = document.getElementById('tombol-edit-avatar');
        var panel = document.getElementById('panel-avatar');
        var ganti = document.getElementById('tombol-ganti-foto');
        if (tombol && panel) tombol.addEventListener('click', function () {
            var buka = panel.classList.toggle('hidden') === false;
            tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
        });
        if (ganti && panel) ganti.addEventListener('click', function () { panel.classList.remove('hidden'); if (tombol) tombol.setAttribute('aria-expanded', 'true'); panel.scrollIntoView({behavior: 'smooth', block: 'nearest'}); });
    })();
    </script>

    @if ($akunPenjual)
        @if ($tokoNara && $statistikToko)
            <div class="mt-4">@include('partials.ringkasan-toko-profil')</div>
        @else
            <div class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
                <p class="font-display text-base font-semibold text-lp-ink">Ringkasan toko</p>
                <p class="mt-1 text-[13px] leading-relaxed text-slate-500">Akunmu penjual, tetapi toko belum dibuka. Ringkasan pesanan, omzet, ulasan, dan produk tampil sesudah toko dibuat.</p>
                <a href="/buka-toko" class="btn-press mt-4 inline-flex rounded-2xl bg-lp-primary px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Buka toko</a>
            </div>
        @endif
    @else
        <div class="mt-4">@include('partials.lencana-level')</div>
        <div class="mt-4">@include('partials.statistik-akun')</div>
    @endif
    @if ($user->penjual())
        <section class="nara-profil-tautan" aria-labelledby="judul-tautan-nara">
            <div>
                <p>Pengaturan Nara terpadu</p>
                <h2 id="judul-tautan-nara" class="font-display">Batasan Nara ada di tab Pengaturan Nara</h2>
                <span>Status sekarang {{ \App\Support\BatasanNara::status($batasanNara) }}. Preset, saklar kemampuan, jam, nominal, persetujuan, dan pagar harga ada di tab Pengaturan Nara. Audit Margin dan Pemasok tab tersendiri.</span>
            </div>
            <a href="/pengaturan-nara?tab=lanjutan">Buka Pengaturan Nara</a>
        </section>
    @elseif (! $akunPenjual)
        @include('partials.batasan-nara-profil')
    @endif

    @if ($akunPenjual)
        @if ($tokoNara)
            {{-- Info toko penjual. Tidak ada alamat checkout pembeli di sini. --}}
            <form method="POST" action="/profil-toko" class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
                @csrf
                <p class="font-display text-base font-semibold text-lp-ink">Info toko</p>
                <p class="mt-0.5 text-[13px] text-slate-500">Kontak, kota, dan alamat toko untuk pengelolaan tokomu.</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="text-[13px] font-medium text-slate-600">Nama toko</span>
                        <input name="name" required maxlength="120" value="{{ old('name', $tokoNara->name) }}" autocomplete="organization"
                            class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm font-medium outline-none transition focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/25">
                    </label>
                    <label class="block">
                        <span class="text-[13px] font-medium text-slate-600">Kontak toko</span>
                        <input name="contact_phone" maxlength="30" value="{{ old('contact_phone', $tokoNara->contact_phone) }}" placeholder="0812xxxxxxx" inputmode="tel" autocomplete="tel"
                            class="tnum mt-1.5 w-full rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm font-medium outline-none transition focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/25">
                    </label>
                    <label class="block sm:col-span-2">
                        <span class="text-[13px] font-medium text-slate-600">Kota toko</span>
                        <input name="city" required maxlength="80" value="{{ old('city', $tokoNara->city) }}" placeholder="Misalnya: Semarang" autocomplete="address-level2"
                            class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm font-medium outline-none transition focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/25">
                    </label>
                    <label class="block sm:col-span-2">
                        <span class="text-[13px] font-medium text-slate-600">Alamat toko</span>
                        <textarea name="address" rows="2" maxlength="300" placeholder="Jalan, nomor, RT/RW, kelurahan, kecamatan" autocomplete="street-address"
                            class="mt-1.5 w-full resize-none rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm font-medium outline-none transition focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/25">{{ old('address', $tokoNara->address) }}</textarea>
                    </label>
                </div>
                <button class="btn-press mt-5 w-full rounded-2xl bg-lp-primary px-4 py-3.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep sm:w-auto sm:px-8">Simpan Info Toko</button>
            </form>

            {{-- QRIS manual toko: gambar privat, bukti bayar diverifikasi penjual. --}}
            <form method="POST" action="/profil-toko/qris" enctype="multipart/form-data" class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
                @csrf
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-display text-base font-semibold text-lp-ink">QRIS manual toko</p>
                        <p class="mt-0.5 max-w-xl text-[13px] leading-relaxed text-slate-500">Unggah gambar QRIS tokomu. Pembeli memindai QR ini, membayar nominal persis termasuk kode unik dari server, lalu mengunggah bukti bayar yang kamu terima atau tolak di detail pesanan. Tanpa payment gateway dan tanpa biaya gateway.</p>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ \App\Support\PembayaranQris::qrisSiap($tokoNara) ? 'bg-lp-green/25 text-lp-deep' : 'bg-lp-sky/20 text-lp-deep' }}">{{ \App\Support\PembayaranQris::qrisSiap($tokoNara) ? 'QRIS aktif' : 'QRIS belum aktif' }}</span>
                </div>
                <div class="mt-4 grid gap-4 sm:grid-cols-[160px_1fr] sm:items-start">
                    @if ($tokoNara->qris_image_path)
                        <img src="/profil-toko/qris/gambar" alt="QRIS {{ $tokoNara->name }}" class="mx-auto w-36 rounded-2xl border border-slate-200 bg-white p-2 sm:mx-0">
                    @else
                        <div class="mx-auto flex h-36 w-36 items-center justify-center rounded-2xl border border-dashed border-lp-sky bg-lp-bg px-3 text-center text-xs font-semibold text-lp-deep sm:mx-0">Belum ada gambar QRIS</div>
                    @endif
                    <div class="space-y-4">
                        <label class="block">
                            <span class="text-[13px] font-medium text-slate-600">Nama penerima QRIS</span>
                            <input name="qris_receiver_name" maxlength="120" value="{{ old('qris_receiver_name', $tokoNara->qris_receiver_name) }}" placeholder="Persis seperti nama yang muncul saat QR dipindai"
                                class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm font-medium outline-none transition focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/25">
                        </label>
                        <label class="block">
                            <span class="text-[13px] font-medium text-slate-600">Gambar QRIS toko <span class="font-normal text-slate-400">(JPG, PNG, WebP, maks 3 MB)</span></span>
                            <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp" class="mt-1.5 block w-full rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm file:mr-3 file:rounded-full file:border-0 file:bg-lp-sky/30 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-lp-deep">
                        </label>
                        <label class="flex cursor-pointer items-center gap-3 text-sm font-medium text-slate-700">
                            <input type="checkbox" name="qris_enabled" value="1" @checked(old('qris_enabled', $tokoNara->qris_enabled)) class="h-4 w-4 accent-lp-primary">
                            Aktifkan QRIS manual di checkout pembeli
                        </label>
                        @error('gambar')<p class="text-sm font-medium text-lp-deep">{{ $message }}</p>@enderror
                    </div>
                </div>
                <button class="btn-press mt-5 w-full rounded-2xl bg-lp-primary px-4 py-3.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep sm:w-auto sm:px-8">Simpan QRIS Toko</button>
            </form>
        @endif
    @else
    {{-- Info profil, label di atas field --}}
    <form method="POST" action="/toko/akun/profil" class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
        @csrf
        <p class="font-display text-base font-semibold text-lp-ink">Info profil</p>
        <p class="mt-0.5 text-[13px] text-slate-500">Dipakai untuk checkout dan pengiriman.</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="block">
                <span class="text-[13px] font-medium text-slate-600">Nama</span>
                <input name="name" required value="{{ old('name', $user->name) }}" autocomplete="name"
                    class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm font-medium outline-none transition focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/25">
            </label>
            <label class="block">
                <span class="text-[13px] font-medium text-slate-600">Nomor WhatsApp</span>
                <input name="phone" value="{{ old('phone', $user->phone) }}" placeholder="0812xxxxxxx" inputmode="tel" autocomplete="tel"
                    class="tnum mt-1.5 w-full rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm font-medium outline-none transition focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/25">
            </label>
            <label class="block sm:col-span-2">
                <span class="text-[13px] font-medium text-slate-600">Kota</span>
                <input name="city" value="{{ old('city', $user->city) }}" placeholder="Misalnya: Semarang" autocomplete="address-level2"
                    class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm font-medium outline-none transition focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/25">
            </label>
            <label class="block sm:col-span-2">
                <span class="text-[13px] font-medium text-slate-600">Alamat</span>
                <textarea name="address" rows="2" placeholder="Jalan, nomor rumah, RT/RW, kelurahan, kecamatan" autocomplete="street-address"
                    class="mt-1.5 w-full resize-none rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3 text-sm font-medium outline-none transition focus:border-lp-primary focus:bg-white focus:ring-4 focus:ring-lp-sky/25">{{ old('address', $user->address) }}</textarea>
            </label>
        </div>
        <button class="btn-press mt-5 w-full rounded-2xl bg-lp-primary px-4 py-3.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep sm:w-auto sm:px-8">Simpan Profil</button>
    </form>

    <div class="mt-4">@include('partials.alamat-tersimpan')</div>

    @endif

    {{-- Info pribadi --}}
    <div class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
        <p class="font-display text-base font-semibold text-lp-ink">Info pribadi</p>
        <div class="mt-3 divide-y divide-slate-100 text-sm">
            <div class="flex items-center gap-3 py-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-lp-sky/20 text-lp-deep">
                    <svg class="h-4.5 w-4.5 h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M4 5h16a1 1 0 011 1v12a1 1 0 01-1 1H4a1 1 0 01-1-1V6a1 1 0 011-1z"/></svg>
                </span>
                <span class="w-24 shrink-0 text-slate-500">Email</span>
                <span class="min-w-0 flex-1 truncate font-medium">{{ $user->email }}</span>
            </div>
            <div class="flex items-center gap-3 py-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-lp-sky/20 text-lp-deep">
                    <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 100-8 4 4 0 000 8zm-7 8a7 7 0 0114 0"/></svg>
                </span>
                <span class="w-24 shrink-0 text-slate-500">Peran</span>
                <span class="min-w-0 flex-1 font-medium">{{ $user->penjual() ? 'Penjual, mengelola ' . $tokoNara->name : ($user->akunPenjual() ? 'Penjual, toko belum dibuka' : 'Pembeli') }}</span>
            </div>
            <div class="flex items-center gap-3 py-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-lp-sky/20 text-lp-deep">
                    <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V5a2 2 0 012-2h4a2 2 0 012 2v2m-9 0h10a2 2 0 012 2v9a2 2 0 01-2 2H7a2 2 0 01-2-2V9a2 2 0 012-2z"/></svg>
                </span>
                <span class="w-24 shrink-0 text-slate-500">Bergabung</span>
                <span class="tnum min-w-0 flex-1 font-medium">{{ $user->created_at->translatedFormat('d M Y') }}</span>
            </div>
        </div>
        @if ($akunPenjual && $tokoNara)
            <div class="mt-3 divide-y divide-slate-100 text-sm">
                <div class="flex items-center gap-3 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-lp-sky/20 text-lp-deep">
                        <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M5 4h4l2 5-2.5 1.5a12 12 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/></svg>
                    </span>
                    <span class="w-24 shrink-0 text-slate-500">Kontak toko</span>
                    <span class="tnum min-w-0 flex-1 break-words font-medium">{{ $tokoNara->contact_phone ?: 'Belum diisi' }}</span>
                </div>
                <div class="flex items-center gap-3 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-lp-sky/20 text-lp-deep">
                        <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.5 7-11a7 7 0 10-14 0c0 5.5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                    </span>
                    <span class="w-24 shrink-0 text-slate-500">Alamat toko</span>
                    <span class="min-w-0 flex-1 break-words font-medium">{{ collect([$tokoNara->address, $tokoNara->city])->filter()->implode(', ') ?: 'Belum diisi' }}</span>
                </div>
            </div>
        @elseif (! $akunPenjual)
            <p class="mt-2 flex items-start gap-2 rounded-2xl bg-lp-sky/10 px-4 py-3 text-xs leading-relaxed text-slate-500">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-lp-deep" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8h.01M11 12h1v4h1m-1-9a9 9 0 100 18 9 9 0 000-18z"/></svg>
                Kota dan alamatmu terisi otomatis saat checkout, ongkir terdeteksi dari kotamu.
            </p>
        @endif
    </div>
    <div class="h-20 md:h-4"></div>
</div>
@else
<div class="mx-auto mt-6 max-w-md rounded-3xl border border-slate-200 bg-white px-4 py-8 text-center shadow-sm shadow-slate-100">
    <p class="font-display font-semibold text-lp-ink">Masuk dulu untuk mengubah profil</p>
    <p class="mx-auto mt-1 max-w-xs text-sm text-slate-500">Sebagai tamu identitasmu hanya nama di perangkat ini{{ $nama ? ', saat ini "' . $nama . '"' : '' }}.</p>
    <div class="mt-4 flex justify-center gap-2">
        <a href="/toko/masuk" class="btn-press rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Masuk</a>
        <a href="/toko/daftar" class="btn-press rounded-xl border border-lp-primary px-5 py-2.5 text-sm font-semibold text-lp-deep">Daftar</a>
    </div>
</div>
@endauth
</div>
@endsection
