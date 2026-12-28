<?php
namespace App\Support;

/** Membaca isi lampiran Nara secara aman: hanya teks diekstrak, tidak ada kode yang dijalankan. */
class NaraBerkasBaca {
    public const EKSTENSI = ['txt', 'md', 'csv', 'json', 'pdf', 'docx', 'xlsx', 'jpg', 'jpeg', 'png', 'webp',
        'webm', 'm4a', 'ogg', 'mp3', 'wav'];
    private const MAKS_DEKOMPRESI = 2097152; // 2 MB

    private static function bacaEntriZipAman(\ZipArchive $zip, string $nama): string {
        $stat = $zip->statName($nama);
        if (! $stat || ($stat['size'] ?? 0) > self::MAKS_DEKOMPRESI) return '';
        return (string) $zip->getFromName($nama);
    }

    public static function aman(string $nama, ?string $mime): bool {
        $ext = strtolower(pathinfo($nama, PATHINFO_EXTENSION));
        if (! in_array($ext, self::EKSTENSI, true)) return false;
        if (preg_match('/\.(php|phtml|exe|sh|bat|cmd|js|html|htm|svg|zip|rar|dll|com|msi|apk)(\.|$)/i', $nama)) return false;
        $mime = strtolower((string) $mime);
        if (preg_match('/php|x-executable|x-sh|text\/html|image\/svg|javascript/', $mime)) return false;
        return true;
    }

    public static function teks(string $path, string $nama): string {
        // Berkas di atas 10 MB tidak diekstrak sama sekali.
        if (! is_file($path) || (int) filesize($path) > 10 * 1024 * 1024) return '';
        $ext = strtolower(pathinfo($nama, PATHINFO_EXTENSION));
        try {
            return match ($ext) {
                'txt', 'md', 'csv', 'json' => mb_substr((string) file_get_contents($path), 0, 60000),
                'docx' => self::docx($path),
                'xlsx' => self::xlsx($path),
                'pdf' => self::pdf($path),
                default => '',
            };
        } catch (\Throwable) { return ''; }
    }

    private static function docx(string $path): string {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) return '';
        $xml = self::bacaEntriZipAman($zip, 'word/document.xml');
        $zip->close();
        $xml = preg_replace('/<\/w:p>/', "\n", $xml);
        return mb_substr(trim(html_entity_decode(strip_tags($xml), ENT_QUOTES, 'UTF-8')), 0, 60000);
    }

    private static function xlsx(string $path): string {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) return '';
        $bersama = [];
        $xmlBersama = self::bacaEntriZipAman($zip, 'xl/sharedStrings.xml');
        if ($xmlBersama !== '' && preg_match_all('/<si>(.*?)<\/si>/s', $xmlBersama, $m)) {
            foreach ($m[1] as $si) $bersama[] = html_entity_decode(strip_tags($si), ENT_QUOTES, 'UTF-8');
        }
        $sheet = self::bacaEntriZipAman($zip, 'xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheet === '') return implode("\n", array_slice($bersama, 0, 200));
        $baris = [];
        if (preg_match_all('/<row[^>]*>(.*?)<\/row>/s', $sheet, $rows)) {
            foreach (array_slice($rows[1], 0, 100) as $row) {
                $sel = [];
                if (preg_match_all('/<c([^>]*)>(.*?)<\/c>/s', $row, $cells, PREG_SET_ORDER)) {
                    foreach ($cells as $c) {
                        $nilai = preg_match('/<v>(.*?)<\/v>/s', $c[2], $v) ? html_entity_decode($v[1], ENT_QUOTES, 'UTF-8') : '';
                        if (str_contains($c[1], 't="s"')) $nilai = $bersama[(int) $nilai] ?? $nilai;
                        if (preg_match('/<is>.*?<t[^>]*>(.*?)<\/t>/s', $c[2], $t)) $nilai = html_entity_decode($t[1], ENT_QUOTES, 'UTF-8');
                        $sel[] = trim($nilai);
                    }
                }
                if (array_filter($sel)) $baris[] = implode(',', $sel);
            }
        }
        return mb_substr(implode("\n", $baris), 0, 60000);
    }

    private static function pdf(string $path): string {
        $isi = (string) file_get_contents($path);
        $teks = [];
        $panjangTeks = 0;
        // Batas total, bukan hanya per stream: banyak stream kecil yang
        // masing masing mengembang besar tetap ditahan di total 2 MB hasil
        // dekompresi dan 60 ribu karakter teks, stream selebihnya dilewati.
        $sisaDekompresi = self::MAKS_DEKOMPRESI;
        $offset = 0;
        for ($ke = 0; $ke < 50; $ke++) {
            if (! preg_match('/stream\r?\n(.*?)endstream/s', $isi, $m, PREG_OFFSET_CAPTURE, $offset)) break;
            $aliran = $m[1][0];
            $offset = $m[0][1] + strlen($m[0][0]);
                if ($sisaDekompresi <= 0 || $panjangTeks >= 60000) break;
            $buka = @gzuncompress($aliran, $sisaDekompresi);
            if ($buka === false) $buka = @gzinflate($aliran, $sisaDekompresi);
            if ($buka === false) {
                // Stream tanpa kompresi hanya diproses bila ukurannya
                // sendiri masuk sisa batas, stream terkompresi yang
                // mengembang melewati batas tidak diproses mentah.
                if (strlen($aliran) > $sisaDekompresi || ! preg_match('/\b(Tj|TJ)\b/', $aliran)) continue;
                $buka = $aliran;
            }
            $sisaDekompresi -= strlen($buka);
            $sumber = $buka;
            if (preg_match_all('/\((?:\\\\.|[^\\\\()])*\)\s*Tj/s', $sumber, $t)) {
                foreach ($t[0] as $potong) {
                    if ($panjangTeks >= 60000) break;
                    if (preg_match('/^\((.*)\)\s*Tj$/s', $potong, $x)) {
                        $potongTeks = str_replace(['\\(', '\\)', '\\\\'], ['(', ')', '\\'], $x[1]);
                        $teks[] = $potongTeks;
                        $panjangTeks += strlen($potongTeks) + 1;
                    }
                }
            }
            if (preg_match_all('/\[(.*?)\]\s*TJ/s', $sumber, $t)) {
                foreach ($t[1] as $grup) {
                    if ($panjangTeks >= 60000) break;
                    if (preg_match_all('/\((?:\\\\.|[^\\\\()])*\)/s', $grup, $x)) {
                        $potongTeks = implode('', array_map(fn ($p) => substr($p, 1, -1), $x[0]));
                        $teks[] = $potongTeks;
                        $panjangTeks += strlen($potongTeks) + 1;
                        }
                    }
                }
        }
        return mb_substr(trim(implode("\n", array_filter(array_map('trim', $teks)))), 0, 60000);
    }
}
