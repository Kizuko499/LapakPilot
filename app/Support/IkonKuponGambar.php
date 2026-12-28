<?php
namespace App\Support;
class IkonKuponGambar {
    public static function ambil(string $nama, string $mode): ?string {
        $daftar = ['hemat10','pengguna-baru','gratis-ongkir','akhir-pekan','promo-kilat','pengikut','ulang-tahun','keranjang-ditinggalkan'];
        if (! in_array($nama, $daftar, true) || ! in_array($mode, ['terang','gelap'], true)) return null;
        return "/images/ikon-kupon/{$nama}-{$mode}.webp";
    }
}
