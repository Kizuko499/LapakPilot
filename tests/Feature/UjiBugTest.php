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

/** Uji regresi dari sesi berburu bug: pagar jam kerja, produk nonaktif, transisi status, sapuan rute. */
class UjiBugTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->sebagaiPenjualDemo();
    }

    public function test_di_luar_jam_kerja_agen_tidak_memproses(): void
    {
        $tokoUji = Store::first()->load('guardrail');
        $tokoUji->update(['agent_open_time' => '13:00', 'agent_close_time' => '14:00']); // jam uji dibekukan 12:00
        $setelanUji = \App\Support\BatasanNara::dariToko($tokoUji);
        $setelanUji['mode_jam'] = 'batas'; $setelanUji['jam_mulai'] = '13:00'; $setelanUji['jam_selesai'] = '14:00';
        $tokoUji->guardrail->update(['nara_limits' => $setelanUji]);
        $conv = Conversation::create(['store_id' => Store::first()->id, 'buyer_name' => 'Rani',
            'product_id' => Product::where('name', 'Sepatu Runner X')->first()->id, 'status' => 'agent']);
        $balasan = app(\App\Services\Agent\AgentService::class)->handle($conv, '180000 bisa?');
        $this->assertStringContainsString('di luar jam kerja', $balasan->body);
        $this->assertDatabaseHas('agent_logs', ['action' => 'guard:di_luar_jam_kerja']);
        $this->assertSame(66, Order::where('store_id', $conv->store_id)->count());
    }

    public function test_tawaran_tepat_di_lantai_diterima(): void
    {
        $sepatu = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $r = app(\App\Services\Agent\Tools\HitungTawaran::class)
            ->hitung($sepatu, Store::first()->guardrail, 200000, 1, null);
        $this->assertSame('accept', $r['decision']);
        $this->assertSame(200000, $r['agent_price']);
    }

    public function test_produk_nonaktif_tidak_bisa_masuk_keranjang_atau_checkout(): void
    {
        $this->actingAs(User::where('email', 'pembeli@contoh.id')->firstOrFail());
        $sepatu = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        session(['cart' => [$sepatu->id => 1]]);
        $sepatu->update(['is_active' => false]);
        $this->post('/toko/keranjang/' . $sepatu->id);
        $this->assertSame([$sepatu->id => 1], session('cart')); // tidak bertambah
        $this->get('/toko/keranjang')->assertOk()->assertSee('masih kosong'); // item nonaktif tersaring
        $this->post('/toko/checkout', ['buyer_name' => 'Rani', 'alamat' => 'Jl. X', 'tujuan' => 'semarang', 'metode' => 'cod']);
        $this->assertSame(66, Order::where('store_id', $sepatu->store_id)->count());
    }

    public function test_status_pesanan_tidak_bisa_melompat(): void
    {
        $order = Order::where('status', 'created')->firstOrFail();
        $this->post('/pesanan/' . $order->id . '/status', ['status' => 'done']);
        $this->assertSame('created', $order->fresh()->status);
        $this->post('/pesanan/' . $order->id . '/status', ['status' => 'paid']);
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_chat_tanpa_produk_tidak_error(): void
    {
        $this->actingAs(User::where('email', 'pembeli@contoh.id')->firstOrFail());
        $this->post('/toko/chat', ['buyer_name' => 'Rani', 'pesan_awal' => 'Halo, ada sepatu lari?'])
            ->assertRedirect();
        $conv = Conversation::where('buyer_name', 'Rani')->latest('id')->firstOrFail();
        // Agen memang memasangkan produk yang dikenali dari pesan ke percakapan (AgentService baris 78).
        $this->assertSame('Sepatu Runner X', $conv->product->name);
        $this->get('/toko/chat/' . $conv->id)->assertOk();
        $this->post('/toko/chat/' . $conv->id . '/pesan', ['body' => 'Yang paling murah apa?'])->assertRedirect();
        $this->assertTrue($conv->messages()->where('sender', 'agent')->exists());
    }

    public function test_nama_pembeli_terescape_di_kotak_masuk(): void
    {
        Conversation::create(['store_id' => Store::first()->id, 'buyer_name' => '<script>alert(1)</script>', 'status' => 'agent']);
        $this->get('/kotak-masuk')->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_sapuan_semua_halaman_utama_200(): void
    {
        $conv = Conversation::create(['store_id' => Store::first()->id, 'user_id' => auth()->id(), 'buyer_name' => 'Rani', 'status' => 'agent']);
        $produk = Product::firstOrFail();
        foreach (['/', '/kotak-masuk', '/kotak-masuk/' . $conv->id, '/persetujuan', '/katalog', '/katalog/baru',
            '/katalog/' . $produk->id . '/ubah', '/margin', '/pagar', '/rekap-optimasi', '/cara-pakai', '/pesanan', '/pemasok',
            '/pemasok/baru', '/konsol', '/toko/produk/' . $produk->id] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (['/toko/chat/' . $conv->id, '/toko/keranjang', '/toko/pesanan', '/toko/notifikasi', '/toko/akun'] as $url) {
            $this->get($url)->assertRedirect('/konsol');
        }
    }
}
