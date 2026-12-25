{{-- Profil toko selalu mengikuti avatar yang dipilih pemilik toko.
     Staf tidak menjadi sumbernya. Bila pemilik belum memilih avatar,
     tampil avatar anonim bawaan yang sama persis dengan profil penjual.
     Inisial nama toko hanya cadangan bila toko tidak punya pemilik. --}}
@php
    $tokoAvatar = $toko ?? $store ?? null;
    $kelasAvatarToko = trim(($class ?? 'h-11 w-11') . ' shrink-0 object-cover');
    $pemilikAvatar = $tokoAvatar?->pemilik;
    $avatarPemilik = trim((string) ($pemilikAvatar?->avatar ?? ''));
    $presetAvatar = str_starts_with($avatarPemilik, 'preset:')
        ? \App\Support\AvatarPreset::cari(substr($avatarPemilik, 7))
        : null;
    $anonimAvatar = $pemilikAvatar
        ? \App\Support\AvatarPreset::bawaanAnonim($pemilikAvatar->name)
        : null;

    $sumberAvatar = null;
    $jenisAvatar = null;
    if ($presetAvatar && ! empty($presetAvatar['gambar'])) {
        $sumberAvatar = $presetAvatar['gambar'];
        $jenisAvatar = 'preset';
    } elseif ($avatarPemilik !== '' && ! str_starts_with($avatarPemilik, 'preset:')) {
        $pathAvatar = ltrim($avatarPemilik, '/');
        if (str_starts_with($pathAvatar, 'storage/')) {
            $pathAvatar = substr($pathAvatar, strlen('storage/'));
        }
        $sumberAvatar = preg_match('#^https?://#i', $avatarPemilik)
            ? $avatarPemilik
            : asset('storage/' . $pathAvatar);
        $jenisAvatar = 'custom';
    } elseif ($anonimAvatar && ! empty($anonimAvatar['gambar'])) {
        $sumberAvatar = $anonimAvatar['gambar'];
        $jenisAvatar = 'anonim';
    }

    $inisialToko = mb_strtoupper(mb_substr(trim((string) ($tokoAvatar?->name ?? 'Toko')), 0, 1) ?: 'T');
@endphp
@if ($sumberAvatar)
    <img src="{{ $sumberAvatar }}" alt="Profil toko {{ $tokoAvatar->name }}, mengikuti avatar penjual"
        class="{{ $kelasAvatarToko }}" data-avatar-toko="{{ $jenisAvatar }}" loading="lazy"
        @if ($jenisAvatar === 'custom' && $anonimAvatar && ! empty($anonimAvatar['gambar']))
            onerror="this.onerror=null;this.src='{{ $anonimAvatar['gambar'] }}';this.dataset.avatarToko='anonim'"
        @endif>
@else
    <span class="{{ $kelasAvatarToko }} flex items-center justify-center" role="img"
        aria-label="Profil toko {{ $tokoAvatar?->name ?? 'Toko' }}" data-avatar-toko="inisial">{{ $inisialToko }}</span>
@endif
