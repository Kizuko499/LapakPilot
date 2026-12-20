<?php
namespace App\Support;

/** Lima ikon transaksi khusus mode gelap, lingkaran kaca navy garis biru langit sejalan lembar ikon gelap 30. */
class IkonTransaksiGelapGambar {
    public static function semua(): array {
        return [
            // Dokumen dengan jam: menunggu pembayaran.
            'menunggu-bayar' => self::bungkus(
                '<path d="M36 26h16l10 10v34H36z"/><path d="M52 26v10h10"/><circle cx="49" cy="55" r="9"/><path d="M49 50v5l4 3"/>'
            ),
            // Kartu dengan centang hijau: sudah dibayar.
            'dibayar' => self::bungkus(
                '<rect x="26" y="34" width="44" height="30" rx="5"/><path d="M26 43h44"/>'
                . '<path d="M41 55l5 5 10-11" stroke="#4ADE80"/>'
            ),
            // Kotak paket lakban: dikemas.
            'dikemas' => self::bungkus(
                '<path d="M28 38l20-9 20 9v24l-20 9-20-9z"/><path d="M28 38l20 9 20-9"/><path d="M48 47v24"/><path d="M38 33l20 9"/>'
            ),
            // Truk kirim: dikirim.
            'dikirim' => self::bungkus(
                '<path d="M24 36h30v24H24z"/><path d="M54 45h9l9 9v6H54z"/>'
                . '<circle cx="34" cy="64" r="5"/><circle cx="63" cy="64" r="5"/><path d="M39 64h19"/>'
            ),
            // Lingkaran centang hijau: selesai.
            'selesai' => self::bungkus(
                '<circle cx="48" cy="48" r="21"/><path d="M37 48l8 8 15-17" stroke="#4ADE80"/>'
            ),
        ];
    }

    public static function ambil(string $nama): ?string {
        return self::semua()[$nama] ?? null;
    }

    private static function bungkus(string $isi): string {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 96 96" role="img" aria-hidden="true">'
            . '<circle cx="48" cy="48" r="46" fill="#16233C" stroke="#7DD3FC" stroke-opacity="0.30" stroke-width="2"/>'
            . '<g fill="none" stroke="#7DD3FC" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">'
            . $isi . '</g></svg>';
    }
}
