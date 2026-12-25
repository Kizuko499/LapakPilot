<?php
namespace App\Support;

use App\Models\Store;

/** Pecah isi catatan menjadi slide editor dan susun kembali ke HTML catatan. */
class CatatanSlide {
    public const TEMA = ['terang', 'langit', 'navy', 'biru'];

    public static function dariCatatan(?string $html, string $judulCatatan, ?Store $toko): array {
        $html = trim((string) $html);
        if ($html === '' || trim(strip_tags($html)) === '' && ! str_contains($html, '<img') && ! str_contains($html, 'data-blok')) {
            return [self::slide($judulCatatan ?: 'Slide 1', '<p></p>', $toko, true)];
        }
        $potongan = preg_split('/<hr\s*\/?>/i', $html) ?: [];
        if (count($potongan) === 1 && preg_match('/<h[12][ >]/i', $html)) {
            $potongan = preg_split('/(?=<h[12][ >])/i', $html) ?: [];
        }
        $slides = [];
        foreach ($potongan as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') continue;
            [$judul, $isi] = self::judulDanIsi($chunk);
            foreach (self::pecahPanjang($isi) as $i => $bagian) {
                $slides[] = self::slide(
                    $judul !== '' ? $judul . ($i > 0 ? ' (lanjutan)' : '') : ($slides === [] ? $judulCatatan : 'Slide ' . (count($slides) + 1)),
                    $bagian,
                    $toko,
                );
            }
        }
        return $slides ?: [self::slide($judulCatatan ?: 'Slide 1', '<p></p>', $toko, true)];
    }

    private static function slide(string $judul, string $isi, ?Store $toko, bool $kosong = false): array {
        $isi = trim($isi) !== '' ? $isi : '<p></p>';
        return [
            'judul' => mb_substr(trim($judul) !== '' ? trim($judul) : 'Slide', 0, 200),
            'isi_html' => $isi,
            'tampil_html' => CatatanHtml::renderBlok($isi, $toko),
            'kosong' => $kosong || (trim(strip_tags($isi)) === '' && ! str_contains($isi, '<img') && ! str_contains($isi, 'data-blok')),
        ];
    }

    private static function judulDanIsi(string $chunk): array {
        if (preg_match('/^\s*<h[1-3][^>]*>(.*?)<\/h[1-3]>\s*/is', $chunk, $m)) {
            return [trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8')), trim(substr($chunk, strlen($m[0])))];
        }
        return ['', $chunk];
    }

    /** Kelompokkan blok tingkat atas supaya paragraf, daftar, tabel, dan gambar tidak menumpuk dalam satu slide. */
    private static function pecahPanjang(string $isi): array {
        if (trim($isi) === '') return ['<p></p>'];
        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="akar-slide">' . $isi . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $akar = $doc->getElementById('akar-slide');
        if (! $akar) return [$isi];
        $blok = [];
        foreach ($akar->childNodes as $anak) {
            $h = $anak->nodeType === XML_TEXT_NODE ? (trim($anak->textContent) !== '' ? '<p>' . e(trim($anak->textContent)) . '</p>' : '') : $doc->saveHTML($anak);
            if (trim((string) $h) !== '') $blok[] = trim($h);
        }
        if (count($blok) <= 5 && mb_strlen(strip_tags($isi)) <= 850) return [$isi];
        $hasil = []; $grup = []; $panjang = 0;
        foreach ($blok as $b) {
            $teks = mb_strlen(trim(strip_tags($b)));
            $besar = preg_match('/^<(table|figure|img)/i', $b) === 1;
            if ($grup !== [] && ($besar || count($grup) >= 5 || $panjang + $teks > 850)) {
                $hasil[] = implode('', $grup); $grup = []; $panjang = 0;
            }
            $grup[] = $b; $panjang += $teks;
            if ($besar) { $hasil[] = implode('', $grup); $grup = []; $panjang = 0; }
        }
        if ($grup !== []) $hasil[] = implode('', $grup);
        return $hasil ?: ['<p></p>'];
    }

    public static function keHtml(array $slides): string {
        $bagian = [];
        foreach (array_slice($slides, 0, 100) as $s) {
            $judul = mb_substr(trim((string) ($s['judul'] ?? '')), 0, 200);
            $isi = CatatanHtml::sanitasi((string) ($s['isi_html'] ?? ''));
            $bagian[] = ($judul !== '' ? '<h2>' . e($judul) . '</h2>' : '') . $isi;
        }
        return CatatanHtml::sanitasi(implode('<hr>', $bagian));
    }
}
