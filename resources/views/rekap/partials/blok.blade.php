<div class="rise rekap-blok h-full rounded-2xl bg-white p-5 shadow-sm sm:p-6" data-rekap-blok="{{ $b['jenis'] }}">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div class="min-w-0">
            <p class="font-semibold text-lp-deep">{{ $b['judul'] }}</p>
            <p class="mt-1 max-w-xl text-xs leading-relaxed text-slate-500">{{ $b['ket'] }}</p>
        </div>
        @if (! empty($b['ringkas']))
            <span class="rekap-chip-ringkas">{{ $b['ringkas'] }}</span>
        @endif
    </div>
    @if ($b['kosong'])
        <div class="mt-4 rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center">
            <p class="text-sm font-medium text-slate-500">{{ $b['pesanKosong'] ?? 'Belum ada data pada periode ini.' }}</p>
            <p class="mt-1 text-xs text-slate-400">Grafik hanya digambar dari data asli toko. Coba lebarkan rentang tanggalnya.</p>
        </div>
    @elseif ($b['jenis'] === 'garis')
        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
            @foreach ($b['seri'] as $s)
                <span class="flex items-center gap-1.5">
                    <span class="inline-block h-1 w-5 rounded-full" style="background:{{ $s['warna'] }}"></span>
                    {{ $s['label'] }} <span class="tnum font-semibold text-lp-deep">{{ $s['total'] }}</span>
                </span>
            @endforeach
            <span class="tnum ml-auto">Puncak {{ $b['maksLabel'] }}</span>
        </div>
        <svg viewBox="0 0 600 200" class="mt-2 h-44 w-full sm:h-52" preserveAspectRatio="none" role="img" aria-label="{{ $b['judul'] }}">
            <line x1="8" y1="14" x2="592" y2="14" stroke="#e2e8f0" stroke-width="1"/>
            <line x1="8" y1="103" x2="592" y2="103" stroke="#e2e8f0" stroke-width="1"/>
            <line x1="8" y1="192" x2="592" y2="192" stroke="#cbd5e1" stroke-width="1"/>
            @foreach ($b['batang'] as $batang)
                <rect x="{{ $batang['x'] }}" y="{{ $batang['y'] }}" width="{{ $batang['w'] }}" height="{{ $batang['h'] }}" rx="2" fill="#7dd3fc" opacity="0.75">
                    <title>{{ $batang['judul'] }}</title>
                </rect>
            @endforeach
            @foreach ($b['seri'] as $s)
                @if ($s['area'])
                    <polygon points="{{ $s['area'] }}" fill="{{ $s['warna'] }}" opacity="0.12"/>
                @endif
                <polyline fill="none" stroke="{{ $s['warna'] }}" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"
                    @if ($s['putus']) stroke-dasharray="6 5" @endif points="{{ $s['titik'] }}"/>
            @endforeach
        </svg>
        <div class="mt-1 flex text-[10px] text-slate-400">
            @foreach ($b['labelx'] as $label)
                <div class="flex-1 text-center">{{ $loop->iteration % 5 === 1 || $loop->last ? $label : '' }}</div>
            @endforeach
        </div>
    @elseif ($b['jenis'] === 'batang')
        <div class="mt-4 space-y-3">
            @foreach ($b['baris'] as $baris)
                <div>
                    <div class="flex items-baseline justify-between gap-3 text-sm">
                        <span class="min-w-0 truncate font-medium">{{ $baris['label'] }}</span>
                        <span class="tnum shrink-0 font-semibold">{{ $baris['teks'] }}</span>
                    </div>
                    <div class="rekap-batang-jalur mt-1.5 h-2.5 overflow-hidden rounded-full">
                        <div class="h-full rounded-full" style="width: {{ $baris['persen'] > 0 ? max($baris['persen'], 2) : 0 }}%;background:{{ $baris['warna'] }}"></div>
                    </div>
                </div>
            @endforeach
        </div>
    @elseif ($b['jenis'] === 'tumpuk')
        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
            @foreach ($b['legenda'] as $l)
                <span class="flex items-center gap-1.5">
                    <span class="inline-block h-2.5 w-2.5 rounded-sm" style="background:{{ $l['warna'] }}"></span>
                    {{ $l['label'] }} <span class="tnum font-semibold text-lp-deep">{{ $l['total'] }}</span>
                </span>
            @endforeach
        </div>
        <div class="mt-3 flex h-40 items-end gap-1">
            @foreach ($b['kolom'] as $kolom)
                <div class="flex h-full flex-1 flex-col-reverse justify-start overflow-hidden rounded-t">
                    @foreach ($kolom['segmen'] as $segmen)
                        <div style="height: {{ $segmen['tinggi'] }}%;background:{{ $segmen['warna'] }}" title="{{ $segmen['judul'] }}"></div>
                    @endforeach
                </div>
            @endforeach
        </div>
        <div class="mt-1 flex gap-1 text-[10px] text-slate-400">
            @foreach ($b['kolom'] as $kolom)
                <div class="flex-1 text-center">{{ $loop->iteration % 5 === 1 || $loop->last ? $kolom['label'] : '' }}</div>
            @endforeach
        </div>
    @elseif ($b['jenis'] === 'donut' || $b['jenis'] === 'pie')
        <div class="mt-4 flex flex-wrap items-center gap-5">
            <svg viewBox="0 0 120 120" class="h-36 w-36 shrink-0 -rotate-90" role="img" aria-label="{{ $b['judul'] }}">
                @if ($b['jenis'] === 'donut')
                    <circle cx="60" cy="60" r="46" fill="none" stroke="#e2efff" stroke-width="18"/>
                @endif
                @foreach ($b['irisan'] as $s)
                    <circle cx="60" cy="60" r="46" fill="none" stroke="{{ $s['warna'] }}"
                        stroke-width="{{ $b['jenis'] === 'pie' ? 92 : 18 }}"
                        stroke-dasharray="{{ $s['dash'] }} {{ 289.03 - $s['dash'] }}"
                        stroke-dashoffset="{{ -$s['offset'] }}">
                        <title>{{ $s['label'] }}: {{ $s['teks'] }} ({{ $s['persen'] }}%)</title>
                    </circle>
                @endforeach
            </svg>
            <ul class="min-w-44 flex-1 space-y-2 text-sm">
                @foreach ($b['irisan'] as $s)
                    <li class="flex items-center gap-2">
                        <span class="h-3 w-3 shrink-0 rounded-full" style="background:{{ $s['warna'] }}"></span>
                        <span class="min-w-0 flex-1 truncate">{{ $s['label'] }}</span>
                        <span class="tnum font-semibold">{{ $s['teks'] }}</span>
                        <span class="tnum text-xs text-slate-400">{{ $s['persen'] }}%</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @elseif ($b['jenis'] === 'funnel')
        <div class="mt-4 space-y-2">
            @foreach ($b['baris'] as $baris)
                <div class="flex items-center gap-3 text-sm">
                    <span class="w-36 shrink-0 truncate font-medium sm:w-44">{{ $baris['label'] }}</span>
                    <div class="h-8 flex-1 overflow-hidden rounded-lg bg-lp-sky/15">
                        <div class="flex h-full items-center justify-end rounded-lg px-2" style="width: {{ max($baris['persen'], 6) }}%;background:{{ $baris['warna'] }}">
                            <span class="tnum text-xs font-bold text-white">{{ $baris['teks'] }}</span>
                        </div>
                    </div>
                    <span class="tnum w-24 shrink-0 text-right text-xs text-slate-500">
                        {{ $baris['persen'] }}%{{ $baris['dariSebelum'] !== null ? ' · ' . $baris['dariSebelum'] . '% tahap lalu' : '' }}
                    </span>
                </div>
            @endforeach
        </div>
    @elseif ($b['jenis'] === 'heatmap')
        <div class="rekap-heatmap-geser mt-4 overflow-x-auto pb-1" tabindex="0" aria-label="Heatmap jam pesanan, geser ke samping di layar kecil">
            <div class="rekap-heatmap">
                <div class="rekap-heatmap-kepala" aria-hidden="true">
                    <span></span>
                    @for ($j = 0; $j < 24; $j++)
                        <span>{{ $j % 3 === 0 ? str_pad((string) $j, 2, '0', STR_PAD_LEFT) : '' }}</span>
                    @endfor
                    <span class="rekap-heatmap-total-kepala">Total</span>
                </div>
                @foreach ($b['baris'] as $baris)
                    <div class="rekap-heatmap-baris">
                        <span class="rekap-heatmap-hari">{{ $baris['hari'] }}</span>
                        @foreach ($baris['sel'] as $sel)
                            <span class="rekap-heatmap-sel {{ $sel['nilai'] > 0 ? 'ada' : '' }}" title="{{ $sel['judul'] }}"
                                @if ($sel['nilai'] > 0) style="background:rgba(29,78,216,{{ $sel['opasitas'] }})" @endif>
                                @if ($sel['nilai'] > 0)<span class="tnum">{{ $sel['nilai'] }}</span>@endif
                            </span>
                        @endforeach
                        <span class="rekap-heatmap-total tnum">{{ $baris['total'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="rekap-heatmap-kaki">
            <span>Sepi</span>
            <span class="rekap-heatmap-skala" aria-hidden="true"></span>
            <span>Ramai, maks {{ $b['maks'] }} per jam</span>
            <span class="rekap-heatmap-geser-petunjuk">Geser ke samping di HP</span>
        </div>
    @elseif ($b['jenis'] === 'scatter')
        <div class="rekap-scatter-bungkus mt-3">
            <svg viewBox="0 0 640 260" class="rekap-scatter" role="img"
                aria-label="{{ $b['judul'] }}. {{ $b['ringkas'] ?? '' }} Sumbu mendatar {{ $b['labelX'] }}, sumbu tegak {{ $b['labelY'] }}.">
                @foreach ($b['ticksY'] as $tick)
                    <line x1="76" y1="{{ $tick['y'] }}" x2="616" y2="{{ $tick['y'] }}" class="rekap-scatter-grid"/>
                    <text x="68" y="{{ $tick['y'] + 4 }}" text-anchor="end" class="rekap-scatter-label">{{ $tick['label'] }}</text>
                @endforeach
                @foreach ($b['ticksX'] as $tick)
                    <line x1="{{ $tick['x'] }}" y1="18" x2="{{ $tick['x'] }}" y2="216" class="rekap-scatter-grid tegak"/>
                    <text x="{{ $tick['x'] }}" y="236" text-anchor="middle" class="rekap-scatter-label">{{ $tick['label'] }}</text>
                @endforeach
                <line x1="76" y1="216" x2="616" y2="216" class="rekap-scatter-sumbu"/>
                <line x1="76" y1="18" x2="76" y2="216" class="rekap-scatter-sumbu"/>
                @foreach ($b['titik'] as $t)
                    <circle cx="{{ $t['cx'] }}" cy="{{ $t['cy'] }}" r="{{ $t['r'] }}" class="rekap-scatter-titik">
                        <title>{{ $t['judul'] }}</title>
                    </circle>
                    @if ($t['jumlah'] > 1)
                        <text x="{{ $t['cx'] }}" y="{{ $t['cy'] + 3.5 }}" text-anchor="middle" class="rekap-scatter-jumlah">{{ $t['jumlah'] }}</text>
                    @endif
                @endforeach
                <text x="616" y="256" text-anchor="end" class="rekap-scatter-sumbu-label">{{ $b['labelX'] }}</text>
                <text x="76" y="12" class="rekap-scatter-sumbu-label">{{ $b['labelY'] }}</text>
            </svg>
        </div>
    @endif
</div>
