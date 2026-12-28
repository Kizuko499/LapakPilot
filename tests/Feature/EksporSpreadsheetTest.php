<?php
namespace Tests\Feature;
use App\Models\Kupon;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Support\EksporSpreadsheet;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Ekspor XLSX utama dan CSV cadangan untuk WPS HP, Excel, dan Sheets. */
class EksporSpreadsheetTest extends TestCase
{
    use RefreshDatabase;
    private User $pemilik;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }

    /** Baca satu bagian XML dari berkas XLSX hasil unduhan. */
    private function bagianXlsx(string $isi, string $nama): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'lp-test-xlsx-');
        file_put_contents($tmp, $isi);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmp) === true, 'XLSX harus zip OOXML yang sah');
        $hasil = $zip->getFromName($nama);
        $zip->close();
        unlink($tmp);
        $this->assertNotFalse($hasil, "Bagian $nama harus ada di XLSX");
        return $hasil;
    }

    public function test_semua_ekspor_xlsx_dan_csv_terunduh_dengan_nama_dan_tipe_benar(): void
    {
        Kupon::create(['store_id' => $this->pemilik->store_id, 'kode' => 'HEMAT10', 'jenis' => 'persen',
            'persen' => 10, 'aktif' => true, 'status' => 'aktif']);
        $produk = Product::where('store_id', $this->pemilik->store_id)->firstOrFail();
        Review::create(['product_id' => $produk->id, 'buyer_name' => 'Pengulas Uji', 'rating' => 5,
            'body' => 'Bagus sekali, bahannya nyaman.']);
        foreach (['rekap', 'pesanan', 'katalog', 'kupon', 'ulasan'] as $halaman) {
            $xlsx = $this->actingAs($this->pemilik)->get("/$halaman/ekspor.xlsx")->assertOk();
            $this->assertStringContainsString('spreadsheetml.sheet', $xlsx->headers->get('Content-Type'));
            $this->assertStringContainsString('.xlsx"', $xlsx->headers->get('Content-Disposition'));
            $this->assertStringStartsWith("PK\x03\x04", $xlsx->getContent());
            $csv = $this->get("/$halaman/ekspor.csv")->assertOk();
            $this->assertStringContainsString('text/csv', $csv->headers->get('Content-Type'));
            $isi = $csv->getContent();
            $this->assertStringStartsWith("\xEF\xBB\xBF", $isi, "CSV $halaman wajib BOM UTF-8");
            $this->assertStringNotContainsString('sep=', $isi, "CSV $halaman tidak boleh ada baris sep=");
            $baris = array_values(array_filter(preg_split('/\r\n/', trim($isi))));
            $kepala = str_getcsv(ltrim($baris[0], "\xEF\xBB\xBF"), ';');
            $this->assertGreaterThan(3, count($kepala), "Kepala CSV $halaman harus terpisah kolom");
            foreach ($baris as $b) {
                $this->assertCount(count($kepala), str_getcsv($b, ';'),
                    "Semua baris CSV $halaman harus sama jumlah kolomnya: $b");
            }
        }
        // Isi kupon dan ulasan benar-benar ikut.
        $this->assertStringContainsString('HEMAT10', $this->get('/kupon/ekspor.csv')->getContent());
        $this->assertStringContainsString('Pengulas Uji', $this->get('/ulasan/ekspor.csv')->getContent());
        // Tamu tidak bisa mengekspor.
        $this->post('/keluar');
        $this->get('/kupon/ekspor.xlsx')->assertRedirect('/konsol/login');
        $this->get('/rekap/ekspor.xlsx')->assertRedirect('/konsol/login');
    }

    public function test_xlsx_rekap_header_beku_filter_lebar_dan_tipe_sel(): void
    {
        $isi = $this->actingAs($this->pemilik)->get('/rekap/ekspor.xlsx')->assertOk()->getContent();
        $sheet = $this->bagianXlsx($isi, 'xl/worksheets/sheet1.xml');
        $styles = $this->bagianXlsx($isi, 'xl/styles.xml');
        $workbook = $this->bagianXlsx($isi, 'xl/workbook.xml');
        $this->assertStringContainsString('state="frozen"', $sheet);
        $this->assertStringContainsString('<autoFilter ref="A1:I', $sheet);
        $this->assertStringContainsString('customWidth="1"', $sheet);
        $this->assertStringContainsString('Rekap Keseluruhan', $workbook);
        $this->assertStringContainsString('&quot;Rp&quot;#,##0', $styles);
        $this->assertStringContainsString('dd/mm/yyyy', $styles);
        // Harga final numerik (bukan teks Rp...), tanggal serial numerik.
        $this->assertMatchesRegularExpression('/<c r="G2" s="8"><v>\d+<\/v><\/c>/', $sheet);
        $this->assertMatchesRegularExpression('/<c r="A2" s="12"><v>\d+(\.\d+)?<\/v><\/c>/', $sheet);
        $this->assertStringNotContainsString('<f>', $sheet, 'Tidak boleh ada rumus di ekspor');
    }

    public function test_xlsx_urutan_elemen_sesuai_skema_ooxml_agar_excel_tidak_menyatakan_corrupt(): void
    {
        // Regresi 28 Des 2026: definedNames sebelum sheets dan
        // pageSetup/pageMargins/printOptions tertukar membuat Excel
        // menyatakan rekap penjualan corrupt, walau LibreOffice membuka.
        $isi = EksporSpreadsheet::buatXlsx("Rekap Toko's Penjualan",
            [['label' => 'Tanggal', 'jenis' => 'tanggal'], ['label' => 'Produk', 'jenis' => 'teks'],
             ['label' => 'Harga Final (Rp)', 'jenis' => 'rp']],
            [['2026-12-28', 'Sepatu Runner X', 250000]],
            [null, 'Total', 250000]);
        $workbook = $this->bagianXlsx($isi, 'xl/workbook.xml');
        $sheet = $this->bagianXlsx($isi, 'xl/worksheets/sheet1.xml');
        $this->assertLessThan(strpos($workbook, '<definedNames>'), strpos($workbook, '<sheets>'),
            'sheets wajib sebelum definedNames (CT_Workbook)');
        $this->assertStringContainsString("'Rekap Toko''s Penjualan'!\$1:\$1", $workbook,
            'Apostrof judul sheet wajib digandakan di definedName');
        $this->assertLessThan(strpos($sheet, '<pageMargins'), strpos($sheet, '<printOptions'),
            'printOptions wajib sebelum pageMargins (CT_Worksheet)');
        $this->assertLessThan(strpos($sheet, '<pageSetup'), strpos($sheet, '<pageMargins'),
            'pageMargins wajib sebelum pageSetup (CT_Worksheet)');
        foreach (['xl/workbook.xml', 'xl/worksheets/sheet1.xml', 'xl/styles.xml',
                  '[Content_Types].xml', '_rels/.rels', 'xl/_rels/workbook.xml.rels'] as $bagian) {
            $xml = $this->bagianXlsx($isi, $bagian);
            $this->assertNotFalse(simplexml_load_string($xml), "$bagian wajib XML sah");
        }
        // Kolom kosong dan judul hanya apostrof tidak menghasilkan ref rusak.
        $kosong = EksporSpreadsheet::buatXlsx("'''", [], []);
        $this->assertStringContainsString('name="Ekspor"', $this->bagianXlsx($kosong, 'xl/workbook.xml'));
        $this->assertStringContainsString('<dimension ref="A1:A1"/>',
            $this->bagianXlsx($kosong, 'xl/worksheets/sheet1.xml'));
    }

    public function test_xlsx_kupon_persen_dan_rupiah_numerik(): void
    {
        Kupon::create(['store_id' => $this->pemilik->store_id, 'kode' => 'PERSEN25', 'jenis' => 'persen',
            'persen' => 25, 'nominal' => 0, 'maks_potongan' => 50000, 'aktif' => true, 'status' => 'aktif',
            'berlaku_sampai' => now()->addDays(7)]);
        $isi = $this->actingAs($this->pemilik)->get('/kupon/ekspor.xlsx')->assertOk()->getContent();
        $sheet = $this->bagianXlsx($isi, 'xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('PERSEN25', $sheet);
        $this->assertMatchesRegularExpression('/<c r="C2" s="10"><v>0\.25<\/v><\/c>/', $sheet);
        $this->assertMatchesRegularExpression('/<c r="E2" s="8"><v>50000<\/v><\/c>/', $sheet);
        $csv = $this->get('/kupon/ekspor.csv')->getContent();
        $this->assertStringContainsString('Diskon (%)', $csv);
        $this->assertMatchesRegularExpression('/PERSEN25;[^;]*;25;/', $csv);
    }

    public function test_teks_rumus_disanitasi_di_xlsx_dan_csv(): void
    {
        Product::create(['store_id' => $this->pemilik->store_id, 'name' => '=SUM(A1:A9) Jahat',
            'price' => 100000, 'stock' => 5, 'is_active' => true]);
        $csv = $this->actingAs($this->pemilik)->get('/katalog/ekspor.csv')->assertOk()->getContent();
        $this->assertStringContainsString("'=SUM(A1:A9) Jahat", $csv);
        $this->assertStringNotContainsString("\n=SUM", $csv);
        $sheet = $this->bagianXlsx($this->get('/katalog/ekspor.xlsx')->getContent(),
            'xl/worksheets/sheet1.xml');
        $this->assertStringContainsString("&apos;=SUM(A1:A9) Jahat", $sheet);
        $this->assertStringNotContainsString('<f>', $sheet);
        $this->assertSame("'@x", EksporSpreadsheet::amanTeks('@x'));
        $this->assertSame("'-2+3", EksporSpreadsheet::amanTeks('-2+3'));
        $this->assertSame('Sepatu', EksporSpreadsheet::amanTeks('Sepatu'));
    }

    public function test_tombol_excel_utama_dan_csv_cadangan_di_semua_halaman(): void
    {
        foreach (['/rekap-optimasi', '/pesanan', '/katalog', '/kupon', '/ulasan'] as $halaman) {
            $this->actingAs($this->pemilik)->get($halaman)->assertOk()
                ->assertSee($halaman === '/rekap-optimasi' ? '<span>Excel</span>' : 'Ekspor Excel (XLSX)', false)
                ->assertSee($halaman === '/rekap-optimasi' ? '<span>CSV</span>' : 'CSV cadangan', false)
                // Ekspor rekap tetap di alamat lama /rekap/ekspor walau menunya gabungan.
                ->assertSee(($halaman === '/rekap-optimasi' ? '/rekap' : $halaman) . '/ekspor.xlsx', false)
                ->assertSee(($halaman === '/rekap-optimasi' ? '/rekap' : $halaman) . '/ekspor.csv', false);
        }
    }

    public function test_bulk_katalog_ekspor_terpilih_xlsx_dan_csv(): void
    {
        $produk = Product::where('store_id', $this->pemilik->store_id)->firstOrFail();
        $xlsx = $this->actingAs($this->pemilik)->post('/katalog/bulk',
            ['ids' => [$produk->id], 'aksi' => 'ekspor'])->assertOk();
        $this->assertStringContainsString('katalog-terpilih.xlsx', $xlsx->headers->get('Content-Disposition'));
        $this->assertStringStartsWith("PK\x03\x04", $xlsx->getContent());
        $csv = $this->post('/katalog/bulk', ['ids' => [$produk->id], 'aksi' => 'ekspor-csv'])->assertOk();
        $this->assertStringContainsString('katalog-terpilih.csv', $csv->headers->get('Content-Disposition'));
        $this->assertStringContainsString($produk->name, $csv->getContent());
    }

    public function test_csv_katalog_tetap_bisa_diimpor_dan_template_bom(): void
    {
        $template = $this->actingAs($this->pemilik)->get('/katalog/template-impor.csv')->assertOk()->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF" . 'nama;kategori;deskripsi;harga_jual', $template);
        $ekspor = $this->get('/katalog/ekspor.csv')->getContent();
        $kepala = str_getcsv(trim(explode("\r\n", $ekspor)[0], "\xEF\xBB\xBF"), ';');
        $this->assertSame(['nama', 'kategori', 'deskripsi', 'harga_jual', 'harga_lantai',
            'harga_modal', 'stok', 'bisa_nego', 'aktif', 'berat_gram'], $kepala);
    }

    public function test_csv_locale_indonesia_titik_koma_desimal_tanggal_dan_teks_aman(): void
    {
        $csv = EksporSpreadsheet::buatCsv(
            [['label' => 'Tanggal', 'jenis' => 'tanggal'], ['label' => 'Jam', 'jenis' => 'jam'],
             ['label' => 'Produk', 'jenis' => 'teks'], ['label' => 'Harga Final (Rp)', 'jenis' => 'rp'],
             ['label' => 'Konversi (%)', 'jenis' => 'persen'], ['label' => 'Rata-rata', 'jenis' => 'desimal']],
            [['2026-12-26', '01:37', 'Sepatu; Runner, X', 200000, 12.5, 4.75],
             ['2026-12-22', '19:02', '=SUM(A1:A9)', 500000, 0, 0]]);
        $this->assertStringStartsWith("\xEF\xBB\xBF" . 'Tanggal;Jam;Produk;Harga Final (Rp);Konversi (%);Rata-rata', $csv);
        $this->assertStringContainsString('26/12/2026;01:37;"Sepatu; Runner, X";200000;12,5;4,75', $csv);
        $this->assertStringContainsString("'=SUM(A1:A9)", $csv);
        $baris = array_values(array_filter(preg_split('/\r\n/', trim($csv))));
        foreach ($baris as $b) $this->assertCount(6, str_getcsv(ltrim($b, "\xEF\xBB\xBF"), ';'));
        $mentah = EksporSpreadsheet::buatCsvBaris([['Tanggal', 'Jam'], ['26/12/2026', '01:37']]);
        $this->assertStringStartsWith("\xEF\xBB\xBF" . "Tanggal;Jam\r\n26/12/2026;01:37", $mentah);
    }
}
