@extends('layouts.console')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <p class="text-sm text-slate-500">Unduh rekap 30 hari terakhir tokomu untuk disimpan atau dibagikan.</p>
    <div class="flex gap-2">
        <a href="/rekap/ekspor.csv" class="btn-press rounded-lg border border-lp-deep px-3.5 py-2 text-sm font-semibold text-lp-deep">Ekspor CSV</a>
        <a href="/rekap/ekspor.pdf" class="btn-press rounded-lg bg-lp-primary px-3.5 py-2 text-sm font-semibold text-white">Ekspor PDF</a>
    </div>
</div>
<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    <div class="rise rounded-xl bg-white p-5 shadow-sm">
        <p class="text-sm text-slate-500">Pesanan hari ini</p>
        <p class="mt-1 tnum text-lg font-semibold text-lp-deep sm:text-xl lg:text-2xl">{{ $totalHariIni }}</p>
    </div>
    <div class="rise rounded-xl bg-white p-5 shadow-sm" style="--d:60ms">
        <p class="text-sm text-slate-500">Omzet hari ini</p>
        <p class="mt-1 tnum text-lg font-semibold text-lp-ungu sm:text-xl lg:text-2xl">Rp{{ number_format($omzetHariIni, 0, ',', '.') }}</p>
    </div>
    <div class="rise rounded-xl bg-white p-5 shadow-sm" style="--d:120ms">
        <p class="text-sm text-slate-500">Dibuat agen sendiri</p>
        <p class="mt-1 tnum text-lg font-semibold text-lp-deep sm:text-xl lg:text-2xl">{{ $persenAgen }}%</p>
    </div>
    <div class="rise rounded-xl bg-white p-5 shadow-sm" style="--d:180ms">
        <p class="text-sm text-slate-500">Naik ke pemilik hari ini</p>
        <p class="mt-1 tnum text-lg font-semibold text-lp-deep sm:text-xl lg:text-2xl">{{ $eskalasiHariIni }}</p>
    </div>
</div>
<div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white p-6 shadow-sm">
    <div>
        <p class="font-semibold text-lp-deep">Laba kotor 30 hari</p>
        <p class="text-sm text-slate-500">Omzet dikurangi harga modal dan biaya platform. Angka kasar untuk membaca kesehatan toko, bukan laporan pajak.</p>
    </div>
    <p class="tnum text-lg font-semibold text-lp-deep sm:text-xl lg:text-2xl">Rp{{ number_format($labaKotor30, 0, ',', '.') }}</p>
</div>
<div class="rise mt-4 rounded-xl bg-white p-6 shadow-sm" style="--d:240ms">
    <p class="font-semibold text-lp-deep">Omzet 30 hari terakhir</p>
    <div class="mt-4 flex h-36 items-end gap-1">
        @foreach ($hari as $h)
            <div class="flex h-full flex-1 flex-col items-center justify-end gap-1" title="{{ $h['label'] }}: Rp{{ number_format($h['nilai'], 0, ',', '.') }}">
                <div class="w-full rounded-t bg-lp-ungu" style="height: {{ max($h['persen'], $h['nilai'] > 0 ? 4 : 0) }}%"></div>
            </div>
        @endforeach
    </div>
    <div class="mt-1 flex gap-1 text-[10px] text-slate-400">
        @foreach ($hari as $h)
            <div class="flex-1 text-center">{{ $loop->iteration % 5 === 1 || $loop->last ? $h['label'] : '' }}</div>
        @endforeach
    </div>
</div>
<div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
    <div class="rise rounded-xl bg-white p-6 shadow-sm" style="--d:300ms">
        <p class="font-semibold text-lp-deep">Stok kritis</p>
        <div class="mt-3 space-y-3">
            @forelse ($kritis as $p)
                <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                    <span class="text-sm">{{ $p->name }} <span class="font-semibold text-lp-deep">sisa {{ $p->stock }}</span></span>
                    <form method="POST" action="/rekap/usul/{{ $p->id }}">@csrf
                        <button class="text-sm font-semibold text-lp-primary hover:underline">Buat usul pesan ulang</button>
                    </form>
                </div>
            @empty
                <p class="text-sm text-slate-500">Tidak ada stok kritis. Aman.</p>
            @endforelse
        </div>
    </div>
    <div class="rise rounded-xl bg-white p-6 shadow-sm" style="--d:360ms">
        <p class="font-semibold text-lp-deep">Rekap harian otomatis</p>
        <p class="mt-1 text-xs text-slate-500">Disusun agen tiap jam 21.00, sekaligus memeriksa stok kritis.</p>
        <div class="mt-3 space-y-2 text-sm">
            @forelse ($rekapTersimpan as $r)
                <p class="border-b border-slate-200 pb-2"><span class="font-medium">{{ \Carbon\Carbon::parse($r->date)->translatedFormat('d M Y') }}:</span> {{ $r->suggestion }}</p>
            @empty
                <p class="text-slate-500">Belum ada rekap tersimpan. Rekap pertama jalan malam ini jam 21.00.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
