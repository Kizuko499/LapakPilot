{{-- Jejak aktivitas Nara: label manusia, ikon, aktor, waktu. Payload internal tidak ditampilkan. --}}
<div class="jejak-agen">
    <span class="jejak-agen-ikon" aria-hidden="true">{{ \App\Support\JejakAgen::ikon($log) }}</span>
    <div class="min-w-0">
        <p class="jejak-agen-label">{{ \App\Support\JejakAgen::label($log) }}</p>
        @if (\App\Support\JejakAgen::alasan($log) !== '')
            <p class="jejak-agen-alasan">{{ \App\Support\JejakAgen::alasan($log) }}</p>
        @endif
        <p class="jejak-agen-meta">
            {{ \App\Support\JejakAgen::aktor($log) }} · {{ $log->created_at->translatedFormat('d M Y H.i') }} WIB
            @if (\App\Support\JejakAgen::hasil($log) !== '') · {{ \App\Support\JejakAgen::hasil($log) }} @endif
        </p>
    </div>
</div>
