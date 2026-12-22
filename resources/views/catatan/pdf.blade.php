<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
body { font-family: sans-serif; color: #1e293b; font-size: 12px; line-height: 1.6; }
h1 { color: #1E40AF; font-size: 22px; } h2 { color: #1E40AF; font-size: 16px; } h3 { font-size: 13px; }
table { width: 100%; border-collapse: collapse; } th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
th { background: #eff6ff; } blockquote { border-left: 3px solid #7DD3FC; padding-left: 10px; color: #475569; }
.blok-toko { background: #eff6ff; padding: 10px; border-radius: 8px; } .blok-toko strong { font-size: 16px; color: #1E40AF; }
.grafik-jalur, .funnel-jalur { background: #e0f2fe; height: 12px; } .grafik-isi, .funnel-isi { height: 12px; }
.kaki { margin-top: 24px; color: #94a3b8; font-size: 10px; }
</style></head>
<body>
<h1>{{ $catatan->judul }}</h1>
<p>{{ $toko->name }} · diekspor {{ now()->translatedFormat('d M Y H:i') }}</p>
{!! $html !!}
<p class="kaki">Catatan Penjual LapakPilot. Blok data toko hidup dihitung server saat ekspor.</p>
</body></html>
