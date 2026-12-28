<?php
namespace App\Support;
class IkonMenuGambar {
    public static function semua(): array {
        return collect(['buka-toko','keranjang','notifikasi','wishlist','cara-pakai','beranda','pesanan','asisten','akun','kategori','cari','nego','pengaturan','alamat','keamanan'])
            ->mapWithKeys(fn ($n) => [$n => "/images/ikon-menu/{$n}.jpg"])->all();
    }
    public static function ambil(string $nama): ?string { return self::semua()[$nama] ?? null; }
}
