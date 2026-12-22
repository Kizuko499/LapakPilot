<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: Helvetica, sans-serif; font-size: 11px; color: #1e293b; }
    h1 { font-size: 18px; margin: 0 0 2px; color: #172554; }
    .meta { color: #64748b; margin-bottom: 14px; }
    .ringkas { width: 100%; margin-bottom: 14px; border-collapse: separate; border-spacing: 6px 0; }
    .ringkas td { background: #eff6ff; border-radius: 6px; padding: 10px; }
    .ringkas .angka { font-size: 14px; font-weight: bold; color: #172554; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { background: #172554; color: #fff; text-align: left; padding: 6px 8px; }
    table.data td { border-bottom: 1px solid #e2e8f0; padding: 5px 8px; }
    table.data tr.total td { background: #dbeafe; font-weight: bold; color: #172554; }
    .kaki { margin-top: 16px; color: #94a3b8; font-size: 9px; }
</style>
</head>
<body>
    <h1>{{ $data['judul'] }}</h1>
    <p class="meta">{{ $data['subjudul'] }} · dibuat agen LapakPilot atas perintah pemilik</p>
    <table class="ringkas"><tr>
        @foreach (array_slice($data['kpi'], 0, 5) as $k)
            <td>{{ $k[0] }}<br><span class="angka">{{ $k[1] }}</span></td>
        @endforeach
    </tr></table>
    <table class="data">
        <thead><tr>
            @foreach ($data['kolom'] as $kolom)
                <th>{{ $kolom['label'] }}</th>
            @endforeach
        </tr></thead>
        <tbody>
        @forelse ($data['baris'] as $baris)
            <tr>
                @foreach ($data['kolom'] as $i => $kolom)
                    @php $sel = $baris[$i] ?? null; @endphp
                    <td>{{ $kolom['jenis'] === 'rp' && is_numeric($sel) ? 'Rp' . number_format((int) $sel, 0, ',', '.') : ($kolom['jenis'] === 'angka' && is_numeric($sel) ? number_format((float) $sel, 0, ',', '.') : ($sel instanceof \DateTimeInterface ? \Carbon\Carbon::instance(\DateTime::createFromInterface($sel))->translatedFormat('d M Y H:i') : $sel)) }}</td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($data['kolom']) }}">Belum ada data pada periode ini.</td></tr>
        @endforelse
        @if (! empty($data['total']))
            <tr class="total">
                @foreach ($data['kolom'] as $i => $kolom)
                    @php $sel = $data['total'][$i] ?? null; @endphp
                    <td>{{ $kolom['jenis'] === 'rp' && is_numeric($sel) ? 'Rp' . number_format((int) $sel, 0, ',', '.') : ($kolom['jenis'] === 'angka' && is_numeric($sel) ? number_format((float) $sel, 0, ',', '.') : $sel) }}</td>
                @endforeach
            </tr>
        @endif
        </tbody>
    </table>
    <p class="kaki">{{ $data['catatan'] }} Angka dihitung server LapakPilot dari data toko sendiri, bukan dari model AI.</p>
</body>
</html>
