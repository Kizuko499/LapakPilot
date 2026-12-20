@extends('layouts.shop')
@section('content')
<p class="font-display text-lg font-semibold text-lp-ink">Checkout</p>
<form method="POST" action="/toko/checkout" class="mt-3 space-y-3">
    @csrf
    {{-- Kartu alamat pola checkout marketplace --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <p class="text-[11px] font-bold tracking-[0.12em] text-slate-400">ALAMAT PENGIRIMAN</p>
        <label class="mt-2 block">
            <span class="text-xs font-medium text-slate-500">Nama penerima</span>
            <input name="buyer_name" required value="{{ old('buyer_name', $profil->name ?? session('buyer_name')) }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        </label>
        @if (($alamats ?? collect())->isNotEmpty())
        <label class="mt-3 block">
            <span class="text-xs font-medium text-slate-500">Alamat tersimpan</span>
            <select name="alamat_id" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                <option value="">Tulis manual di bawah</option>
                @foreach ($alamats as $a)
                <option value="{{ $a->id }}" @selected($a->utama)>{{ $a->label }} · {{ $a->kota }} · {{ $a->alamat }}{{ $a->utama ? ' (utama)' : '' }}</option>
                @endforeach
            </select>
            <span class="mt-1 block text-[11px] text-slate-400">Alamat tersimpan yang dipilih mengisi alamat dan kota ongkir otomatis. Kelola di Pengaturan, Daftar alamat.</span>
        </label>
        @endif
        <label class="mt-3 block">
            <span class="text-xs font-medium text-slate-500">Alamat lengkap</span>
            <textarea name="alamat" required rows="2" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">{{ old('alamat', $profil->address ?? '') }}</textarea>
        </label>
        @if ($profil ?? null)
            <p class="mt-2 text-xs text-slate-400">Terisi dari profil akunmu ({{ $profil->email }}).@if ($profil->phone) WhatsApp {{ $profil->phone }}.@endif @if ($profil->city) Kotamu {{ $profil->city }}, ongkir terdeteksi otomatis. @else Isi kotamu di menu Akun supaya ongkir terdeteksi otomatis. @endif</p>
        @endif
        @unless ($ongkirAuto ?? null)
        <label class="mt-3 block">
            <span class="text-xs font-medium text-slate-500">Tujuan pengiriman</span>
            <select name="tujuan" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                <option value="semarang">Dalam kota toko</option>
                <option value="luar">Luar kota</option>
            </select>
        </label>
        @endunless
    </div>
    {{-- Barang per toko --}}
    @foreach (collect($items)->groupBy(fn ($it) => $it['product']->store_id) as $grupToko)
        @php $tokoGrup = $grupToko->first()['product']->store; @endphp
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <div class="flex items-center gap-2">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-lp-sidebar text-[11px] font-bold text-lp-sky">{{ substr($tokoGrup->name, 0, 1) }}</span>
                <span class="text-sm font-semibold text-lp-ink">{{ $tokoGrup->name }}</span>
                <span class="text-xs text-slate-400">{{ $tokoGrup->city }}</span>
            </div>
            <div class="mt-3 divide-y divide-slate-100">
            @foreach ($grupToko as $it)
                <div class="flex items-center gap-3 py-2.5 first:pt-0 last:pb-0">
                    @if ($it['product']->image && file_exists(public_path(ltrim($it['product']->image, '/'))))
                        <img src="{{ $it['product']->image }}" alt="{{ $it['product']->name }}" class="h-12 w-12 shrink-0 rounded-lg object-cover">
                    @else
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-lp-bg font-bold text-lp-deep">{{ substr($it['product']->name, 0, 1) }}</div>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="line-clamp-1 text-sm text-slate-800">{{ $it['product']->name }}</p>
                        <p class="tnum text-[11px] text-slate-400">{{ $it['qty'] }} pcs × Rp{{ number_format($it['product']->price, 0, ',', '.') }}</p>
                    </div>
                    <p class="tnum text-sm font-semibold text-lp-ink">Rp{{ number_format($it['total'], 0, ',', '.') }}</p>
                </div>
            @endforeach
            </div>
        </div>
    @endforeach
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <p class="flex items-center gap-2 font-display text-sm font-semibold text-lp-ink">@include('partials.ikon-pengaturan', ['nama' => 'kupon', 'class' => 'h-8 w-8'])Kupon promo toko</p>
        <input name="kupon" value="{{ old('kupon', session('kupon_pilihan')) }}" maxlength="30" placeholder="Kode kupon, misalnya HEMAT10" class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm uppercase">
        <p class="mt-1.5 text-[11px] text-slate-400">Kupon berlaku untuk barang dari toko pemilik kupon. Potongannya tampil di Detail pesanan.@if (session('kupon_pilihan')) Kode di atas dipilihkan Asisten Belanja untukmu, boleh diganti atau dikosongkan.@endif</p>
    </div>
    {{-- Metode pembayaran berkelompok ala marketplace: COD, e-wallet, virtual account bank --}}
    @php
        $grupMetode = [
            'Bayar di Tempat' => [
                ['cod', 'COD', 'Bayar di tempat saat barang tiba', 'C'],
            ],
            'E-Wallet' => [
                ['ewallet_gopay', 'GoPay', 'Saldo e-wallet GoPay', 'G'],
                ['ewallet_ovo', 'OVO', 'Saldo e-wallet OVO', 'O'],
                ['ewallet_dana', 'DANA', 'Saldo e-wallet DANA', 'D'],
                ['ewallet_shopeepay', 'ShopeePay', 'Saldo e-wallet ShopeePay', 'S'],
                ['ewallet_linkaja', 'LinkAja', 'Saldo e-wallet LinkAja', 'L'],
            ],
            'Virtual Account' => [
                ['va_bca', 'BCA Virtual Account', 'Nomor VA dikirim sesudah pesanan dibuat', 'BCA'],
                ['va_mandiri', 'Mandiri Virtual Account', 'Nomor VA dikirim sesudah pesanan dibuat', 'M'],
                ['va_bri', 'BRI Virtual Account', 'Nomor VA dikirim sesudah pesanan dibuat', 'BRI'],
                ['va_bni', 'BNI Virtual Account', 'Nomor VA dikirim sesudah pesanan dibuat', 'BNI'],
                ['va_bsi', 'BSI Virtual Account', 'Nomor VA dikirim sesudah pesanan dibuat', 'BSI'],
                ['va_permata', 'Permata Virtual Account', 'Nomor VA dikirim sesudah pesanan dibuat', 'P'],
            ],
        ];
    @endphp
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <p class="font-display text-sm font-semibold text-lp-ink">Metode pembayaran</p>
        @foreach ($grupMetode as $grup => $daftar)
            <p class="mt-4 text-xs font-bold tracking-wide text-slate-500 uppercase">{{ $grup }}</p>
            <div class="mt-2 space-y-2">
                @foreach ($daftar as [$nilai, $nama, $ket, $inisial])
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-3.5 py-3 has-checked:border-lp-primary has-checked:bg-lp-sky/10">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-lp-bg text-[11px] font-bold text-lp-deep">{{ $inisial }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold text-lp-ink">{{ $nama }}</span>
                            <span class="block truncate text-xs text-slate-500">{{ $ket }}</span>
                        </span>
                        <input type="radio" name="metode" value="{{ $nilai }}" @checked($nilai === 'cod') class="h-4 w-4 shrink-0 accent-lp-primary">
                    </label>
                @endforeach
            </div>
        @endforeach
        <p class="mt-3 text-[11px] text-slate-400">Pembayaran di LapakPilot masih simulasi demo. Petunjuk e-wallet dan nomor Virtual Account dikirim sesudah pesanan dibuat, tidak ada saldo yang dipotong.</p>
    </div>
    {{-- Ringkasan pembayaran --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 text-sm">
        <p class="font-display text-sm font-semibold text-lp-ink">Ringkasan pembayaran</p>
        <div class="mt-3 space-y-2">
            <div class="flex items-center justify-between">
                <p class="text-slate-500">Subtotal barang</p>
                <p class="tnum font-medium">Rp{{ number_format($subtotal, 0, ',', '.') }}</p>
            </div>
            @if ($ongkirAuto ?? null)
                @foreach ($ongkirAuto as $o)
                    <div class="flex items-center justify-between">
                        <p class="text-slate-500">Ongkir {{ $o['toko']->name }} <span class="text-xs text-slate-400">({{ $o['label'] }})</span></p>
                        <p class="tnum font-medium">Rp{{ number_format($o['fee'], 0, ',', '.') }}</p>
                    </div>
                @endforeach
                <div class="flex items-center justify-between border-t border-slate-100 pt-2">
                    <p class="font-semibold text-lp-ink">Total bayar</p>
                    <p class="tnum font-display text-base font-bold text-lp-ink">Rp{{ number_format($subtotal + array_sum(array_column($ongkirAuto, 'fee')), 0, ',', '.') }}</p>
                </div>
            @else
                @foreach ($storesToko ?? [] as $ts)
                    <p class="text-xs text-slate-400">Ongkir {{ $ts->name }}: dalam kota {{ $ts->city }} Rp{{ number_format($ts->shipping_local_fee, 0, ',', '.') }}, luar kota Rp{{ number_format($ts->shipping_outside_fee, 0, ',', '.') }}. Ditambahkan saat pesanan diproses pemilik.</p>
                @endforeach
            @endif
        </div>
    </div>
    @if ($errors->any())
        <p class="rounded-xl bg-lp-bg px-3 py-2.5 text-sm font-medium text-lp-deep">{{ $errors->first() }}</p>
    @endif
    <div class="h-16"></div>
    {{-- Bilah total lengket pola checkout marketplace --}}
    <div class="fixed bottom-16 left-1/2 md:bottom-0 z-10 flex w-full max-w-md md:max-w-3xl lg:max-w-6xl xl:max-w-[1400px] -translate-x-1/2 items-center gap-3 border-t border-slate-200 bg-white px-4 py-3">
        <div class="leading-tight">
            <p class="text-[11px] text-slate-400">Total bayar</p>
            <p class="tnum font-display text-base font-bold text-lp-ink">Rp{{ number_format($subtotal + (($ongkirAuto ?? null) ? array_sum(array_column($ongkirAuto, 'fee')) : 0), 0, ',', '.') }}</p>
        </div>
        <button class="btn-press ml-auto rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-6 py-3 text-sm font-semibold text-white">Buat Pesanan</button>
    </div>
</form>
@endsection
