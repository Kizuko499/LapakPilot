<?php
namespace App\Support;

use DateTimeInterface;
use Illuminate\Http\Response;

/**
 * Mesin ekspor spreadsheet LapakPilot.
 *
 * XLSX asli (OOXML ditulis langsung, tanpa paket tambahan supaya patch
 * tetap kecil dan tidak butuh composer install di server): kolom sudah
 * terpisah, lebar dihitung dari header dan isi terpanjang, header beku,
 * auto filter, rupiah numerik berformat Rp, tanggal asli berformat
 * Indonesia, persen numerik. WPS di HP, Excel, dan Google Sheets
 * membukanya langsung rapi tanpa wizard impor.
 *
 * CSV cadangan locale Indonesia: titik koma sebagai pemisah (Excel id-ID
 * memakai koma untuk desimal, CSV koma menumpuk di satu kolom), BOM
 * UTF-8, CRLF, tanpa sep=. Desimal koma, tanggal dd/mm/yyyy, jam hh:mm,
 * angka bulat polos tanpa pemisah ribuan agar tetap angka.
 *
 * Kolom: [['label' => 'Harga (Rp)', 'jenis' => 'rp'], ...]
 * Jenis: teks, angka, desimal, rp, persen (nilai dalam persen, mis. 12.5
 * untuk 12,5%), tanggal, tanggal_jam, jam. Nilai tanggal boleh
 * DateTimeInterface atau string yang bisa diparse.
 * Teks yang diawali = + - @ disanitasi agar tidak pernah jadi rumus.
 */
class EksporSpreadsheet
{
    public const MIME_XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    /** Respons unduh XLSX. $total = baris total opsional (tebal, di luar filter). */
    public static function xlsx(string $namaBerkas, string $judulSheet, array $kolom, array $baris, ?array $total = null): Response
    {
        $isi = self::buatXlsx($judulSheet, $kolom, $baris, $total);
        return response($isi, 200, [
            'Content-Type' => self::MIME_XLSX,
            'Content-Disposition' => 'attachment; filename="' . $namaBerkas . '"',
            'Content-Length' => strlen($isi),
        ]);
    }

    /** Respons unduh CSV cadangan, titik koma + BOM, tanpa sep=. */
    public static function csv(string $namaBerkas, array $kolom, array $baris, ?array $total = null): Response
    {
        $isi = self::buatCsv($kolom, $baris, $total);
        return response($isi, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $namaBerkas . '"',
            'Content-Length' => strlen($isi),
        ]);
    }

    public static function buatCsv(array $kolom, array $baris, ?array $total = null): string
    {
        $semua = [array_map(fn ($k) => $k['label'], $kolom)];
        foreach ($baris as $b) {
            $sel = [];
            foreach ($kolom as $i => $k) $sel[] = self::nilaiCsv($b[$i] ?? null, $k['jenis'] ?? 'teks');
            $semua[] = $sel;
        }
        if ($total !== null) {
            $sel = [];
            foreach ($kolom as $i => $k) $sel[] = self::nilaiCsv($total[$i] ?? null, $k['jenis'] ?? 'teks');
            $semua[] = $sel;
        }
        return self::buatCsvBaris($semua);
    }

    /**
     * CSV mentah dari baris sel apa adanya, format sama persis buatCsv:
     * BOM UTF-8, pemisah titik koma, CRLF, kutip hanya bila perlu, teks
     * diawali = + - @ disanitasi. Dipakai ekspor manual (audit admin,
     * file sambungan) agar tidak ada jalur CSV koma yang tertinggal.
     */
    public static function buatCsvBaris(array $baris): string
    {
        $esc = fn (string $v) => preg_match('/[;"\r\n]/', $v) || $v !== trim($v)
            ? '"' . str_replace('"', '""', $v) . '"' : $v;
        $barisCsv = [];
        foreach ($baris as $b) {
            $barisCsv[] = implode(';', array_map(
                fn ($v) => $esc(self::amanTeks((string) ($v ?? ''))), array_values($b)));
        }
        return "\xEF\xBB\xBF" . implode("\r\n", $barisCsv) . "\r\n";
    }

    private static function nilaiCsv($nilai, string $jenis): string
    {
        if ($nilai === null || $nilai === '') return '';
        if (in_array($jenis, ['rp', 'angka', 'desimal', 'persen'], true) && ! is_numeric(str_replace('%', '', (string) $nilai))) {
            return self::amanTeks((string) $nilai);
        }
        if ($jenis === 'persen') $nilai = str_replace('%', '', (string) $nilai);
        switch ($jenis) {
            case 'rp':
            case 'angka':
                return (string) (int) round((float) $nilai);
            case 'desimal':
            case 'persen':
                $v = rtrim(rtrim(number_format((float) $nilai, 2, ',', ''), '0'), ',');
                return $v === '-0' ? '0' : $v;
            case 'tanggal':
                $t = self::keTanggal($nilai);
                return $t ? $t->format('d/m/Y') : self::amanTeks((string) $nilai);
            case 'tanggal_jam':
                $t = self::keTanggal($nilai);
                return $t ? $t->format('d/m/Y H:i') : self::amanTeks((string) $nilai);
            case 'jam':
                $t = self::keTanggal($nilai);
                return $t ? $t->format('H:i') : self::amanTeks((string) $nilai);
            default:
                return self::amanTeks((string) $nilai);
        }
    }

    /** Sanitasi formula injection: teks diawali = + - @ atau tab/CR diberi awalan apostrof. */
    public static function amanTeks(string $teks): string
    {
        $teks = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $teks) ?? $teks;
        if (preg_match('/^[\t\r ]*[=+\-@]/', $teks)) return "'" . $teks;
        return $teks;
    }

    private static function keTanggal($nilai): ?\DateTimeImmutable
    {
        if ($nilai instanceof DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($nilai);
        }
        if (! is_string($nilai) || trim($nilai) === '') return null;
        $nilai = trim($nilai);
        foreach (['d/m/Y H:i', 'd/m/Y', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d', 'H:i'] as $format) {
            $t = \DateTimeImmutable::createFromFormat($format, $nilai);
            if ($t !== false) {
                if ($format === 'H:i') $t = $t->setDate(2000, 1, 1);
                return $t;
            }
        }
        $cap = strtotime($nilai);
        return $cap === false ? null : (new \DateTimeImmutable())->setTimestamp($cap);
    }

    /** Serial tanggal Excel: hari sejak 1899-12-30, jam sebagai pecahan. */
    private static function serialExcel(\DateTimeImmutable $t, bool $denganJam): float
    {
        $basis = new \DateTimeImmutable('1899-12-30 00:00:00', $t->getTimezone());
        $detik = $t->getTimestamp() - $basis->getTimestamp();
        if (! $denganJam) $detik = intdiv($detik, 86400) * 86400;
        return $detik / 86400;
    }

    /** Teks tampilan untuk menghitung lebar kolom. */
    private static function tampilan($nilai, string $jenis): string
    {
        if ($nilai === null || $nilai === '') return '';
        if (in_array($jenis, ['rp', 'angka', 'desimal', 'persen'], true) && ! is_numeric(str_replace('%', '', (string) $nilai))) {
            return self::amanTeks((string) $nilai);
        }
        if ($jenis === 'persen') $nilai = str_replace('%', '', (string) $nilai);
        switch ($jenis) {
            case 'rp':
                return 'Rp' . number_format((float) $nilai, 0, ',', '.');
            case 'angka':
                return number_format((float) $nilai, 0, ',', '.');
            case 'desimal':
                return number_format((float) $nilai, 1, ',', '.');
            case 'persen':
                return number_format((float) str_replace('%', '', (string) $nilai), 1, ',', '.') . '%';
            case 'tanggal':
                $t = self::keTanggal($nilai);
                return $t ? $t->format('d/m/Y') : (string) $nilai;
            case 'tanggal_jam':
                $t = self::keTanggal($nilai);
                return $t ? $t->format('d/m/Y H:i') : (string) $nilai;
            case 'jam':
                $t = self::keTanggal($nilai);
                return $t ? $t->format('H:i') : (string) $nilai;
            default:
                return (string) $nilai;
        }
    }

    public static function buatXlsx(string $judulSheet, array $kolom, array $baris, ?array $total = null): string
    {
        if ($kolom === []) $kolom = [['label' => 'Data', 'jenis' => 'teks']];
        $baris = array_map(fn ($b) => is_array($b) ? array_values($b) : [$b], $baris);
        $jumlahKolom = count($kolom);
        $semuaBaris = $total !== null ? [...$baris, array_values($total)] : $baris;

        // Lebar kolom dari header dan isi terpanjang, dibatasi wajar.
        $lebar = [];
        foreach ($kolom as $i => $k) {
            $maks = mb_strlen($k['label']);
            foreach ($semuaBaris as $b) {
                $maks = max($maks, mb_strlen(self::tampilan($b[$i] ?? null, $k['jenis'] ?? 'teks')));
            }
            $batas = ($k['jenis'] ?? 'teks') === 'teks' ? 42 : 24;
            $lebar[$i] = max(11, min($batas, $maks + 2));
        }

        $huruf = fn (int $i) => self::hurufKolom($i);
        $barisTerakhirData = 1 + count($baris); // header di baris 1
        $refFilter = 'A1:' . $huruf($jumlahKolom - 1) . max(1, $barisTerakhirData);
        $refDimensi = 'A1:' . $huruf($jumlahKolom - 1) . (1 + count($semuaBaris));

        $cols = '';
        foreach ($lebar as $i => $w) {
            $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
        }

        $rows = '';
        $rows .= '<row r="1" ht="30" customHeight="1">';
        foreach ($kolom as $i => $k) {
            $rows .= self::selTeks($huruf($i) . '1', $k['label'], 1);
        }
        $rows .= '</row>';
        foreach ($semuaBaris as $r => $b) {
            $no = $r + 2;
            $iniTotal = $total !== null && $r === count($semuaBaris) - 1;
            $tinggi = self::tinggiBaris($b, $kolom, $lebar);
            $rows .= '<row r="' . $no . '"' . ($tinggi > 15 ? ' ht="' . $tinggi . '" customHeight="1"' : '') . '>';
            foreach ($kolom as $i => $k) {
                $rows .= self::sel($huruf($i) . $no, $b[$i] ?? null, $k['jenis'] ?? 'teks', $iniTotal);
            }
            $rows .= '</row>';
        }

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<dimension ref="' . $refDimensi . '"/>'
            . '<sheetViews><sheetView workbookViewId="0" showGridLines="0">'
            . '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            . '<selection pane="bottomLeft" activeCell="A2" sqref="A2"/>'
            . '</sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . '<cols>' . $cols . '</cols>'
            . '<sheetData>' . $rows . '</sheetData>'
            . '<autoFilter ref="' . $refFilter . '"/>'
            // Urutan elemen wajib mengikuti skema OOXML (CT_Worksheet):
            // printOptions, pageMargins, lalu pageSetup. Excel menolak
            // berkas sebagai corrupt bila urutannya tertukar, walau
            // LibreOffice masih toleran membukanya.
            . '<printOptions horizontalCentered="1"/>'
            . '<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            . '<pageSetup orientation="' . ($jumlahKolom > 6 ? 'landscape' : 'portrait') . '" paperSize="9" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';

        $judul = self::judulSheetAman($judulSheet);
        // Urutan elemen wajib mengikuti skema OOXML (CT_Workbook):
        // sheets dulu, baru definedNames. definedNames sebelum sheets
        // membuat Excel menyatakan berkas corrupt dan gagal membuka,
        // persis keluhan rekap penjualan 28 Des 2026.
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . self::xml($judul) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '<definedNames><definedName name="_xlnm.Print_Titles" localSheetId="0">\''
            . self::xml(str_replace("'", "''", $judul)) . '\'!$1:$1</definedName></definedNames>'
            . '</workbook>';

        $berkas = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
                . '</Relationships>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                . '</Relationships>',
            'xl/workbook.xml' => $workbook,
            'xl/worksheets/sheet1.xml' => $sheet,
            'xl/styles.xml' => self::styles(),
            'docProps/core.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" '
                . 'xmlns:dc="http://purl.org/dc/elements/1.1/"><dc:title>' . self::xml($judul) . ' LapakPilot</dc:title>'
                . '<dc:creator>LapakPilot</dc:creator></cp:coreProperties>',
        ];

        $tmp = tempnam(sys_get_temp_dir(), 'lp-xlsx-');
        if ($tmp === false) throw new \RuntimeException('Gagal membuat berkas XLSX sementara.');
        $zip = new \ZipArchive();
        if ($zip->open($tmp, \ZipArchive::OVERWRITE) !== true) {
            unlink($tmp);
            throw new \RuntimeException('Gagal membuka arsip XLSX untuk ditulis.');
        }
        foreach ($berkas as $nama => $isi) {
            if (! $zip->addFromString($nama, $isi)) {
                $zip->close();
                unlink($tmp);
                throw new \RuntimeException('Gagal menulis bagian XLSX: ' . $nama);
            }
        }
        if (! $zip->close()) {
            unlink($tmp);
            throw new \RuntimeException('Gagal menyelesaikan arsip XLSX.');
        }
        $hasil = file_get_contents($tmp);
        unlink($tmp);
        if ($hasil === false || $hasil === '') throw new \RuntimeException('Berkas XLSX kosong.');
        return $hasil;
    }

    private static function tinggiBaris(array $b, array $kolom, array $lebar): int
    {
        $barisTeks = 1;
        foreach ($kolom as $i => $k) {
            if (($k['jenis'] ?? 'teks') !== 'teks') continue;
            $panjang = mb_strlen((string) ($b[$i] ?? ''));
            $perBaris = max(8, (int) $lebar[$i] - 1);
            $barisTeks = max($barisTeks, (int) ceil($panjang / $perBaris));
        }
        return min(75, max(15, $barisTeks * 15));
    }

    /** Indeks gaya sel per jenis: [biasa, total]. Lihat styles(). */
    private static function gaya(string $jenis, bool $total): int
    {
        $peta = [
            'teks' => [2, 3], 'angka' => [4, 5], 'desimal' => [6, 7],
            'rp' => [8, 9], 'persen' => [10, 11], 'tanggal' => [12, 13],
            'tanggal_jam' => [14, 15], 'jam' => [16, 17],
        ];
        return $peta[$jenis][$total ? 1 : 0] ?? ($total ? 3 : 2);
    }

    private static function sel(string $ref, $nilai, string $jenis, bool $total): string
    {
        $s = self::gaya($jenis, $total);
        if ($nilai === null || $nilai === '') return '<c r="' . $ref . '" s="' . $s . '"/>';
        if (in_array($jenis, ['rp', 'angka', 'desimal', 'persen'], true) && ! is_numeric(str_replace('%', '', (string) $nilai))) {
            return self::selTeks($ref, (string) $nilai, $total ? 3 : 2);
        }
        if ($jenis === 'persen') $nilai = str_replace('%', '', (string) $nilai);
        switch ($jenis) {
            case 'rp':
            case 'angka':
                // number_format, bukan cast (int): angka di atas batas int
                // tidak overflow jadi nilai sampah di sel numerik.
                return '<c r="' . $ref . '" s="' . $s . '"><v>'
                    . number_format(round((float) $nilai), 0, '.', '') . '</v></c>';
            case 'desimal':
                return '<c r="' . $ref . '" s="' . $s . '"><v>' . rtrim(rtrim(number_format((float) $nilai, 4, '.', ''), '0'), '.') . '</v></c>';
            case 'persen':
                $v = number_format(((float) $nilai) / 100, 6, '.', '');
                return '<c r="' . $ref . '" s="' . $s . '"><v>' . rtrim(rtrim($v, '0'), '.') . '</v></c>';
            case 'tanggal':
            case 'tanggal_jam':
            case 'jam':
                $t = self::keTanggal($nilai);
                if ($t === null) return self::selTeks($ref, (string) $nilai, $total ? 3 : 2);
                $serial = self::serialExcel($t, $jenis !== 'tanggal');
                if ($jenis === 'jam') $serial = ($t->format('H') * 3600 + $t->format('i') * 60) / 86400;
                return '<c r="' . $ref . '" s="' . $s . '"><v>' . rtrim(rtrim(number_format($serial, 8, '.', ''), '0'), '.') . '</v></c>';
            default:
                return self::selTeks($ref, (string) $nilai, $s);
        }
    }

    private static function selTeks(string $ref, string $teks, int $gaya): string
    {
        $teks = self::amanTeks(mb_substr($teks, 0, 32767));
        $jaga = ($teks !== '' && ($teks[0] === ' ' || str_ends_with($teks, ' '))) ? ' xml:space="preserve"' : '';
        return '<c r="' . $ref . '" s="' . $gaya . '" t="inlineStr"><is><t' . $jaga . '>'
            . self::xml($teks) . '</t></is></c>';
    }

    private static function styles(): string
    {
        // numFmt khusus: 164 rp, 165 tanggal, 166 tanggal+jam, 167 jam.
        $numFmts = '<numFmts count="4">'
            . '<numFmt numFmtId="164" formatCode="&quot;Rp&quot;#,##0"/>'
            . '<numFmt numFmtId="165" formatCode="dd/mm/yyyy"/>'
            . '<numFmt numFmtId="166" formatCode="dd/mm/yyyy hh:mm"/>'
            . '<numFmt numFmtId="167" formatCode="hh:mm"/>'
            . '</numFmts>';
        $fonts = '<fonts count="3">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF172554"/><name val="Calibri"/></font>'
            . '</fonts>';
        $fills = '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF172554"/><bgColor rgb="FF172554"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFDBEAFE"/><bgColor rgb="FFDBEAFE"/></patternFill></fill>'
            . '</fills>';
        $sisi = '<left style="thin"><color rgb="FFE2E8F0"/></left><right style="thin"><color rgb="FFE2E8F0"/></right>'
            . '<top style="thin"><color rgb="FFE2E8F0"/></top><bottom style="thin"><color rgb="FFE2E8F0"/></bottom>';
        $borders = '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>' . $sisi . '<diagonal/></border></borders>';
        // cellXfs: 0 bawaan, 1 header, lalu pasangan biasa/total per jenis (lihat gaya()).
        $xf = fn (int $font, int $fill, int $numFmt, string $align) =>
            '<xf numFmtId="' . $numFmt . '" fontId="' . $font . '" fillId="' . $fill . '" borderId="1" xfId="0"'
            . ' applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
            . '<alignment ' . $align . '/></xf>';
        $kiri = 'horizontal="left" vertical="center" wrapText="1"';
        $kanan = 'horizontal="right" vertical="center"';
        $tengah = 'horizontal="center" vertical="center"';
        $xfs = '<cellXfs count="18">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . $xf(1, 2, 0, 'horizontal="center" vertical="center" wrapText="1"') // 1 header
            . $xf(0, 0, 0, $kiri) . $xf(2, 3, 0, $kiri)       // 2,3 teks
            . $xf(0, 0, 3, $kanan) . $xf(2, 3, 3, $kanan)     // 4,5 angka #,##0
            . $xf(0, 0, 2, $kanan) . $xf(2, 3, 2, $kanan)     // 6,7 desimal 0.00
            . $xf(0, 0, 164, $kanan) . $xf(2, 3, 164, $kanan) // 8,9 rp
            . $xf(0, 0, 10, $kanan) . $xf(2, 3, 10, $kanan)   // 10,11 persen 0.00%
            . $xf(0, 0, 165, $tengah) . $xf(2, 3, 165, $tengah) // 12,13 tanggal
            . $xf(0, 0, 166, $tengah) . $xf(2, 3, 166, $tengah) // 14,15 tanggal jam
            . $xf(0, 0, 167, $tengah) . $xf(2, 3, 167, $tengah) // 16,17 jam
            . '</cellXfs>';
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $numFmts . $fonts . $fills . $borders
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . $xfs
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private static function hurufKolom(int $i): string
    {
        $huruf = '';
        $i++;
        while ($i > 0) {
            $sisa = ($i - 1) % 26;
            $huruf = chr(65 + $sisa) . $huruf;
            $i = intdiv($i - 1, 26);
        }
        return $huruf;
    }

    public static function judulSheetAman(string $judul): string
    {
        $judul = trim(str_replace(['[', ']', ':', '*', '?', '/', '\\'], ' ', $judul));
        $judul = preg_replace('/\s+/', ' ', $judul) ?: 'Ekspor';
        // Nama sheet tidak boleh diawali/diakhiri apostrof atau spasi.
        $judul = trim(mb_substr($judul, 0, 31), " '");
        return $judul === '' ? 'Ekspor' : $judul;
    }

    private static function xml(string $teks): string
    {
        // Buang karakter yang dilarang XML 1.0 dan ganti byte UTF-8 rusak,
        // supaya satu teks kotor tidak membuat seluruh berkas corrupt.
        $teks = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{FFFE}\x{FFFF}]/u', '', $teks) ?? $teks;
        return htmlspecialchars($teks, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
