@extends('layouts.shop')
@section('content')
<p class="font-semibold text-lp-deep">Checkout</p>
<div class="mt-3 space-y-2 rounded-xl border border-slate-200 p-3 text-sm">
    @foreach ($items as $it)
        <div class="flex items-center justify-between">
            <p>{{ $it['product']->name }} × {{ $it['qty'] }}</p>
            <p class="font-medium">Rp{{ number_format($it['total'], 0, ',', '.') }}</p>
        </div>
    @endforeach
    <div class="flex items-center justify-between border-t border-slate-200 pt-2">
        <p class="text-slate-500">Subtotal</p>
        <p class="font-semibold text-lp-deep">Rp{{ number_format($subtotal, 0, ',', '.') }}</p>
    </div>
    @if ($ongkirAuto ?? null)
        @foreach ($ongkirAuto as $o)
            <p class="text-xs text-slate-500">Ongkir {{ $o['toko']->name }}: <span class="font-medium text-lp-deep">Rp{{ number_format($o['fee'], 0, ',', '.') }}</span> ({{ $o['label'] }})</p>
        @endforeach
        <div class="flex items-center justify-between border-t border-slate-200 pt-2">
            <p class="text-slate-500">Total ongkir</p>
            <p class="font-semibold text-lp-deep">Rp{{ number_format(array_sum(array_column($ongkirAuto, 'fee')), 0, ',', '.') }}</p>
        </div>
    @else
        @foreach ($storesToko ?? [] as $ts)
            <p class="text-xs text-slate-400">Ongkir {{ $ts->name }}: dalam kota {{ $ts->city }} Rp{{ number_format($ts->shipping_local_fee, 0, ',', '.') }}, luar kota Rp{{ number_format($ts->shipping_outside_fee, 0, ',', '.') }}. Ditambahkan saat pesanan diproses pemilik.</p>
        @endforeach
    @endif
</div>
<form method="POST" action="/toko/checkout" class="mt-4 space-y-3">
    @csrf
    <label class="block">
        <span class="text-sm font-medium">Nama penerima</span>
        <input name="buyer_name" required value="{{ old('buyer_name', $profil->name ?? session('buyer_name')) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </label>
    <label class="block">
        <span class="text-sm font-medium">Alamat lengkap</span>
        <textarea name="alamat" required rows="2" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('alamat', $profil->address ?? '') }}</textarea>
    </label>
    @if ($profil ?? null)
        <p class="text-xs text-slate-400">Nama dan alamat terisi dari profil akunmu ({{ $profil->email }}). @if ($profil->phone) WhatsApp {{ $profil->phone }}. @endif @if ($profil->city) Kotamu {{ $profil->city }}, ongkir terdeteksi otomatis. @else Isi kotamu di menu Akun supaya ongkir terdeteksi otomatis. @endif</p>
    @endif
    <div class="grid grid-cols-2 gap-3">
        @unless ($ongkirAuto ?? null)
        <label class="block">
            <span class="text-sm font-medium">Tujuan</span>
            <select name="tujuan" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="semarang">Dalam kota toko</option>
                <option value="luar">Luar kota</option>
            </select>
        </label>
        @endunless
        <label class="block">
            <span class="text-sm font-medium">Pembayaran</span>
            <select name="metode" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="cod">COD (bayar di tempat)</option>
                <option value="transfer">Transfer</option>
            </select>
        </label>
    </div>
    @if ($errors->any())
        <p class="rounded-lg bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep">{{ $errors->first() }}</p>
    @endif
    <button class="w-full rounded-lg bg-lp-primary px-4 py-2.5 font-semibold text-white">Buat Pesanan</button>
</form>
@endsection
