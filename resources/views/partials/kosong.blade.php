{{-- Keadaan kosong yang seragam: $judul, $teks, opsional $aksiUrl + $aksiLabel --}}
<div class="rounded-xl border border-dashed border-slate-300 bg-white/60 px-5 py-8 text-center">
    <svg class="mx-auto h-9 w-9 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8l9-4.5L21 8v8l-9 4.5L3 16z"/><path d="M3 8l9 4.5L21 8"/><path d="M12 12.5V20"/></svg>
    <p class="mt-2 font-semibold text-lp-deep">{{ $judul }}</p>
    <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">{{ $teks }}</p>
    @isset($aksiUrl)
        <a href="{{ $aksiUrl }}" class="btn-press mt-3 inline-block rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white">{{ $aksiLabel ?? 'Mulai' }}</a>
    @endisset
</div>
