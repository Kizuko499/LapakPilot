@extends('layouts.shop')
@section('content')
<p class="font-display text-xl font-semibold text-lp-ink">Bandingkan produk</p>
@if ($baris->count() < 2)
<p class="mt-4 rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center text-sm text-slate-500">Pilih dua produk dari katalog dengan kotak Bandingkan, lalu tekan tombol Bandingkan.</p>
<a href="/" class="btn-press mt-4 inline-block rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white">Ke katalog</a>
@else
<div class="mt-4 overflow-x-auto rounded-2xl border border-slate-200 bg-white">
<table class="w-full min-w-[520px] text-sm">
    <thead><tr class="border-b border-slate-100 text-left">
        <th class="p-4 font-medium text-slate-400">Aspek</th>
        @foreach ($baris as $b)<th class="p-4"><a href="/toko/produk/{{ $b['produk']->id }}" class="font-display font-bold text-lp-ink">{{ $b['produk']->name }}</a>
        <span class="block text-xs font-normal text-slate-400">{{ $b['produk']->store->name }} · {{ $b['produk']->store->city }}</span></th>@endforeach
    </tr></thead>
    <tbody class="divide-y divide-slate-100">
        <tr><td class="p-4 text-slate-500">Harga</td>@foreach ($baris as $b)<td class="tnum p-4 font-semibold text-lp-ink">Rp{{ number_format($b['produk']->price, 0, ',', '.') }}</td>@endforeach</tr>
        <tr><td class="p-4 text-slate-500">Rating</td>@foreach ($baris as $b)<td class="tnum p-4">{{ $b['rating'] !== null ? number_format($b['rating'], 1, ',', '.') . ' dari ' . $b['jumlahUlasan'] . ' ulasan' : 'Belum ada ulasan' }}</td>@endforeach</tr>
        <tr><td class="p-4 text-slate-500">Stok</td>@foreach ($baris as $b)<td class="tnum p-4">{{ $b['produk']->stock }} pcs</td>@endforeach</tr>
        <tr><td class="p-4 text-slate-500">Ongkir</td>@foreach ($baris as $b)<td class="tnum p-4">Rp{{ number_format($b['ongkir'], 0, ',', '.') }} <span class="text-xs text-slate-400">({{ $b['ongkirLabel'] }})</span></td>@endforeach</tr>
        <tr><td class="p-4 text-slate-500">Nego</td>@foreach ($baris as $b)<td class="p-4">{{ $b['produk']->negotiable ? 'Bisa nego ke agen' : 'Harga pas' }}</td>@endforeach</tr>
        <tr><td class="p-4 text-slate-500">Terjual</td>@foreach ($baris as $b)<td class="tnum p-4">{{ $b['produk']->sold_count }}</td>@endforeach</tr>
    </tbody>
</table>
</div>
@php $murah = $baris->sortBy(fn ($b) => $b['produk']->price + $b['ongkir'])->first(); @endphp
<p class="mt-3 rounded-2xl bg-lp-bg px-4 py-3 text-sm font-medium text-lp-deep">Total harga plus ongkir termurah saat ini: {{ $murah['produk']->name }}.</p>
@endif
@endsection
