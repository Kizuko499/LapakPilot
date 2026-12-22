{{-- Logo layanan SVG sederhana digambar sendiri, tanpa aset eksternal. --}}
@php $ukuran = $ukuran ?? 44; @endphp
<svg class="lp-sambungan-logo" width="{{ $ukuran }}" height="{{ $ukuran }}" viewBox="0 0 24 24" role="img" aria-label="Logo {{ $channel }}" focusable="false">
    @if ($channel === 'telegram')
        <circle cx="12" cy="12" r="10" fill="#229ed9"/>
        <path fill="#fff" d="M20.6 5.4 18.2 18c-.2.9-.8 1.1-1.6.7l-4.4-3.2-2.1 2c-.2.2-.4.4-.9.4l.3-4.4 8-7.3c.3-.3-.1-.5-.5-.2l-9.9 6.2-4.3-1.3c-.9-.3-.9-.9.2-1.4L19.4 4.6c.8-.3 1.4.1 1.2.8Z"/>
    @elseif ($channel === 'discord')
        <rect x="2" y="2" width="20" height="20" rx="6" fill="#5865f2"/>
        <path fill="#fff" d="M7.5 6h9A3.5 3.5 0 0 1 20 9.5v3A3.5 3.5 0 0 1 16.5 16h-.7l-3.3 2.6V16h-5A3.5 3.5 0 0 1 4 12.5v-3A3.5 3.5 0 0 1 7.5 6Z"/>
        <circle cx="9.2" cy="11" r="1.5" fill="#5865f2"/>
        <circle cx="14.8" cy="11" r="1.5" fill="#5865f2"/>
    @elseif ($channel === 'whatsapp')
        <circle cx="12" cy="12" r="10" fill="#25d366"/>
        <circle cx="12" cy="11" r="6.4" fill="none" stroke="#fff" stroke-width="1.8"/>
        <path fill="#fff" d="m6.8 15.6-1 3.4 3.5-1-2.5-2.4Z"/>
        <path fill="#fff" d="M9.4 8.2c.3-.6 1.2-.7 1.6-.1l.6 1.1c.2.3.1.8-.2 1l-.5.5c.6 1.2 1.5 2.1 2.7 2.7l.5-.5c.3-.3.7-.3 1-.2l1.1.6c.6.3.5 1.3-.1 1.6-3.4 1.5-8.2-3.3-6.7-6.7Z"/>
    @elseif ($channel === 'email')
        <rect x="2" y="2" width="20" height="20" rx="6" fill="#1d4ed8"/>
        <rect x="5" y="7.5" width="14" height="9.5" rx="1.8" fill="#fff"/>
        <path d="m5.8 8.6 6.2 4.7 6.2-4.7" fill="none" stroke="#1d4ed8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
    @else
        <polygon points="3.5,15 20.5,15 17.5,20 6.5,20" fill="#4285f4"/>
        <polygon points="9,4 3.5,15 6.5,20 12,9" fill="#34a853"/>
        <polygon points="9,4 15,4 20.5,15 14.5,15 12,9" fill="#fbbc04"/>
    @endif
</svg>
