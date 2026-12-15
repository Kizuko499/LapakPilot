<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><style>
body{font-family:sans-serif;color:#172554} table{width:100%;border-collapse:collapse;margin-top:16px}
td,th{border-bottom:1px solid #dbe7f5;padding:8px;text-align:left} .r{text-align:right}
</style></head><body>
<h2>Invoice LapakPilot</h2>
<p>Pesanan #{{ $o->id }} · {{ $o->created_at->translatedFormat('d M Y H:i') }}<br>
Toko: {{ $o->store->name ?? '-' }} ({{ $o->store->city ?? '-' }})<br>Pembeli: {{ $o->buyer_name }}</p>
<table><tr><th>Produk</th><th>Qty</th><th class="r">Total</th></tr>
<tr><td>{{ $o->product->name ?? 'Produk' }}</td><td>{{ $o->qty }}</td>
<td class="r">Rp{{ number_format($o->final_price, 0, ',', '.') }}</td></tr></table>
<p style="margin-top:16px">Pembayaran simulasi demo, belum ada transaksi uang sungguhan.</p>
</body></html>
