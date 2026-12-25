<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Fitur tambahan 10 Des sore: ekspor rekap, API publik, linimasa pesanan,
 * digest mingguan, PWA, validasi katalog, dan perintah gemini:tes.
 */
class FiturBaruTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_api_publik_membuka_katalog_tanpa_data_rahasia(): void
    {
        $this->getJson('/api/v1/toko')->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertSee('KicksHub Semarang');
        $this->getJson('/api/v1/toko/kickshub-semarang')->assertOk()
            ->assertSee('Sepatu Runner X')
            ->assertDontSee('floor_price')->assertDontSee('cost_price');
        $produk = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        // Respons satu produk tidak boleh memuat harga lantai (200000) maupun modal (165000).
        $this->getJson('/api/v1/produk/' . $produk->id)->assertOk()
            ->assertJsonPath('data.harga', 250000)
            ->assertJsonPath('data.bisa_nego', true)
            ->assertDontSee('200000')->assertDontSee('165000')
            // Stok hanya status kasar, angka persis tidak dibuka.
            ->assertJsonPath('data.status_stok', 'tersedia')
            ->assertJsonMissingPath('data.stok')
            ->assertHeader('cache-control', 'max-age=60, public');
        // Produk stok kritis tampil menipis, bukan angka.
        $kyo = Product::where('name', 'Sepatu Kanvas Kyo')->firstOrFail();
        $this->getJson('/api/v1/produk/' . $kyo->id)->assertOk()
            ->assertJsonPath('data.status_stok', 'menipis');
        // Pagination daftar toko dan produk.
        $this->getJson('/api/v1/toko?per_page=2&page=2')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('meta.total_pages', 2);
        $this->getJson('/api/v1/toko/kickshub-semarang?per_page=3')->assertOk()
            ->assertJsonCount(3, 'data.produk')
            ->assertJsonPath('data.meta_produk.total', 8);
        $this->getJson('/api/v1/toko/toko-hantu')->assertNotFound();
        // Halaman dokumentasi publik tampil.
        $this->get('/developers')->assertOk()->assertSee('API Publik LapakPilot');
    }

    public function test_api_pagination_dibatasi_50_dan_respons_di_cache_60_detik(): void
    {
        $this->getJson('/api/v1/toko?per_page=500')->assertOk()
            ->assertJsonPath('meta.per_page', 50)
            ->assertHeader('cache-control', 'max-age=60, public');
        $this->getJson('/api/v1/toko/kickshub-semarang?per_page=500')->assertOk()
            ->assertJsonPath('data.meta_produk.per_page', 50);

        $produk = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $this->getJson('/api/v1/produk/' . $produk->id)->assertOk()
            ->assertJsonPath('data.harga', 250000)
            ->assertJsonPath('data.status_stok', 'tersedia');
        // Perubahan sesudah respons pertama belum tampil selama cache 60 detik berlaku.
        $produk->update(['price' => 240000, 'stock' => 0]);
        $this->getJson('/api/v1/produk/' . $produk->id)->assertOk()
            ->assertJsonPath('data.harga', 250000)
            ->assertJsonPath('data.status_stok', 'tersedia')
            ->assertJsonMissingPath('data.stok');
        \Illuminate\Support\Facades\Cache::forget('api:produk:' . $produk->id);
        $this->getJson('/api/v1/produk/' . $produk->id)->assertOk()
            ->assertJsonPath('data.harga', 240000)
            ->assertJsonPath('data.status_stok', 'habis')
            ->assertJsonMissingPath('data.stok');
    }

    public function test_ekspor_rekap_csv_dan_pdf_milik_penjual(): void
    {
        $this->sebagaiPenjualDemo();
        $csv = $this->get('/rekap/ekspor.csv')->assertOk();
        $csv->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $isi = $csv->getContent();
        $this->assertStringContainsString('Sepatu', $isi);
        $this->assertStringContainsString('Harga Final (Rp)', $isi);
        $pdf = $this->get('/rekap/ekspor.pdf')->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        // Tamu tidak bisa mengekspor.
        $this->post('/keluar');
        $this->get('/rekap/ekspor.csv')->assertRedirect('/konsol/login');
    }

    public function test_digest_mingguan_terbentuk_dari_data_nyata(): void
    {
        $this->sebagaiPenjualDemo();
        // Angka harapan dihitung dari jendela minggu berjalan yang sama dengan layanan digest.
        $mulai = now()->startOfWeek(\Illuminate\Support\Carbon::MONDAY)->startOfDay();
        $harapan = Order::where('store_id', Store::firstOrFail()->id)->where('created_at', '>=', $mulai);
        $jumlah = (clone $harapan)->count();
        $omzet = (int) (clone $harapan)->sum('final_price');
        $this->assertGreaterThan(0, $jumlah);
        $this->post('/digest/buat')->assertRedirect();
        $this->get('/rekap-optimasi?tab=ringkasan')->assertOk()
            ->assertSee('Digest mingguan')
            ->assertSee('KicksHub Semarang')
            ->assertSee('mencatat ' . $jumlah . ' pesanan');
        $digest = \App\Models\WeeklyDigest::firstOrFail();
        $this->assertSame($jumlah, $digest->orders_count);
        $this->assertSame($omzet, (int) $digest->revenue);
        // Digest toko lain tidak bocor ke konsol ini.
        $this->assertSame(Store::firstOrFail()->id, $digest->store_id);
    }

    public function test_linimasa_pesanan_tampil_di_sisi_pembeli_dan_penjual(): void
    {
        $this->actingAs(\App\Models\User::where('email', 'pembeli@contoh.id')->firstOrFail());
        $order = Order::where('buyer_name', 'Rani')->where('status', 'done')->firstOrFail();
        $this->get('/toko/pesanan?nama=Rani')->assertOk()
            ->assertSee('Berikutnya:', false)
            ->assertSee('Selesai');
        $this->sebagaiPenjualDemo();
        // Daftar penjual kartu ringkas, linimasa penuh di detail geser kanan.
        $this->get('/pesanan')->assertOk()->assertSee('Progres pesanan', false);
        $pesananToko = Order::where('store_id', Store::firstOrFail()->id)->latest('id')->firstOrFail();
        $this->get('/pesanan/' . $pesananToko->id . '/detail')->assertOk()->assertSee('Linimasa status pesanan', false);
        $this->assertSame('Selesai', \App\Support\StatusPesanan::label('done'));
        $this->assertSame(4, \App\Support\StatusPesanan::indeks('done'));
        $this->assertSame(-1, \App\Support\StatusPesanan::indeks('cancelled'));
        $this->assertNotNull($order);
    }

    public function test_pwa_manifest_service_worker_dan_offline(): void
    {
        $this->get('/offline')->assertOk()->assertSee('Koneksimu terputus');
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);
        $this->assertSame('LapakPilot', $manifest['short_name']);
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('icons/icon-512.png'));
        $this->get('/')->assertOk()->assertSee('manifest.json')->assertSee('sw.js');
    }

    public function test_validasi_katalog_pesan_indonesia_dan_nama_ganda_ditolak(): void
    {
        $this->sebagaiPenjualDemo();
        // Harga lantai di atas harga jual: pesan ramah, bukan halaman error mentah.
        $this->post('/katalog', [
            'name' => 'Produk Uji', 'price' => 50000, 'floor_price' => 90000, 'stock' => 5,
        ])->assertSessionHasErrors('floor_price');
        // Nama ganda dalam satu toko ditolak karena agen mencocokkan dari nama.
        $this->post('/katalog', [
            'name' => 'Sepatu Runner X', 'price' => 50000, 'stock' => 5,
        ])->assertSessionHasErrors('name');
        // Harga di bawah minimum dan stok negatif ditolak.
        $this->post('/katalog', [
            'name' => 'Produk Uji', 'price' => 500, 'stock' => -1,
        ])->assertSessionHasErrors(['price', 'stock']);
        // Produk sah tetap bisa dibuat.
        $this->post('/katalog', [
            'name' => 'Produk Uji', 'price' => 50000, 'floor_price' => 40000, 'stock' => 5, 'negotiable' => '1',
        ])->assertRedirect('/katalog');
        $this->assertNotNull(Product::where('name', 'Produk Uji')->first());
    }

    public function test_perintah_gemini_tes_tanpa_kunci_dan_dengan_kunci_palsu_api(): void
    {
        config(['services.gemini.key' => null]);
        $this->artisan('gemini:tes')->assertFailed();
        config(['services.gemini.key' => 'kunci-uji']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [[
                    'functionCall' => ['name' => 'ambil_keputusan', 'args' => ['intent' => 'negotiate', 'offer' => 180000]],
                ]]]]],
            ], 200),
        ]);
        $this->artisan('gemini:tes')->assertSuccessful();
    }

    public function test_keadaan_kosong_seragam_di_konsol(): void
    {
        // Penjual baru tanpa produk melihat keadaan kosong katalog yang jelas.
        $this->post('/toko/daftar', [
            'name' => 'Sari', 'email' => 'sari@contoh.id', 'phone' => '081200009999',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ]);
        $this->post('/buka-toko', ['store_name' => 'Toko Sari', 'city' => 'Solo']);
        $this->get('/katalog')->assertOk()->assertSee('Katalogmu masih kosong');
        $this->get('/persetujuan')->assertOk()->assertSee('Tidak ada yang menunggu');
        $user = User::where('email', 'sari@contoh.id')->firstOrFail();
        $this->assertSame('seller', $user->role);
    }
}
