@extends('layouts.console')
@section('content')
<div class="rise rounded-xl bg-white p-6 shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="font-semibold text-lp-deep">Audit Margin</p>
            <p class="mt-1 max-w-2xl text-sm text-slate-500">Agen menghitung margin bersih tiap produk sesudah biaya platform {{ $fee }}% dan menandai yang di bawah ambang {{ $min }}%. Usul harga baru selalu menunggu persetujuanmu, harga tidak berubah sendiri.</p>
        </div>
        <form method="POST" action="/margin/audit">@csrf
            <button class="btn-press rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white hover:bg-lp-deep">Jalankan Audit Margin</button>
        </form>
    </div>
    <div class="mt-4 overflow-x-auto">
        <table class="tnum w-full min-w-[720px] text-left text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500">
                    <th class="py-2 pr-3 font-medium">Produk</th>
                    <th class="py-2 pr-3 font-medium">Harga jual</th>
                    <th class="py-2 pr-3 font-medium">Modal</th>
                    <th class="py-2 pr-3 font-medium">Biaya platform</th>
                    <th class="py-2 pr-3 font-medium">Margin bersih</th>
                    <th class="py-2 font-medium">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($baris as $b)
                    <tr class="border-b border-slate-200">
                        <td class="py-3 pr-3 font-medium">{{ $b['product']->name }}</td>
                        <td class="py-3 pr-3">Rp{{ number_format($b['product']->price, 0, ',', '.') }}</td>
                        <td class="py-3 pr-3">{{ $b['product']->cost_price ? 'Rp' . number_format($b['product']->cost_price, 0, ',', '.') : 'belum diisi' }}</td>
                        <td class="py-3 pr-3">Rp{{ number_format($b['fee_rp'], 0, ',', '.') }}</td>
                        <td class="py-3 pr-3 font-semibold">{{ $b['margin'] !== null ? number_format($b['margin'], 1, ',', '.') . '%' : 'n/a' }}</td>
                        <td class="py-3">
                            @if ($b['margin'] === null)
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500">Isi modal dulu</span>
                            @elseif ($b['flagged'])
                                <span class="rounded-full bg-lp-sky/20 px-2 py-0.5 text-xs font-semibold text-lp-deep">Di bawah ambang</span>
                            @else
                                <span class="rounded-full bg-lp-green/30 px-2 py-0.5 text-xs font-semibold text-lp-deep">Aman</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-xs text-slate-400">Ambang dan biaya platform diatur di halaman Pagar Agen. Harga modal diisi per produk di Katalog &amp; Stok.</p>
</div>
@endsection
