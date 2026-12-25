@php
    $tabRekap = $tabAktif ?? \App\Support\RekapOptimasiTab::tabUntukBab($bab);
@endphp
<style>
/* Rekap rapi 26 Des: heatmap, scatter, tabel. Satu rumpun biru, gelap navy. */
.rekap-chip-ringkas{flex:none;max-width:100%;padding:5px 10px;border:1px solid #dbeafe;border-radius:999px;background:#eff6ff;color:#1e40af;font-size:11px;font-weight:700;line-height:1.35}
.rekap-batang-jalur{background:rgb(125 211 252/.18)}
.rekap-heatmap{min-width:560px;display:grid;gap:4px}
.rekap-heatmap-kepala,.rekap-heatmap-baris{display:grid;grid-template-columns:52px repeat(24,minmax(15px,1fr)) 42px;gap:4px;align-items:center}
.rekap-heatmap-kepala{font-size:10px;color:#94a3b8;text-align:center}
.rekap-heatmap-total-kepala{text-align:right;font-weight:700}
.rekap-heatmap-hari{padding-right:6px;text-align:right;font-size:12px;font-weight:600;color:#64748b;white-space:nowrap}
.rekap-heatmap-sel{display:flex;height:24px;align-items:center;justify-content:center;border-radius:6px;background:rgb(125 211 252/.13);color:#fff;font-size:10px;font-weight:800}
.rekap-heatmap-total{text-align:right;font-size:12px;font-weight:800;color:#172554}
.rekap-heatmap-kaki{display:flex;align-items:center;gap:8px;margin-top:10px;font-size:11px;color:#94a3b8;flex-wrap:wrap}
.rekap-heatmap-skala{width:96px;height:8px;border-radius:999px;background:linear-gradient(90deg,rgb(125 211 252/.18),rgba(29,78,216,.45),#1d4ed8)}
.rekap-heatmap-geser-petunjuk{margin-left:auto}
.rekap-scatter{width:100%;height:auto;display:block}
.rekap-scatter-grid{stroke:#e8eef7;stroke-width:1}
.rekap-scatter-grid.tegak{stroke:#f1f5f9}
.rekap-scatter-sumbu{stroke:#cbd5e1;stroke-width:1}
.rekap-scatter-label{font-size:11px;fill:#94a3b8}
.rekap-scatter-sumbu-label{font-size:11px;font-weight:700;fill:#64748b}
.rekap-scatter-titik{fill:#1d4ed8;fill-opacity:.78;stroke:#fff;stroke-width:1.5}
.rekap-scatter-jumlah{font-size:9px;font-weight:800;fill:#fff;pointer-events:none}
.rekap-tabel-bungkus{margin-top:12px;max-height:430px;overflow:auto;border:1px solid #e8eef7;border-radius:14px;overscroll-behavior:contain}
.rekap-tabel{width:100%;min-width:560px;border-collapse:separate;border-spacing:0;text-align:left;font-size:14px}
.rekap-tabel th{position:sticky;top:0;z-index:1;padding:10px 14px;background:#f8fbff;color:#64748b;font-size:11px;font-weight:800;letter-spacing:.02em;text-transform:uppercase;white-space:nowrap}
.rekap-tabel td{padding:9px 14px;border-top:1px solid #eef2f7;color:#334155;white-space:nowrap}
.rekap-tabel tbody tr:nth-child(even) td{background:#fbfdff}
.rekap-tabel tbody tr:hover td{background:#eff6ff}
.rekap-tabel .angka{text-align:right;font-variant-numeric:tabular-nums}
.rekap-tabel th.angka{text-align:right}
.rekap-tabel tr.total td{position:sticky;bottom:0;background:#eff6ff;color:#172554;font-weight:800;border-top:1px solid #dbeafe}
html.gelap .rekap-chip-ringkas{background:#1a2947;border-color:#2a3f66;color:#7dd3fc}
html.gelap .rekap-heatmap-hari{color:#94a3b8}
html.gelap .rekap-heatmap-sel{background:rgb(125 211 252/.09)}
html.gelap .rekap-heatmap-total{color:#e9effa}
html.gelap .rekap-scatter-grid{stroke:#22365a}
html.gelap .rekap-scatter-grid.tegak{stroke:#1a2947}
html.gelap .rekap-scatter-sumbu{stroke:#334a73}
html.gelap .rekap-scatter-titik{stroke:#16233c}
html.gelap .rekap-tabel-bungkus{border-color:#2a3f66}
html.gelap .rekap-tabel th{background:#101c31;color:#94a3b8}
html.gelap .rekap-tabel td{border-top-color:#22365a;color:#dbeafe}
html.gelap .rekap-tabel tbody tr:nth-child(even) td{background:#14223c}
html.gelap .rekap-tabel tbody tr:hover td{background:#1a2947}
html.gelap .rekap-tabel tr.total td{background:#1a2947;color:#fff;border-top-color:#2a3f66}
@media(max-width:640px){.rekap-heatmap{min-width:520px}.rekap-chip-ringkas{white-space:normal}.rekap-tabel{min-width:520px;font-size:13px}.rekap-tabel th,.rekap-tabel td{padding:8px 11px}}
</style>
<div class="rekap-kepala">
    <div>
        <p class="text-sm text-slate-500">Bab <span class="font-semibold text-lp-deep">{{ $babList[$bab] }}</span> · {{ $periodeLabel }} ({{ $jumlahHari }} hari)</p>
        @if ($banding)
            <p class="text-xs text-slate-400">Dibandingkan dengan periode sebelumnya, {{ $periodeLaluLabel }}. Angka server dari data toko sendiri.</p>
        @endif
    </div>
    <div class="rekap-ekspor lp-segmented" data-segmented aria-label="Ekspor rekap">
        <a href="/rekap/ekspor.xlsx?{{ $queryEkspor }}" class="rekap-ekspor-tombol utama aktif-seg">@include('partials.ikon-dokumen', ['format' => 'xlsx', 'kelas' => 'ikon-dokumen-kecil'])<span>Excel</span></a>
        <a href="/rekap/ekspor.csv?{{ $queryEkspor }}" class="rekap-ekspor-tombol">@include('partials.ikon-dokumen', ['format' => 'csv', 'kelas' => 'ikon-dokumen-kecil'])<span>CSV</span></a>
        <a href="/rekap/ekspor.pdf?{{ $queryEkspor }}" class="rekap-ekspor-tombol">@include('partials.ikon-dokumen', ['format' => 'pdf', 'kelas' => 'ikon-dokumen-kecil'])<span>PDF</span></a>
    </div>
</div>

@include('partials.nara-pintu', ['perintah' => 'Rekap dan statistik Nara', 'teks' => 'Rekap, statistik, dan hasil kerja Nara dirangkum di chat dari angka server.'])

@if (count($babList) > 1)
<nav id="bab-rekap" class="lp-segmented lp-subtab rekap-tab mt-4" data-segmented aria-label="Bab rekap">
    @foreach ($babList as $kunci => $label)
        <a href="/rekap-optimasi?tab={{ \App\Support\RekapOptimasiTab::tabUntukBab($kunci) }}&bab={{ $kunci }}&dari={{ $dari->toDateString() }}&sampai={{ $sampai->toDateString() }}&banding={{ $banding ? 1 : 0 }}"
            class="rekap-tab-item {{ $kunci === $bab ? 'aktif-seg aktif' : '' }}"
            @if ($kunci === $bab) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
<script>document.querySelector('#bab-rekap [aria-current="page"]')?.scrollIntoView({block:'nearest',inline:'center'});</script>
@endif

<form method="GET" action="/rekap-optimasi" class="rekap-saring mt-3">
    <input type="hidden" name="tab" value="{{ $tabRekap }}">
    <input type="hidden" name="bab" value="{{ $bab }}">
    <input type="hidden" name="saring" value="1">
    <div class="rekap-rentang lp-segmented lp-thumb-lembut" data-segmented role="group" aria-label="Rentang periode">
        @foreach ([7, 30, 90] as $rentang)
            <a href="/rekap-optimasi?tab={{ $tabRekap }}&bab={{ $bab }}&rentang={{ $rentang }}&banding={{ $banding ? 1 : 0 }}"
                class="rekap-rentang-item {{ $jumlahHari === $rentang ? 'aktif' : '' }}" @if ($jumlahHari === $rentang) aria-current="true" @endif>{{ $rentang }} hari</a>
        @endforeach
    </div>
    <label class="rekap-tanggal"><span>Dari</span>
        <input type="date" name="dari" data-status-tanggal="Dari" value="{{ $dari->toDateString() }}" max="{{ today()->toDateString() }}"
            class="rekap-tanggal-input">
    </label>
    <label class="rekap-tanggal"><span>Sampai</span>
        <input type="date" name="sampai" data-status-tanggal="Sampai" value="{{ $sampai->toDateString() }}" max="{{ today()->toDateString() }}"
            class="rekap-tanggal-input">
    </label>
    <label class="rekap-banding">
        <input type="checkbox" name="banding" value="1" @checked($banding) class="h-4 w-4 accent-lp-primary">
        <span>Bandingkan periode</span>
    </label>
    <button class="rekap-terapkan">Terapkan</button>
</form>

@if ($bab === 'keseluruhan')
    <div class="lp-bento rekap-metrik mt-4">
        <div class="rekap-kartu-metrik" data-metrik>
            <p class="text-sm text-slate-500">Pesanan hari ini</p>
            <p class="rekap-metrik-nilai tnum" data-count-up="{{ $totalHariIni }}" data-teks-akhir="{{ $totalHariIni }}">{{ $totalHariIni }}</p><span class="lp-bar-isi" style="--isi:{{ min(100, $totalHariIni) }}%" aria-hidden="true"><span></span></span>
        </div>
        <div class="rise rekap-kartu-metrik" style="--d:60ms">
            <p class="text-sm text-slate-500">Omzet sah hari ini</p>
            <p class="rekap-metrik-nilai tnum" data-count-up="{{ $omzetHariIni }}" data-format="rp" data-teks-akhir="Rp{{ number_format($omzetHariIni, 0, ',', '.') }}">Rp{{ number_format($omzetHariIni, 0, ',', '.') }}</p><span class="lp-bar-isi" style="--isi:{{ $omzetHariIni > 0 ? 100 : 0 }}%" aria-hidden="true"><span></span></span>
        </div>
        <div class="rise rekap-kartu-metrik" style="--d:120ms">
            <p class="text-sm text-slate-500">Dibuat Nara hari ini</p>
            <p class="rekap-metrik-nilai tnum" data-count-up="{{ $persenAgenHariIni }}" data-format="persen" data-teks-akhir="{{ $persenAgenHariIni }}%">{{ $persenAgenHariIni }}%</p><span class="lp-bar-isi" style="--isi:{{ min(100, max(0, $persenAgenHariIni)) }}%" aria-hidden="true"><span></span></span>
        </div>
        <div class="rise rekap-kartu-metrik" style="--d:180ms">
            <p class="text-sm text-slate-500">Naik ke pemilik hari ini</p>
            <p class="rekap-metrik-nilai tnum" data-count-up="{{ $eskalasiHariIni }}" data-teks-akhir="{{ $eskalasiHariIni }}">{{ $eskalasiHariIni }}</p><span class="lp-bar-isi" style="--isi:{{ min(100, $eskalasiHariIni) }}%" aria-hidden="true"><span></span></span>
        </div>
    </div>
    <div class="lp-hero-singkat mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white p-6 shadow-sm" data-metrik>
        <div>
            <p class="font-semibold text-lp-deep">Estimasi laba kotor {{ $jumlahHari }} hari</p>
            <p class="text-sm text-slate-500">Omzet sah dikurangi harga modal katalog saat ini dan biaya platform. Estimasi kasar untuk membaca kesehatan toko, bukan laporan pajak.</p>
        </div>
        <p class="tnum text-lg font-semibold text-lp-deep sm:text-xl lg:text-2xl" data-count-up="{{ $labaKotor }}" data-format="rp" data-teks-akhir="Rp{{ number_format($labaKotor, 0, ',', '.') }}">Rp{{ number_format($labaKotor, 0, ',', '.') }}</p>
    </div>
@endif

<div class="lp-bento rekap-metrik mt-4">
    @foreach ($kpi as $k)
        <div class="rise rekap-kartu-metrik">
            <p class="rekap-metrik-label">{{ $k['label'] }}</p>
            <p class="rekap-metrik-nilai tnum">{{ $k['nilai'] }}</p>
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

<div class="lp-stagger mt-4 grid grid-cols-1 items-stretch gap-4 xl:grid-cols-2" data-stagger>
    @foreach ($blok as $b)
        <div class="h-full {{ $loop->first ? 'xl:col-span-2' : '' }}">
            @include('rekap.partials.blok', ['b' => $b])
        </div>
    @endforeach
</div>

<div class="rise mt-4 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <p class="font-semibold text-lp-deep">{{ $tabel['judul'] }}</p>
        <p class="text-xs text-slate-400">{{ $tabel['ringkas'] ?? (count($tabel['baris']) . ' baris') }}{{ count($tabel['baris']) > 50 ? ', ditampilkan 50 pertama, ekspor memuat semuanya' : '' }}</p>
    </div>
    @if (count($tabel['baris']) === 0)
        <p class="mt-4 text-sm text-slate-500">Belum ada data pada periode ini.</p>
    @else
        <div class="rekap-tabel-bungkus" tabindex="0" aria-label="{{ $tabel['judul'] }}, dapat digeser">
            <table class="rekap-tabel">
                <thead>
                    <tr>
                        @foreach ($tabel['kolom'] as $kolom)
                            <th class="{{ str_contains($kolom, '(Rp)') || in_array($kolom, ['Pesanan sah', 'Unit', 'Pesanan', 'Stok', 'Qty'], true) ? 'angka' : '' }}">{{ $kolom }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach (array_slice($tabel['baris'], 0, 50) as $baris)
                        <tr>
                            @foreach ($baris as $sel)
                                <td class="{{ is_int($sel) ? 'angka tnum' : '' }}">{{ is_int($sel) ? number_format($sel, 0, ',', '.') : $sel }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                    @if (! empty($tabel['total']))
                        <tr class="total">
                            @foreach ($tabel['total'] as $sel)
                                <td class="{{ is_int($sel) ? 'angka tnum' : '' }}">{{ is_int($sel) ? number_format($sel, 0, ',', '.') : $sel }}</td>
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
            <p class="mt-1 text-xs text-slate-500">Disusun Nara tiap jam 21.00, sekaligus memeriksa stok kritis.</p>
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
