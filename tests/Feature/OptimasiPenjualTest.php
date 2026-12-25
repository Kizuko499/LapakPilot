<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\IzinStafToko;
use App\Models\Kupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OptimasiPenjualTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function pemilik(): User
    {
        return User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }

    private function pembeli(): User
    {
        return User::where('email', 'pembeli@contoh.id')->firstOrFail();
    }

    private function produk(array $ubah = []): Product
    {
        return Product::create(array_merge([
            'store_id' => $this->pemilik()->store_id,
            'name' => 'Produk Optimasi ' . uniqid(),
            'price' => 200000, 'cost_price' => 100000, 'floor_price' => 150000,
            'stock' => 5, 'negotiable' => true, 'is_active' => true,
        ], $ubah));
    }

    private function tokoLain(): Store
    {
        return Store::create(['name' => 'Toko Lain Optimasi', 'slug' => 'toko-lain-optimasi-' . uniqid()]);
    }

    public function test_halaman_terpadu_hanya_data_toko_aktif_dan_tamu_ditolak(): void
    {
        $lain = $this->tokoLain();
        $asing = Product::create(['store_id' => $lain->id, 'name' => 'Produk Asing Rahasia Optimasi',
            'price' => 100000, 'cost_price' => 90000, 'stock' => 0, 'is_active' => true]);
        Order::create(['store_id' => $lain->id, 'product_id' => $asing->id, 'buyer_name' => 'Pembeli Asing Optimasi',
            'qty' => 1, 'final_price' => 100000, 'source' => 'human', 'status' => 'paid',
            'shipping_address' => 'Alamat Asing Optimasi']);
        $this->produk(['name' => 'Produk Harga Berisiko', 'price' => 140000,
            'cost_price' => 130000, 'floor_price' => 123456, 'stock' => 2]);

        $this->get('/optimasi')->assertRedirect('/konsol/login');
        $this->actingAs($this->pembeli())->get('/optimasi')->assertRedirect('/konsol/login');

        config(['services.gemini.key' => null]);
        $this->actingAs($this->pemilik())->get('/rekap-optimasi?tab=tugas')->assertOk()
            ->assertSee('Pusat tugas hari ini')
            ->assertSee('Impor CSV atau XLSX dengan pratinjau')
            ->assertSee('Pesanan cepat prioritas')
            ->assertSee('Skor dihitung dari riwayat pembeli')
            ->assertSee('Angka toko ada di tab rekap')
            ->assertSee('Checklist onboarding toko')
            ->assertSee('Kunci Gemini belum diisi')
            ->assertSee('dashboard Kosting')
            ->assertSee('mesin lokal')
            ->assertDontSee('Produk Asing Rahasia Optimasi')
            ->assertDontSee('Pembeli Asing Optimasi')
            ->assertDontSee('Alamat Asing Optimasi')
            ->assertDontSee('123.456');
    }

    public function test_impor_csv_pratinjau_error_per_baris_lalu_terapkan_valid_saja(): void
    {
        $ada = $this->produk(['name' => 'Sudah Ada Impor']);
        $csv = implode("\n", [
            'nama,kategori,deskripsi,harga_jual,harga_lantai,harga_modal,stok,bisa_nego,aktif',
            'Produk Impor Valid,Olahraga,Deskripsi valid,150000,120000,90000,10,ya,ya',
            'Sudah Ada Impor,Olahraga,Duplikat,150000,120000,90000,10,ya,ya',
            'Produk Harga Salah,Olahraga,Harga kecil,500,,300,10,tidak,ya',
            'Produk Nego Tanpa Batas,Olahraga,Tanpa batas,150000,,90000,10,ya,ya',
        ]);
        $berkas = UploadedFile::fake()->createWithContent('impor.csv', $csv);

        $this->actingAs($this->pemilik())->post('/optimasi/impor/pratinjau', ['berkas' => $berkas])
            ->assertRedirect('/rekap-optimasi?tab=tugas#impor');
        $this->assertDatabaseMissing('products', ['name' => 'Produk Impor Valid']);

        $this->actingAs($this->pemilik())->get('/rekap-optimasi?tab=tugas')->assertOk()
            ->assertSee('1 baris valid, 3 baris bermasalah')
            ->assertSee('Baris 3')
            ->assertSee('nama sudah ada')
            ->assertSee('Baris 4')
            ->assertSee('harga_jual harus angka bulat minimal 1000')
            ->assertSee('Baris 5')
            ->assertSee('bisa_nego ya wajib mengisi harga_lantai');

        $token = session('optimasi_impor')['token'];
        $this->actingAs($this->pemilik())->post('/optimasi/impor/terapkan', ['token' => $token])
            ->assertRedirect('/rekap-optimasi?tab=tugas#impor');
        $this->assertDatabaseHas('products', ['name' => 'Produk Impor Valid',
            'store_id' => $this->pemilik()->store_id, 'price' => 150000, 'stock' => 10]);
        $this->assertDatabaseMissing('products', ['name' => 'Produk Harga Salah']);
        $this->assertSame(1, Product::where('name', 'Sudah Ada Impor')->count());
        $this->assertNotNull($ada);
    }

    public function test_impor_xlsx_pratinjau_dan_terapkan(): void
    {
        $path = $this->buatXlsxUji();
        $berkas = new UploadedFile($path, 'impor.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($this->pemilik())->post('/optimasi/impor/pratinjau', ['berkas' => $berkas])
            ->assertRedirect('/rekap-optimasi?tab=tugas#impor');
        $this->actingAs($this->pemilik())->get('/rekap-optimasi?tab=tugas')->assertOk()
            ->assertSee('Produk Dari Excel')
            ->assertSee('1 baris valid, 1 baris bermasalah')
            ->assertSee('stok harus angka bulat tidak negatif');

        $token = session('optimasi_impor')['token'];
        $this->actingAs($this->pemilik())->post('/optimasi/impor/terapkan', ['token' => $token]);
        $this->assertDatabaseHas('products', ['name' => 'Produk Dari Excel', 'price' => 175000, 'stock' => 7]);
        @unlink($path);
    }

    private function buatXlsxUji(): string
    {
        $strings = ['nama', 'kategori', 'deskripsi', 'harga_jual', 'harga_lantai', 'harga_modal',
            'stok', 'bisa_nego', 'aktif', 'Produk Dari Excel', 'Fashion', 'Dari berkas Excel',
            'ya', 'Produk Excel Salah'];
        $shared = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="20" uniqueCount="'
            . count($strings) . '">'
            . collect($strings)->map(fn ($s) => '<si><t>' . e($s) . '</t></si>')->implode('')
            . '</sst>';
        $selTeks = fn (string $ref, int $idx) => '<c r="' . $ref . '" t="s"><v>' . $idx . '</v></c>';
        $selAngka = fn (string $ref, $nilai) => '<c r="' . $ref . '"><v>' . $nilai . '</v></c>';
        $kepala = collect(range(0, 8))->map(fn ($i) => $selTeks(chr(65 + $i) . '1', $i))->implode('');
        $baris2 = $selTeks('A2', 9) . $selTeks('B2', 10) . $selTeks('C2', 11)
            . $selAngka('D2', 175000) . $selAngka('E2', 140000) . $selAngka('F2', 100000)
            . $selAngka('G2', 7) . $selTeks('H2', 12) . $selTeks('I2', 12);
        $baris3 = $selTeks('A3', 13) . $selTeks('B3', 10) . $selTeks('C3', 11)
            . $selAngka('D3', 175000) . $selAngka('E3', 140000) . $selAngka('F3', 100000)
            . $selAngka('G3', -2) . $selTeks('H3', 12) . $selTeks('I3', 12);
        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            . '<row r="1">' . $kepala . '</row><row r="2">' . $baris2 . '</row><row r="3">' . $baris3 . '</row>'
            . '</sheetData></worksheet>';
        $path = tempnam(sys_get_temp_dir(), 'optimasi-xlsx-') . '.xlsx';
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>');
        $zip->addFromString('xl/sharedStrings.xml', $shared);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();
        return $path;
    }

    public function test_alamat_unduh_terbatas_toko_dan_kupon_penyelamat_draft_margin_aman(): void
    {
        $produk = $this->produk();
        $order = Order::create(['store_id' => $this->pemilik()->store_id, 'product_id' => $produk->id,
            'buyer_name' => 'Pembeli Alamat', 'qty' => 2, 'final_price' => 400000,
            'source' => 'human', 'status' => 'paid', 'shipping_address' => 'Jl. Alamat Sendiri 1']);
        $lain = $this->tokoLain();
        $produkLain = Product::create(['store_id' => $lain->id, 'name' => 'Produk Lain Alamat',
            'price' => 100000, 'stock' => 1, 'is_active' => true]);
        $orderLain = Order::create(['store_id' => $lain->id, 'product_id' => $produkLain->id,
            'buyer_name' => 'Pembeli Lain Alamat', 'qty' => 1, 'final_price' => 100000,
            'source' => 'human', 'status' => 'paid', 'shipping_address' => 'Jl. Alamat Asing 9']);

        $respon = $this->actingAs($this->pemilik())
            ->post('/optimasi/alamat', ['ids' => [$order->id, $orderLain->id]]);
        $respon->assertOk()->assertSee('Jl. Alamat Sendiri 1', false)
            ->assertDontSee('Jl. Alamat Asing 9', false);
        $this->assertStringContainsString('attachment', $respon->headers->get('Content-Disposition'));

        $chat = Conversation::create(['store_id' => $this->pemilik()->store_id,
            'user_id' => $this->pembeli()->id, 'product_id' => $produk->id,
            'buyer_name' => 'Pembeli Nego', 'channel' => 'web', 'status' => 'waiting_human']);
        $this->assertSame(0, Kupon::where('store_id', $this->pemilik()->store_id)
            ->where('sumber', 'optimasi')->count());
        $this->actingAs($this->pemilik())->post('/optimasi/kupon-penyelamat/' . $chat->id)
            ->assertRedirect();
        $kupon = Kupon::where('store_id', $this->pemilik()->store_id)->where('sumber', 'optimasi')->firstOrFail();
        $this->assertFalse((bool) $kupon->aktif);
        $this->assertSame('draft', $kupon->status);
        $this->assertSame(20, (int) $kupon->persen);
        $this->assertSame(1, (int) $kupon->kuota_total);
        // Harga sesudah kupon tetap di atas batas aman internal produk uji.
        $this->assertGreaterThanOrEqual(150000, (int) round($produk->price * (100 - $kupon->persen) / 100));

        $chatLain = Conversation::create(['store_id' => $lain->id, 'product_id' => $produkLain->id,
            'buyer_name' => 'Nego Asing', 'channel' => 'web', 'status' => 'waiting_human']);
        $this->actingAs($this->pemilik())->post('/optimasi/kupon-penyelamat/' . $chatLain->id)
            ->assertNotFound();

        $produkTipis = $this->produk(['name' => 'Produk Margin Tipis', 'price' => 100000,
            'cost_price' => 95000, 'floor_price' => 90000]);
        $chatTipis = Conversation::create(['store_id' => $this->pemilik()->store_id,
            'product_id' => $produkTipis->id, 'buyer_name' => 'Nego Tipis',
            'channel' => 'web', 'status' => 'waiting_human']);
        $sebelum = Kupon::count();
        $this->actingAs($this->pemilik())->post('/optimasi/kupon-penyelamat/' . $chatTipis->id)
            ->assertSessionHas('gagal');
        $this->assertSame($sebelum, Kupon::count());
    }

    public function test_sesi_lain_dicabut_backup_aman_dan_staf_idor(): void
    {
        $pemilik = $this->pemilik();
        DB::table('sessions')->insert([
            ['id' => 'sesi-lama-optimasi', 'user_id' => $pemilik->id, 'ip_address' => '127.0.0.1',
                'user_agent' => 'Android', 'payload' => '', 'last_activity' => time()],
            ['id' => 'sesi-orang-lain', 'user_id' => $this->pembeli()->id, 'ip_address' => '127.0.0.2',
                'user_agent' => 'Windows', 'payload' => '', 'last_activity' => time()],
        ]);
        $this->actingAs($pemilik)->post('/optimasi/sesi/cabut-lain', ['konfirmasi' => 1])
            ->assertSessionHas('sukses');
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-lama-optimasi']);
        $this->assertDatabaseHas('sessions', ['id' => 'sesi-orang-lain']);

        $lain = $this->tokoLain();
        Product::create(['store_id' => $lain->id, 'name' => 'Produk Backup Asing',
            'price' => 100000, 'stock' => 1, 'is_active' => true]);
        config(['services.gemini.key' => 'kunci-uji-tidak-boleh-tampil']);
        $backup = $this->actingAs($pemilik)->get('/optimasi/backup.json');
        $backup->assertOk()->assertDontSee('Produk Backup Asing', false)
            ->assertDontSee('kunci-uji-tidak-boleh-tampil', false)
            ->assertDontSee('password', false);
        $this->assertStringContainsString('backup-toko-', $backup->headers->get('Content-Disposition'));

        $this->actingAs($pemilik)->post('/optimasi/staf', [
            'email' => 'gudang@contoh.id', 'peran' => 'katalog', 'izin' => ['katalog'],
        ])->assertSessionHas('sukses');
        $staf = IzinStafToko::where('store_id', $pemilik->store_id)->firstOrFail();
        $this->assertSame(['katalog'], $staf->izin);
        $this->actingAs($pemilik)->post('/optimasi/staf/' . $staf->id . '/cabut');
        $this->assertFalse((bool) $staf->fresh()->aktif);

        $stafLain = IzinStafToko::create(['store_id' => $lain->id, 'email' => 'asing@contoh.id',
            'peran' => 'admin', 'izin' => ['pesanan'], 'aktif' => true]);
        $this->actingAs($pemilik)->post('/optimasi/staf/' . $stafLain->id . '/cabut')->assertNotFound();
        $this->actingAs($pemilik)->post('/optimasi/staf/' . $stafLain->id . '/hapus')->assertNotFound();
        $this->actingAs($pemilik)->post('/optimasi/staf/' . $staf->id . '/hapus');
        $this->assertDatabaseMissing('izin_staf_toko', ['id' => $staf->id]);
    }

    public function test_pantauan_checkout_dan_failed_jobs_bahasa_manusia(): void
    {
        $produk = $this->produk();
        Order::create(['store_id' => $this->pemilik()->store_id, 'product_id' => $produk->id,
            'buyer_name' => 'Checkout Lambat', 'qty' => 1, 'final_price' => 200000,
            'source' => 'human', 'status' => 'created',
            'deal_checkout_at' => now()->subDays(2), 'status_diubah_pada' => now()->subDays(2)]);
        DB::table('failed_jobs')->insert([
            'uuid' => (string) \Illuminate\Support\Str::uuid(), 'connection' => 'database',
            'queue' => 'default', 'payload' => '{}',
            'exception' => 'RuntimeException: Connection timed out to secret-host',
            'failed_at' => now(),
        ]);

        $this->actingAs($this->pemilik())->get('/rekap-optimasi?tab=tugas')->assertOk()
            ->assertSee('checkout lambat')
            ->assertSee('pekerjaan antrean gagal')
            ->assertSee('Layanan tujuan terlalu lama menjawab')
            ->assertDontSee('secret-host');
    }
}
