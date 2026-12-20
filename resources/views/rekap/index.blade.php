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
    <div class="relative mt-4">
        <svg class="pointer-events-none absolute inset-0 z-10 h-36 w-full" viewBox="0 0 290 100" preserveAspectRatio="none" aria-hidden="true">
            <polyline fill="none" stroke="#1e40af" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"
                points="@foreach ($hari as $h){{ $loop->index * 10 }},{{ 100 - $h['persen'] }} @endforeach"/>
        </svg>
        <div class="flex h-36 items-end gap-1">
        @foreach ($hari as $h)
            <div class="flex h-full flex-1 flex-col items-center justify-end gap-1" title="{{ $h['label'] }}: Rp{{ number_format($h['nilai'], 0, ',', '.') }}">
                <div class="w-full rounded-t bg-lp-sky" style="height: {{ max($h['persen'], $h['nilai'] > 0 ? 4 : 0) }}%"></div>
            </div>
        @endforeach
        </div>
    </div>
    <p class="mt-2 text-xs text-slate-500">Batang omzet harian, garis biru tua trennya. Angka dari pesanan asli toko, arahkan kursor ke batang untuk nilai rupiahnya.</p>
    <div class="mt-1 flex gap-1 text-[10px] text-slate-400">
        @foreach ($hari as $h)
            <div class="flex-1 text-center">{{ $loop->iteration % 5 === 1 || $loop->last ? $h['label'] : '' }}</div>
        @endforeach
    </div>
</div>
<div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-3">
    @include('partials.donut', ['judul' => 'Omzet per produk', 'keterangan' => '30 hari terakhir, pesanan batal tidak dihitung.', 'irisan' => $donutProduk])
    @include('partials.donut', ['judul' => 'Status pesanan', 'keterangan' => 'Jumlah pesanan 30 hari terakhir per status.', 'irisan' => $donutStatus])
    @include('partials.donut', ['judul' => 'Metode pembayaran', 'keterangan' => 'Dari checkout tercatat. Pesanan lama sebelum pencatatan tampil Belum tercatat.', 'irisan' => $donutMetode])
</div>
<div class="rise mt-4 rounded-xl bg-white p-6 shadow-sm">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <p class="font-semibold text-lp-deep">Hemat dari nego dan kupon per produk</p>
        <p class="tnum text-sm font-bold text-lp-deep">Total Rp{{ number_format($totalHemat, 0, ',', '.') }}</p>
    </div>
    <p class="mt-1 text-xs text-slate-500">Selisih harga katalog dan harga final pesanan 30 hari terakhir, dihitung server.</p>
    <div class="mt-4 space-y-3">
        @forelse ($hematNego as $h)
            <div>
                <div class="flex items-baseline justify-between gap-3 text-sm">
                    <span class="min-w-0 truncate font-medium">{{ $h['label'] }}</span>
                    <span class="tnum shrink-0 font-semibold">Rp{{ number_format($h['nilai'], 0, ',', '.') }}</span>
                </div>
                <div class="mt-1 h-3 overflow-hidden rounded-full bg-lp-sky/20">
                    <div class="h-full rounded-full bg-gradient-to-r from-lp-sky to-lp-primary" style="width: {{ $h['persen'] }}%"></div>
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500">Belum ada hemat nego atau kupon pada periode ini.</p>
        @endforelse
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
