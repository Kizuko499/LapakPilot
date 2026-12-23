@php $ikonDokumen = \App\Support\IkonDokumenGambar::uri($format ?? $nama ?? null); @endphp
@if ($ikonDokumen)
    <img src="{{ $ikonDokumen }}" alt="" aria-hidden="true" class="{{ $kelas ?? 'ikon-dokumen' }}" width="42" height="60" loading="lazy" decoding="async">
@endif
