<?php
namespace App\Support;

/** Normalisasi nomor WhatsApp Indonesia ke bentuk 08xxxxxxxxxx. */
class NomorIndonesia {
    public static function normalisasi(?string $nomor): ?string {
        $n = preg_replace('/[\s.\-()]/', '', trim((string) $nomor));
        if ($n === '') return null;
        if (str_starts_with($n, '+62')) $n = '0' . substr($n, 3);
        elseif (str_starts_with($n, '62')) $n = '0' . substr($n, 2);
        return $n;
    }
    public static function valid(?string $nomor): bool {
        $n = self::normalisasi($nomor);
        return $n !== null && (bool) preg_match('/^08\d{8,12}$/', $n);
    }
}
