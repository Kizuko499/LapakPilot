<?php
namespace App\Support;

/** Diagram visual Nara: flowchart, mind map, organisasi, timeline. SVG server, teks selalu di-escape. */
class NaraDiagram {
    /** SVG tersimpan tidak pernah dipercaya: render ulang dari jenis, judul, langkah. */
    public static function bersihkanMeta($meta) {
        if (! is_array($meta) || ! is_array($meta['diagram'] ?? null)) return $meta;
        $d = $meta['diagram'];
        $jenis = is_scalar($d['jenis'] ?? null) ? (string) $d['jenis'] : 'flowchart';
        if (! in_array($jenis, ['flowchart', 'mindmap', 'organisasi', 'timeline'], true)) $jenis = 'flowchart';
        $judul = is_scalar($d['judul'] ?? null) ? mb_substr(trim((string) $d['judul']), 0, 160) : 'Diagram Nara';
        $langkah = is_array($d['langkah'] ?? null)
            ? array_slice(array_values(array_filter(array_map(
                fn ($x) => is_scalar($x) ? mb_substr(trim((string) $x), 0, 200) : '', $d['langkah']),
                fn ($x) => $x !== '')), 0, 24) : [];
        $meta['diagram'] = ['jenis' => $jenis, 'judul' => $judul ?: 'Diagram Nara',
            'langkah' => $langkah, 'svg' => self::svg($jenis, $judul ?: 'Diagram Nara', $langkah)];
        return $meta;
    }

    public static function jenis(string $pesan): ?string {
        $p = mb_strtolower($pesan);
        if (preg_match('/mind ?map|peta pikiran|peta konsep/', $p)) return 'mindmap';
        if (preg_match('/diagram organisasi|struktur organisasi|bagan organisasi|org chart/', $p)) return 'organisasi';
        if (preg_match('/timeline|linimasa|garis waktu|jadwal visual/', $p)) return 'timeline';
        if (preg_match('/flowchart|diagram alur|alur proses|\bsop\b.*(diagram|alur|flow)|diagram.*\bsop\b/', $p)) return 'flowchart';
        return null;
    }

    /** Ambil langkah dari teks user: baris, panah, nomor, titik koma. */
    public static function langkah(string $pesan, string $jenis): array {
        $teks = $pesan;
        if (preg_match('/[:：]\s*(.+)$/su', $teks, $m) && mb_strlen($m[1]) > 8) $teks = $m[1];
        $teks = preg_replace('/\b(buatkan|buatin|bikin|buat|tolong|diagram|flowchart|mind ?map|peta pikiran|struktur organisasi|timeline|linimasa|alur proses|sop|dari|berikut|ini)\b/iu', ' ', $teks);
        $bagian = preg_split('/\r?\n|->|→|=>|;|\|/u', $teks) ?: [];
        if (count(array_filter(array_map('trim', $bagian))) < 3) {
            $bagian = preg_split('/\s*,\s*(?=[A-Z0-9])|\s+lalu\s+|\s+kemudian\s+|\s+terus\s+/u', $teks) ?: [];
        }
        $hasil = [];
        foreach ($bagian as $b) {
            $b = trim(preg_replace('/^\s*(?:[-*•]|\d+[.)])\s*/u', '', trim($b)));
            $b = trim($b, " .");
            if (mb_strlen($b) >= 3 && mb_strlen($b) <= 90) $hasil[] = ucfirst($b);
        }
        $hasil = array_slice(array_values(array_unique($hasil)), 0, 12);
        if (count($hasil) >= 2) return $hasil;
        // Bawaan jujur per topik bila user belum memberi langkah.
        $p = mb_strtolower($pesan);
        if (preg_match('/kirim|paket|pengiriman/', $p)) return ['Pesanan masuk', 'Cek pembayaran', 'Siapkan barang', 'Kemas paket', 'Tempel label', 'Serahkan ke kurir', 'Kabar ke pembeli'];
        if (preg_match('/retur|refund|komplain/', $p)) return ['Komplain masuk', 'Cek pesanan', 'Minta bukti foto', 'Keputusan pemilik', 'Kirim pengganti atau refund', 'Catat hasil'];
        if (preg_match('/stok|gudang|inventaris/', $p)) return ['Hitung stok', 'Tandai menipis', 'Pesan ke pemasok', 'Barang datang', 'Cek kualitas', 'Perbarui katalog'];
        if ($jenis === 'organisasi') return ['Pemilik toko', 'Admin pesanan', 'Bagian gudang', 'Bagian pengiriman', 'Layanan pembeli'];
        if ($jenis === 'timeline') return ['Hari 1 persiapan', 'Hari 2 katalog siap', 'Hari 3 promo mulai', 'Hari 7 evaluasi'];
        if ($jenis === 'mindmap') return ['Toko', 'Produk', 'Promo', 'Pesanan', 'Pembeli', 'Keuangan'];
        return ['Pesanan masuk', 'Cek stok dan pembayaran', 'Kemas barang', 'Kirim ke pembeli', 'Pesanan selesai'];
    }

    public static function judul(string $jenis, string $pesan): string {
        return match ($jenis) {
            'mindmap' => 'Mind Map Toko',
            'organisasi' => 'Diagram Organisasi Toko',
            'timeline' => 'Timeline Rencana Toko',
            default => preg_match('/sop/i', $pesan) ? 'Flowchart SOP Toko' : 'Flowchart Alur Proses',
        };
    }

    public static function buat(string $pesan): ?array {
        $jenis = self::jenis($pesan);
        if (! $jenis) return null;
        $langkah = self::langkah($pesan, $jenis);
        $judul = self::judul($jenis, $pesan);
        return ['jenis' => $jenis, 'judul' => $judul, 'langkah' => $langkah,
            'svg' => self::svg($jenis, $judul, $langkah)];
    }

    private static function potong(string $s, int $n = 34): array {
        $kata = explode(' ', $s); $baris = [''];
        foreach ($kata as $k) {
            if (mb_strlen($baris[count($baris) - 1] . ' ' . $k) > $n && $baris[count($baris) - 1] !== '') $baris[] = $k;
            else $baris[count($baris) - 1] = trim($baris[count($baris) - 1] . ' ' . $k);
            if (count($baris) >= 3) break;
        }
        return array_slice($baris, 0, 3);
    }

    private static function kotak(float $x, float $y, float $w, float $h, string $teks, string $isi = '#eff6ff', string $garis = '#1d4ed8'): string {
        $baris = self::potong($teks, (int) max(14, $w / 7.5));
        $awal = $y + $h / 2 - (count($baris) - 1) * 8;
        $t = '';
        foreach ($baris as $i => $b) {
            $t .= '<text x="' . ($x + $w / 2) . '" y="' . ($awal + $i * 16) . '" text-anchor="middle" font-size="13" font-weight="600" fill="#172554">' . e($b) . '</text>';
        }
        return '<rect x="' . $x . '" y="' . $y . '" width="' . $w . '" height="' . $h . '" rx="14" fill="' . $isi . '" stroke="' . $garis . '" stroke-width="2"/>' . $t;
    }

    public static function svg(string $jenis, string $judul, array $langkah): string {
        $langkah = array_values(array_filter(array_map(fn ($x) => is_scalar($x) ? trim((string) $x) : '', $langkah), fn ($x) => $x !== ''));
        if ($langkah === []) $langkah = ['Diagram Nara'];
        $n = max(count($langkah), 1);
        if ($jenis === 'mindmap') {
            $w = 760; $h = max(340, $n * 62);
            $cx = 380; $cy = $h / 2; $isi = '';
            $pusat = $langkah[0]; $cabang = array_slice($langkah, 1) ?: ['Produk', 'Promo', 'Pesanan'];
            foreach ($cabang as $i => $c) {
                $kiri = $i % 2 === 0;
                $x = $kiri ? 30 : 520; $y = 30 + intdiv($i, 2) * 86;
                $isi .= '<path d="M' . $cx . ' ' . $cy . ' C ' . ($kiri ? 260 : 500) . ' ' . $cy . ', ' . ($kiri ? 260 : 500) . ' ' . ($y + 30) . ', ' . ($kiri ? $x + 210 : $x) . ' ' . ($y + 30) . '" fill="none" stroke="#7dd3fc" stroke-width="3"/>';
                $isi .= self::kotak($x, $y, 210, 60, $c);
            }
            $isi .= self::kotak($cx - 105, $cy - 36, 210, 72, $pusat, '#172554', '#172554');
            $isi = str_replace('fill="#172554">' . e(self::potong($pusat)[0]), 'fill="#ffffff">' . e(self::potong($pusat)[0]), $isi);
            // Semua baris teks pusat jadi putih.
            $isi = preg_replace_callback('/(<rect x="275"[^>]*\/>)((?:<text[^>]*>.*?<\/text>)+)/', fn ($m) => $m[1] . str_replace('fill="#172554"', 'fill="#ffffff"', $m[2]), $isi);
            return self::bungkus($w, $h, $judul, $isi);
        }
        if ($jenis === 'organisasi') {
            $anak = array_slice($langkah, 1); $m = max(count($anak), 1);
            $w = max(680, $m * 190); $h = 330; $isi = self::kotak($w / 2 - 120, 56, 240, 64, $langkah[0], '#dbeafe');
            foreach ($anak as $i => $a) {
                $x = 20 + $i * (($w - 40) / $m); $bw = ($w - 40) / $m - 16;
                $isi .= '<path d="M' . ($w / 2) . ' 120 V 170 H ' . ($x + $bw / 2) . ' V 216" fill="none" stroke="#1d4ed8" stroke-width="2.5"/>';
                $isi .= self::kotak($x, 216, $bw, 64, $a);
            }
            return self::bungkus($w, $h, $judul, $isi);
        }
        if ($jenis === 'timeline') {
            $w = max(680, $n * 175); $h = 300; $isi = '<line x1="40" y1="160" x2="' . ($w - 40) . '" y2="160" stroke="#1d4ed8" stroke-width="4" stroke-linecap="round"/>';
            foreach ($langkah as $i => $s) {
                $x = 40 + ($n === 1 ? ($w - 80) / 2 : $i * ($w - 80) / ($n - 1));
                $atas = $i % 2 === 0;
                $isi .= '<circle cx="' . $x . '" cy="160" r="11" fill="#7dd3fc" stroke="#172554" stroke-width="3"/>';
                $isi .= self::kotak(max(8, min($x - 78, $w - 164)), $atas ? 58 : 196, 156, 62, $s);
            }
            return self::bungkus($w, $h, $judul, $isi);
        }
        // Flowchart vertikal, belah ketupat untuk langkah cek atau keputusan.
        $w = 560; $h = 70 + $n * 104; $isi = '';
        foreach ($langkah as $i => $s) {
            $y = 62 + $i * 104;
            if ($i > 0) $isi .= '<path d="M280 ' . ($y - 42) . ' V ' . ($y - 6) . '" stroke="#1d4ed8" stroke-width="3"/><path d="M270 ' . ($y - 16) . ' L280 ' . ($y - 2) . ' L290 ' . ($y - 16) . '" fill="none" stroke="#1d4ed8" stroke-width="3"/>';
            if (preg_match('/cek|keputusan|setuju|valid|tersedia/i', $s)) {
                $isi .= '<polygon points="280,' . $y . ' 470,' . ($y + 34) . ' 280,' . ($y + 68) . ' 90,' . ($y + 34) . '" fill="#fef9c3" stroke="#1e40af" stroke-width="2"/>';
                $baris = self::potong($s, 30); $awal = $y + 34 - (count($baris) - 1) * 8;
                foreach ($baris as $j => $b) $isi .= '<text x="280" y="' . ($awal + $j * 16) . '" text-anchor="middle" font-size="13" font-weight="600" fill="#172554">' . e($b) . '</text>';
            } else {
                $isi .= self::kotak(110, $y, 340, 64, $s, $i === 0 || $i === $n - 1 ? '#dcfce7' : '#eff6ff');
            }
        }
        return self::bungkus($w, $h, $judul, $isi);
    }

    private static function bungkus(int $w, int $h, string $judul, string $isi): string {
        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . e($judul) . '">'
            . '<rect width="100%" height="100%" fill="#ffffff"/>'
            . '<text x="' . ($w / 2) . '" y="32" text-anchor="middle" font-family="Arial, sans-serif" font-size="19" font-weight="700" fill="#172554">' . e($judul) . '</text>'
            . '<g font-family="Arial, sans-serif">' . $isi . '</g></svg>';
    }

    /** PNG sederhana via GD, kotak dan teks langkah. */
    public static function png(array $diagram): ?string {
        if (! function_exists('imagecreatetruecolor')) return null;
        $langkah = is_array($diagram['langkah'] ?? null)
            ? array_values(array_filter(array_map(fn ($x) => is_scalar($x) ? (string) $x : '', $diagram['langkah']), fn ($x) => $x !== ''))
            : [];
        $judul = is_scalar($diagram['judul'] ?? null) ? (string) $diagram['judul'] : 'Diagram Nara';
        $w = 900; $h = 120 + max(count($langkah), 1) * 96;
        $im = imagecreatetruecolor($w, $h);
        $putih = imagecolorallocate($im, 255, 255, 255);
        $navy = imagecolorallocate($im, 23, 37, 84);
        $biru = imagecolorallocate($im, 29, 78, 216);
        $muda = imagecolorallocate($im, 239, 246, 255);
        imagefill($im, 0, 0, $putih);
        imagestring($im, 5, max(10, (int) ($w / 2 - strlen($judul) * 5)), 24, $judul, $navy);
        foreach ($langkah as $i => $s) {
            $y = 70 + $i * 96;
            imagefilledrectangle($im, 180, $y, 720, $y + 62, $muda);
            imagerectangle($im, 180, $y, 720, $y + 62, $biru);
            $teks = wordwrap($s, 52, "\n", true);
            foreach (explode("\n", $teks) as $j => $b) {
                imagestring($im, 4, max(190, (int) (450 - strlen($b) * 4.5)), $y + 14 + $j * 18, $b, $navy);
            }
            if ($i < count($langkah) - 1) {
                imageline($im, 450, $y + 62, 450, $y + 92, $biru);
                imageline($im, 440, $y + 82, 450, $y + 94, $biru);
                imageline($im, 460, $y + 82, 450, $y + 94, $biru);
            }
        }
        ob_start(); imagepng($im); $data = ob_get_clean(); imagedestroy($im);
        return $data ?: null;
    }

    /** PDF vektor: kotak, garis, dan teks digambar sebagai perintah vektor, bukan gambar raster. */
    public static function pdf(array $diagram): string {
        $langkah = array_slice(is_array($diagram['langkah'] ?? null)
            ? array_values(array_filter(array_map(fn ($x) => is_scalar($x) ? (string) $x : '', $diagram['langkah']), fn ($x) => $x !== ''))
            : [], 0, 10);
        $bersih = fn ($b) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'],
            preg_replace('/[^\x20-\x7E]/', '', (string) $b));
        $isi = "0.09 0.15 0.33 rg BT /F1 16 Tf 56 792 Td (" . $bersih(is_scalar($diagram['judul'] ?? null) ? $diagram['judul'] : 'Diagram Nara') . ") Tj ET\n";
        $y = 730;
        foreach ($langkah as $i => $s) {
            $isi .= "0.94 0.96 1 rg 0.11 0.31 0.85 RG 1.5 w 110 {$y} 375 46 re B\n";
            $baris = explode("\n", wordwrap($s, 48, "\n", true));
            $isi .= "0.09 0.15 0.33 rg BT /F1 11 Tf 126 " . ($y + 28) . " Td ";
            foreach (array_slice($baris, 0, 2) as $j => $b) {
                $isi .= ($j ? "0 -14 Td " : "") . "(" . $bersih($b) . ") Tj ";
            }
            $isi .= "ET\n";
            if ($i < count($langkah) - 1) {
                $isi .= "0.11 0.31 0.85 RG 2 w 297 {$y} m 297 " . ($y - 22) . " l S "
                    . "287 " . ($y - 12) . " m 297 " . ($y - 24) . " l 307 " . ($y - 12) . " l S\n";
            }
            $y -= 70;
        }
        $objek = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length ' . strlen($isi) . " >>\nstream\n" . $isi . "\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n"; $offset = [];
        foreach ($objek as $i => $o) { $offset[] = strlen($pdf); $pdf .= ($i + 1) . " 0 obj\n" . $o . "\nendobj\n"; }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        foreach ($offset as $o) $pdf .= sprintf("%010d 00000 n \n", $o);
        return $pdf . "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
    }
}
