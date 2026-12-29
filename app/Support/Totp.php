<?php
namespace App\Support;
class Totp {
    public static function buatSecret(): string {
        $abjad = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = ''; $hasil = '';
        foreach (str_split(random_bytes(20)) as $b) $bits .= str_pad(decbin(ord($b)), 8, '0', STR_PAD_LEFT);
        foreach (str_split($bits, 5) as $potong) $hasil .= $abjad[bindec(str_pad($potong, 5, '0', STR_PAD_RIGHT))];
        return $hasil;
    }
    private static function decode(string $secret): string {
        $abjad = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = '';
        foreach (str_split(strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret))) as $c) {
            $bits .= str_pad(decbin(strpos($abjad, $c)), 5, '0', STR_PAD_LEFT);
        }
        $hasil = '';
        foreach (str_split($bits, 8) as $byte) if (strlen($byte) === 8) $hasil .= chr(bindec($byte));
        return $hasil;
    }
    public static function kode(string $secret, ?int $waktu = null): string {
        $counter = intdiv($waktu ?? time(), 30);
        $hash = hash_hmac('sha1', pack('J', $counter), self::decode($secret), true);
        $offset = ord($hash[19]) & 0x0f;
        $nilai = ((ord($hash[$offset]) & 0x7f) << 24) | (ord($hash[$offset+1]) << 16) | (ord($hash[$offset+2]) << 8) | ord($hash[$offset+3]);
        return str_pad((string) ($nilai % 1000000), 6, '0', STR_PAD_LEFT);
    }
    /** Counter yang cocok, atau null. Dipakai menolak kode yang sama dua kali. */
    public static function counterCocok(string $secret, string $kode): ?int {
        $kode = preg_replace('/\D/', '', $kode);
        if (strlen($kode) !== 6) return null;
        foreach ([-1, 0, 1] as $geser) {
            $counter = intdiv(time(), 30) + $geser;
            if (hash_equals(self::kode($secret, $counter * 30), $kode)) return $counter;
        }
        return null;
    }
    public static function cocok(string $secret, string $kode): bool {
        return self::counterCocok($secret, $kode) !== null;
    }
    public static function url(string $email, string $secret): string {
        // Label pendek supaya tautan muat QR versi 6 dan benar-benar tampil.
        return 'otpauth://totp/LapakPilot?secret=' . $secret . '&issuer=LapakPilot';
    }
}
