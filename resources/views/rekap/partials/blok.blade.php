<div class="rise rounded-xl bg-white p-5 shadow-sm sm:p-6">
    <p class="font-semibold text-lp-deep">{{ $b['judul'] }}</p>
    <p class="mt-1 text-xs text-slate-500">{{ $b['ket'] }}</p>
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
                    <div class="mt-1 h-3 overflow-hidden rounded-full bg-lp-sky/20">
                        <div class="h-full rounded-full" style="width: {{ max($baris['persen'], 2) }}%;background:{{ $baris['warna'] }}"></div>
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
        <div class="mt-4 overflow-x-auto pb-1">
            <div class="min-w-[470px]">
                <div class="grid items-center gap-1 text-[10px] text-slate-400" style="grid-template-columns:46px repeat(24,minmax(13px,1fr))">
                    <span></span>
                    @for ($j = 0; $j < 24; $j++)
                        <span class="text-center">{{ $j % 3 === 0 ? str_pad((string) $j, 2, '0', STR_PAD_LEFT) : '' }}</span>
                    @endfor
                    @foreach ($b['baris'] as $baris)
                        <span class="pr-1 text-right font-medium text-slate-500">{{ $baris['hari'] }}</span>
                        @foreach ($baris['sel'] as $sel)
                            <span class="flex h-6 items-center justify-center rounded" title="{{ $sel['judul'] }}"
                                style="background:{{ $sel['nilai'] > 0 ? 'rgba(29,78,216,' . $sel['opasitas'] . ')' : 'rgba(125,211,252,0.14)' }}">
                                @if ($sel['nilai'] > 0)<span class="tnum text-[10px] font-bold text-white">{{ $sel['nilai'] }}</span>@endif
                            </span>
                        @endforeach
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-slate-400">Angka di sel adalah jumlahnya. Sel terpekat berarti {{ $b['maks'] }} pada jam itu. Geser ke samping di HP.</p>
            </div>
        </div>
    @elseif ($b['jenis'] === 'scatter')
        <svg viewBox="0 0 600 220" class="mt-3 h-52 w-full" role="img" aria-label="{{ $b['judul'] }}">
            <line x1="34" y1="186" x2="566" y2="186" stroke="#cbd5e1" stroke-width="1"/>
            <line x1="34" y1="34" x2="34" y2="186" stroke="#cbd5e1" stroke-width="1"/>
            @foreach ($b['titik'] as $t)
                <circle cx="{{ $t['cx'] }}" cy="{{ $t['cy'] }}" r="5" fill="#1d4ed8" opacity="0.75">
                    <title>{{ $t['judul'] }}</title>
                </circle>
            @endforeach
            <text x="566" y="206" text-anchor="end" font-size="11" fill="#94a3b8">{{ $b['labelX'] }} maks {{ $b['maksX'] }}</text>
            <text x="38" y="24" font-size="11" fill="#94a3b8">{{ $b['labelY'] }} maks {{ $b['maksY'] }}</text>
        </svg>
    @endif
</div>
