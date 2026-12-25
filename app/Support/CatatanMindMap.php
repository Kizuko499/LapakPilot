<?php
namespace App\Support;

/** Ubah isi catatan menjadi pohon mind map dan susun kembali ke HTML catatan. */
class CatatanMindMap {
    public const WARNA = ['#1d4ed8', '#0284c7', '#2563eb', '#0ea5e9', '#1e40af', '#38bdf8', '#3b82f6', '#0369a1'];
    public const MAKS_CABANG = 24;
    public const MAKS_ANAK = 30;

    /** @return array{judul:string,cabang:array<int,array{teks:string,anak:array}>} */
    public static function dariCatatan(?string $html, string $judul): array {
        $judul = trim($judul) !== '' ? trim($judul) : 'Mind Map';
        $html = trim((string) $html);
        $cabang = [];
        if ($html !== '' && trim(strip_tags($html)) !== '') {
            $doc = new \DOMDocument();
            libxml_use_internal_errors(true);
            $doc->loadHTML('<?xml encoding="utf-8"?><div id="akar-mm">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            libxml_clear_errors();
            $akar = $doc->getElementById('akar-mm');
            if ($akar) foreach ($akar->childNodes as $node) self::prosesNode($node, $cabang, $judul);
        }
        // Catatan satu paragraf bernomor, contoh "Mind Map Toko 1. Toko 2. Produk 3. Promo".
        if (count($cabang) === 1 && ($cabang[0]['anak'] ?? []) === []) {
            $item = self::pecahBernomor($cabang[0]['teks'], $judul);
            if (count($item) >= 2) $cabang = array_map(fn ($t) => ['teks' => $t, 'anak' => []], $item);
        }
        $cabang = array_slice(array_values(array_filter($cabang, fn ($c) => trim($c['teks']) !== '')), 0, self::MAKS_CABANG);
        return ['judul' => mb_substr($judul, 0, 200), 'cabang' => $cabang];
    }

    private static function prosesNode(\DOMNode $node, array &$cabang, string $judul): void {
        if ($node->nodeType === XML_TEXT_NODE) {
            $teks = self::bersih($node->textContent);
            if ($teks !== '') self::tambahTeks($teks, $cabang, $judul);
            return;
        }
        if ($node->nodeType !== XML_ELEMENT_NODE) return;
        $tag = strtolower($node->nodeName);
        if (in_array($tag, ['script', 'style', 'img', 'table', 'figure', 'hr'], true)) return;
        if (in_array($tag, ['h1', 'h2'], true)) {
            $teks = self::bersih($node->textContent);
            if ($teks !== '' && mb_strtolower($teks) !== mb_strtolower($judul)) $cabang[] = ['teks' => self::potong($teks), 'anak' => []];
            return;
        }
        if ($tag === 'h3' || $tag === 'h4') {
            $teks = self::bersih($node->textContent);
            if ($teks !== '') self::tambahAnak($teks, $cabang);
            return;
        }
        if ($tag === 'ul' || $tag === 'ol') {
            foreach ($node->childNodes as $li) {
                if (strtolower($li->nodeName) !== 'li') continue;
                $teks = '';
                $cucu = [];
                foreach ($li->childNodes as $anak) {
                    if (in_array(strtolower($anak->nodeName), ['ul', 'ol'], true)) {
                        foreach ($anak->childNodes as $sub) {
                            if (strtolower($sub->nodeName) === 'li' && self::bersih($sub->textContent) !== '') {
                                $cucu[] = ['teks' => self::potong(self::bersih($sub->textContent)), 'anak' => []];
                            }
                        }
                    } else {
                        $teks .= ' ' . $anak->textContent;
                    }
                }
                $teks = self::bersih($teks);
                if ($teks !== '') self::tambahAnak($teks, $cabang, array_slice($cucu, 0, self::MAKS_ANAK));
            }
            return;
        }
        if ($tag === 'p' || $tag === 'blockquote' || $tag === 'div') {
            // Div pembungkus diproses isinya, paragraf jadi teks.
            if ($tag === 'div' && $node->getElementsByTagName('h2')->length + $node->getElementsByTagName('ul')->length > 0) {
                foreach ($node->childNodes as $anak) self::prosesNode($anak, $cabang, $judul);
                return;
            }
            $teks = self::bersih($node->textContent);
            if ($teks !== '') self::tambahTeks($teks, $cabang, $judul);
        }
    }

    private static function tambahTeks(string $teks, array &$cabang, string $judul): void {
        $item = self::pecahBernomor($teks, $judul);
        if (count($item) >= 2) {
            foreach ($item as $t) $cabang[] = ['teks' => self::potong($t), 'anak' => []];
            return;
        }
        if (mb_strtolower($teks) === mb_strtolower($judul)) return;
        if ($cabang === []) {
            // Paragraf pembuka pendek jadi cabang pertama, panjang dipecah per kalimat.
            if (mb_strlen($teks) <= 60) { $cabang[] = ['teks' => self::potong($teks), 'anak' => []]; return; }
            foreach (self::pecahKalimat($teks) as $kalimat) $cabang[] = ['teks' => self::potong($kalimat), 'anak' => []];
            return;
        }
        foreach (self::pecahKalimat($teks) as $kalimat) self::tambahAnak($kalimat, $cabang);
    }

    private static function tambahAnak(string $teks, array &$cabang, array $cucu = []): void {
        if ($cabang === []) $cabang[] = ['teks' => 'Cabang', 'anak' => []];
        $i = count($cabang) - 1;
        if (count($cabang[$i]['anak']) >= self::MAKS_ANAK) return;
        $cabang[$i]['anak'][] = ['teks' => self::potong($teks), 'anak' => $cucu];
    }

    /** @return string[] item dari teks bernomor "1. Toko 2. Produk", kosong bila bukan pola itu. */
    private static function pecahBernomor(string $teks, string $judul): array {
        if (! preg_match_all('/(?:^|\s)\d{1,2}[.)]\s*(.+?)(?=\s+\d{1,2}[.)]\s|$)/u', $teks, $m)) return [];
        $item = array_values(array_filter(array_map(fn ($t) => trim($t, " \t.,;"), $m[1]), fn ($t) => $t !== '' && mb_strlen($t) <= 80));
        return count($item) >= 2 && count($item) === count($m[1]) ? $item : [];
    }

    private static function pecahKalimat(string $teks): array {
        $bagian = preg_split('/(?<=[.!?])\s+/u', $teks) ?: [$teks];
        return array_slice(array_values(array_filter(array_map('trim', $bagian))), 0, 8);
    }

    private static function bersih(string $teks): string {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode($teks, ENT_QUOTES, 'UTF-8')) ?? '');
    }

    private static function potong(string $teks): string {
        return mb_strlen($teks) > 120 ? mb_substr($teks, 0, 117) . '…' : $teks;
    }

    /** Susun pohon hasil edit node kembali jadi HTML catatan yang aman. */
    public static function keHtml(array $pohon): string {
        $bagian = [];
        foreach (array_slice((array) ($pohon['cabang'] ?? []), 0, self::MAKS_CABANG) as $c) {
            $teks = trim((string) ($c['teks'] ?? ''));
            if ($teks === '') continue;
            $bagian[] = '<h2>' . e(mb_substr($teks, 0, 200)) . '</h2>' . self::daftarHtml((array) ($c['anak'] ?? []));
        }
        return CatatanHtml::sanitasi(implode('', $bagian) ?: '<p></p>');
    }

    private static function daftarHtml(array $anak): string {
        $item = [];
        foreach (array_slice($anak, 0, self::MAKS_ANAK) as $a) {
            $teks = trim((string) ($a['teks'] ?? ''));
            if ($teks === '') continue;
            $item[] = '<li>' . e(mb_substr($teks, 0, 200)) . self::daftarHtml((array) ($a['anak'] ?? [])) . '</li>';
        }
        return $item === [] ? '' : '<ul>' . implode('', $item) . '</ul>';
    }

    /** Pratinjau SVG kecil untuk kartu catatan, kosong bila cabang kurang dari dua. */
    public static function svgMini(array $pohon, bool $gelap = false): string {
        $cabang = array_slice((array) ($pohon['cabang'] ?? []), 0, 6);
        if (count($cabang) < 2) return '';
        $tinggi = max(72, count($cabang) * 26 + 16);
        $tengah = $tinggi / 2;
        $latar = $gelap ? '#101a2d' : '#eff6ff';
        $akar = self::labelSvg((string) $pohon['judul'], 16);
        $svg = '<svg viewBox="0 0 340 ' . $tinggi . '" role="img" aria-label="Pratinjau mind map ' . e((string) $pohon['judul']) . '" xmlns="http://www.w3.org/2000/svg">';
        $svg .= '<rect width="340" height="' . $tinggi . '" rx="14" fill="' . $latar . '"/>';
        foreach ($cabang as $i => $c) {
            $y = 21 + $i * 26;
            $warna = self::WARNA[$i % count(self::WARNA)];
            $svg .= '<path d="M118 ' . $tengah . ' C 160 ' . $tengah . ', 168 ' . $y . ', 208 ' . $y . '" fill="none" stroke="' . $warna . '" stroke-width="2.4" stroke-linecap="round"/>';
            $svg .= '<rect x="208" y="' . ($y - 10) . '" width="118" height="20" rx="10" fill="' . $warna . '"/>';
            $svg .= '<text x="267" y="' . ($y + 3.5) . '" text-anchor="middle" font-size="10.5" font-weight="600" fill="#ffffff" font-family="Plus Jakarta Sans, sans-serif">'
                . e(self::labelSvg((string) $c['teks'], 17)) . '</text>';
        }
        $svg .= '<rect x="10" y="' . ($tengah - 17) . '" width="108" height="34" rx="14" fill="#172554"/>';
        $svg .= '<text x="64" y="' . ($tengah + 4) . '" text-anchor="middle" font-size="11.5" font-weight="700" fill="#ffffff" font-family="Plus Jakarta Sans, sans-serif">'
            . e($akar) . '</text></svg>';
        return $svg;
    }

    private static function labelSvg(string $teks, int $maks): string {
        $teks = trim($teks);
        return mb_strlen($teks) > $maks ? mb_substr($teks, 0, $maks - 1) . '…' : $teks;
    }
}
