@php
    $pengguna = $user ?? null;
    $kelas = $class ?? 'h-10 w-10 text-sm';
    $avatar = $pengguna?->avatar;
    $presetId = $avatar && str_starts_with($avatar, 'preset:') ? substr($avatar, 7) : null;
    $preset = $presetId ? \App\Support\AvatarPreset::cari($presetId) : null;
@endphp
@if ($avatar && ! $presetId)
    <img src="{{ asset('storage/' . $avatar) }}" alt="Foto profil {{ $pengguna->name }}" class="{{ $kelas }} shrink-0 rounded-full object-cover">
@elseif ($preset && ! empty($preset['gambar']))
    <img src="{{ $preset['gambar'] }}" alt="Avatar {{ $preset['nama'] ?? 'preset' }}" class="{{ $kelas }} shrink-0 rounded-full object-cover">
@else
    @php $anonim = \App\Support\AvatarPreset::bawaanAnonim($pengguna?->name); @endphp
    <img src="{{ $anonim['gambar'] }}" alt="Avatar {{ $anonim['nama'] }}" class="{{ $kelas }} shrink-0 rounded-full object-cover" data-avatar-anonim>
@endif
