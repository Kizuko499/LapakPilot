@extends('layouts.shop')
@section('content')
<a href="/" class="text-sm font-medium text-lp-primary">← Semua produk</a>
@if ($product->image && file_exists(public_path(ltrim($product->image, '/'))))
    <img src="{{ $product->image }}" alt="{{ $product->name }}" class="mt-3 h-56 w-full rounded-xl object-cover">
@else
    <div class="mt-3 flex h-28 items-center justify-center rounded-xl bg-lp-bg text-4xl font-semibold text-lp-deep">{{ mb_substr($product->name, 0, 1) }}</div>
@endif
<h1 class="font-display mt-3 text-lg font-semibold text-slate-900">{{ $product->name }}</h1>
<p class="tnum font-display text-xl font-bold text-slate-900">Rp{{ number_format($product->price, 0, ',', '.') }}</p>
<p class="mt-1 text-sm whitespace-pre-line text-slate-500">{{ $product->description }}</p>
<p class="mt-1 text-sm text-slate-500">{{ $product->stock > 0 ? 'Stok: ' . $product->stock . ' pcs' : 'Stok habis' }} · {{ $product->negotiable ? 'Bisa Nego lewat agen' : 'Harga Pas' }}</p>
<p class="mt-1 flex items-center gap-2 text-sm text-slate-500">
    <span class="flex h-5 w-5 items-center justify-center rounded-full bg-lp-sky text-[10px] font-bold text-lp-deep">{{ mb_substr($store->name, 0, 1) }}</span>
    Dijual oleh <a href="/toko/{{ $store->slug }}" class="font-semibold text-lp-primary hover:underline">{{ $store->name }}</a> · {{ $store->city }}
</p>
<form method="POST" action="/toko/chat" class="mt-4 space-y-3">
    @csrf
    <input type="hidden" name="product_id" value="{{ $product->id }}">
    <input name="buyer_name" required placeholder="Nama kamu" value="{{ old('buyer_name', session('buyer_name')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    <button class="btn-press w-full rounded-lg bg-lp-primary px-4 py-2.5 font-semibold text-white">Chat Agen</button>
</form>
@if ($product->stock > 0)
    <form method="POST" action="/toko/keranjang/{{ $product->id }}" class="mt-2">
        @csrf
        <button class="btn-press w-full rounded-lg border border-lp-primary px-4 py-2.5 font-semibold text-lp-primary">+ Tambah ke Keranjang</button>
    </form>
@else
    <p class="mt-2 w-full rounded-lg bg-slate-100 px-4 py-2.5 text-center font-semibold text-slate-500">Stok habis, chat agen untuk kabar restock</p>
@endif
@if ($product->negotiable && $product->stock > 0)
    <p class="mt-4 text-sm font-medium">Atau tawar langsung:</p>
    <div class="mt-2 grid grid-cols-3 gap-2">
        @foreach ([10, 15, 20] as $persen)
            @php $tawaran = (int) round($product->price * (100 - $persen) / 100, -3); @endphp
            <form method="POST" action="/toko/chat">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="buyer_name" value="{{ session('buyer_name') ?: 'Pembeli' }}">
                <input type="hidden" name="pesan_awal" value="{{ number_format($tawaran, 0, ',', '.') }} bisa?">
                <button class="w-full rounded-lg border border-lp-deep px-2 py-2 text-sm font-semibold text-lp-deep">Rp{{ number_format($tawaran, 0, ',', '.') }}</button>
            </form>
        @endforeach
    </div>
    @if (session('buyer_name'))
        <p class="mt-1 text-[11px] text-slate-400">Tombol tawar memakai namamu, {{ session('buyer_name') }}.</p>
    @else
        <p class="mt-1 text-[11px] text-slate-400">Tombol tawar memakai nama "Pembeli". Isi nama kamu di formulir Chat Agen untuk nama asli.</p>
    @endif
@endif
@endsection
