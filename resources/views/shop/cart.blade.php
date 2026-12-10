@extends('layouts.shop')
@section('content')
<p class="font-semibold text-lp-deep">Keranjang</p>
@if ($items === [])
    <p class="mt-3 text-sm text-slate-500">Keranjangmu masih kosong. Lihat produk di Beranda, atau nego dulu lewat Chat Agen untuk harga spesial.</p>
    <a href="/" class="mt-3 inline-block rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Lihat produk</a>
@else
    <div class="mt-3 space-y-3">
        @foreach (collect($items)->groupBy(fn ($it) => $it['product']->store_id) as $grupToko)
            @php $tokoGrup = $grupToko->first()['product']->store; @endphp
            <p class="pt-1 text-xs font-semibold tracking-wide text-slate-500">{{ $tokoGrup->name }} <span class="font-normal text-slate-400">· {{ $tokoGrup->city }} · checkout dan ongkir dihitung per toko</span></p>
            @foreach ($grupToko as $it)
            <div class="rounded-xl border border-slate-200 p-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-sm font-semibold">{{ $it['product']->name }}</p>
                        @if ($it['product']->store)<p class="text-xs text-slate-400">{{ $it['product']->store->name }} · {{ $it['product']->store->city }}</p>@endif
                        <p class="text-sm font-semibold text-lp-deep">Rp{{ number_format($it['total'], 0, ',', '.') }}</p>
                        <p class="text-xs text-slate-400">Rp{{ number_format($it['product']->price, 0, ',', '.') }}/pcs · stok {{ $it['product']->stock }}</p>
                    </div>
                    <div class="flex items-center gap-1">
                        <form method="POST" action="/toko/keranjang-ubah">@csrf
                            <input type="hidden" name="product_id" value="{{ $it['product']->id }}"><input type="hidden" name="aksi" value="kurang">
                            <button class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 font-semibold">−</button>
                        </form>
                        <span class="w-6 text-center text-sm font-semibold">{{ $it['qty'] }}</span>
                        <form method="POST" action="/toko/keranjang-ubah">@csrf
                            <input type="hidden" name="product_id" value="{{ $it['product']->id }}"><input type="hidden" name="aksi" value="tambah">
                            <button class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 font-semibold">+</button>
                        </form>
                    </div>
                </div>
                <form method="POST" action="/toko/keranjang-ubah" class="mt-1">@csrf
                    <input type="hidden" name="product_id" value="{{ $it['product']->id }}"><input type="hidden" name="aksi" value="hapus">
                    <button class="text-xs font-medium text-slate-400 underline">Hapus dari keranjang</button>
                </form>
            </div>
            @endforeach
        @endforeach
    </div>
    <div class="mt-4 flex items-center justify-between border-t border-slate-200 pt-3">
        <p class="text-sm text-slate-500">Subtotal (belum ongkir)</p>
        <p class="font-semibold text-lp-deep">Rp{{ number_format($subtotal, 0, ',', '.') }}</p>
    </div>
    <a href="/toko/checkout" class="mt-3 block rounded-lg bg-lp-primary px-4 py-2.5 text-center font-semibold text-white">Checkout</a>
    <p class="mt-2 text-center text-xs text-slate-400">Mau harga lebih murah? Nego dulu lewat Chat Agen di halaman produk.</p>
@endif
@endsection
