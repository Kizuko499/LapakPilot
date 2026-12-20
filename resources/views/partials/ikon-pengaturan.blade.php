@php
    $svgIkonPengaturan = \App\Support\IkonPengaturanGambar::ambil($nama ?? '');
    $svgIkonGelap = \App\Support\IkonGelapGambar::ambil($nama ?? '');
    // Izin Asisten AI belum punya ikon terang sendiri, mode terang tetap memakai ikon Asisten lama.
    $srcIkonTerangCadangan = (! $svgIkonPengaturan && ($nama ?? '') === 'izin-ai') ? \App\Support\IkonMenuGambar::ambil('asisten') : null;
    $kelasIkonPengaturan = $class ?? 'h-10 w-10';
@endphp
@if ($svgIkonPengaturan)
    <span class="ikon-lingkaran ikon-terang {{ $kelasIkonPengaturan }} inline-block shrink-0 overflow-hidden rounded-full [&>svg]:h-full [&>svg]:w-full" aria-hidden="true">{!! $svgIkonPengaturan !!}</span>
@elseif ($srcIkonTerangCadangan)
    <img src="{{ $srcIkonTerangCadangan }}" alt="" aria-hidden="true" loading="lazy" class="ikon-lingkaran ikon-terang {{ $kelasIkonPengaturan }} shrink-0 rounded-full object-cover">
@endif
@if ($svgIkonGelap)
    <span class="ikon-lingkaran ikon-gelap {{ $kelasIkonPengaturan }} inline-block shrink-0 overflow-hidden rounded-full [&>svg]:h-full [&>svg]:w-full" aria-hidden="true">{!! $svgIkonGelap !!}</span>
@endif
