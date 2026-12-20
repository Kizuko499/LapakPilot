<?php
namespace App\Support;

/** Format uang ringkas untuk kartu sempit, nominal penuh tetap ditampilkan sebagai keterangan. */
class Uang {
    public static function penuh(int $nominal): string {
        return 'Rp' . number_format($nominal, 0, ',', '.');
    }

    /** Di bawah sejuta tampil penuh. Di atasnya ringkas: Rp1,2 jt, Rp3,4 M, Rp5,6 T. */
    public static function ringkas(int $nominal): string {
        $abs = abs($nominal);
        if ($abs < 1000000) return self::penuh($nominal);
        [$pembagi, $satuan] = match (true) {
            $abs >= 1000000000000 => [1000000000000, 'T'],
            $abs >= 1000000000 => [1000000000, 'M'],
            default => [1000000, 'jt'],
        };
        $nilai = number_format($nominal / $pembagi, 1, ',', '.');
        $nilai = str_ends_with($nilai, ',0') ? substr($nilai, 0, -2) : $nilai;
        return 'Rp' . $nilai . ' ' . $satuan;
    }

    /** Kelas ukuran huruf yang mengecil mengikuti panjang teks uang. */
    public static function kelasUkuran(string $teks): string {
        $panjang = strlen($teks);
        return match (true) {
            $panjang <= 7 => 'text-2xl',
            $panjang <= 9 => 'text-xl',
            $panjang <= 11 => 'text-lg',
            $panjang <= 13 => 'text-base',
            default => 'text-sm',
        };
    }
}
