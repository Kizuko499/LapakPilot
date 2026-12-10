<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
    h1 { font-size: 18px; margin: 0 0 2px; color: #172554; }
    .meta { color: #64748b; margin-bottom: 14px; }
    .ringkas { width: 100%; margin-bottom: 14px; }
    .ringkas td { background: #f1f5f9; border-radius: 6px; padding: 10px; width: 50%; }
    .ringkas .angka { font-size: 16px; font-weight: bold; color: #172554; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { background: #172554; color: #fff; text-align: left; padding: 6px 8px; }
    table.data td { border-bottom: 1px solid #e2e8f0; padding: 5px 8px; }
    .kanan { text-align: right; }
    .kaki { margin-top: 16px; color: #94a3b8; font-size: 9px; }
</style>
</head>
<body>
    <h1>Rekap 30 Hari, {{ $store->name }}</h1>
    <p class="meta">{{ $store->city }} · dibuat {{ $dibuatPada->translatedFormat('d F Y H:i') }} · diekspor dari LapakPilot</p>
    <table class="ringkas"><tr>
        <td>Total pesanan<br><span class="angka">{{ $totalPesanan }}</span></td>
        <td>Total omzet<br><span class="angka">Rp{{ number_format($totalOmzet, 0, ',', '.') }}</span></td>
    </tr></table>
    <table class="data">
        <thead><tr>
            <th>Tanggal</th><th>Produk</th><th>Pembeli</th><th>Qty</th>
            <th class="kanan">Harga Final</th><th>Sumber</th><th>Status</th>
        </tr></thead>
        <tbody>
        @forelse($orders as $o)
            <tr>
                <td>{{ $o->created_at->format('d/m/Y') }}</td>
                <td>{{ $o->product->name ?? 'Produk' }}</td>
                <td>{{ $o->buyer_name }}</td>
                <td>{{ $o->qty }}</td>
                <td class="kanan">Rp{{ number_format($o->final_price, 0, ',', '.') }}</td>
                <td>{{ $o->source === 'agent' ? 'Agen' : 'Manual' }}</td>
                <td>{{ \App\Support\StatusPesanan::label($o->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="7">Belum ada pesanan pada 30 hari terakhir.</td></tr>
        @endforelse
        </tbody>
    </table>
    <p class="kaki">Harga final adalah harga kesepakatan sesudah negosiasi agen di dalam pagar pemilik. Dokumen ini dibuat otomatis oleh LapakPilot.</p>
</body>
</html>
