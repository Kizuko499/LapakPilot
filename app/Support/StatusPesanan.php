<?php

namespace App\Support;

/**
 * Satu sumber kebenaran label dan alur status pesanan,
 * dipakai konsol penjual, etalase pembeli, API publik, dan ekspor.
 */
class StatusPesanan
{
    public const LABEL = [
        'waiting_approval' => 'Menunggu persetujuan toko', 'created' => 'Dibuat', 'paid' => 'Dibayar', 'packed' => 'Dikemas',
        'shipped' => 'Dikirim', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan',
    ];

    public const ALUR = ['created', 'paid', 'packed', 'shipped', 'done'];

    public static function label(string $status): string
    {
        return self::LABEL[$status] ?? $status;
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
