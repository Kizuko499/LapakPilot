<?php
namespace App\Support;

use App\Models\Product;
use App\Models\ProductMedia;

/**
 * Gambar dan video sampel untuk produk contoh yang belum punya media.
 * Idempoten dan tidak menimpa foto atau video pilihan penjual.
 */
class GambarProdukSampel {
    public const GAMBAR = [
        'Sepatu Runner X' => '/images/produk/runner-x.jpg',
        'Sepatu Court Putih' => '/images/produk/court-putih.jpg',
        'Sepatu Kanvas Kyo' => '/images/produk/kanvas-kyo.jpg',
        'Sepatu Skate Corduroy' => '/images/produk/skate-corduroy.jpg',
        'Sepatu Trail Pro' => '/images/produk/trail-pro.jpg',
        'Sepatu Basic Urban' => '/images/produk/basic-urban.jpg',
        'Sepatu Kasual Khaki' => '/images/produk/kasual-khaki.jpg',
        'Sepatu Slip-On Flanel' => '/images/produk/slip-on-flanel.jpg',
        'TWS Earbuds Pro' => '/images/produk/tws-earbuds-pro.jpg',
        'Power Bank 10000 mAh' => '/images/produk/power-bank-10000.jpg',
        'Kabel USB-C Nylon 1 m' => '/images/produk/kabel-usb-c-nylon.jpg',
        'Mouse Wireless Silent' => '/images/produk/mouse-wireless-silent.jpg',
        'Stand HP Aluminium' => '/images/produk/stand-hp-aluminium.jpg',
        'Kemeja Flanel Pria' => '/images/produk/kemeja-flanel-pria.jpg',
        'Kaos Polos Premium' => '/images/produk/kaos-polos-premium.jpg',
        'Celana Chino' => '/images/produk/celana-chino.jpg',
        'Hoodie Basic' => '/images/produk/hoodie-basic.jpg',
        'Tas Selempang Kulit' => '/images/produk/tas-selempang-kulit.jpg',
        'Panci Stainless 24 cm' => '/images/produk/panci-stainless-24.jpg',
        'Pisau Dapur Set 6' => '/images/produk/pisau-dapur-set-6.jpg',
        'Wajan Anti Lengket 28 cm' => '/images/produk/wajan-anti-lengket-28.jpg',
        'Blender Mini Portable' => '/images/produk/blender-mini-portable.jpg',
        'Rak Bumbu Kayu' => '/images/produk/rak-bumbu-kayu.jpg',
        'Keripik Singkong Pedas Budi' => '/images/produk/keripik-singkong-pedas.jpg',
    ];

    public const VIDEO = [
        'Sepatu Runner X' => '/videos/produk/runner-x.mp4',
        'TWS Earbuds Pro' => '/videos/produk/tws-earbuds-pro.mp4',
    ];

    /** @return array{gambar:int,video:int} jumlah media baru yang dipasang */
    public static function pasang(): array {
        $hasil = ['gambar' => 0, 'video' => 0];

        foreach (self::GAMBAR as $nama => $path) {
            $produk = Product::where('name', $nama)->first();
            if (! $produk || ! file_exists(public_path(ltrim($path, '/')))) continue;

            if (! $produk->media()->where('type', 'foto')->exists()) {
                ProductMedia::create([
                    'product_id' => $produk->id,
                    'store_id' => $produk->store_id,
                    'type' => 'foto',
                    'path' => $path,
                    'is_legacy' => true,
                    'mime' => 'image/jpeg',
                    'size' => filesize(public_path(ltrim($path, '/'))) ?: null,
                    'sort_order' => 0,
                    'is_primary' => true,
                ]);
                $hasil['gambar']++;
            }

            if (! $produk->image || ! MediaProduk::tampil($produk->image)) {
                MediaProduk::sinkronFotoUtama($produk);
            }
        }

        foreach (self::VIDEO as $nama => $path) {
            $produk = Product::where('name', $nama)->first();
            if (! $produk || ! file_exists(public_path(ltrim($path, '/')))) continue;
            if ($produk->media()->where('type', 'video')->exists()) continue;

            ProductMedia::create([
                'product_id' => $produk->id,
                'store_id' => $produk->store_id,
                'type' => 'video',
                'path' => $path,
                'is_legacy' => true,
                'mime' => 'video/mp4',
                'size' => filesize(public_path(ltrim($path, '/'))) ?: null,
                'sort_order' => 0,
                'is_primary' => false,
            ]);
            $hasil['video']++;
        }

        return $hasil;
    }
}
