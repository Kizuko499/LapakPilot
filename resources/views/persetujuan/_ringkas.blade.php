{{-- Kartu kecil antrean: judul, produk, prioritas, umur, dampak ringkas, keputusan cepat. Detail penuh di popup. --}}
@php
    $dampak = \App\Support\AntreanPersetujuan::dampak($a);
    $konteks = \App\Support\AntreanPersetujuan::konteks($a);
    $prioritas = \App\Support\AntreanPersetujuan::prioritas($a);
@endphp
<article class="antrean-kecil" data-kartu-antrean-kecil>
    <button type="button" class="antrean-kecil-buka" data-buka-detail-antrean="{{ $a->id }}"
        aria-haspopup="dialog" aria-label="Buka detail {{ \App\Support\AntreanPersetujuan::label($a->type) }} {{ $konteks['produk'] ?? '' }}">
        <span class="antrean-kecil-atas">
            <span class="antrean-chip">{{ \App\Support\AntreanPersetujuan::label($a->type) }}</span>
            <span class="antrean-chip {{ $prioritas === 'Mendesak' ? 'antrean-chip-mendesak' : '' }}">{{ $prioritas }}</span>
            <span class="antrean-umur">{{ \App\Support\AntreanPersetujuan::umurLabel($a) }}</span>
        </span>
        <span class="antrean-kecil-judul">{{ $konteks['produk'] ?? $a->proposal }}</span>
        <span class="antrean-kecil-usul">{{ $a->proposal }}</span>
        <span class="antrean-kecil-dampak">
            <span>Nilai <b>Rp{{ number_format($dampak['nilai'], 0, ',', '.') }}</b></span>
            <span>Margin <b>Rp{{ number_format($dampak['margin_rp'], 0, ',', '.') }}</b></span>
            <span>Risiko <b>{{ $dampak['risiko'] }}</b></span>
        </span>
        @if (\App\Support\AntreanPersetujuan::sensitif($a))
            <span class="antrean-sensitif">Sensitif, wajib keputusan manusia</span>
        @endif
    </button>
    @if ($a->status === 'pending')
        <div class="antrean-kecil-aksi">
            <form method="POST" action="/persetujuan/{{ $a->id }}/setujui" onsubmit="return confirm('Setujui usul ini apa adanya? Buka detail dulu bila perlu edit, syarat, atau counter.')">@csrf
                <button class="antrean-setujui" data-tombol-setujui>Setujui</button>
            </form>
            <form method="POST" action="/persetujuan/{{ $a->id }}/tolak" onsubmit="return confirm('Tolak usul ini? Alasan bisa diisi di detail.')">@csrf
                <button class="antrean-tolak" data-tombol-tolak>Tolak</button>
            </form>
            <button type="button" class="antrean-detail" data-buka-detail-antrean="{{ $a->id }}">Detail</button>
        </div>
    @endif
</article>
