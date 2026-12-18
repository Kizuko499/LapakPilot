<?php
namespace App\Support;
/** Delapan karakter avatar bawaan, geometri SVG lokal palet LapakPilot. */
class AvatarPreset {
    public static function semua(): array {
        return [
            'pilot' => ['nama' => 'Pilot', 'latar' => '#DBEAFE', 'kulit' => '#F2C49B', 'rambut' => '#172554', 'aksen' => '#1D4ED8', 'gaya' => 'topi'],
            'astronot' => ['nama' => 'Astronot', 'latar' => '#172554', 'kulit' => '#F2C49B', 'rambut' => '#1E40AF', 'aksen' => '#7DD3FC', 'gaya' => 'helm'],
            'robot' => ['nama' => 'Robot', 'latar' => '#E0F2FE', 'kulit' => '#CBD5E1', 'rambut' => '#1E40AF', 'aksen' => '#4ADE80', 'gaya' => 'robot'],
            'kucing' => ['nama' => 'Kucing', 'latar' => '#FEF3C7', 'kulit' => '#FDBA74', 'rambut' => '#92400E', 'aksen' => '#1D4ED8', 'gaya' => 'kucing'],
            'ninja' => ['nama' => 'Ninja', 'latar' => '#E2E8F0', 'kulit' => '#F2C49B', 'rambut' => '#0F172A', 'aksen' => '#7DD3FC', 'gaya' => 'ninja'],
            'bintang' => ['nama' => 'Bintang', 'latar' => '#1E40AF', 'kulit' => '#FDE68A', 'rambut' => '#F59E0B', 'aksen' => '#FFFFFF', 'gaya' => 'bintang'],
            'daun' => ['nama' => 'Daun', 'latar' => '#DCFCE7', 'kulit' => '#F2C49B', 'rambut' => '#166534', 'aksen' => '#4ADE80', 'gaya' => 'daun'],
            'ombak' => ['nama' => 'Ombak', 'latar' => '#BAE6FD', 'kulit' => '#F2C49B', 'rambut' => '#075985', 'aksen' => '#FFFFFF', 'gaya' => 'ombak'],
        ];
    }
    public static function ada(?string $id): bool { return $id !== null && isset(self::semua()[$id]); }
}
