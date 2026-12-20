@php
    $srcIkonMenu = \App\Support\IkonMenuGambar::ambil($nama ?? '');
    $svgIkonGelap = \App\Support\IkonGelapGambar::ambil($nama ?? '');
    $kelasIkonMenu = $class ?? 'h-10 w-10';
@endphp
@if ($srcIkonMenu)
    <img src="{{ $srcIkonMenu }}" alt="" aria-hidden="true" loading="lazy" class="ikon-lingkaran ikon-terang {{ $kelasIkonMenu }} shrink-0 rounded-full object-cover">
@endif
@if ($svgIkonGelap)
    <span class="ikon-lingkaran ikon-gelap {{ $kelasIkonMenu }} inline-block shrink-0 overflow-hidden rounded-full [&>svg]:h-full [&>svg]:w-full" aria-hidden="true">{!! $svgIkonGelap !!}</span>
@endif
