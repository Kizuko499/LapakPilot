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

    /** Keterangan dan benefit jujur tiap tingkat. Benefit saat ini pengakuan lencana, bukan diskon. */
    public const KETERANGAN = [
        1 => ['Mulai belanja dan mengenal agen toko.', 'Lencana Pemula tampil di Akun dan Profil, progres belanjamu mulai tercatat.'],
        2 => ['Sudah menyelesaikan pesanan pertamamu.', 'Lencana Pembeli Aktif tampil di Akun dan Profil sebagai tanda pembeli yang sudah bertransaksi.'],
        3 => ['Sudah beberapa kali selesai dan mulai hemat dari nego.', 'Lencana Pembeli Setia tampil di Akun dan Profil sebagai pengakuan pembeli yang kembali belanja.'],
        4 => ['Konsisten selesai dan hemat nego makin besar.', 'Lencana Pembeli Andal tampil di Akun dan Profil sebagai pengakuan pembeli berpengalaman.'],
        5 => ['Peringkat tertinggi dari pesanan selesai dan hemat nego.', 'Lencana Master Nego tampil di Akun dan Profil sebagai pengakuan peringkat tertinggi.'],
    ];

    /** Latar kartu hasil generate user per peringkat, di public/images. */
    public static function latar(int $tingkat): string {
        return '/images/latar-peringkat-' . [1 => 'pemula', 2 => 'pembeli-aktif', 3 => 'pembeli-setia', 4 => 'pembeli-andal', 5 => 'master-nego'][$tingkat] . '.svg';
    }

    /** Latar peringkat 3 ke atas gelap sehingga teksnya putih, 1 dan 2 terang teksnya navy. */
    public static function latarGelap(int $tingkat): bool {
        return $tingkat >= 3;
    }

    /** Semua peringkat beserta syarat, keterangan, dan benefit untuk tab Level Pembeli. */
    public static function daftar(): array {
        return array_map(fn ($t) => [
            'tingkat' => $t[0],
            'nama' => $t[1],
            'minimalSelesai' => $t[2],
            'minimalHemat' => $t[3],
            'keterangan' => self::KETERANGAN[$t[0]][0],
            'benefit' => self::KETERANGAN[$t[0]][1],
        ], self::TINGKAT);
    }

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
