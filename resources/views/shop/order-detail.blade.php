@extends('layouts.shop')
@section('content')
@include('partials.tombol-kembali', ['href' => '/toko/pesanan', 'label' => 'Detail pesanan'])
<div class="mt-4 rounded-3xl border border-slate-200 bg-white p-5 md:p-6">
    <div class="flex items-center justify-between gap-3">
        <p class="font-display text-lg font-bold text-lp-ink">{{ \App\Support\StatusPesanan::label($o->status) }}</p>
        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ \App\Support\StatusPesanan::warna($o->status) }}">Pesanan #{{ $o->id }}</span>
    </div>
    <p class="tnum mt-1 text-sm text-slate-500">Tanggal pembelian {{ $o->created_at->translatedFormat('d M Y H:i') }}</p>
    @include('partials.linimasa-pesanan', ['order' => $o])
</div>

<div class="mt-4 rounded-3xl border border-slate-200 bg-white p-5">
    <div class="flex items-center justify-between gap-3">
        <p class="font-display font-bold text-lp-ink">Detail produk</p>
        @if ($o->store)<a href="/toko/{{ $o->store->slug }}" class="text-sm font-semibold text-lp-deep">{{ $o->store->name }}</a>@endif
    </div>
    <div class="mt-3 flex items-center gap-4">
        @if ($o->product && $o->product->image && file_exists(public_path(ltrim($o->product->image, '/'))))
            <img src="{{ $o->product->image }}" alt="{{ $o->product->name }}" style="width:88px;height:88px" class="shrink-0 rounded-2xl object-cover">
        @else
            <div style="width:88px;height:88px" class="flex shrink-0 items-center justify-center rounded-2xl bg-lp-bg text-2xl font-bold text-lp-deep">{{ substr($o->product->name ?? 'P', 0, 1) }}</div>
        @endif
        <div class="min-w-0">
            <p class="font-semibold leading-snug text-slate-800">{{ $o->product->name ?? 'Produk' }}</p>
            <p class="mt-1 flex flex-wrap gap-1.5 text-[11px] font-semibold">
                <span class="rounded-full border border-lp-sky px-2 py-0.5 text-lp-deep">{{ $o->product && $o->product->negotiable ? 'Bisa nego ke agen' : 'Harga pas' }}</span>
                <span class="rounded-full border border-lp-sky px-2 py-0.5 text-lp-deep">Dikirim dari {{ $o->store->city ?? '-' }}</span>
            </p>
            <p class="tnum mt-1.5 text-sm text-slate-600">{{ $o->qty }} x Rp{{ number_format($o->qty > 0 ? intdiv($o->final_price, $o->qty) : $o->final_price, 0, ',', '.') }}</p>
        </div>
    </div>
    @if ($o->product && $o->product->description)
        <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $o->product->description }}</p>
    @endif
</div>

<div class="mt-4 rounded-3xl border border-slate-200 bg-white p-5">
    <p class="font-display font-bold text-lp-ink">Info pengiriman</p>
    <dl class="mt-3 space-y-2 text-sm">
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Pengiriman</dt><dd class="text-right font-medium text-slate-800">Standar dari {{ $o->store->city ?? '-' }}</dd></div>
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Sumber pesanan</dt><dd class="text-right font-medium text-slate-800">{{ $o->source === 'agent' ? 'Agen AI sesudah nego' : ($o->conversation_id ? 'Persetujuan pemilik' : 'Checkout langsung') }}</dd></div>
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Pembeli</dt><dd class="text-right font-medium text-slate-800">{{ $o->buyer_name }}</dd></div>
    </dl>
</div>

<div class="mt-4 rounded-3xl border border-slate-200 bg-white p-5">
    <p class="font-display font-bold text-lp-ink">Bantuan</p>
    <div class="mt-2 divide-y divide-slate-100 text-sm">
        @if ($o->product)<a href="/toko/produk/{{ $o->product->id }}" class="flex items-center justify-between py-3 font-medium text-slate-700">Lihat halaman produk <span class="text-slate-400">›</span></a>@endif
        <a href="/toko/asisten" class="flex items-center justify-between py-3 font-medium text-slate-700">Tanya Asisten Belanja <span class="text-slate-400">›</span></a>
        <a href="/cara-pakai" class="flex items-center justify-between py-3 font-medium text-slate-700">Cara pakai LapakPilot <span class="text-slate-400">›</span></a>
    </div>
</div>

<div class="mt-4 rounded-3xl border border-slate-200 bg-white p-5">
    <p class="font-display font-bold text-lp-ink">Rincian pembayaran</p>
    <dl class="mt-3 space-y-2 text-sm">
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Subtotal harga produk</dt><dd class="tnum font-medium text-slate-800">Rp{{ number_format($o->final_price, 0, ',', '.') }}</dd></div>
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Total ongkos kirim</dt><dd class="tnum font-medium text-slate-800">Dihitung saat checkout</dd></div>
        <div class="flex justify-between gap-4 border-t border-slate-100 pt-3 text-base"><dt class="font-bold text-lp-ink">Total belanja</dt><dd class="tnum font-display font-bold text-lp-ink">Rp{{ number_format($o->final_price, 0, ',', '.') }}</dd></div>
    </dl>
    <p class="mt-2 text-xs text-slate-400">Pembayaran di LapakPilot saat ini simulasi demo, belum ada transaksi uang sungguhan.</p>
</div>

@if ($rekomendasi->isNotEmpty())
    <p class="font-display mt-6 text-lg font-bold text-lp-ink">Mungkin kamu suka ini</p>
    <div class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($rekomendasi as $r)
            <a href="/toko/produk/{{ $r->id }}" class="overflow-hidden rounded-3xl border border-slate-200 bg-white">
                @if ($r->image && file_exists(public_path(ltrim($r->image, '/'))))
                    <img src="{{ $r->image }}" alt="{{ $r->name }}" class="aspect-square w-full object-cover">
                @else
                    <div class="flex aspect-square w-full items-center justify-center bg-lp-bg text-3xl font-bold text-lp-deep">{{ substr($r->name, 0, 1) }}</div>
                @endif
                <div class="p-3">
                <p class="line-clamp-2 text-sm font-semibold leading-snug text-slate-800">{{ $r->name }}</p>
                <p class="tnum font-display mt-1 font-bold text-lp-ink">Rp{{ number_format($r->price, 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400">{{ $r->store->name }} · {{ $r->negotiable ? 'bisa nego' : 'harga pas' }}</p>
                </div>
            </a>
        @endforeach
    </div>
@endif

<div class="sticky bottom-16 z-10 mt-6 flex gap-3 md:bottom-4">
    <a href="/toko/pesanan" class="btn-press flex-1 rounded-2xl border border-slate-300 bg-white py-3.5 text-center font-semibold text-slate-700">Kembali</a>
    @if ($o->product && $o->product->stock > 0)
        <form method="POST" action="/toko/keranjang/{{ $o->product->id }}" data-keranjang class="flex-1">@csrf
            <button class="btn-press w-full rounded-2xl bg-lp-primary py-3.5 font-semibold text-white">Beli lagi</button>
        </form>
    @endif
</div>
@endsection
