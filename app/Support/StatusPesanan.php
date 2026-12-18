<?php

namespace App\Support;

/**
 * Satu sumber kebenaran label dan alur status pesanan,
 * dipakai konsol penjual, etalase pembeli, API publik, dan ekspor.
 */
class StatusPesanan
{
    public const LABEL = [
        'waiting_approval' => 'Menunggu persetujuan toko', 'created' => 'Menunggu pembayaran', 'paid' => 'Dibayar', 'packed' => 'Dikemas',
        'shipped' => 'Dikirim', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan',
    ];

    public const ALUR = ['created', 'paid', 'packed', 'shipped', 'done'];

    public static function label(string $status): string
    {
        return self::LABEL[$status] ?? $status;
    }

    /** Label per pesanan: COD yang sudah checkout menunggu konfirmasi toko, bukan pembayaran. */
    public static function labelPesanan($order): string
    {
        if ($order->status === 'created' && ! empty($order->deal_checkout_at)) return 'Menunggu konfirmasi toko';
        return self::label($order->status);
    }

    public static function keterangan($order): ?string
    {
        return match (true) {
            $order->status === 'waiting_approval' => 'Deal menunggu persetujuan toko sebelum bisa dibayar.',
            $order->status === 'created' && empty($order->deal_checkout_at) => 'Selesaikan pembayaran supaya toko bisa memproses pesananmu.',
            $order->status === 'created' => 'Checkout COD selesai. Menunggu kabar dan konfirmasi pihak toko.',
            $order->status === 'paid' => 'Pembayaran diterima. Menunggu kabar dan konfirmasi pihak toko untuk pengemasan.',
            $order->status === 'packed' => 'Toko sedang mengemas pesananmu.',
            $order->status === 'shipped' => 'Pesanan sedang dikirim ke alamatmu.',
            default => null,
        };
    }

    public static function warna(string $status): string
    {
        return match ($status) {
            'done' => 'bg-lp-green/30 text-lp-deep',
            'cancelled' => 'bg-slate-100 text-slate-500',
            'shipped' => 'bg-lp-sky/40 text-lp-deep',
            default => 'bg-lp-sky/20 text-lp-deep',
        };
    }

    /** Indeks langkah pada alur (0..4), atau -1 untuk status akhir batal. */
    public static function indeks(string $status): int
    {
        $i = array_search($status, self::ALUR, true);
        return $i === false ? -1 : $i;
    }
}
