<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
    h1 { font-size: 18px; margin: 0 0 2px; color: #172554; }
    .meta { color: #64748b; margin-bottom: 14px; }
    .ringkas { width: 100%; margin-bottom: 14px; border-collapse: separate; border-spacing: 6px 0; }
    .ringkas td { background: #f1f5f9; border-radius: 6px; padding: 10px; }
    .ringkas .angka { font-size: 15px; font-weight: bold; color: #172554; }
    .ringkas .delta { font-size: 9px; color: #64748b; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { background: #172554; color: #fff; text-align: left; padding: 6px 8px; }
    table.data td { border-bottom: 1px solid #e2e8f0; padding: 5px 8px; }
    .kaki { margin-top: 16px; color: #94a3b8; font-size: 9px; }
</style>
</head>
<body>
    <h1>Rekap {{ $babLabel }}, {{ $store->name }}</h1>
    <p class="meta">{{ $store->city }} · periode {{ $periodeLabel }} · dibuat {{ $dibuatPada->translatedFormat('d F Y H:i') }} · diekspor dari LapakPilot</p>
    <table class="ringkas"><tr>
        @foreach (array_slice($kpi, 0, 4) as $k)
            <td>{{ $k['label'] }}<br><span class="angka">{{ $k['nilai'] }}</span>
            @if ($k['delta'] !== null)<br><span class="delta">{{ $k['delta'] >= 0 ? '+' : '' }}{{ number_format($k['delta'], 1, ',', '.') }}% dari periode sebelumnya</span>@endif</td>
        @endforeach
    </tr></table>
    <table class="data">
        <thead><tr>
            @foreach ($tabel['kolom'] as $kolom)
                <th>{{ $kolom }}</th>
            @endforeach
        </tr></thead>
        <tbody>
        @forelse ($tabel['baris'] as $baris)
            <tr>
                @foreach ($baris as $sel)
                    <td>{{ is_int($sel) ? number_format($sel, 0, ',', '.') : $sel }}</td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($tabel['kolom']) }}">Belum ada data pada periode ini.</td></tr>
        @endforelse
        @if (! empty($tabel['total']))
            <tr>
                @foreach ($tabel['total'] as $sel)
                    <td><strong>{{ is_int($sel) ? number_format($sel, 0, ',', '.') : $sel }}</strong></td>
                @endforeach
            </tr>
        @endif
        </tbody>
    </table>
    <p class="kaki">Angka dihitung server dari data toko sendiri. Harga final adalah harga kesepakatan sesudah negosiasi agen di dalam pagar pemilik. Dokumen ini dibuat otomatis oleh LapakPilot.</p>
</body>
</html>
