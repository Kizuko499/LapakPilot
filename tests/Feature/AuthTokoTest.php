<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sistem akun penjual dan pembeli sesuai master prompt:
 * konsol terkunci untuk penjual, pembeli punya profil lengkap,
 * riwayat terikat user_id, dan pembeli bisa membuka toko.
 */
class AuthTokoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function dataPembeli(array $timpa = []): array
    {
        return $timpa + [
            'name' => 'Budi Santoso',
            'email' => 'budi@contoh.id',
            'phone' => '081298765432',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ];
    }

    public function test_tamu_ditendang_dari_konsol_ke_masuk_penjual(): void
    {
        foreach (['/konsol', '/pagar', '/katalog', '/persetujuan', '/rekap'] as $url) {
            $this->get($url)->assertRedirect('/konsol/login');
        }
        $this->get('/konsol/login')->assertOk()->assertSee('Masuk Penjual')->assertSee('Masuk sebagai Demo Pemilik');
        // Etalase tetap terbuka untuk tamu.
        $this->get('/')->assertOk()->assertSee('GadgetKita');
        $this->get('/toko/masuk')->assertOk()->assertSee('Masuk Pembeli');
        $this->get('/toko/daftar')->assertOk()->assertSee('Daftar Pembeli');
    }

    public function test_daftar_penjual_dari_konsol_sampai_buka_toko_dan_server_multi_worker(): void
    {
        $this->get('/konsol')->assertRedirect('/konsol/login');
        $this->get('/toko/daftar?peran=penjual')->assertOk()->assertSee('Daftar Penjual')->assertSee('Daftar dan Buka Toko');
        $this->post('/toko/daftar', $this->dataPembeli(['peran' => 'penjual']))->assertRedirect('/buka-toko');
        $this->get('/buka-toko')->assertOk()->assertSee('Buka Toko');
        $this->post('/buka-toko', ['store_name' => 'Toko Penjual Baru', 'city' => 'Rembang'])->assertRedirect('/konsol');
        $this->get('/konsol')->assertOk()->assertSee('Toko Penjual Baru');
        $entrypoint = file_get_contents(base_path('docker-entrypoint.sh'));
        $this->assertStringContainsString('PHP_CLI_SERVER_WORKERS', $entrypoint);
        $this->assertStringContainsString('config:cache', $entrypoint);
        $this->assertStringContainsString('route:cache', $entrypoint);
        $this->assertStringContainsString('view:cache', $entrypoint);
    }

    public function test_demo_pemilik_satu_klik_dan_masuk_manual(): void
    {
        $this->post('/konsol/login/demo')->assertRedirect('/konsol');
        $this->get('/konsol')->assertOk()->assertSee('KicksHub Semarang')->assertSee('Rp13.613.000');
        $this->post('/keluar')->assertRedirect('/');
        // Masuk manual dengan kredensial akun demo hasil seeder.
        $this->post('/konsol/login', ['email' => 'pemilik@berkahsneakers.id', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post('/konsol/login', ['email' => 'pemilik@berkahsneakers.id', 'password' => 'password'])->assertRedirect('/konsol');
        // Kredensial pembeli ditolak di pintu penjual.
        $this->post('/keluar');
        $this->post('/konsol/login', ['email' => 'pembeli@contoh.id', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_pembeli_tidak_bisa_membuka_konsol(): void
    {
        $this->sebagaiPembeliDemo();
        $this->get('/konsol')->assertRedirect('/konsol/login');
        $this->get('/pagar')->assertRedirect('/konsol/login');
    }

    public function test_pembeli_daftar_profil_dan_masuk_pakai_whatsapp(): void
    {
        $this->post('/toko/daftar', $this->dataPembeli())->assertRedirect('/');
        $user = User::where('email', 'budi@contoh.id')->firstOrFail();
        $this->assertSame('buyer', $user->role);
        $this->assertNull($user->store_id);
        $this->assertSame(4, Store::count());
        // Profil lengkap disimpan dari halaman akun.
        $this->post('/toko/akun/profil', [
            'name' => 'Budi Santoso', 'phone' => '081298765432', 'city' => 'Bandung',
            'address' => 'Jl. Asia Afrika No. 5, Bandung',
        ])->assertRedirect();
        $user->refresh();
        $this->assertSame('Bandung', $user->city);
        $this->assertSame('Jl. Asia Afrika No. 5, Bandung', $user->address);
        $this->get('/toko/akun')->assertOk()->assertSee('Bandung')->assertSee('Buka Toko');
        // Keluar, lalu masuk lagi memakai nomor WhatsApp.
        $this->post('/keluar');
        $this->post('/toko/masuk', ['identitas' => '081298765432', 'password' => 'rahasia123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->post('/keluar');
        $this->post('/toko/masuk', ['identitas' => 'budi@contoh.id', 'password' => 'salah'])->assertSessionHasErrors('identitas');
        // Email ganda dan kata sandi pendek ditolak.
        $this->post('/toko/daftar', $this->dataPembeli())->assertSessionHasErrors('email');
        $this->post('/toko/daftar', $this->dataPembeli(['email' => 'lain@contoh.id', 'password' => 'abc', 'password_confirmation' => 'abc']))
            ->assertSessionHasErrors('password');
    }

    public function test_demo_pembeli_melihat_riwayat_rani(): void
    {
        $this->post('/toko/masuk/demo')->assertRedirect('/');
        $this->get('/toko/akun')->assertOk()->assertSee('Rani')->assertSee('Semarang');
        $rani = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->assertGreaterThan(0, Order::where('user_id', $rani->id)->count());
        $this->get('/toko/pesanan')->assertOk()->assertSee('KicksHub Semarang');
    }

    public function test_buka_toko_mengubah_pembeli_jadi_penjual_terisolasi(): void
    {
        $this->post('/toko/daftar', $this->dataPembeli());
        $this->get('/buka-toko')->assertOk()->assertSee('Buka Toko');
        $this->post('/buka-toko', [
            'store_name' => 'Toko Budi', 'city' => 'Bandung', 'category' => 'Fashion',
            'shipping_local_fee' => 9000, 'shipping_outside_fee' => 18000,
        ])->assertRedirect('/konsol');
        $user = User::where('email', 'budi@contoh.id')->firstOrFail();
        $this->assertSame('seller', $user->role);
        $toko = Store::where('name', 'Toko Budi')->firstOrFail();
        $this->assertNotNull($toko->guardrail);
        $this->assertSame('Fashion', $toko->category);
        $this->get('/konsol')->assertOk()->assertSee('Toko Budi')->assertDontSee('Rp13.613.000');
        // Data toko lain tidak bisa disentuh.
        $produkAsing = Product::where('store_id', Store::firstOrFail()->id)->firstOrFail();
        $this->get('/katalog/' . $produkAsing->id . '/ubah')->assertNotFound();
        // Tamu tidak bisa membuka toko.
        $this->post('/keluar');
        $this->get('/buka-toko')->assertRedirect('/toko/masuk');
    }

    public function test_checkout_pembeli_terikat_akun_dan_ongkir_otomatis(): void
    {
        $this->sebagaiPembeliDemo(); // Rani, kota Semarang
        $produk = Product::where('name', 'Sepatu Court Putih')->firstOrFail();
        $this->post('/toko/keranjang/' . $produk->id);
        $this->get('/toko/checkout')->assertOk()->assertSee('otomatis dari kotamu')->assertSee('Rani');
        $this->post('/toko/checkout', [
            'buyer_name' => 'Rani', 'alamat' => 'Jl. Kenanga No. 8, Semarang', 'metode' => 'cod',
        ])->assertRedirect('/toko/pesanan?nama=Rani');
        $order = Order::where('product_id', $produk->id)->where('source', 'human')->latest('id')->firstOrFail();
        $rani = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->assertSame($rani->id, $order->user_id);
    }

    public function test_chat_pembeli_terikat_akun_dan_terdaftar_di_akun(): void
    {
        $this->sebagaiPembeliDemo();
        $produk = Product::where('name', 'TWS Earbuds Pro')->firstOrFail();
        $this->post('/toko/chat', ['buyer_name' => 'Rani', 'product_id' => $produk->id, 'pesan_awal' => 'Stok masih ada?']);
        $conv = Conversation::where('product_id', $produk->id)->latest('id')->firstOrFail();
        $rani = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->assertSame($rani->id, $conv->user_id);
        $this->assertSame($produk->store_id, $conv->store_id);
        $this->get('/toko/akun')->assertOk()->assertSee('Chat Nego Aktif')->assertSee('GadgetKita');
    }

    public function test_reset_demo_hanya_penjual_demo_dan_data_penjual_lain_aman(): void
    {
        config(['app.allow_demo_reset' => true]);
        // Tamu tidak bisa lagi memicu reset, konsol terkunci.
        $this->post('/demo/reset')->assertRedirect('/konsol/login');
        // Penjual terdaftar (bukan demo) ditolak halus dan datanya utuh.
        $this->post('/toko/daftar', $this->dataPembeli());
        $this->post('/buka-toko', ['store_name' => 'Toko Budi', 'city' => 'Bandung']);
        $this->post('/demo/reset')->assertRedirect('/cara-pakai');
        $this->assertNotNull(Store::where('name', 'Toko Budi')->first());
        $this->assertSame(5, Store::count());
    }
}
