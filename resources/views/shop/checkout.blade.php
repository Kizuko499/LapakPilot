@extends('layouts.shop')
@section('content')
@php
    $namaDepanCo = trim(explode(' ', trim($profil->name ?? session('buyer_name') ?? ''))[0] ?? '');
    $totalDasarCo = $subtotal + (($ongkirAuto ?? null) ? array_sum(array_column($ongkirAuto, 'fee')) : 0);
    $totalCo = $totalDasarCo - ($kuponTerpilih['diskon'] ?? 0);
    $namaMetodeCo = [
        'cod' => 'COD', 'qris_manual' => 'QRIS Manual',
        'ewallet_gopay' => 'GoPay', 'ewallet_ovo' => 'OVO', 'ewallet_dana' => 'DANA',
        'ewallet_shopeepay' => 'ShopeePay', 'ewallet_linkaja' => 'LinkAja',
        'va_bca' => 'BCA Virtual Account', 'va_mandiri' => 'Mandiri Virtual Account',
        'va_bri' => 'BRI Virtual Account', 'va_bni' => 'BNI Virtual Account',
        'va_bsi' => 'BSI Virtual Account', 'va_permata' => 'Permata Virtual Account',
    ];
    $metodeAwalCo = old('metode', $metodeTerakhir ?? 'cod');
    if (! isset($namaMetodeCo[$metodeAwalCo])) {
        $metodeAwalCo = 'cod';
    }
    $alamatRingkasCo = old('alamat', $alamatUtama->alamat ?? $profil->address ?? '');
    $kotaRingkasCo = old('kota', $alamatUtama->kota ?? $profil->city ?? '');
    $alamatLengkapCo = trim($alamatRingkasCo) !== '' && trim(old('buyer_name', $profil->name ?? session('buyer_name') ?? '')) !== '';
@endphp
<div class="lp-co">
@include('partials.tombol-kembali', ['href' => '/toko/keranjang', 'label' => 'Keranjang'])
<p class="lp-co-eyebrow mt-4">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8h15l-1.5 9h-12z"/><path d="M6 8 5 3H2"/><circle cx="9" cy="20" r="1.6"/><circle cx="17" cy="20" r="1.6"/></svg>
    Checkout satu halaman
</p>
<h1 class="font-display mt-3 text-[28px] leading-tight font-extrabold tracking-tight text-lp-ink lg:text-[34px]">Hampir selesai{{ $namaDepanCo !== '' ? ', ' . $namaDepanCo : '' }}</h1>
<p class="mt-2 max-w-xl text-sm leading-relaxed text-slate-500 lg:text-[15px]">Tinggal periksa sebentar saja. <strong class="font-semibold text-slate-700">Tidak ada yang berubah</strong> sebelum kamu menekan Buat Pesanan.</p>
<ol class="mt-5 flex flex-wrap gap-2 text-[12.5px] font-bold" aria-label="Langkah checkout">
    <li class="lp-co-pil"><span class="lp-co-tanda"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg></span>Alamat</li>
    <li class="lp-co-pil"><span class="lp-co-tanda"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg></span>Barang dan kupon</li>
    <li class="lp-co-pil aktif" aria-current="step"><span class="lp-co-tanda"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5h11A2.5 2.5 0 0 1 20 7.5v9A2.5 2.5 0 0 1 17.5 19h-11A2.5 2.5 0 0 1 4 16.5z"/><path d="M15.5 12h4.5v3h-4.5a1.5 1.5 0 0 1 0-3Z"/></svg></span>Pembayaran</li>
</ol>
<form method="POST" action="/toko/checkout" data-sekali class="mt-6 grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_350px] lg:gap-7">
    @csrf
<input type="hidden" name="checkout_token" value="{{ session('checkout_token') }}">
    <div class="grid min-w-0 gap-4 lg:gap-5">
    {{-- Kartu alamat ringkas, form lengkap di balik Ubah --}}
    <section class="lp-co-kartu">
        <div class="lp-co-kepala">
            <span class="lp-co-ikon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-5.5 7-11a7 7 0 1 0-14 0c0 5.5 7 11 7 11Z"/><circle cx="12" cy="10" r="2.8"/></svg></span>
            <div class="min-w-0 flex-1">
                <h2 class="font-display text-[17px] font-bold text-lp-ink">Dikirim ke mana?</h2>
                <p class="mt-0.5 text-[13px] text-slate-500">Alamat ini yang akan dipakai kurir, ya.</p>
            </div>
        </div>
        <div class="lp-co-isi">
            @if ($alamatLengkapCo)
            <p class="flex flex-wrap items-center gap-2.5">
                <span class="text-base font-extrabold text-lp-ink">{{ old('buyer_name', $profil->name ?? session('buyer_name')) }}</span>
                @if (($alamatUtama ?? null) || (($alamats ?? collect())->isNotEmpty()))
                <span class="lp-co-badge-hijau">ALAMAT UTAMA</span>
                @endif
            </p>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $alamatRingkasCo }}{{ $kotaRingkasCo !== '' && ! str_contains($alamatRingkasCo, $kotaRingkasCo) ? ', ' . $kotaRingkasCo : '' }}@if (($profil->phone ?? null))<br>WhatsApp {{ $profil->phone }}@endif</p>
            @endif
            <p class="lp-co-kabar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                <span>Ongkir{{ $kotaRingkasCo !== '' ? ' ke ' . $kotaRingkasCo : '' }} sudah kami hitungkan otomatis, jadi kamu tidak perlu menebak-nebak.</span>
            </p>
            <details class="lp-co-ubah" @if (! $alamatLengkapCo || $errors->any()) open @endif>
                <summary class="btn-press">Ubah alamat<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></summary>
                <div class="mt-3">
                    @include('partials.form-alamat-checkout', [
                        'profil' => $profil,
                        'alamats' => $alamats ?? collect(),
                        'alamatUtama' => $alamatUtama ?? null,
                        'prefixAlamat' => 'ongkir',
                        'tampilTujuan' => ! ($ongkirAuto ?? null),
                    ])
                </div>
            </details>
        </div>
    </section>
    {{-- Barang per toko --}}
    <section class="lp-co-kartu">
        <div class="lp-co-kepala">
            <span class="lp-co-ikon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8h14l-1.2 11a2 2 0 0 1-2 1.8H8.2a2 2 0 0 1-2-1.8z"/><path d="M8.5 10V6.5a3.5 3.5 0 0 1 7 0V10"/></svg></span>
            <div class="min-w-0 flex-1">
                <h2 class="font-display text-[17px] font-bold text-lp-ink">Barang kamu</h2>
                <p class="mt-0.5 text-[13px] text-slate-500">Periksa barangnya, punya kupon bisa dipakai di bawah.</p>
            </div>
        </div>
        <div class="lp-co-isi grid gap-5">
    @foreach (collect($items)->groupBy(fn ($it) => $it['product']->store_id) as $grupToko)
        @php
            $tokoGrup = $grupToko->first()['product']->store;
        @endphp
        <div>
            <div class="flex items-center gap-2">
                @include('partials.avatar-toko', ['toko' => $tokoGrup, 'class' => 'flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-lp-sidebar text-[11px] font-bold text-lp-sky'])
                <span class="text-sm font-semibold text-lp-ink">{{ $tokoGrup->name }}</span>
                <span class="text-xs text-slate-400">{{ $tokoGrup->city }}</span>
            </div>
            <div class="mt-2 divide-y divide-slate-100">
            @foreach ($grupToko as $it)
                <div class="flex items-center gap-3.5 py-3 first:pt-1 last:pb-0">
                    @if ($it['product']->image && \App\Support\MediaProduk::tampil($it['product']->image))
                        <img src="{{ $it['product']->image }}" alt="{{ $it['product']->name }}" class="h-[52px] w-[52px] shrink-0 rounded-2xl object-cover lg:h-[60px] lg:w-[60px]">
                    @else
                        <div class="flex h-[52px] w-[52px] shrink-0 items-center justify-center rounded-2xl bg-lp-bg font-bold text-lp-deep lg:h-[60px] lg:w-[60px]">{{ substr($it['product']->name, 0, 1) }}</div>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="line-clamp-1 text-[15px] font-semibold text-slate-800">{{ $it['product']->name }}</p>
                        <p class="tnum mt-0.5 text-[13px] text-slate-400">{{ $it['qty'] }} pcs × Rp{{ number_format($it['product']->price, 0, ',', '.') }}</p>
                    </div>
                    <p class="tnum text-[15px] font-extrabold text-lp-ink">Rp{{ number_format($it['total'], 0, ',', '.') }}</p>
                </div>
            @endforeach
            </div>
            @if (\App\Support\OngkirToko::kurirToko($tokoGrup) !== [])
            <label class="lp-co-kurir mt-4 block">
                <span class="flex items-center gap-3">
                    <span class="lp-co-ikon-kecil" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.8"/><circle cx="17.5" cy="18" r="1.8"/></svg></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-bold text-lp-ink">Kurir {{ $tokoGrup->name }}</span>
                        <span class="block text-xs text-slate-500">Pilih pengiriman yang paling pas buatmu.</span>
                    </span>
                </span>
                <select name="kurir[{{ $tokoGrup->id }}]" data-kurir-toko="{{ $tokoGrup->id }}" class="mt-3 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    @foreach (\App\Support\OngkirToko::kurirToko($tokoGrup) as $kurirPilihan)
                    <option value="{{ $kurirPilihan['nama'] }}">{{ $kurirPilihan['nama'] }}{{ $kurirPilihan['biaya_dasar'] > 0 ? ' · tambahan Rp' . number_format($kurirPilihan['biaya_dasar'], 0, ',', '.') : ' · tanpa tambahan' }}</option>
                    @endforeach
                </select>
            </label>
            @endif
        </div>
    @endforeach
        </div>
    </section>
    <section class="lp-co-kartu">
        <p class="flex items-center gap-2.5 font-display text-[15px] font-bold text-lp-ink">@include('partials.ikon-pengaturan', ['nama' => 'kupon', 'class' => 'h-9 w-9'])Punya kode kupon?</p>
        <div id="kupon-terpakai" class="mt-3 {{ $kuponTerpilih ? 'flex' : 'hidden' }} items-center gap-3 rounded-2xl border border-lp-green/50 bg-lp-green/10 px-3.5 py-3">
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-lp-ink">Kupon <span id="kupon-terpakai-kode">{{ $kuponTerpilih['kupon']->kode ?? '' }}</span> sedang dipakai</p>
                <p class="tnum text-xs text-slate-500">Potongan <span id="kupon-terpakai-diskon">Rp{{ number_format($kuponTerpilih['diskon'] ?? 0, 0, ',', '.') }}</span> untuk barang dari toko pemilik kupon.</p>
            </div>
            <button type="button" id="kupon-lepas" class="btn-press shrink-0 rounded-full border border-lp-deep/30 bg-white px-3.5 py-1.5 text-xs font-semibold text-lp-deep">Lepas</button>
        </div>
        @if (! empty($daftarKupon))
            <p class="mt-4 text-xs font-bold tracking-wide text-slate-500 uppercase">Kupon yang bisa dipakai</p>
            <div class="mt-2 space-y-2">
                @foreach ($daftarKupon as $d)
                    @php
                        $terpakai = $kuponTerpilih && $kuponTerpilih['kupon']->id === $d['kupon']->id;
                    @endphp
                    <button type="button" @disabled(! $d['bisa'])
                        data-kupon-pilih data-kode="{{ $d['kupon']->kode }}" data-kupon-id="{{ $d['kupon']->id }}" data-diskon="{{ $d['diskon'] }}"
                        aria-pressed="{{ $terpakai ? 'true' : 'false' }}"
                        class="flex w-full items-center gap-3 rounded-2xl border border-dashed px-3.5 py-3 text-left {{ $terpakai ? 'border-lp-green bg-lp-green/10 ring-1 ring-lp-green/50' : 'border-lp-sky' }} {{ $d['bisa'] ? 'btn-press cursor-pointer' : 'cursor-not-allowed opacity-60' }}">
                        @include('partials.ikon-pengaturan', ['nama' => 'kupon', 'class' => 'h-11 w-11 shrink-0'])
                        <span class="min-w-0 flex-1">
                            <span class="block font-display text-sm font-bold tracking-wide text-lp-ink">{{ $d['kupon']->kode }} <span class="font-sans text-xs font-medium text-slate-500">· {{ $d['kupon']->store->name ?? 'Toko' }} · {{ $d['kupon']->jenisLabel() }} · {{ $d['kupon']->syaratTeks() }}</span></span>
                            @if ($d['bisa'])
                                <span class="tnum block text-xs text-slate-500">Hemat Rp{{ number_format($d['diskon'], 0, ',', '.') }} untuk isi keranjangmu</span>
                            @else
                                <span class="block text-xs text-slate-500">{{ $d['alasan'] }}</span>
                            @endif
                        </span>
                        @if ($terpakai)
                            <span data-kupon-label class="shrink-0 rounded-full bg-lp-green/20 px-2.5 py-1 text-[11px] font-bold text-lp-deep ring-1 ring-lp-green/50">Terpakai</span>
                        @elseif ($d['bisa'])
                            <span data-kupon-label class="shrink-0 rounded-full bg-lp-sky/20 px-2.5 py-1 text-[11px] font-bold text-lp-deep ring-1 ring-lp-sky/50">Pakai</span>
                        @else
                            <span data-kupon-label class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-500 ring-1 ring-slate-200">Belum bisa</span>
                        @endif
                    </button>
                @endforeach
            </div>
        @else
            <p class="mt-3 rounded-2xl bg-lp-bg px-3.5 py-3 text-sm text-slate-500">Belum ada kupon promo aktif dari toko mana pun.</p>
        @endif
        <div class="mt-4">
            <label for="input-kupon" class="text-xs font-medium text-slate-500">Atau redeem kode kupon sendiri</label>
            <div class="mt-1.5 flex gap-2">
                <input id="input-kupon" name="kupon" value="{{ old('kupon', $kuponTerpilih['kupon']->kode ?? session('kupon_pilihan')) }}" maxlength="30" autocomplete="off" placeholder="Kode kupon, misalnya HEMAT10" class="lp-co-kupon-input min-w-0 flex-1 rounded-2xl border border-dashed border-slate-300 px-3.5 py-3 text-sm uppercase">
                <button type="button" id="kupon-redeem" class="btn-press shrink-0 rounded-2xl bg-lp-sky/25 px-5 py-3 text-sm font-extrabold text-lp-deep hover:bg-lp-sky/40">Pakai</button>
            </div>
            <p id="kupon-redeem-pesan" class="mt-1.5 hidden text-xs font-medium" role="status" aria-live="polite"></p>
        </div>
        <p id="kupon-catatan" class="mt-2 text-[11px] leading-relaxed text-slate-400">Kupon berlaku untuk barang dari toko pemilik kupon. Potongan dihitung server dan tampil di ringkasan serta Detail pesanan.@if (session('kupon_pilihan') && $kuponTerpilih) {{ session('kupon_sumber') === 'asisten' ? 'Kode ini dipilihkan Asisten Belanja untukmu' : 'Kode ini sedang terpasang untukmu' }}, boleh diganti atau dilepas.@elseif (session('kupon_pilihan')) Kode tersimpanmu belum bisa dipakai untuk keranjang ini, alasannya ada di daftar kupon di atas.@endif</p>
    </section>
    @include('partials.metode-pembayaran', ['qrisSiap' => $qrisSiap ?? false, 'metodeTerakhir' => $metodeTerakhir ?? null])
    @if ($errors->any())
        <p class="rounded-2xl bg-lp-bg px-4 py-3 text-sm font-medium text-lp-deep">{{ $errors->first() }}</p>
    @endif
    </div>
    {{-- Ringkasan sticky PC, di HP dibuka lewat Lihat rincian --}}
    <aside id="ringkasan-checkout" class="lp-co-kartu lp-co-ringkasan">
        <div class="flex items-center gap-3">
            <span class="lp-co-ikon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12v18l-2-1.5L14 21l-2-1.5L10 21l-2-1.5L6 21z"/><path d="M9 8h6M9 12h6"/></svg></span>
            <div class="min-w-0 flex-1">
                <h2 class="font-display text-base font-bold text-lp-ink">Ringkasan bayar</h2>
                <p class="mt-0.5 text-xs text-slate-500">Semua angka dari server, transparan.</p>
            </div>
        </div>
        <div class="mt-4 text-sm">
            <div class="flex items-center justify-between py-2">
                <p class="text-slate-500">Subtotal barang</p>
                <p class="tnum font-bold text-lp-ink">Rp{{ number_format($subtotal, 0, ',', '.') }}</p>
            </div>
            <div id="baris-potongan-kupon" class="{{ $kuponTerpilih ? 'flex' : 'hidden' }} items-center justify-between py-2">
                <p class="text-slate-500">Potongan kupon <span id="ringkasan-kupon-kode" class="font-semibold text-lp-deep">{{ $kuponTerpilih['kupon']->kode ?? '' }}</span></p>
                <p id="ringkasan-kupon-diskon" class="tnum font-bold text-lp-deep">-Rp{{ number_format($kuponTerpilih['diskon'] ?? 0, 0, ',', '.') }}</p>
            </div>
            <div id="baris-ongkir" class="space-y-1">
            @if ($ongkirAuto ?? null)
                @foreach ($ongkirAuto as $o)
                    <div class="flex items-start justify-between gap-3 py-2">
                        <p class="text-slate-500">Ongkir {{ $o['toko']->name }} <span class="block text-xs text-slate-400">{{ ucfirst($o['label']) }}</span></p>
                        <p class="tnum shrink-0 font-bold text-lp-ink">{{ $o['fee'] === 0 ? 'Gratis' : 'Rp' . number_format($o['fee'], 0, ',', '.') }}</p>
                    </div>
                @endforeach
            @endif
            </div>
            @if ($ongkirAuto ?? null)
                <div class="lp-co-total mt-3">
                    <p class="text-[13px] font-bold text-slate-500">Total bayar</p>
                    <p data-total-bayar data-total-dasar="{{ $totalDasarCo }}" class="tnum font-display text-[25px] leading-none font-extrabold tracking-tight text-lp-ink">Rp{{ number_format($totalCo, 0, ',', '.') }}</p>
                </div>
            @else
                @foreach ($storesToko ?? [] as $ts)
                    <p class="py-1 text-xs leading-relaxed text-slate-400">Ongkir {{ $ts->name }}: {{ \App\Support\OngkirToko::ringkasanTeks($ts) }} Isi kota tujuan di atas supaya rincian ongkir tampil dan masuk total.</p>
                @endforeach
                <div class="lp-co-total mt-3">
                    <p class="text-[13px] font-bold text-slate-500">Total bayar</p>
                    <p data-total-bayar data-total-dasar="{{ $totalDasarCo }}" class="tnum font-display text-[25px] leading-none font-extrabold tracking-tight text-lp-ink">Rp{{ number_format($totalCo, 0, ',', '.') }}</p>
                </div>
            @endif
        </div>
        <div class="mt-4 flex items-center gap-2 text-[13px] text-slate-500">
            <span>Bayar dengan <strong data-metode-nama class="font-bold text-lp-ink">{{ $namaMetodeCo[$metodeAwalCo] }}</strong></span>
            <button type="button" data-ganti-metode class="btn-press ml-auto font-extrabold text-lp-primary">Ganti</button>
        </div>
        <button class="btn-press mt-5 hidden w-full items-center justify-center gap-2 rounded-[18px] bg-lp-primary px-6 py-4 text-[15px] font-extrabold text-white shadow-lg shadow-blue-600/25 transition hover:bg-lp-deep lg:flex">
            Buat Pesanan
            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
        <ul class="mt-5 grid gap-3 text-[13px] leading-relaxed text-slate-600">
            <li class="flex items-start gap-2.5"><span class="lp-co-cek" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m5 13 4 4L19 7"/></svg></span><span>Harga dan ongkir dihitung server, tidak berubah diam-diam.</span></li>
            <li class="flex items-start gap-2.5"><span class="lp-co-cek" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m5 13 4 4L19 7"/></svg></span><span>Harga deal hasil nego kamu terkunci 24 jam.</span></li>
        </ul>
    </aside>
    <div class="h-28 lg:hidden" aria-hidden="true"></div>
    {{-- Bar melayang HP --}}
    <div class="bar-aksi-bawah bar-aksi-fokus lp-co-bar fixed z-10 flex items-center gap-3 lg:hidden">
        <div class="min-w-0 leading-tight">
            <p class="truncate text-xs font-semibold text-slate-500">Total bayar · <span data-metode-nama>{{ $namaMetodeCo[$metodeAwalCo] }}</span></p>
            <p data-total-bayar data-total-dasar="{{ $totalDasarCo }}" class="tnum font-display text-[21px] leading-tight font-extrabold tracking-tight text-lp-ink">Rp{{ number_format($totalCo, 0, ',', '.') }}</p>
            <button type="button" data-lihat-rincian class="text-xs font-extrabold text-lp-primary">Lihat rincian</button>
        </div>
        <button class="btn-press ml-auto shrink-0 rounded-2xl bg-lp-primary px-6 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-blue-600/25 transition hover:bg-lp-deep">Buat Pesanan</button>
    </div>
</form>
</div>
<script>
(function () {
    function namaMetode(nama) {
        document.querySelectorAll('[data-metode-nama]').forEach(function (el) { el.textContent = nama; });
    }
    document.addEventListener('change', function (e) {
        if (e.target.matches('input[name="metode"]')) {
            var kartu = e.target.closest('[data-metode-kartu]');
            var label = kartu ? kartu.querySelector('.text-sm') : null;
            if (label) namaMetode(label.textContent.trim());
        }
    });
    document.addEventListener('click', function (e) {
        var pilihan = e.target.closest('[data-metode-pilih]');
        if (pilihan) namaMetode(pilihan.dataset.nama);
        if (e.target.closest('[data-ganti-metode]')) {
            var buka = document.querySelector('[data-metode-buka]');
            if (buka) buka.click();
        }
        if (e.target.closest('[data-lihat-rincian]')) {
            var ringkasan = document.getElementById('ringkasan-checkout');
            if (ringkasan) {
                ringkasan.classList.toggle('tampil-rincian');
                if (ringkasan.classList.contains('tampil-rincian')) ringkasan.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    });
})();
</script>
<script>
(function () {
    var input = document.getElementById('input-kupon');
    if (!input) return;
    var tombolDaftar = Array.prototype.slice.call(document.querySelectorAll('[data-kupon-pilih]'));
    var banner = document.getElementById('kupon-terpakai');
    var baris = document.getElementById('baris-potongan-kupon');
    var csrf = document.querySelector('input[name="_token"]').value;
    function rp(n) { return 'Rp' + n.toLocaleString('id-ID'); }
    function kirim(url, data) {
        var body = new URLSearchParams(data || {});
        body.append('_token', csrf);
        return fetch(url, { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: body, keepalive: true });
    }
    // Angka potongan selalu dari server (data-diskon), JS hanya menampilkannya.
    function terapkan(kode, diskon, kuponId) {
        input.value = kode || '';
        tombolDaftar.forEach(function (b) {
            var aktif = !!kode && (kuponId ? b.dataset.kuponId === String(kuponId) : b.dataset.kode === kode);
            b.setAttribute('aria-pressed', aktif ? 'true' : 'false');
            b.classList.toggle('border-lp-green', aktif);
            b.classList.toggle('bg-lp-green/10', aktif);
            b.classList.toggle('ring-1', aktif);
            b.classList.toggle('ring-lp-green/50', aktif);
            b.classList.toggle('border-lp-sky', !aktif);
            var label = b.querySelector('[data-kupon-label]');
            if (label && !b.disabled) label.textContent = aktif ? 'Terpakai' : 'Pakai';
        });
        banner.classList.toggle('hidden', !kode);
        banner.classList.toggle('flex', !!kode);
        baris.classList.toggle('hidden', !kode);
        baris.classList.toggle('flex', !!kode);
        if (kode) {
            document.getElementById('kupon-terpakai-kode').textContent = kode;
            document.getElementById('kupon-terpakai-diskon').textContent = rp(diskon);
            document.getElementById('ringkasan-kupon-kode').textContent = kode;
            document.getElementById('ringkasan-kupon-diskon').textContent = '-' + rp(diskon);
        }
        document.querySelectorAll('[data-total-bayar]').forEach(function (el) {
            el.textContent = rp(Math.max(0, parseInt(el.dataset.totalDasar, 10) - (kode ? diskon : 0)));
        });
    }
    tombolDaftar.forEach(function (b) {
        b.addEventListener('click', function () {
            if (b.disabled) return;
            b.disabled = true;
            // Potongan hanya ditampilkan sesudah server menerima kupon,
            // supaya total tidak menjanjikan diskon yang ditolak server.
            kirim('/toko/kupon/pakai', { kode: b.dataset.kode, kupon_id: b.dataset.kuponId })
                .then(function (r) { return r.json().then(function (j) { return { ok: r.ok && j.ok, j: j }; }); })
                .then(function (h) {
                    if (h.ok) terapkan(b.dataset.kode, parseInt(b.dataset.diskon, 10), b.dataset.kuponId);
                    else tampilPesan(h.j.pesan || 'Kupon belum bisa dipakai untuk keranjang ini.', false);
                })
                .catch(function () { tampilPesan('Kupon belum terkirim, periksa koneksimu lalu coba lagi.', false); })
                .finally(function () { b.disabled = false; });
        });
    });
    document.getElementById('kupon-lepas').addEventListener('click', function () {
        kirim('/toko/kupon/lepas')
            .then(function (r) { if (r.ok) terapkan('', 0); })
            .catch(function () { tampilPesan('Kupon belum terlepas, periksa koneksimu lalu coba lagi.', false); });
    });
    var pesanRedeem = document.getElementById('kupon-redeem-pesan');
    function tampilPesan(teks, ok) {
        pesanRedeem.textContent = teks;
        pesanRedeem.classList.remove('hidden');
        pesanRedeem.classList.toggle('text-lp-deep', !!ok);
        pesanRedeem.classList.toggle('text-slate-600', !ok);
    }
    document.getElementById('kupon-redeem').addEventListener('click', function () {
        var kode = input.value.trim().toUpperCase();
        if (!kode) { tampilPesan('Masukkan kode kuponnya dulu ya.', false); input.focus(); return; }
        var tombol = this; tombol.disabled = true; tombol.textContent = 'Memeriksa…';
        kirim('/toko/kupon/redeem', { kode: kode, asal: 'checkout' })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (h) {
                if (h.ok && h.j.ok) { terapkan(h.j.kode, h.j.diskon); tampilPesan(h.j.pesan, true); }
                else tampilPesan(h.j.pesan || 'Kode kupon belum bisa di-redeem.', false);
            })
            .catch(function () { tampilPesan('Redeem belum terkirim, periksa koneksimu lalu coba lagi.', false); })
            .finally(function () { tombol.disabled = false; tombol.textContent = 'Redeem'; });
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); document.getElementById('kupon-redeem').click(); }
    });
})();
</script>
<script>
(function () {
    var csrf = document.querySelector('input[name="_token"]').value;
    var baris = document.getElementById('baris-ongkir');
    if (!baris) return;
    function rp(n) { return 'Rp' + n.toLocaleString('id-ID'); }
    var timer = null, urut = 0, batal = null;
    function segarkan() {
        var body = new URLSearchParams();
        body.append('_token', csrf);
        var kota = document.getElementById('ongkir-kota');
        var provinsi = document.getElementById('ongkir-provinsi');
        var alamat = document.querySelector('select[name="alamat_id"]');
        var tujuan = document.querySelector('select[name="tujuan"]');
        var kupon = document.getElementById('input-kupon');
        if (kota) body.append('kota', kota.value);
        if (provinsi) body.append('provinsi', provinsi.value);
        if (alamat && alamat.value) body.append('alamat_id', alamat.value);
        if (tujuan) body.append('tujuan', tujuan.value);
        if (kupon && kupon.value.trim()) body.append('kupon', kupon.value.trim());
        document.querySelectorAll('[data-kurir-toko]').forEach(function (sel) {
            body.append('kurir[' + sel.dataset.kurirToko + ']', sel.value);
        });
        var saya = ++urut; if (batal) batal.abort(); batal = new AbortController();
        fetch('/toko/checkout/ongkir', { method: 'POST', signal: batal.signal, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: body })
            .then(function (r) { if (!r.ok) throw new Error('ongkir'); return r.json(); })
            .then(function (j) {
                if (saya !== urut) return;
                baris.textContent = '';
                (j.per_toko || []).forEach(function (o) {
                    var div = document.createElement('div');
                    div.className = 'flex items-start justify-between gap-3';
                    var kiri = document.createElement('p');
                    kiri.className = 'text-slate-500';
                    kiri.textContent = 'Ongkir ' + o.nama_toko;
                    var kecil = document.createElement('span');
                    kecil.className = 'block text-xs text-slate-400';
                    kecil.textContent = o.label.charAt(0).toUpperCase() + o.label.slice(1);
                    kiri.appendChild(kecil);
                    var kanan = document.createElement('p');
                    kanan.className = 'tnum shrink-0 font-medium';
                    kanan.textContent = o.fee === 0 ? 'Gratis' : rp(o.fee);
                    div.appendChild(kiri); div.appendChild(kanan);
                    baris.appendChild(div);
                });
                var diskon = j.diskon_kupon === null || j.diskon_kupon === undefined ? null : j.diskon_kupon;
                if (diskon !== null) {
                    var elDiskon = document.getElementById('ringkasan-kupon-diskon');
                    var elBanner = document.getElementById('kupon-terpakai-diskon');
                    if (elDiskon) elDiskon.textContent = '-' + rp(diskon);
                    if (elBanner) elBanner.textContent = rp(diskon);
                }
                document.querySelectorAll('[data-total-bayar]').forEach(function (el) {
                    el.dataset.totalDasar = String(j.subtotal + j.total_ongkir);
                    var potong = diskon === null ? 0 : diskon;
                    el.textContent = rp(Math.max(0, j.subtotal + j.total_ongkir - potong));
                });
            })
            .catch(function () { /* Ongkir final tetap dihitung server saat pesanan dibuat. */ });
    }
    function jadwal() { clearTimeout(timer); timer = setTimeout(segarkan, 350); }
    ['ongkir-kota', 'ongkir-provinsi'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.addEventListener('input', jadwal);
    });
    document.querySelectorAll('select[name="alamat_id"], select[name="tujuan"], [data-kurir-toko]').forEach(function (el) {
        el.addEventListener('change', segarkan);
    });
})();
</script>
@endsection
