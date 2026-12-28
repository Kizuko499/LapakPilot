@php
    $pengguna = $user ?? null;
    $kelas = $class ?? 'h-10 w-10 text-sm';
    $avatar = $pengguna?->avatar;
    $presetId = $avatar && str_starts_with($avatar, 'preset:') ? substr($avatar, 7) : null;
    $preset = $presetId ? \App\Support\AvatarPreset::cari($presetId) : null;
@endphp
@php $anonim = \App\Support\AvatarPreset::bawaanAnonim($pengguna?->name); @endphp
@if ($avatar && ! $presetId)
    <img src="{{ asset('storage/' . $avatar) }}" alt="Foto profil {{ $pengguna->name }}" decoding="async" class="{{ $kelas }} lp-avatar-gambar shrink-0 rounded-full object-cover"
        onerror="this.onerror=null;this.src='{{ $anonim['gambar'] }}';this.classList.add('lp-avatar-gambar-utuh')">
@elseif ($preset && ! empty($preset['gambar']))
    <img src="{{ $preset['gambar'] }}" alt="Avatar {{ $preset['nama'] ?? 'preset' }}" decoding="async" class="{{ $kelas }} lp-avatar-gambar lp-avatar-gambar-utuh shrink-0 rounded-full object-cover">
@else
    <img src="{{ $anonim['gambar'] }}" alt="Avatar {{ $anonim['nama'] }}" decoding="async" class="{{ $kelas }} lp-avatar-gambar lp-avatar-gambar-utuh shrink-0 rounded-full object-cover" data-avatar-anonim>
@endif
