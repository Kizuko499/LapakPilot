{{-- Bintang visual, mendukung setengah bintang dari rata rata. $nilai float, $ukuran kelas teks. --}}
@php $persen = max(0, min(100, ($nilai / 5) * 100)); @endphp
<span class="relative inline-block leading-none {{ $ukuran ?? 'text-base' }}" role="img" aria-label="{{ number_format($nilai, 1, ',', '.') }} dari 5 bintang">
    <span class="tracking-[0.15em] text-slate-300">★★★★★</span>
    <span class="absolute inset-y-0 left-0 overflow-hidden tracking-[0.15em] text-amber-400" style="width: {{ $persen }}%">★★★★★</span>
</span>
