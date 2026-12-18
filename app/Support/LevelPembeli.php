<?php
namespace App\Support;

/**
 * Lencana level pembeli dari data server: jumlah pesanan selesai dan
 * total hemat nego pada pesanan selesai. Bukan poin karangan, ambangnya
 * ditampilkan apa adanya di profil supaya bisa diaudit pembeli sendiri.
 */
class LevelPembeli {
    /** [tingkat, nama, minimal pesanan selesai, minimal hemat nego] */
    public const TINGKAT = [
        [1, 'Pemula', 0, 0],
        [2, 'Pembeli Aktif', 1, 0],
        [3, 'Pembeli Setia', 3, 50000],
        [4, 'Pembeli Andal', 5, 150000],
        [5, 'Master Nego', 10, 500000],
    ];

    public static function hitung(int $selesai, int $hemat): array {
        $sekarang = self::TINGKAT[0];
        $berikutnya = null;
        foreach (self::TINGKAT as $t) {
            if ($selesai >= $t[2] && $hemat >= $t[3]) {
                $sekarang = $t;
            } elseif ($berikutnya === null) {
                $berikutnya = $t;
            }
        }
        $progres = 100;
        $syarat = null;
        if ($berikutnya !== null) {
            $rasioSelesai = $berikutnya[2] > 0 ? min(1, $selesai / $berikutnya[2]) : 1;
            $rasioHemat = $berikutnya[3] > 0 ? min(1, $hemat / $berikutnya[3]) : 1;
            $progres = (int) round(min($rasioSelesai, $rasioHemat) * 100);
            $kurang = [];
            if ($selesai < $berikutnya[2]) $kurang[] = ($berikutnya[2] - $selesai) . ' pesanan selesai lagi';
            if ($hemat < $berikutnya[3]) $kurang[] = 'hemat nego Rp' . number_format($berikutnya[3] - $hemat, 0, ',', '.') . ' lagi';
            $syarat = implode(' dan ', $kurang);
        }
        return [
            'tingkat' => $sekarang[0],
            'nama' => $sekarang[1],
            'selesai' => $selesai,
            'hemat' => $hemat,
            'berikutnya' => $berikutnya ? $berikutnya[1] : null,
            'syarat' => $syarat,
            'progres' => $progres,
        ];
    }
}
