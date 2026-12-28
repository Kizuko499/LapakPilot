<?php
namespace App\Support;

/** Impor dan konversi berkas catatan. Batas ukuran dan isi ditegakkan di sini dan controller. */
class CatatanImpor {
    public const MAKS_BYTE = 5 * 1024 * 1024;
    public const EKSTENSI = ['txt','md','markdown','csv','docx','pdf','png','jpg','jpeg','webp'];

    /** @return array{judul:string, html:string, catatan:string} */
    public static function konversi(string $path, string $namaAsli): array {
        $ext = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));
        $judul = mb_substr(pathinfo($namaAsli, PATHINFO_FILENAME) ?: 'Catatan impor', 0, 200);
        if (in_array($ext, ['png','jpg','jpeg','webp'], true)) {
            return ['judul' => $judul, 'html' => '<p>Gambar diimpor sebagai lampiran catatan ini. Teks OCR dibaca di browser saat mengimpor bila tersedia.</p>',
                'catatan' => 'Gambar masuk sebagai lampiran. OCR server belum aktif, OCR browser butuh internet.'];
        }
        if ($ext === 'docx') {
            $teks = self::docx($path);
            if ($teks === null) throw new \RuntimeException('Berkas Word tidak bisa dibaca. Pastikan formatnya .docx yang valid.');
            return ['judul' => $judul, 'html' => CatatanHtml::dariTeks($teks), 'catatan' => 'Word .docx dikonversi menjadi teks catatan.'];
        }
        if ($ext === 'pdf') {
            $teks = self::pdf($path);
            if ($teks === null || trim($teks) === '') {
                return ['judul' => $judul, 'html' => '<p>PDF diimpor sebagai lampiran. Teks di dalamnya tidak terbaca otomatis di server ini, salin teksnya manual atau impor versi teks, Markdown, CSV, atau Word.</p>',
                    'catatan' => 'Konversi teks PDF belum berhasil untuk berkas ini, PDF tetap tersimpan sebagai lampiran.'];
            }
            return ['judul' => $judul, 'html' => CatatanHtml::dariTeks($teks), 'catatan' => 'Teks PDF berhasil dikonversi.'];
        }
        $isi = (string) file_get_contents($path);
        if (! mb_check_encoding($isi, 'UTF-8')) $isi = mb_convert_encoding($isi, 'UTF-8', 'Windows-1252');
        $isi = mb_substr($isi, 0, 500000);
        if ($ext === 'csv') return ['judul' => $judul, 'html' => self::csv($isi), 'catatan' => 'CSV dikonversi menjadi tabel.'];
        if (in_array($ext, ['md','markdown'], true)) return ['judul' => $judul, 'html' => CatatanHtml::dariMarkdown($isi), 'catatan' => 'Markdown dikonversi.'];
        return ['judul' => $judul, 'html' => CatatanHtml::dariTeks($isi), 'catatan' => 'Teks dikonversi.'];
    }

    private static function csv(string $isi): string {
        $baris = array_values(array_filter(preg_split('/\r?\n/', trim($isi)) ?: [], fn ($b) => trim($b) !== ''));
        if ($baris === []) return '<p>CSV kosong.</p>';
        $pisah = substr_count($baris[0], ';') > substr_count($baris[0], ',') ? ';' : ',';
        $rows = array_map(fn ($b) => str_getcsv(ltrim($b, "\xEF\xBB\xBF"), $pisah), array_slice($baris, 0, 200));
        $kepala = array_shift($rows);
        $h = '<table><thead><tr>' . collect($kepala)->map(fn ($c) => '<th>' . e(mb_substr((string) $c, 0, 120)) . '</th>')->implode('') . '</tr></thead><tbody>';
        foreach ($rows as $r) $h .= '<tr>' . collect($r)->map(fn ($c) => '<td>' . e(mb_substr((string) $c, 0, 300)) . '</td>')->implode('') . '</tr>';
        return $h . '</tbody></table>';
    }

    private static function docx(string $path): ?string {
        if (! class_exists(\ZipArchive::class)) return null;
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) return null;
        // Tolak zip bomb sederhana: total ukuran terkompresi wajar dan entri terbatas.
        if ($zip->numFiles > 200) { $zip->close(); return null; }
        $stat = $zip->statName('word/document.xml');
        if (! $stat || ($stat['size'] ?? 0) > 5 * 1024 * 1024) { $zip->close(); return null; }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false || strlen($xml) > 5 * 1024 * 1024) return null;
        if (str_contains($xml, '<!ENTITY') || str_contains($xml, '<!DOCTYPE')) return null;
        $xml = preg_replace('/<w:p[\s>]/', "\n<w:p ", $xml);
        $xml = preg_replace('/<w:tab[^>]*\/>/', "\t", $xml);
        $xml = preg_replace('/<w:br[^>]*\/>/', "\n", $xml);
        preg_match_all('/<w:t[^>]*>(.*?)<\/w:t>/s', $xml, $m);
        // Susun ulang per paragraf dari potongan mentah agar baris tidak menyatu.
        $paragraf = preg_split('/<w:p[\s>]/', $xml) ?: [];
        $hasil = [];
        foreach ($paragraf as $p) {
            preg_match_all('/<w:t[^>]*>(.*?)<\/w:t>/s', $p, $mm);
            $t = trim(html_entity_decode(implode('', $mm[1]), ENT_QUOTES, 'UTF-8'));
            if ($t !== '') $hasil[] = $t;
        }
        return $hasil ? implode("\n\n", $hasil) : null;
    }

    /** Ekstraksi teks PDF sederhana untuk stream FlateDecode dengan operator Tj/TJ. */
    private static function pdf(string $path): ?string {
        $isi = (string) file_get_contents($path);
        if (! str_starts_with($isi, '%PDF')) return null;
        $teks = [];
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $isi, $streams)) {
            foreach ($streams[1] as $stream) {
                $buka = @gzuncompress($stream);
                $sumber = $buka === false ? $stream : $buka;
                if (preg_match_all('/\((?:\\\\.|[^\\\\()])*\)\s*Tj/', $sumber, $m)) {
                    foreach ($m[0] as $potong) $teks[] = self::lepasPdf(substr($potong, 1, strrpos($potong, ')') - 1));
                }
                if (preg_match_all('/\[(.*?)\]\s*TJ/s', $sumber, $m)) {
                    foreach ($m[1] as $isiArray) {
                        preg_match_all('/\((?:\\\\.|[^\\\\()])*\)/', $isiArray, $mm);
                        $gabung = collect($mm[0])->map(fn ($x) => self::lepasPdf(substr($x, 1, -1)))->implode('');
                        if (trim($gabung) !== '') $teks[] = $gabung;
                    }
                }
            }
        }
        $hasil = trim(implode("\n", array_filter(array_map('trim', $teks))));
        return $hasil !== '' ? mb_substr($hasil, 0, 200000) : null;
    }

    private static function lepasPdf(string $s): string {
        return str_replace(['\\(', '\\)', '\\\\', '\\n', '\\r'], ['(', ')', '\\', "\n", ''], $s);
    }
}
