<?php
namespace App\Support;
class IkonTransaksiGambar {
    public static function semua(): array {
        return collect(['menunggu-bayar','dibayar','dikemas','dikirim','selesai'])
            ->mapWithKeys(fn ($n) => [$n => "/images/ikon-transaksi/{$n}.jpg"])->all();
    }
}
