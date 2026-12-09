@extends('layouts.console')
@section('content')
<div class="grid grid-cols-1 gap-4 md:grid-cols-3">
    <div class="rise rounded-xl bg-white p-5 shadow-sm">
        <p class="text-xs font-medium text-slate-500">Produk aktif</p>
        <p class="tnum mt-1 text-lg font-semibold text-lp-deep sm:text-xl lg:text-2xl">{{ $produk }}</p>
    </div>
    <div class="rise rounded-xl bg-white p-5 shadow-sm" style="--d:60ms">
        <p class="text-xs font-medium text-slate-500">Pesanan 30 hari</p>
        <p class="tnum mt-1 text-lg font-semibold text-lp-deep sm:text-xl lg:text-2xl">{{ $pesanan }}</p>
    </div>
    <div class="rise rounded-xl bg-white p-5 shadow-sm" style="--d:120ms">
        <p class="text-xs font-medium text-slate-500">Omzet simulasi 30 hari</p>
        <p class="tnum mt-1 text-lg font-semibold text-lp-ungu sm:text-xl lg:text-2xl">Rp{{ number_format($omzet, 0, ',', '.') }}</p>
    </div>
</div>
<div class="rise mt-4 rounded-xl bg-white p-6 shadow-sm" style="--d:180ms">
    <p class="font-semibold text-lp-deep">Mode Rencana</p>
    <p class="mt-1 text-sm text-slate-500">Perintah satu kalimat, agen memecahnya jadi langkah yang tampil dan tercatat di jurnal. Contoh: "Naikkan harga Kaos Polos Premium 5000, cek stok kritis, lalu buatkan promo bundel".</p>
    <form method="POST" action="/rencana" class="mt-3 flex gap-2">
        @csrf
        <input name="perintah" required placeholder="Tulis perintah untuk agen..." value="{{ session('perintah_terakhir') }}" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button class="btn-press rounded-lg bg-lp-primary px-4 py-2 font-semibold text-white hover:bg-lp-deep">Jalankan</button>
    </form>
    @if (session('rencana'))
        <div class="mt-4 space-y-2">
            @foreach (session('rencana') as $l)
                <div class="flex gap-3 rounded-lg bg-lp-bg px-3 py-2 text-sm">
                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold {{ $l['status'] === 'selesai' ? 'bg-lp-green/40 text-lp-deep' : ($l['status'] === 'gagal' ? 'bg-lp-deep text-white' : 'bg-lp-sky/40 text-lp-deep') }}">{{ $loop->iteration }}</span>
                    <p><span class="font-semibold">{{ $l['judul'] }}.</span> {{ $l['detail'] }}</p>
                </div>
            @endforeach
        </div>
    @endif
</div>
{{-- Daftar menu utama, pola antrean dan daftar ringkas dari RuteAman --}}
<div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
    <div class="rise rounded-xl bg-white p-6 shadow-sm" style="--d:240ms">
        <div class="flex items-center justify-between">
            <p class="font-semibold text-lp-deep">Menunggu keputusanmu</p>
            <a href="/persetujuan" class="text-sm font-medium text-lp-primary hover:underline">Lihat antrean</a>
        </div>
        <div class="mt-3">
            @forelse ($menunggu as $a)
                <div class="flex items-center justify-between gap-3 border-b border-slate-200 py-2.5 last:border-0">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">{{ $a->proposal }}</p>
                        <p class="truncate text-xs text-slate-500">{{ ['below_floor' => 'Di bawah harga lantai', 'over_limit' => 'Pesanan besar', 'refund' => 'Refund', 'complaint' => 'Komplain', 'restock' => 'Pesanan ulang stok', 'margin' => 'Audit margin', 'catalog' => 'Rapikan katalog'][$a->type] ?? $a->type }} · {{ $a->conversation->buyer_name ?? '' }}</p>
                    </div>
                    <span class="tnum shrink-0 text-xs text-slate-400">{{ $a->created_at->format('d M H:i') }}</span>
                </div>
            @empty
                <p class="py-2 text-sm text-slate-500">Tidak ada yang menunggu. Semua chat sedang ditangani agen.</p>
            @endforelse
        </div>
    </div>
    <div class="rise rounded-xl bg-white p-6 shadow-sm" style="--d:300ms">
        <div class="flex items-center justify-between">
            <p class="font-semibold text-lp-deep">Pesanan terbaru</p>
            <a href="/pesanan" class="text-sm font-medium text-lp-primary hover:underline">Semua pesanan</a>
        </div>
        <div class="mt-3">
            @forelse ($pesananTerbaru as $o)
                <div class="flex items-center justify-between gap-3 border-b border-slate-200 py-2.5 last:border-0">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">{{ $o->product->name ?? 'Produk' }} <span class="font-normal text-slate-500">· {{ $o->buyer_name }}</span></p>
                        <p class="text-xs text-slate-500">{{ ['created' => 'Dibuat', 'paid' => 'Dibayar', 'packed' => 'Dikemas', 'shipped' => 'Dikirim', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan'][$o->status] ?? $o->status }} · {{ ['agent' => 'oleh agen', 'approval' => 'persetujuan pemilik', 'human' => 'checkout langsung'][$o->source] ?? $o->source }}</p>
                    </div>
                    <span class="tnum shrink-0 text-sm font-medium">Rp{{ number_format($o->final_price, 0, ',', '.') }}</span>
                </div>
            @empty
                <p class="py-2 text-sm text-slate-500">Belum ada pesanan.</p>
            @endforelse
        </div>
    </div>
    <div class="rise rounded-xl bg-white p-6 shadow-sm" style="--d:360ms">
        <div class="flex items-center justify-between">
            <p class="font-semibold text-lp-deep">Stok kritis</p>
            <a href="/katalog" class="text-sm font-medium text-lp-primary hover:underline">Kelola katalog</a>
        </div>
        <div class="mt-3">
            @forelse ($stokKritis as $p)
                <div class="flex items-center justify-between gap-3 border-b border-slate-200 py-2.5 last:border-0">
                    <p class="truncate text-sm font-medium">{{ $p->name }}</p>
                    <span class="tnum shrink-0 text-sm text-slate-500">sisa <span class="font-semibold text-lp-deep">{{ $p->stock }}</span></span>
                </div>
            @empty
                <p class="py-2 text-sm text-slate-500">Tidak ada stok kritis. Aman.</p>
            @endforelse
        </div>
    </div>
    <div class="rise rounded-xl bg-white p-6 shadow-sm" style="--d:420ms">
        <div class="flex items-center justify-between">
            <p class="font-semibold text-lp-deep">Aktivitas agen terakhir</p>
            <a href="/kotak-masuk" class="text-sm font-medium text-lp-primary hover:underline">Kotak masuk</a>
        </div>
        <div class="mt-3">
            @forelse ($jejak as $log)
                <div class="border-b border-slate-200 py-2.5 last:border-0">
                    <p class="text-sm"><span class="font-mono text-[13px] font-medium text-lp-deep">{{ $log->action }}</span> <span class="text-slate-500">· {{ $log->reason }}</span></p>
                    <p class="tnum mt-0.5 text-xs text-slate-400">{{ $log->created_at->format('d M H:i:s') }}</p>
                </div>
            @empty
                <p class="py-2 text-sm text-slate-500">Belum ada aktivitas agen.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
