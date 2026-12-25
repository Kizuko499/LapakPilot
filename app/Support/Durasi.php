<?php

namespace App\Support;

/** Format durasi ringkas untuk kartu statistik, tanpa desimal panjang. */
class Durasi {
    public static function manusia(int|float|null $detik): string {
        if ($detik === null) return 'belum ada data';
        $detik = max(0, (int) round($detik));
        if ($detik < 60) return $detik . ' detik';
        if ($detik < 3600) {
            $menit = intdiv($detik, 60);
            $sisa = $detik % 60;
            return $sisa ? $menit . ' menit ' . $sisa . ' detik' : $menit . ' menit';
        }
        $jam = intdiv($detik, 3600);
        $menit = intdiv($detik % 3600, 60);
        return $menit ? $jam . ' jam ' . $menit . ' menit' : $jam . ' jam';
    }
}
