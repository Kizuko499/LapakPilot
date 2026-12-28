<?php
namespace App\Support;
class IkonSidebarGambar {
    public static function ambil(string $nama, string $mode): ?string {
        $daftar = ['ringkasan','pesanan','produk','antrean','nego','ulasan','rekap','agen','catatan','nara','sambungan','kotak','bantuan','kupon'];
        if (! in_array($nama, $daftar, true) || ! in_array($mode, ['terang','gelap'], true)) return null;
        return "/images/ikon-sidebar/{$nama}-{$mode}.webp";
    }
}
