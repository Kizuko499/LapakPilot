<?php
namespace App\Support;

/**
 * URL dari data pengguna atau meta agen hanya boleh http, https, atau
 * relatif aman. Skema javascript:, data:, vbscript:, protocol-relative
 * //host, backslash, dan karakter kontrol selalu ditolak.
 */
class UrlAman {
    public static function boleh(?string $url): bool {
        if ($url === null) return false;
        $u = trim($url);
        if ($u === '' || preg_match('/[\x00-\x20\x7f\\\\"\'<>`]/', $u)) return false;
        if (preg_match('#^https?://[^/\s]+#i', $u)) return true;
        if (str_starts_with($u, '//')) return false;
        // Path absolut lokal, fragmen, query, dan relatif polos tanpa skema.
        if (preg_match('#^/(?!/)#', $u)) return true;
        if (preg_match('/^[#?]/', $u)) return true;
        // Relatif polos: tanpa titik dua skema, hanya karakter path aman.
        return ! str_contains($u, ':')
            && (bool) preg_match('/^[A-Za-z0-9._~%\\/?#&=+\\-]+$/', $u);
    }

    /** Kembalikan URL bila aman, selain itu null agar tautan tidak dirender. */
    public static function bersih(?string $url): ?string {
        return self::boleh($url) ? trim((string) $url) : null;
    }
}
