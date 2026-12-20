@php
    $srcIkonMenu = \App\Support\IkonMenuGambar::ambil($nama ?? '');
    $kelasIkonMenu = $class ?? 'h-10 w-10';
@endphp
@if ($srcIkonMenu)
    <img src="{{ $srcIkonMenu }}" alt="" aria-hidden="true" loading="lazy" class="ikon-lingkaran {{ $kelasIkonMenu }} shrink-0 rounded-full object-cover">
@endif
