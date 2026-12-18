@php
    $pengguna = $user ?? null;
    $kelas = $class ?? 'h-10 w-10 text-sm';
    $avatar = $pengguna?->avatar;
    $presetId = $avatar && str_starts_with($avatar, 'preset:') ? substr($avatar, 7) : null;
    $preset = $presetId ? (\App\Support\AvatarPreset::semua()[$presetId] ?? null) : null;
@endphp
@if ($avatar && ! $presetId)
    <img src="{{ asset('storage/' . $avatar) }}" alt="Foto profil {{ $pengguna->name }}" class="{{ $kelas }} shrink-0 rounded-full object-cover">
@elseif ($preset)
    <span class="{{ $kelas }} inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full" role="img" aria-label="Avatar {{ $preset['nama'] }}">
        <svg viewBox="0 0 100 100" class="h-full w-full" aria-hidden="true">
            <rect width="100" height="100" fill="{{ $preset['latar'] }}"/>
            @if ($preset['gaya'] === 'kucing')
                <path d="M28 38 L24 18 L44 30 Z M72 38 L76 18 L56 30 Z" fill="{{ $preset['kulit'] }}"/>
            @endif
            <circle cx="50" cy="52" r="27" fill="{{ $preset['kulit'] }}"/>
            @if ($preset['gaya'] === 'robot')
                <rect x="24" y="28" width="52" height="48" rx="14" fill="{{ $preset['kulit'] }}"/>
                <line x1="50" y1="28" x2="50" y2="14" stroke="{{ $preset['rambut'] }}" stroke-width="5" stroke-linecap="round"/>
                <circle cx="50" cy="12" r="6" fill="{{ $preset['aksen'] }}"/>
            @elseif ($preset['gaya'] === 'helm')
                <circle cx="50" cy="50" r="34" fill="none" stroke="{{ $preset['aksen'] }}" stroke-width="7"/>
            @elseif ($preset['gaya'] === 'ninja')
                <path d="M23 42 a27 27 0 0 1 54 0 l0 10 -54 0 Z" fill="{{ $preset['rambut'] }}"/>
                <rect x="23" y="58" width="54" height="18" fill="{{ $preset['rambut'] }}"/>
            @elseif ($preset['gaya'] === 'topi')
                <path d="M24 42 a26 26 0 0 1 52 0 Z" fill="{{ $preset['rambut'] }}"/>
                <rect x="18" y="40" width="64" height="8" rx="4" fill="{{ $preset['aksen'] }}"/>
            @elseif ($preset['gaya'] === 'daun')
                <path d="M50 12 C68 18 70 34 58 42 C44 36 42 20 50 12Z" fill="{{ $preset['aksen'] }}"/>
            @elseif ($preset['gaya'] === 'bintang')
                <path d="M50 8 l5 12 13 1 -10 8 3 13 -11-7 -11 7 3-13 -10-8 13-1Z" fill="{{ $preset['rambut'] }}"/>
            @elseif ($preset['gaya'] === 'ombak')
                <path d="M20 34 q10-12 20 0 q10 12 20 0 q10-12 20 0 l0-14 -60 0Z" fill="{{ $preset['rambut'] }}"/>
            @endif
            <circle cx="40" cy="52" r="3.5" fill="#172554"/>
            <circle cx="60" cy="52" r="3.5" fill="#172554"/>
            <path d="M40 64 q10 8 20 0" fill="none" stroke="#172554" stroke-width="4" stroke-linecap="round"/>
            <circle cx="32" cy="61" r="4" fill="{{ $preset['aksen'] }}" opacity=".55"/>
            <circle cx="68" cy="61" r="4" fill="{{ $preset['aksen'] }}" opacity=".55"/>
        </svg>
    </span>
@else
    <span class="{{ $kelas }} flex shrink-0 items-center justify-center rounded-full bg-lp-sidebar font-display font-bold text-lp-sky">{{ $pengguna ? substr($pengguna->name, 0, 1) : '?' }}</span>
@endif
