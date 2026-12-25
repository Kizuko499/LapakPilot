@php
    $labelKembali = $label ?? 'Kembali';
    $teksKembali = str_starts_with(strtolower($labelKembali), 'kembali') ? $labelKembali : 'Kembali ke ' . $labelKembali;
@endphp
<a href="{{ $href }}" data-tombol-kembali aria-label="{{ $teksKembali }}"
   class="btn-press inline-flex min-h-11 shrink-0 items-center gap-2 rounded-full border border-slate-200 bg-white py-2 pr-4 pl-3 text-sm font-semibold text-lp-deep shadow-sm transition hover:border-lp-sky hover:bg-lp-sky/15 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lp-primary">
    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m11 18-6-6 6-6"/></svg>
    <span>{{ $teksKembali }}</span>
</a>
