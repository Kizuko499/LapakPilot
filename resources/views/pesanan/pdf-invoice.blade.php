<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
    h1 { font-size: 16px; margin: 0 0 2px; color: #172554; }
    .meta { color: #64748b; margin-bottom: 14px; }
    .invoice { border: 1px solid #dbe7f5; border-radius: 8px; padding: 12px 14px; margin-bottom: 12px; page-break-inside: avoid; }
    .invoice h2 { font-size: 13px; margin: 0 0 4px; color: #172554; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    td, th { border-bottom: 1px solid #e2e8f0; padding: 5px 6px; text-align: left; }
    .kanan { text-align: right; }
    .total td { font-weight: bold; color: #172554; border-bottom: none; }
    .kaki { margin-top: 10px; color: #94a3b8; font-size: 9px; }
</style>
</head>
<body>
    <h1>Invoice Massal, {{ $store->name }}</h1>
    <p class="meta">{{ $orders->count() }} invoice · dibuat {{ $dibuatPada->translatedFormat('d F Y H:i') }} · LapakPilot</p>
    @foreach ($orders as $o)
        @php
            $hematInvoice = \App\Support\PesananPenjual::hemat($o);
        @endphp
        <div class="invoice">
            <h2>Invoice Pesanan #{{ $o->id }}</h2>
            <div>{{ $o->created_at->translatedFormat('d F Y H:i') }} · Pembeli: {{ $o->buyer_name }} · Status: {{ \App\Support\StatusPesanan::labelPesanan($o) }} · Metode: {{ \App\Support\PesananPenjual::labelMetode($o->payment_method) }}</div>
            <table>
                <tr><th>Produk</th><th>Qty</th><th class="kanan">Harga normal</th><th class="kanan">Total</th></tr>
                <tr>
                    <td>{{ $o->product->name ?? 'Produk' }}</td>
                    <td>{{ $o->qty }}</td>
                    <td class="kanan">Rp{{ number_format(($o->product->price ?? $o->final_price) * $o->qty, 0, ',', '.') }}</td>
                    <td class="kanan">Rp{{ number_format($o->final_price, 0, ',', '.') }}</td>
                </tr>
                @if ($hematInvoice > 0)
                    <tr><td colspan="3">Hemat pembeli dari nego dan kupon{{ $o->kupon_kode ? ' ' . $o->kupon_kode : '' }}</td><td class="kanan">-Rp{{ number_format($hematInvoice, 0, ',', '.') }}</td></tr>
                @endif
                <tr class="total"><td colspan="3">Total dibayar pembeli</td><td class="kanan">Rp{{ number_format($o->final_price, 0, ',', '.') }}</td></tr>
            </table>
        </div>
    @endforeach
    <p class="kaki">Pembayaran masih simulasi demo, belum ada transaksi uang sungguhan. Ongkir belum tercatat pada pesanan.</p>
</body>
</html>
