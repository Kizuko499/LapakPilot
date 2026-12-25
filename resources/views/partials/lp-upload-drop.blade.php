{{-- From Uiverse.io by Yaya12085 - https://uiverse.io/Yaya12085/yellow-goat-62
     MIT License, Copyright (c) Yaya12085 (Yaya Mohamed) --}}
<label class="lp-upload-drop{{ ! empty($ringkas) ? ' lp-upload-drop-ringkas' : '' }}" data-lp-upload-drop>
    <svg class="lp-upload-ikon-awan" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        <path d="M7 10V9a5 5 0 0 1 10 0v1c2.2 0 4 1.8 4 4a4 4 0 0 1-2 3.5M7 10a4 4 0 0 0-2 7.5M12 12v9M12 12l3 3M12 12L9 15"/>
    </svg>
    <span class="lp-upload-judul">{{ $judul }}</span>
    <span class="lp-upload-sub">{{ $subjudul }}</span>
    <input type="file"
        @if (! empty($idInput)) id="{{ $idInput }}" @endif
        @if (! empty($namaInput)) name="{{ $namaInput }}" @endif
        accept="{{ $accept }}"
        @if (! empty($multiple)) multiple @endif
        @if (! empty($required)) required @endif
        class="sr-only"
        {!! $atributInput ?? '' !!}>
</label>
