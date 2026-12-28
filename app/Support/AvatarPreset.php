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
    public static function karakter(): array {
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
    /** Delapan avatar anonim SVG dari user, pilihan profil dan cadangan tanpa foto. */
    public static function anonim(): array {
        $gambar = AvatarAnonimGambar::semua();
        $nama = [
            'anonim-netral' => 'Anonim Netral', 'anonim-kacamata' => 'Anonim Kacamata',
            'anonim-hijab' => 'Anonim Hijab', 'anonim-topi' => 'Anonim Topi',
            'anonim-robot' => 'Anonim Robot', 'anonim-kucing' => 'Anonim Kucing',
            'anonim-hantu' => 'Anonim Hantu', 'anonim-keranjang' => 'Anonim Keranjang',
        ];
        $hasil = [];
        foreach ($nama as $id => $label) {
            $hasil[$id] = ['nama' => $label, 'gambar' => $gambar[$id] ?? null,
                'berkas' => 'images/avatar/' . $id . '.svg'];
        }
        return $hasil;
    }
    /** Delapan PP khusus penjual, terpisah dari karakter umum dan avatar anonim. */
    public static function penjual(): array {
        $nama = [
            'penjual-hijab-apron' => 'Penjual Hijab Apron',
            'penjual-kacamata-paket' => 'Penjual Kacamata Paket',
            'penjual-kasir' => 'Penjual Kasir',
            'penjual-topi' => 'Penjual Topi',
            'penjual-headset' => 'Penjual Headset',
            'penjual-polo-paket' => 'Penjual Polo Paket',
            'penjual-hijab-toko' => 'Penjual Hijab Toko',
            'penjual-chat' => 'Penjual Chat',
        ];
        $hasil = [];
        foreach ($nama as $id => $label) {
            $hasil[$id] = ['nama' => $label,
                'gambar' => '/images/avatar-penjual/' . $id . '.webp',
                'berkas' => 'images/avatar-penjual/' . $id . '.webp'];
        }
        return $hasil;
    }
    public static function penjualAcakId(): string {
        $ids = array_keys(self::penjual());
        return $ids[random_int(0, count($ids) - 1)];
    }
    public static function idPenjualResmi(?string $id): ?string {
        if ($id === null) return null;
        $id = str_starts_with($id, 'preset:') ? substr($id, 7) : $id;
        return isset(self::penjual()[$id]) ? $id : null;
    }
    public static function semua(): array {
        return array_merge(self::penjual(), self::karakter(), self::anonim());
    }
    /** Avatar anonim bawaan yang konsisten per nama, menggantikan huruf awal dan tanda tanya. */
    public static function bawaanAnonim(?string $nama): array {
        $daftar = array_values(self::anonim());
        $indeks = $nama ? crc32(mb_strtolower(trim($nama))) % count($daftar) : 0;
        return $daftar[abs($indeks)];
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
