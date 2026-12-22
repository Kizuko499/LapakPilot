<?php
namespace App\Support;

/**
 * QR Code SVG lokal tanpa layanan eksternal. Byte mode, ECC level M,
 * versi 1 sampai 6 (cukup untuk tautan redeem kupon), mask pola 0.
 * Format info dihitung BCH supaya pemindai membaca mask yang benar.
 */
class QrSvg {
    // versi => [data codewords, ec per blok, jumlah blok, sisa bit]
    private const TABEL = [
        1 => [16, 10, 1, 0], 2 => [28, 16, 1, 7], 3 => [44, 26, 1, 7],
        4 => [64, 18, 2, 7], 5 => [86, 24, 2, 7], 6 => [108, 16, 4, 7],
    ];
    private const SEJAJAR = [2 => [6, 18], 3 => [6, 22], 4 => [6, 26], 5 => [6, 30], 6 => [6, 34]];

    public static function svg(string $teks, int $ukuran = 180): ?string {
        $matriks = self::matriks($teks);
        if ($matriks === null) return null;
        $n = count($matriks); $tepi = 4; $total = $n + $tepi * 2;
        $kotak = '';
        foreach ($matriks as $y => $baris) {
            foreach ($baris as $x => $gelap) {
                if ($gelap) $kotak .= 'M' . ($x + $tepi) . ' ' . ($y + $tepi) . 'h1v1h-1z';
            }
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $ukuran . '" height="' . $ukuran
            . '" viewBox="0 0 ' . $total . ' ' . $total . '" role="img" aria-label="QR tautan redeem kupon">'
            . '<rect width="' . $total . '" height="' . $total . '" fill="#ffffff"/>'
            . '<path d="' . $kotak . '" fill="#172554"/></svg>';
    }

    public static function matriks(string $teks): ?array {
        $byte = array_values(unpack('C*', $teks));
        $versi = null;
        foreach (self::TABEL as $v => [$dataCw]) {
            if (4 + 8 + count($byte) * 8 <= $dataCw * 8) { $versi = $v; break; }
        }
        if ($versi === null) return null;
        [$dataCw, $ecPerBlok, $blok, $sisaBit] = self::TABEL[$versi];
        // Bitstream: mode byte 0100, panjang 8 bit, data, terminator, padding.
        $bit = [];
        $tambah = function (int $nilai, int $panjang) use (&$bit) {
            for ($i = $panjang - 1; $i >= 0; $i--) $bit[] = ($nilai >> $i) & 1;
        };
        $tambah(0b0100, 4); $tambah(count($byte), 8);
        foreach ($byte as $b) $tambah($b, 8);
        $kapasitas = $dataCw * 8;
        for ($i = 0; $i < 4 && count($bit) < $kapasitas; $i++) $bit[] = 0;
        while (count($bit) % 8 !== 0) $bit[] = 0;
        $pad = [0xEC, 0x11]; $pi = 0;
        while (count($bit) < $kapasitas) { $tambah($pad[$pi % 2], 8); $pi++; }
        $data = [];
        for ($i = 0; $i < $kapasitas; $i += 8) {
            $v = 0; for ($j = 0; $j < 8; $j++) $v = ($v << 1) | $bit[$i + $j];
            $data[] = $v;
        }
        // Bagi blok, hitung ECC Reed-Solomon, lalu interleave.
        $perBlok = intdiv($dataCw, $blok);
        $blokData = []; $blokEc = [];
        for ($b = 0; $b < $blok; $b++) {
            $blokData[] = array_slice($data, $b * $perBlok, $perBlok);
            $blokEc[] = self::reedSolomon($blokData[$b], $ecPerBlok);
        }
        $akhir = [];
        for ($i = 0; $i < $perBlok; $i++) foreach ($blokData as $bd) $akhir[] = $bd[$i];
        for ($i = 0; $i < $ecPerBlok; $i++) foreach ($blokEc as $be) $akhir[] = $be[$i];
        $bitAkhir = [];
        foreach ($akhir as $cw) for ($i = 7; $i >= 0; $i--) $bitAkhir[] = ($cw >> $i) & 1;
        for ($i = 0; $i < $sisaBit; $i++) $bitAkhir[] = 0;
        return self::gambar($versi, $bitAkhir);
    }

    private static function gambar(int $versi, array $bit): array {
        $n = 17 + $versi * 4;
        $m = array_fill(0, $n, array_fill(0, $n, null));
        $finder = function (int $x0, int $y0) use (&$m, $n) {
            for ($dy = -1; $dy <= 7; $dy++) for ($dx = -1; $dx <= 7; $dx++) {
                $x = $x0 + $dx; $y = $y0 + $dy;
                if ($x < 0 || $y < 0 || $x >= $n || $y >= $n) continue;
                $m[$y][$x] = ($dx >= 0 && $dx <= 6 && ($dy === 0 || $dy === 6))
                    || ($dy >= 0 && $dy <= 6 && ($dx === 0 || $dx === 6))
                    || ($dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4);
            }
        };
        $finder(0, 0); $finder($n - 7, 0); $finder(0, $n - 7);
        for ($i = 8; $i < $n - 8; $i++) {
            if ($m[6][$i] === null) $m[6][$i] = $i % 2 === 0;
            if ($m[$i][6] === null) $m[$i][6] = $i % 2 === 0;
        }
        foreach (self::SEJAJAR[$versi] ?? [] as $cy) foreach (self::SEJAJAR[$versi] as $cx) {
            if (($cx === 6 && $cy === 6) || ($cx === 6 && $cy === $n - 7) || ($cx === $n - 7 && $cy === 6)) continue;
            for ($dy = -2; $dy <= 2; $dy++) for ($dx = -2; $dx <= 2; $dx++) {
                $m[$cy + $dy][$cx + $dx] = max(abs($dx), abs($dy)) !== 1;
            }
        }
        $m[$n - 8][8] = true; // modul gelap tetap
        // Cadangkan area format info.
        for ($i = 0; $i < 9; $i++) {
            if ($m[8][$i] === null) $m[8][$i] = false;
            if ($m[$i][8] === null) $m[$i][8] = false;
        }
        for ($i = 0; $i < 8; $i++) {
            if ($m[8][$n - 1 - $i] === null) $m[8][$n - 1 - $i] = false;
            if ($m[$n - 1 - $i][8] === null) $m[$n - 1 - $i][8] = false;
        }
        $m[$n - 8][8] = true;
        // Isi data zigzag dari kanan bawah, lewati kolom timing 6, mask 0.
        $idx = 0; $naik = true;
        for ($x = $n - 1; $x > 0; $x -= 2) {
            if ($x === 6) $x--;
            for ($k = 0; $k < $n; $k++) {
                $y = $naik ? $n - 1 - $k : $k;
                foreach ([$x, $x - 1] as $xx) {
                    if ($m[$y][$xx] !== null) continue;
                    $b = $bit[$idx++] ?? 0;
                    if (($xx + $y) % 2 === 0) $b ^= 1; // mask 0
                    $m[$y][$xx] = $b === 1;
                }
            }
            $naik = ! $naik;
        }
        // Format info: ECC M = 00, mask 000, BCH(15,5), mask tetap 0x5412.
        $data5 = 0b00000;
        $sisa = $data5;
        for ($i = 0; $i < 10; $i++) $sisa = ($sisa << 1) ^ ((($sisa >> 9) & 1) * 0x537);
        $format = (($data5 << 10) | ($sisa & 0x3FF)) ^ 0x5412;
        $fb = [];
        for ($i = 14; $i >= 0; $i--) $fb[] = (($format >> $i) & 1) === 1;
        // Penempatan format standar: salinan pertama bit 0 sampai 14
        // menyusuri kolom 8 lalu baris 8, salinan kedua terbelah.
        $bitKe = fn (int $i) => $fb[14 - $i];
        $posisi1 = [[8,0],[8,1],[8,2],[8,3],[8,4],[8,5],[8,7],[8,8],[7,8],[5,8],[4,8],[3,8],[2,8],[1,8],[0,8]];
        foreach ($posisi1 as $i => [$x, $y]) $m[$y][$x] = $bitKe($i);
        for ($i = 0; $i < 7; $i++) $m[$n - 7 + $i][8] = $bitKe(8 + $i);
        for ($i = 0; $i < 8; $i++) $m[8][$n - 8 + $i] = $bitKe(7 - $i);
        $m[$n - 8][8] = true;
        return array_map(fn ($baris) => array_map(fn ($v) => (bool) $v, $baris), $m);
    }

    private static function reedSolomon(array $data, int $ec): array {
        // Generator polinomial di GF(256) dengan primitif 0x11D.
        $gen = [1];
        for ($i = 0; $i < $ec; $i++) {
            $gen = self::kaliPolinomial($gen, [1, self::gfPow(2, $i)]);
        }
        $sisa = array_fill(0, $ec, 0);
        foreach ($data as $byte) {
            $faktor = $byte ^ $sisa[0];
            array_shift($sisa); $sisa[] = 0;
            if ($faktor !== 0) {
                for ($i = 0; $i < $ec; $i++) {
                    $sisa[$i] ^= self::gfKali($gen[$i + 1], $faktor);
                }
            }
        }
        return $sisa;
    }
    private static function kaliPolinomial(array $a, array $b): array {
        $hasil = array_fill(0, count($a) + count($b) - 1, 0);
        foreach ($a as $i => $av) foreach ($b as $j => $bv) {
            $hasil[$i + $j] ^= self::gfKali($av, $bv);
        }
        return $hasil;
    }
    private static function gfPow(int $a, int $p): int {
        $hasil = 1;
        for ($i = 0; $i < $p; $i++) $hasil = self::gfKali($hasil, $a);
        return $hasil;
    }
    private static function gfKali(int $a, int $b): int {
        $hasil = 0;
        while ($b > 0) {
            if ($b & 1) $hasil ^= $a;
            $a <<= 1;
            if ($a & 0x100) $a ^= 0x11D;
            $b >>= 1;
        }
        return $hasil;
    }
}
