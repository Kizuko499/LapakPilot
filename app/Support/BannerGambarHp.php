<?php
namespace App\Support;
class BannerGambarHp {
    public static function ambil(string $nama): string { return self::semua()[$nama] ?? self::semua()['nego-agen']; }
    public static function semua(): array {
        return collect(['nego-agen','kupon','nego-lanjutan','ikuti-toko','asisten-belanja'])
            ->mapWithKeys(fn ($n) => [$n => "/images/banner-{$n}-hp.webp"])->all();
    }
}
