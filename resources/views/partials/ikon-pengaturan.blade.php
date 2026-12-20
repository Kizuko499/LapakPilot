@php $svgIkonPengaturan = \App\Support\IkonPengaturanGambar::ambil($nama ?? ''); @endphp
@if ($svgIkonPengaturan)<span class="ikon-lingkaran {{ $class ?? 'h-10 w-10' }} inline-block shrink-0 overflow-hidden rounded-full [&>svg]:h-full [&>svg]:w-full" aria-hidden="true">{!! $svgIkonPengaturan !!}</span>@endif
