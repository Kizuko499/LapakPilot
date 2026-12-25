{{-- Ikon sidebar Gemini siang malam, berganti otomatis mengikuti mode. --}}
@php
    $ikonTerang = \App\Support\IkonSidebarGambar::ambil($nama ?? '', 'terang');
    $ikonGelap = \App\Support\IkonSidebarGambar::ambil($nama ?? '', 'gelap');
@endphp
@if ($ikonTerang)
    <img src="{{ $ikonTerang }}" alt="" aria-hidden="true" loading="lazy" class="ikon-sidebar ikon-sidebar-terang {{ $kelas ?? '' }}">
@endif
@if ($ikonGelap)
    <img src="{{ $ikonGelap }}" alt="" aria-hidden="true" loading="lazy" class="ikon-sidebar ikon-sidebar-gelap {{ $kelas ?? '' }}">
@endif
