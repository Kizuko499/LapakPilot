<div class="rise rounded-xl bg-white p-6 shadow-sm">
    <p class="font-semibold text-lp-deep">{{ $judul }}</p>
    <p class="mt-1 text-xs text-slate-500">{{ $keterangan }}</p>
    @php $totalDonut = collect($irisan)->sum('nilai'); @endphp
    @if ($totalDonut > 0)
        <div class="mt-4 flex flex-wrap items-center gap-5">
            <svg viewBox="0 0 120 120" class="h-36 w-36 shrink-0 -rotate-90" role="img" aria-label="{{ $judul }}">
                <circle cx="60" cy="60" r="46" fill="none" stroke="#e2efff" stroke-width="18"/>
                @foreach ($irisan as $s)
                    <circle cx="60" cy="60" r="46" fill="none" stroke="{{ $s['warna'] }}" stroke-width="18"
                        stroke-dasharray="{{ $s['dash'] }} {{ 289.03 - $s['dash'] }}"
                        stroke-dashoffset="{{ -$s['offset'] }}">
                        <title>{{ $s['label'] }}: {{ $s['teks'] }} ({{ $s['persen'] }}%)</title>
                    </circle>
                @endforeach
            </svg>
            <ul class="min-w-44 flex-1 space-y-2 text-sm">
                @foreach ($irisan as $s)
                    <li class="flex items-center gap-2">
                        <span class="h-3 w-3 shrink-0 rounded-full" style="background:{{ $s['warna'] }}"></span>
                        <span class="min-w-0 flex-1 truncate">{{ $s['label'] }}</span>
                        <span class="tnum font-semibold">{{ $s['teks'] }}</span>
                        <span class="tnum text-xs text-slate-400">{{ $s['persen'] }}%</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <p class="mt-4 text-sm text-slate-500">Belum ada data pada periode ini.</p>
    @endif
</div>
