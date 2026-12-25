<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
    h1 { font-size: 16px; margin: 0 0 2px; color: #172554; }
    .meta { color: #64748b; margin-bottom: 14px; }
    .label { border: 1.5px dashed #1e40af; border-radius: 8px; padding: 12px 14px; margin-bottom: 12px; page-break-inside: avoid; }
    .label .dari { color: #64748b; font-size: 10px; }
    .label .tujuan { font-size: 13px; font-weight: bold; color: #172554; margin: 4px 0 2px; }
    .label .alamat { line-height: 1.5; }
    .label .isi { margin-top: 8px; padding-top: 8px; border-top: 1px solid #dbe7f5; }
    .kanan { float: right; text-align: right; }
    .kaki { margin-top: 10px; color: #94a3b8; font-size: 9px; }
</style>
</head>
<body>
    <h1>Label Kirim, {{ $store->name }}</h1>
    <p class="meta">{{ $orders->count() }} label · dibuat {{ $dibuatPada->translatedFormat('d F Y H:i') }} · LapakPilot</p>
    @foreach ($orders as $o)
        @php
            $alamatLabel = \App\Support\PesananPenjual::alamat($o);
        @endphp
        <div class="label">
            <span class="kanan">Pesanan #{{ $o->id }}<br>{{ \App\Support\StatusPesanan::labelPesanan($o) }}</span>
            <div class="dari">Dari: {{ $store->name }}{{ $store->city ? ', ' . $store->city : '' }}</div>
            <div class="tujuan">Kepada: {{ $o->buyer_name }}</div>
            <div class="alamat">
                {{ $alamatLabel['teks'] ?? 'Alamat belum tercatat, tanyakan ke pembeli sebelum kirim.' }}
                @if ($alamatLabel['telepon'])<br>Telepon: {{ $alamatLabel['telepon'] }}@endif
            </div>
            <div class="isi">
                Isi: {{ $o->product->name ?? 'Produk' }} x{{ $o->qty }}
                @if ($o->courier || $o->tracking_number)
                    <br>Kurir: <strong>{{ $o->courier ?? '-' }}</strong>@if ($o->tracking_number) · Resi: <strong>{{ $o->tracking_number }}</strong>@endif
                @endif
                @if ($o->payment_method === 'cod')
                    <br><strong>COD, tagih Rp{{ number_format(\App\Support\PembayaranQris::totalBayar($o), 0, ',', '.') }} saat barang tiba.</strong>
                @endif
            </div>
        </div>
    @endforeach
    <p class="kaki">Label dibuat dari data pesanan toko sendiri. Alamat pesanan lama yang belum punya snapshot checkout memakai alamat tersimpan pembeli, periksa lagi sebelum mengirim.</p>
</body>
</html>
