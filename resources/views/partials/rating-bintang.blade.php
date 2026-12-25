{{-- From Uiverse.io by andrew-demchenk0 - https://uiverse.io/andrew-demchenk0/clever-elephant-35
     MIT License, Copyright (c) andrew-demchenk0 (A)
     Diadaptasi scope lp-rating, label Bahasa Indonesia, keyboard radio bawaan. --}}
@php
    $namaRating = $nama ?? 'rating';
    $awalanId = $awalan ?? 'lp-rating';
    $terpilih = isset($terpilih) && $terpilih !== '' ? (int) $terpilih : null;
    $bolehSemua = $bolehSemua ?? false;
    $legenda = $legenda ?? 'Pilih rating bintang';
    $ukuran = $ukuran ?? '';
@endphp
<fieldset class="lp-rating-wrap {{ $kelas ?? '' }}">
    <legend class="lp-rating-legenda">{{ $legenda }}</legend>
    <div class="lp-rating-baris">
        @if ($bolehSemua)
            <span class="lp-rating-semua">
                <input type="radio" name="{{ $namaRating }}" id="{{ $awalanId }}-semua" value="" @checked($terpilih === null)>
                <label for="{{ $awalanId }}-semua">Semua</label>
            </span>
        @endif
        <span class="lp-rating {{ $ukuran }}" role="radiogroup" aria-label="{{ $legenda }}">
            @for ($bintang = 5; $bintang >= 1; $bintang--)
                <input value="{{ $bintang }}" name="{{ $namaRating }}" id="{{ $awalanId }}-{{ $bintang }}" type="radio" @checked($terpilih === $bintang) @if (! $bolehSemua) required @endif>
                <label title="{{ $bintang }} bintang" for="{{ $awalanId }}-{{ $bintang }}" aria-label="{{ $bintang }} bintang"></label>
            @endfor
        </span>
        <span class="lp-rating-teks" aria-live="polite">{{ $terpilih ? $terpilih . ' bintang' : ($bolehSemua ? 'Semua bintang' : '') }}</span>
    </div>
</fieldset>
<script>document.currentScript.previousElementSibling?.addEventListener('change',function(e){var t=this.querySelector('.lp-rating-teks');if(t)t.textContent=e.target.value?e.target.value+' bintang':'Semua bintang'});</script>
