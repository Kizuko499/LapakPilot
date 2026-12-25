<?php
namespace App\Support;

use App\Models\AgenBerkas;
use App\Models\Order;
use App\Models\Store;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Agen membuat berkas dari data toko sendiri di server.
 * Format: Excel (XLSX), Word (DOCX), PDF, CSV, Markdown.
 * Angka selalu dihitung server, tidak pernah dari Gemini.
 * Berkas disimpan di disk lokal, diunduh lewat token hash berkedaluwarsa
 * 7 hari, dan hanya pemilik toko yang sama yang bisa mengunduhnya.
 * Perintah eksplisit pemilik di chat adalah persetujuannya; berkas tidak
 * pernah dikirim keluar (email atau Drive) dari jalur ini.
 */
class BerkasAgen {
    public const FORMAT = [
        'xlsx' => 'Excel', 'docx' => 'Word', 'pdf' => 'PDF',
        'csv' => 'CSV', 'md' => 'Markdown',
    ];
    public const MIME = [
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'pdf' => 'application/pdf',
        'csv' => 'text/csv; charset=UTF-8',
        'md' => 'text/markdown; charset=UTF-8',
    ];

    /** Format yang diminta bila pesan memang menyuruh membuat berkas, selain itu null. */
    public static function deteksi(string $pesan): ?string {
        // Toleran typo umum: berua, ringkasann, exel, xls, pdff, wordd.
        $normal = strtr(strtolower($pesan), [
            'berua' => 'berupa', 'ringkasann' => 'ringkasan', 'ringkassan' => 'ringkasan',
            'exel' => 'excel', 'excell' => 'excel', 'pdff' => 'pdf', 'wordd' => 'word',
            'buattin' => 'buatin', 'buatinn' => 'buatin', 'buatkann' => 'buatkan',
        ]);
        $p = ' ' . preg_replace('/[^a-z0-9]+/', ' ', $normal) . ' ';
        $p = preg_replace('/\bxls\b/', 'xlsx', $p);
        $format = match (true) {
            (bool) preg_match('/\b(excel|xlsx|spreadsheet)(nya)?\b/', $p) => 'xlsx',
            (bool) preg_match('/\b(word|docx)(nya)?\b/', $p) => 'docx',
            (bool) preg_match('/\bpdf(nya)?\b/', $p) => 'pdf',
            (bool) preg_match('/\bcsv(nya)?\b/', $p) => 'csv',
            (bool) preg_match('/\b(markdown|md)(nya)?\b/', $p) => 'md',
            default => null,
        };
        if ($format === null) return null;
        if (preg_match('/\b(apa itu|jelaskan|pengertian|bedanya|kenapa|bagaimana cara membuka)\b/', $p)
            && ! preg_match('/\b(buatin|buatkan|bikinin|bikin|buat|ekspor|export|unduh|download|jadikan|kasih|minta|tolong)\b/', $p)) {
            return null;
        }
        $maksudBuat = preg_match('/\b(buatin|buatkan|bikinin|bikin|buat|ekspor|export|unduh|download|jadikan|kasih|minta|tolong|file|berkas|dokumen|laporan|ringkasan|ringkas|rekap)\b/', $p);
        $topikToko = preg_match('/\b(laba|omzet|modal|stok|katalog|pesanan|order|terlaris|penjualan|keuangan|inventaris)\b/', $p);
        if (! $maksudBuat && ! $topikToko) return null;
        if (preg_match('/\b(toko lain|semua toko|password|token|api key|harga lantai|database|bobol|hack)\b/', $p)) {
            return null;
        }
        return $format;
    }

    /** Perintah membuat berkas yang belum menyebut format atau topik dengan jelas. */
    public static function perintahBerkasBelumJelas(string $pesan): bool {
        $p = ' ' . preg_replace('/[^a-z0-9]+/', ' ', strtolower($pesan)) . ' ';
        return (bool) preg_match('/^\s*(tolong\s+)?(buatin|buatkan|bikinin|bikin|buat|kasih|minta)\b/', trim($p))
            && self::deteksi($pesan) === null
            && ! preg_match('/\b(laba|omzet|modal|stok|pesanan|terlaris|ringkas|ringkasan|rekap|catatan|produk|kupon|ulasan)\b/', $p);
    }

    private static function rp(int $n): string { return 'Rp' . number_format($n, 0, ',', '.'); }

    /** Dataset server: judul, kpi, kolom berjenis, baris, total, catatan. */
    public static function dataset(Store $store, string $pesan): array {
        $p = strtolower($pesan);
        $sejak = now()->subDays(30); $label = '30 hari terakhir';
        if (str_contains($p, 'hari ini')) { $sejak = now()->startOfDay(); $label = 'hari ini'; }
        elseif (str_contains($p, 'minggu')) { $sejak = now()->subDays(7); $label = '7 hari terakhir'; }
        elseif (str_contains($p, 'setahun') || str_contains($p, 'tahun')) { $sejak = now()->subYear(); $label = 'setahun terakhir'; }
        elseif (str_contains($p, 'bulan')) { $sejak = now()->subDays(30); $label = '30 hari terakhir'; }

        if (preg_match('/stok|katalog|inventaris/', $p)) {
            $produk = $store->products()->where('is_active', true)->orderBy('stock')->get();
            return [
                'judul' => 'Stok dan Katalog ' . $store->name,
                'subjudul' => 'Per ' . now()->translatedFormat('d F Y H:i') . ' WIB, data server toko sendiri',
                'kpi' => [['Produk aktif', (string) $produk->count()],
                    ['Stok kritis (3 ke bawah)', (string) $produk->where('stock', '<=', 3)->count()],
                    ['Total stok', number_format((int) $produk->sum('stock'), 0, ',', '.') . ' pcs']],
                'kolom' => [['label' => 'Produk', 'jenis' => 'teks'], ['label' => 'Kategori', 'jenis' => 'teks'],
                    ['label' => 'Harga (Rp)', 'jenis' => 'rp'], ['label' => 'Stok', 'jenis' => 'angka'],
                    ['label' => 'Terjual', 'jenis' => 'angka'], ['label' => 'Status', 'jenis' => 'teks']],
                'baris' => $produk->map(fn ($x) => [$x->name, $x->category ?? '-', (int) $x->price,
                    (int) $x->stock, (int) $x->sold_count, $x->stock <= 0 ? 'Habis' : ($x->stock <= 3 ? 'Menipis' : 'Aman')])->all(),
                'total' => null,
                'catatan' => 'Harga lantai tidak pernah dimasukkan ke berkas. Status menipis berarti stok 3 pcs ke bawah.',
            ];
        }

        if (preg_match('/terlaris|paling laku/', $p)) {
            $produk = $store->products()->where('is_active', true)->orderByDesc('sold_count')->limit(20)->get();
            return [
                'judul' => 'Produk Terlaris ' . $store->name,
                'subjudul' => 'Per ' . now()->translatedFormat('d F Y H:i') . ' WIB, data server toko sendiri',
                'kpi' => [['Produk ditampilkan', (string) $produk->count()],
                    ['Total terjual', number_format((int) $produk->sum('sold_count'), 0, ',', '.')]],
                'kolom' => [['label' => 'Produk', 'jenis' => 'teks'], ['label' => 'Terjual', 'jenis' => 'angka'],
                    ['label' => 'Harga (Rp)', 'jenis' => 'rp'], ['label' => 'Stok', 'jenis' => 'angka']],
                'baris' => $produk->map(fn ($x) => [$x->name, (int) $x->sold_count, (int) $x->price, (int) $x->stock])->all(),
                'total' => null,
                'catatan' => 'Urutan dari jumlah terjual terbanyak di katalog toko sendiri.',
            ];
        }

        if (preg_match('/pesanan|order/', $p) && ! preg_match('/laba|omzet|modal/', $p)) {
            $batasBaris = 5000;
            $totalPesanan = Order::where('store_id', $store->id)
                ->where('created_at', '>=', $sejak)->count();
            $orders = Order::with('product')->where('store_id', $store->id)
                ->where('created_at', '>=', $sejak)->orderByDesc('created_at')->limit($batasBaris)->get();
            $terpotong = $totalPesanan > $orders->count();
            $status = ['created' => 'Menunggu bayar', 'paid' => 'Dibayar', 'packed' => 'Dikemas',
                'shipped' => 'Dikirim', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan',
                'waiting_approval' => 'Menunggu persetujuan'];
            return [
                'judul' => 'Pesanan ' . $store->name . ' ' . $label,
                'subjudul' => 'Per ' . now()->translatedFormat('d F Y H:i') . ' WIB, tanpa nama dan alamat pembeli',
                'kpi' => [['Pesanan ditampilkan', (string) $orders->count()],
                    ['Total pesanan periode', (string) $totalPesanan],
                    ['Omzet sah', self::rp((int) $orders->filter(fn ($o) => StatusPesanan::omzetSah($o->status))->sum('final_price'))],
                    ['Perlu diproses', (string) $orders->whereIn('status', ['created', 'paid'])->count()]],
                'kolom' => [['label' => 'No Pesanan', 'jenis' => 'teks'], ['label' => 'Tanggal', 'jenis' => 'tanggal_jam'],
                    ['label' => 'Produk', 'jenis' => 'teks'], ['label' => 'Qty', 'jenis' => 'angka'],
                    ['label' => 'Harga Final (Rp)', 'jenis' => 'rp'], ['label' => 'Status', 'jenis' => 'teks'],
                    ['label' => 'Sumber', 'jenis' => 'teks']],
                'baris' => $orders->map(fn ($o) => ['#' . $o->id, $o->created_at, $o->product->name ?? '-',
                    (int) $o->qty, (int) $o->final_price, $status[$o->status] ?? $o->status,
                    $o->source === 'agent' ? 'Agen' : 'Manual'])->all(),
                'total' => ['TOTAL OMZET SAH', '', '', (int) $orders->filter(fn ($o) => StatusPesanan::omzetSah($o->status))->sum('qty'),
                    (int) $orders->filter(fn ($o) => StatusPesanan::omzetSah($o->status))->sum('final_price'), '', ''],
                'catatan' => 'Nama, alamat, dan kontak pembeli sengaja tidak dimasukkan demi privasi. '
                    . StatusPesanan::KETERANGAN_OMZET_SAH
                    . ($terpotong ? ' Berkas ini terpotong: menampilkan ' . number_format($orders->count(), 0, ',', '.')
                        . ' pesanan terbaru dari ' . number_format($totalPesanan, 0, ',', '.')
                        . ' pesanan periode ini. Persempit periode untuk melihat sisanya.' : ''),
            ];
        }

        // Bawaan: ringkasan laba, omzet, dan modal per produk.
        $orders = Order::with('product')->where('store_id', $store->id)
            ->where('created_at', '>=', $sejak)->whereIn('status', StatusPesanan::OMZET_SAH)->get();
        $perProduk = [];
        foreach ($orders as $o) {
            $nama = $o->product->name ?? 'Produk terhapus';
            $perProduk[$nama] ??= ['qty' => 0, 'omzet' => 0, 'modal' => 0];
            $perProduk[$nama]['qty'] += (int) $o->qty;
            $perProduk[$nama]['omzet'] += (int) $o->final_price;
            $perProduk[$nama]['modal'] += RekapPenjual::modalPesanan($o);
        }
        uasort($perProduk, fn ($a, $b) => $b['omzet'] <=> $a['omzet']);
        $omzet = (int) $orders->sum('final_price');
        $modal = (int) collect($perProduk)->sum('modal');
        $laba = $omzet - $modal;
        $margin = $omzet > 0 ? round($laba / $omzet * 100, 1) : 0;
        return [
            'judul' => 'Ringkasan Laba, Omzet, dan Modal ' . $store->name,
            'subjudul' => 'Periode ' . $label . ', dibuat ' . now()->translatedFormat('d F Y H:i') . ' WIB dari data server',
            'kpi' => [['Omzet sah', self::rp($omzet)], ['Modal barang (estimasi)', self::rp($modal)],
                ['Estimasi laba kotor', self::rp($laba)], ['Estimasi margin kotor', number_format($margin, 1, ',', '.') . '%'],
                ['Pesanan sah', (string) $orders->count()]],
            'kolom' => [['label' => 'Produk', 'jenis' => 'teks'], ['label' => 'Qty Terjual', 'jenis' => 'angka'],
                ['label' => 'Omzet sah (Rp)', 'jenis' => 'rp'], ['label' => 'Modal estimasi (Rp)', 'jenis' => 'rp'],
                ['label' => 'Estimasi Laba Kotor (Rp)', 'jenis' => 'rp']],
            'baris' => collect($perProduk)->map(fn ($v, $nama) => [$nama, $v['qty'], $v['omzet'], $v['modal'],
                $v['omzet'] - $v['modal']])->values()->all(),
            'total' => ['TOTAL', (int) collect($perProduk)->sum('qty'), $omzet, $modal, $laba],
            'catatan' => StatusPesanan::KETERANGAN_OMZET_SAH
                . ' Modal memakai snapshot modal pesanan bila tersedia, selain itu harga modal katalog saat ini sehingga laba berlabel estimasi. Estimasi laba kotor belum dikurangi biaya platform, ongkir, dan operasional.',
        ];
    }

    /** Isi berkas sesuai format, dari dataset yang sama agar angka konsisten. */
    public static function isi(Store $store, array $data, string $format): string {
        return match ($format) {
            'xlsx' => EksporSpreadsheet::buatXlsx($data['judul'], $data['kolom'], $data['baris'], $data['total']),
            'csv' => EksporSpreadsheet::buatCsv($data['kolom'], $data['baris'], $data['total']),
            'md' => self::markdown($store, $data),
            'docx' => self::docx($store, $data),
            'pdf' => \Barryvdh\DomPDF\Facade\Pdf::loadView('agen.berkas-pdf',
                ['store' => $store, 'data' => $data])->setPaper('a4',
                count($data['kolom']) > 6 ? 'landscape' : 'portrait')->output(),
            default => throw new \InvalidArgumentException('Format tidak dikenal'),
        };
    }

    private static function selTampil($nilai, string $jenis): string {
        if ($nilai === null || $nilai === '') return '';
        return match ($jenis) {
            'rp' => is_numeric($nilai) ? self::rp((int) $nilai) : (string) $nilai,
            'angka' => is_numeric($nilai) ? number_format((float) $nilai, 0, ',', '.') : (string) $nilai,
            'tanggal_jam' => $nilai instanceof \DateTimeInterface
                ? \Carbon\Carbon::instance(\DateTime::createFromInterface($nilai))->translatedFormat('d M Y H:i')
                : (string) $nilai,
            default => (string) $nilai,
        };
    }

    private static function markdown(Store $store, array $data): string {
        $esc = fn ($v) => str_replace(['|', "\n"], ['\\|', ' '], (string) $v);
        $md = '# ' . $data['judul'] . "\n\n" . $data['subjudul'] . "\n\n## Ringkasan\n\n";
        foreach ($data['kpi'] as [$label, $nilai]) $md .= '- **' . $label . ':** ' . $nilai . "\n";
        $md .= "\n## Rincian\n\n| " . implode(' | ', array_map(fn ($k) => $esc($k['label']), $data['kolom'])) . " |\n";
        $md .= '|' . str_repeat(' --- |', count($data['kolom'])) . "\n";
        $tulis = function (array $baris, bool $tebal = false) use ($data, $esc) {
            $sel = [];
            foreach ($data['kolom'] as $i => $k) {
                $v = $esc(self::selTampil($baris[$i] ?? null, $k['jenis']));
                $sel[] = $tebal && $v !== '' ? '**' . $v . '**' : $v;
            }
            return '| ' . implode(' | ', $sel) . " |\n";
        };
        foreach ($data['baris'] as $b) $md .= $tulis(array_values($b));
        if ($data['total']) $md .= $tulis(array_values($data['total']), true);
        if ($data['baris'] === []) $md .= "\nBelum ada data pada periode ini.\n";
        return $md . "\n" . $data['catatan'] . "\n\nAngka dihitung server LapakPilot dari data toko sendiri.\n";
    }

    /** DOCX asli (OOXML ditulis langsung, tanpa paket tambahan). */
    private static function docx(Store $store, array $data): string {
        $x = fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $par = fn (string $teks, string $gaya = '', int $ukuran = 22, bool $tebal = false, string $warna = '1E293B') =>
            '<w:p>' . ($gaya ? '<w:pPr><w:pStyle w:val="' . $gaya . '"/></w:pPr>' : '')
            . '<w:r><w:rPr>' . ($tebal ? '<w:b/>' : '') . '<w:color w:val="' . $warna . '"/>'
            . '<w:sz w:val="' . $ukuran . '"/></w:rPr><w:t xml:space="preserve">' . $x($teks) . '</w:t></w:r></w:p>';

        $isi = $par($data['judul'], 'Title', 36, true, '172554')
            . $par($data['subjudul'], '', 20, false, '64748B')
            . $par('Ringkasan', 'Heading1', 28, true, '1E40AF');
        foreach ($data['kpi'] as [$label, $nilai]) {
            $isi .= $par($label . ': ' . $nilai, 'ListBullet', 22);
        }
        $isi .= $par('Rincian', 'Heading1', 28, true, '1E40AF');

        $selXml = function (string $teks, bool $kepala = false, bool $total = false) use ($x) {
            $arsir = $kepala ? '<w:shd w:fill="172554"/>' : ($total ? '<w:shd w:fill="DBEAFE"/>' : '');
            $warna = $kepala ? 'FFFFFF' : '1E293B';
            return '<w:tc><w:tcPr>' . $arsir . '<w:tcMar><w:top w:w="60" w:type="dxa"/>'
                . '<w:bottom w:w="60" w:type="dxa"/><w:left w:w="100" w:type="dxa"/>'
                . '<w:right w:w="100" w:type="dxa"/></w:tcMar></w:tcPr>'
                . '<w:p><w:r><w:rPr>' . ($kepala || $total ? '<w:b/>' : '')
                . '<w:color w:val="' . $warna . '"/><w:sz w:val="20"/></w:rPr>'
                . '<w:t xml:space="preserve">' . $x($teks) . '</w:t></w:r></w:p></w:tc>';
        };
        $tabel = '<w:tbl><w:tblPr><w:tblW w:w="0" w:type="auto"/>'
            . '<w:tblBorders>' . str_repeat('<w:top w:val="single" w:sz="4" w:color="E2E8F0"/>', 0)
            . '<w:top w:val="single" w:sz="4" w:color="E2E8F0"/><w:left w:val="single" w:sz="4" w:color="E2E8F0"/>'
            . '<w:bottom w:val="single" w:sz="4" w:color="E2E8F0"/><w:right w:val="single" w:sz="4" w:color="E2E8F0"/>'
            . '<w:insideH w:val="single" w:sz="4" w:color="E2E8F0"/><w:insideV w:val="single" w:sz="4" w:color="E2E8F0"/>'
            . '</w:tblBorders></w:tblPr><w:tr>';
        foreach ($data['kolom'] as $k) $tabel .= $selXml($k['label'], true);
        $tabel .= '</w:tr>';
        $barisXml = function (array $baris, bool $total = false) use ($data, $selXml) {
            $tr = '<w:tr>';
            foreach ($data['kolom'] as $i => $k) {
                $tr .= $selXml(self::selTampil($baris[$i] ?? null, $k['jenis']), false, $total);
            }
            return $tr . '</w:tr>';
        };
        foreach ($data['baris'] as $b) $tabel .= $barisXml(array_values($b));
        if ($data['total']) $tabel .= $barisXml(array_values($data['total']), true);
        $tabel .= '</w:tbl>';
        if ($data['baris'] === []) $isi .= $par('Belum ada data pada periode ini.');
        $isi .= $tabel . $par($data['catatan'], '', 18, false, '64748B')
            . $par('Angka dihitung server LapakPilot dari data toko sendiri.', '', 18, false, '64748B');

        $dokumen = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            . $isi
            . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/>'
            . '<w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134"/></w:sectPr>'
            . '</w:body></w:document>';
        $gaya = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/>'
            . '<w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri"/><w:sz w:val="22"/></w:rPr></w:style>'
            . '<w:style w:type="paragraph" w:styleId="Title"><w:name w:val="Title"/><w:basedOn w:val="Normal"/></w:style>'
            . '<w:style w:type="paragraph" w:styleId="Heading1"><w:name w:val="heading 1"/><w:basedOn w:val="Normal"/></w:style>'
            . '<w:style w:type="paragraph" w:styleId="ListBullet"><w:name w:val="List Bullet"/><w:basedOn w:val="Normal"/></w:style>'
            . '</w:styles>';
        $berkas = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
                . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
                . '</Relationships>',
            'word/_rels/document.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                . '</Relationships>',
            'word/document.xml' => $dokumen,
            'word/styles.xml' => $gaya,
        ];
        $tmp = tempnam(sys_get_temp_dir(), 'lp-docx-');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        foreach ($berkas as $nama => $v) $zip->addFromString($nama, $v);
        $zip->close();
        $hasil = file_get_contents($tmp);
        unlink($tmp);
        return $hasil;
    }

    /**
     * Buat berkas, simpan, dan kembalikan kartu unduhan untuk chat.
     * Token lama disimpan sebagai hash, kartu baru memakai URL bertanda tangan.
     */
    public static function buat(Store $store, string $pesan, string $format, string $sumber): array {
        self::bersihkanKedaluwarsa($store);
        $data = self::dataset($store, $pesan);
        $isi = self::isi($store, $data, $format);
        $namaPendek = implode('-', array_slice(explode('-', Str::slug($data['judul'])), 0, 4));
        $nama = $namaPendek . '-' . now()->format('Ymd-His') . '.' . $format;
        $path = 'agen-berkas/' . $store->id . '/' . Str::random(24) . '.' . $format;
        Storage::disk('local')->put($path, $isi);
        $token = Str::random(48);
        $berkas = AgenBerkas::create([
            'store_id' => $store->id, 'user_id' => auth()->id(),
            'judul' => $data['judul'], 'nama' => $nama, 'format' => $format,
            'path' => $path, 'ukuran' => strlen($isi), 'sumber' => $sumber,
            'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(7),
        ]);
        return self::kartu($berkas) + ['ringkasan' => collect($data['kpi'])
            ->map(fn ($k) => $k[0] . ' ' . $k[1])->implode(', ')];
    }

    public static function kartu(AgenBerkas $berkas, ?string $token = null): array {
        return [
            'id' => $berkas->id, 'judul' => $berkas->judul, 'nama' => $berkas->nama,
            'format' => $berkas->format, 'format_label' => self::FORMAT[$berkas->format] ?? strtoupper($berkas->format),
            'ukuran' => $berkas->ukuranLabel(),
            'url' => $berkas->kedaluwarsa() ? null : self::urlUnduh($berkas),
            'berlaku_sampai' => $berkas->expires_at->translatedFormat('d M Y'),
            'dibuat' => $berkas->created_at->translatedFormat('d M Y H:i'),
            'sumber' => $berkas->sumber,
        ];
    }

    /**
     * URL unduhan bertanda tangan HMAC server.
     * Sengaja tidak memakai signed route Laravel yang mengikat host dan skema,
     * karena di belakang proxy Kosting host internal berbeda dari host publik
     * sehingga tautan sah ditolak 403. Tanda ini hanya mengikat id berkas,
     * toko, dan waktu kedaluwarsa, tetap diperiksa kepemilikan toko saat unduh.
     */
    public static function urlUnduh(AgenBerkas $berkas): string {
        $expires = $berkas->expires_at->timestamp;
        return url('/agen/berkas/unduh/' . $berkas->id) . '?expires=' . $expires
            . '&signature=' . self::tanda($berkas, $expires);
    }

    public static function tandaSah(AgenBerkas $berkas, mixed $expires, mixed $signature): bool {
        if (! is_numeric($expires) || ! is_string($signature) || $signature === '') {
            return false;
        }
        if ((int) $expires < now()->timestamp || (int) $expires !== $berkas->expires_at->timestamp) {
            return false;
        }
        return self::tandaCocok($berkas, $expires, $signature);
    }

    public static function tandaCocok(AgenBerkas $berkas, mixed $expires, mixed $signature): bool {
        return is_numeric($expires) && is_string($signature)
            && hash_equals(self::tanda($berkas, (int) $expires), $signature);
    }

    private static function tanda(AgenBerkas $berkas, int $expires): string {
        return hash_hmac('sha256', $berkas->id . '|' . $berkas->store_id . '|' . $expires, (string) config('app.key'));
    }

    /** Riwayat berkas toko sendiri. URL bertanda tangan berlaku sampai expires_at, bukan sesi. */
    public static function riwayat(Store $store, int $batas = 8): array {
        return AgenBerkas::where('store_id', $store->id)->where('expires_at', '>', now())
            ->latest()->limit($batas)->get()
            ->map(fn ($b) => self::kartu($b))->all();
    }

    public static function bersihkanKedaluwarsa(Store $store): void {
        AgenBerkas::where('store_id', $store->id)->where('expires_at', '<=', now())->get()
            ->each(function (AgenBerkas $b) {
                Storage::disk('local')->delete($b->path);
                $b->delete();
            });
    }
}
