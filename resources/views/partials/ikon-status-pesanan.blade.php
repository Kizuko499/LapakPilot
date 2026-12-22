{{-- Ikon status pesanan dari SVG kiriman user (Ui_Status_Pesanan_Lapakpilot_16x4.svg),
     dipotong per status: created, paid, packed, shipped, done (+ cancelled).
     Parameter: $kode, $keadaan (lewat|aktif|mendatang|selesai|batal), $class. --}}
@php
    $kodeIkon = $kode ?? 'created';
    $geometri = $kodeIkon === 'waiting_approval' ? 'created' : $kodeIkon;
    $keadaanIkon = $keadaan ?? 'mendatang';
    [$lingkaran, $garis, $isianPotong] = match ($keadaanIkon) {
        'lewat' => ['#1D4ED8', '#FFFFFF', '#1D4ED8'],
        'aktif' => ['#1E40AF', '#FFFFFF', '#1E40AF'],
        'selesai' => ['#4ADE80', '#172554', '#4ADE80'],
        'batal' => ['#E2E8F0', '#94A3B8', '#E2E8F0'],
        default => ['#DBEAFE', '#60A5FA', '#DBEAFE'],
    };
@endphp
<svg class="{{ $class ?? 'h-9 w-9' }} shrink-0" viewBox="-42 -42 84 84" role="img" aria-hidden="true" data-ikon-status="{{ $kodeIkon }}" data-keadaan-status="{{ $keadaanIkon }}">
    <circle r="40" fill="{{ $lingkaran }}"/>
    <g fill="none" stroke="{{ $garis }}" stroke-width="6" stroke-linecap="round" stroke-linejoin="round">
        @if ($geometri === 'created')
            <rect x="-27" y="-31" width="46" height="60" rx="7"/>
            <path d="M-16 -15H8M-16 -3H8M-16 9H-4"/>
            <circle cx="18" cy="18" r="15" fill="{{ $isianPotong }}"/>
            <path d="M18 11V18L24 21"/>
        @elseif ($geometri === 'paid')
            <rect x="-32" y="-23" width="60" height="42" rx="7"/>
            <path d="M-32 -9H28M-20 8H-3"/>
            <circle cx="21" cy="17" r="15" fill="{{ $isianPotong }}"/>
            <path d="M14.5 17.5L19 22L27.5 12.5"/>
        @elseif ($geometri === 'packed')
            <polygon points="0,-32 30,-16 30,16 0,32 -30,16 -30,-16"/>
            <polyline points="-30,-16 0,0 30,-16"/>
            <path d="M0 0V32M-15 -24L15 -8M15 -24L-15 -8M15 -8V2"/>
        @elseif ($geometri === 'shipped')
            <path d="M-30 -20H6V16H-30Z"/>
            <path d="M6 -8H22L32 4V16H6Z"/>
            <circle cx="-14" cy="20" r="7.5" fill="{{ $isianPotong }}"/>
            <circle cx="20" cy="20" r="7.5" fill="{{ $isianPotong }}"/>
        @elseif ($geometri === 'cancelled')
            <path d="M-13 -13L13 13M13 -13L-13 13"/>
        @else
            <circle r="30"/>
            <path d="M-13 1L-3 11L15 -10"/>
        @endif
    </g>
</svg>
