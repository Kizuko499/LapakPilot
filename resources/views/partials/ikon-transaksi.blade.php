@php
    $srcIkonTransaksi = \App\Support\IkonTransaksiGambar::semua()[$nama ?? ''] ?? null;
    $svgIkonTransaksiGelap = \App\Support\IkonTransaksiGelapGambar::ambil($nama ?? '');
    $kelasIkonTransaksi = $class ?? 'h-12 w-12';
@endphp
@if ($srcIkonTransaksi)
    <img src="{{ $srcIkonTransaksi }}" alt="{{ $alt ?? '' }}" @if (empty($alt)) aria-hidden="true" @endif loading="lazy" class="ikon-lingkaran ikon-terang {{ $kelasIkonTransaksi }} shrink-0 rounded-full object-cover">
@endif
@if ($svgIkonTransaksiGelap)
    <span class="ikon-lingkaran ikon-gelap {{ $kelasIkonTransaksi }} inline-block shrink-0 overflow-hidden rounded-full [&>svg]:h-full [&>svg]:w-full" aria-hidden="true">{!! $svgIkonTransaksiGelap !!}</span>
@endif
