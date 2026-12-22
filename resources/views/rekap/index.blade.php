@extends('layouts.console')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-2">
    <div>
        <p class="text-sm text-slate-500">Bab <span class="font-semibold text-lp-deep">{{ $babList[$bab] }}</span> · {{ $periodeLabel }} ({{ $jumlahHari }} hari)</p>
        @if ($banding)
            <p class="text-xs text-slate-400">Dibandingkan dengan periode sebelumnya, {{ $periodeLaluLabel }}. Angka server dari data toko sendiri.</p>
        @endif
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="/rekap/ekspor.xlsx?{{ $queryEkspor }}" class="btn-press rounded-lg bg-lp-deep px-3.5 py-2 text-sm font-semibold text-white">Ekspor Excel (XLSX)</a>
        <a href="/rekap/ekspor.csv?{{ $queryEkspor }}" class="btn-press rounded-lg border border-lp-deep px-3.5 py-2 text-sm font-semibold text-lp-deep">CSV cadangan</a>
        <a href="/rekap/ekspor.pdf?{{ $queryEkspor }}" class="btn-press rounded-lg bg-lp-primary px-3.5 py-2 text-sm font-semibold text-white">Ekspor PDF</a>
    </div>
</div>

<nav id="bab-rekap" class="lp-segmented mt-4 flex gap-1 overflow-x-auto rounded-full bg-white p-1 shadow-sm" data-segmented aria-label="Bab rekap">
    @foreach ($babList as $kunci => $label)
        <a href="/rekap?bab={{ $kunci }}&dari={{ $dari->toDateString() }}&sampai={{ $sampai->toDateString() }}&banding={{ $banding ? 1 : 0 }}"
            class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold whitespace-nowrap {{ $kunci === $bab ? 'aktif-seg bg-lp-primary text-white' : 'text-lp-deep' }}"
            @if ($kunci === $bab) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
<script>document.querySelector('#bab-rekap [aria-current="page"]')?.scrollIntoView({block:'nearest',inline:'center'});</script>

<form method="GET" action="/rekap" class="mt-3 flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm">
    <input type="hidden" name="bab" value="{{ $bab }}">
    <input type="hidden" name="saring" value="1">
    <div class="flex gap-1.5">
        @foreach ([7, 30, 90] as $rentang)
            <a href="/rekap?bab={{ $bab }}&rentang={{ $rentang }}&banding={{ $banding ? 1 : 0 }}"
                class="rounded-lg px-3 py-2 text-sm font-semibold {{ $jumlahHari === $rentang ? 'bg-lp-sky/40 text-lp-deep' : 'text-slate-500' }}">{{ $rentang }} hari</a>
        @endforeach
    </div>
    <label class="text-xs font-medium text-slate-500">Dari
        <input type="date" name="dari" data-status-tanggal="Dari" value="{{ $dari->toDateString() }}" max="{{ today()->toDateString() }}"
            class="mt-1 block rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm text-slate-800">
    </label>
    <label class="text-xs font-medium text-slate-500">Sampai
        <input type="date" name="sampai" data-status-tanggal="Sampai" value="{{ $sampai->toDateString() }}" max="{{ today()->toDateString() }}"
            class="mt-1 block rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm text-slate-800">
    </label>
    <label class="flex items-center gap-2 pb-2 text-sm font-medium text-slate-600">
        <input type="checkbox" name="banding" value="1" @checked($banding) class="h-4 w-4 accent-lp-primary">
        Bandingkan periode sebelumnya
    </label>
    <button class="btn-press rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Terapkan</button>
</form>

@if ($bab === 'keseluruhan')
    <div class="lp-bento mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl bg-white p-5 shadow-sm" data-metrik>
            <p class="text-sm text-slate-500">Pesanan hari ini</p>
            <p class="mt-1 tnum text-lg font-semibold text-lp-deep sm:text-xl lg:text-2xl" data-count-up="{{ $totalHariIni }}" data-teks-akhir="{{ $totalHariIni }}">{{ $totalHariIni }}</p><span class="lp-bar-isi" style="--isi:{{ min(100, $totalHariIni) }}%" aria-hidden="true"><span></span></span>
        </div>
        <div class="rise rounded-xl bg-white p-5 shadow-sm" style="--d:60ms">
            <p class="text-sm text-slate-500">Omzet hari ini</p>
            <p class="mt-1 tnum text-lg font-semibold text-lp-deep sm:text-xl lg:text-2xl" data-count-up="{{ $omzetHariIni }}" data-format="rp" data-teks-akhir="Rp{{ number_format($omzetHariIni, 0, ',', '.') }}">Rp{{ number_format($omzetHariIni, 0, ',', '.') }}</p><span class="lp-bar-isi" style="--isi:{{ $omzetHariIni > 0 ? 100 : 0 }}%" aria-hidden="true"><span></span></span>
        </div>
        <div class="rise rounded-xl bg-white p-5 shadow-sm" style="--d:120ms">
            <p class="text-sm text-slate-500">Dibuat agen sendiri hari ini</p>
            <p class="mt-1 tnum text-lg font-semibold text-lp-deep sm:text-xl lg:text-2xl" data-count-up="{{ $persenAgenHariIni }}" data-format="persen" data-teks-akhir="{{ $persenAgenHariIni }}%">{{ $persenAgenHariIni }}%</p><span class="lp-bar-isi" style="--isi:{{ min(100, max(0, $persenAgenHariIni)) }}%" aria-hidden="true"><span></span></span>
        </div>
        <div class="rise rounded-xl bg-white p-5 shadow-sm" style="--d:180ms">
            <p class="text-sm text-slate-500">Naik ke pemilik hari ini</p>
            <p class="mt-1 tnum text-lg font-semibold text-lp-deep sm:text-xl lg:text-2xl" data-count-up="{{ $eskalasiHariIni }}" data-teks-akhir="{{ $eskalasiHariIni }}">{{ $eskalasiHariIni }}</p><span class="lp-bar-isi" style="--isi:{{ min(100, $eskalasiHariIni) }}%" aria-hidden="true"><span></span></span>
        </div>
    </div>
    <div class="lp-hero-singkat mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white p-6 shadow-sm" data-metrik>
        <div>
            <p class="font-semibold text-lp-deep">Laba kotor {{ $jumlahHari }} hari</p>
            <p class="text-sm text-slate-500">Omzet dikurangi harga modal dan biaya platform. Angka kasar untuk membaca kesehatan toko, bukan laporan pajak.</p>
        </div>
        <p class="tnum text-lg font-semibold text-lp-deep sm:text-xl lg:text-2xl" data-count-up="{{ $labaKotor }}" data-format="rp" data-teks-akhir="Rp{{ number_format($labaKotor, 0, ',', '.') }}">Rp{{ number_format($labaKotor, 0, ',', '.') }}</p>
    </div>
@endif

<div class="lp-bento mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
    @foreach ($kpi as $k)
        <div class="rise rounded-xl bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">{{ $k['label'] }}</p>
            <p class="mt-1 tnum text-lg font-semibold text-lp-deep sm:text-xl lg:text-2xl">{{ $k['nilai'] }}</p>
            @if ($k['delta'] !== null)
                <p class="tnum mt-1 text-xs font-semibold {{ $k['delta'] >= 0 ? 'text-emerald-600' : 'text-lp-deep' }}">
                    {{ $k['delta'] >= 0 ? '▲' : '▼' }} {{ number_format(abs($k['delta']), 1, ',', '.') }}% dari periode sebelumnya
                </p>
            @elseif ($k['baru'])
                <p class="mt-1 text-xs font-semibold text-emerald-600">Baru ada di periode ini, sebelumnya kosong</p>
            @endif
            @if ($k['ket'])
                <p class="mt-1 text-xs text-slate-400">{{ $k['ket'] }}</p>
            @endif
        </div>
    @endforeach
</div>

<div class="lp-stagger mt-4 grid grid-cols-1 gap-4 xl:grid-cols-2" data-stagger>
    @foreach ($blok as $b)
        <div class="{{ $loop->first ? 'xl:col-span-2' : '' }}">
            @include('rekap.partials.blok', ['b' => $b])
        </div>
    @endforeach
</div>

<div class="rise mt-4 rounded-xl bg-white p-5 shadow-sm sm:p-6">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <p class="font-semibold text-lp-deep">{{ $tabel['judul'] }}</p>
        <p class="text-xs text-slate-400">{{ count($tabel['baris']) }} baris{{ count($tabel['baris']) > 50 ? ', ditampilkan 50 pertama, ekspor memuat semuanya' : '' }}</p>
    </div>
    @if (count($tabel['baris']) === 0)
        <p class="mt-4 text-sm text-slate-500">Belum ada data pada periode ini.</p>
    @else
        <div class="mt-3 overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-xs text-slate-500">
                        @foreach ($tabel['kolom'] as $kolom)
                            <th class="px-2 py-2 font-semibold">{{ $kolom }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach (array_slice($tabel['baris'], 0, 50) as $baris)
                        <tr class="border-b border-slate-100">
                            @foreach ($baris as $sel)
                                <td class="tnum px-2 py-2">{{ is_int($sel) ? number_format($sel, 0, ',', '.') : $sel }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                    @if (! empty($tabel['total']))
                        <tr class="font-semibold text-lp-deep">
                            @foreach ($tabel['total'] as $sel)
                                <td class="tnum px-2 py-2">{{ is_int($sel) ? number_format($sel, 0, ',', '.') : $sel }}</td>
                            @endforeach
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    @endif
</div>

@if ($bab === 'keseluruhan' || $bab === 'produk')
    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div class="rise rounded-xl bg-white p-6 shadow-sm">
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
        <div class="rise rounded-xl bg-white p-6 shadow-sm">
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
@endif
@endsection
