@extends('layouts.shop')
@section('content')
<p class="font-display text-lg font-semibold text-lp-ink">Checkout harga deal</p>
<p class="mt-1 text-xs text-slate-500">Harga deal terkunci sampai {{ $o->deal_expires_at?->translatedFormat('d M Y H:i') }} WIB. Lewat itu harga kembali normal.</p>
<form method="POST" action="/toko/pesanan/{{ $o->id }}/checkout" class="mt-3 space-y-3">@csrf
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <p class="text-[11px] font-bold tracking-[0.12em] text-slate-400">ALAMAT PENGIRIMAN</p>
        <label class="mt-2 block"><span class="text-xs font-medium text-slate-500">Nama penerima</span>
            <input name="buyer_name" required value="{{ old('buyer_name', $profil->name ?? '') }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
        @if ($alamats->isNotEmpty())
        <label class="mt-3 block"><span class="text-xs font-medium text-slate-500">Alamat tersimpan</span>
            <select name="alamat_id" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                <option value="">Tulis manual di bawah</option>
                @foreach ($alamats as $a)<option value="{{ $a->id }}" @selected($a->utama)>{{ $a->label }} · {{ $a->kota }} · {{ $a->alamat }}</option>@endforeach
            </select></label>
        @endif
        <label class="mt-3 block"><span class="text-xs font-medium text-slate-500">Alamat lengkap</span>
            <textarea name="alamat" required rows="2" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">{{ old('alamat', $profil->address ?? '') }}</textarea></label>
    </div>
    <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4">
        <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium text-slate-800">{{ $o->product->name }}</p>
            <p class="tnum text-[11px] text-slate-400">{{ $o->qty }} pcs · {{ $o->store->name }} · harga katalog Rp{{ number_format($o->product->price, 0, ',', '.') }}</p></div>
        <p class="tnum text-sm font-bold text-lp-deep">Deal Rp{{ number_format($o->final_price, 0, ',', '.') }}</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <p class="font-display text-sm font-semibold text-lp-ink">Metode pembayaran</p>
        @foreach ([['cod','COD','Bayar di tempat'],['ewallet_gopay','GoPay','E-Wallet'],['ewallet_ovo','OVO','E-Wallet'],['ewallet_dana','DANA','E-Wallet'],['va_bca','BCA Virtual Account','Virtual Account'],['va_mandiri','Mandiri Virtual Account','Virtual Account']] as [$v,$n,$k])
        <label class="mt-2 flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-3.5 py-3 has-checked:border-lp-primary has-checked:bg-lp-sky/10">
            <span class="flex-1 text-sm font-semibold text-lp-ink">{{ $n }} <span class="block text-xs font-normal text-slate-500">{{ $k }}</span></span>
            <input type="radio" name="metode" value="{{ $v }}" @checked($v === 'cod') class="h-4 w-4 accent-lp-primary"></label>
        @endforeach
        <p class="mt-3 text-[11px] text-slate-400">Pembayaran simulasi demo, tidak ada saldo yang dipotong.</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4 text-sm">
        <div class="flex justify-between"><span class="text-slate-500">Harga deal</span><b class="tnum">Rp{{ number_format($o->final_price, 0, ',', '.') }}</b></div>
        <div class="mt-1.5 flex justify-between"><span class="text-slate-500">Ongkir</span><b class="tnum">Rp{{ number_format($ongkir, 0, ',', '.') }}</b></div>
        <div class="mt-2 flex justify-between border-t border-dashed border-slate-200 pt-2"><span class="font-semibold">Total bayar</span><b class="tnum font-display text-lp-deep">Rp{{ number_format($o->final_price + $ongkir, 0, ',', '.') }}</b></div>
    </div>
    <button class="btn-press w-full rounded-2xl bg-lp-primary px-4 py-3.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Bayar Sekarang</button>
</form>
@endsection
