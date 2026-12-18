<?php
namespace App\Support;
/** Delapan karakter avatar manusia hasil Gemini dari user, menggantikan preset SVG lokal. */
class AvatarPreset {
    /** Nilai preset lama dipetakan ke karakter baru agar avatar terpilih tidak rusak. */
    private static array $lama = [
        'pilot' => 'topi-biru', 'astronot' => 'kacamata', 'robot' => 'hoodie-biru',
        'kucing' => 'hijab-biru', 'ninja' => 'pemuda-biru', 'bintang' => 'perempuan-cokelat',
        'daun' => 'hijab-krem', 'ombak' => 'bapak-polo',
    ];
    public static function semua(): array {
        $gambar = AvatarPresetGambar::semua();
        $nama = [
            'hijab-biru' => 'Hijab Biru', 'pemuda-biru' => 'Pemuda Biru',
            'perempuan-cokelat' => 'Perempuan Cokelat', 'kacamata' => 'Kacamata',
            'hijab-krem' => 'Hijab Krem', 'bapak-polo' => 'Bapak Polo',
            'hoodie-biru' => 'Hoodie Biru', 'topi-biru' => 'Topi Biru',
        ];
        $hasil = [];
        foreach ($nama as $id => $label) {
            $hasil[$id] = ['nama' => $label, 'gambar' => $gambar[$id] ?? null,
                'berkas' => 'images/avatar/' . $id . '.jpg'];
        }
        return $hasil;
    }
    public static function idResmi(?string $id): ?string {
        if ($id === null) return null;
        $id = self::$lama[$id] ?? $id;
        return isset(self::semua()[$id]) ? $id : null;
    }
    public static function cari(?string $id): ?array {
        $resmi = self::idResmi($id);
        return $resmi ? self::semua()[$resmi] : null;
    }
    public static function ada(?string $id): bool { return self::idResmi($id) !== null; }
    public static function semuaId(): array {
        return array_merge(array_keys(self::semua()), array_keys(self::$lama));
    }
}
