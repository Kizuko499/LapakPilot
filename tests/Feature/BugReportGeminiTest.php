<?php
namespace Tests\Feature;

use App\Models\Approval;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\Agent\AgentService;
use App\Services\Agent\Tools\BuatPesanan;
use App\Support\DealKedaluwarsa;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Verifikasi 6 dugaan laporan bug Gemini 20 Des 2026. */
class BugReportGeminiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function runner(): Product
    {
        return Product::where('name', 'Sepatu Runner X')->firstOrFail();
    }

    // 1. Deal sesudah eskalasi tidak boleh memakai harga lantai.
    public function test_deal_sesudah_eskalasi_tidak_memakai_harga_lantai(): void
    {
        $sepatu = $this->runner();
        $conv = Conversation::create(['store_id' => $sepatu->store_id, 'buyer_name' => 'Rani',
            'product_id' => $sepatu->id, 'status' => 'agent']);
        $agen = app(AgentService::class);
        foreach (['180000 bisa?', '185000 bisa?', '190000 bisa?', '195000 bisa?'] as $tawar) {
            $agen->handle($conv, $tawar);
        }
        $eskalasi = $conv->messages()->where('sender', 'agent')->get()
            ->last(fn ($m) => ($m->meta['decision'] ?? null) === 'escalate');
        $this->assertNotNull($eskalasi, 'ronde keempat harus eskalasi');
        $this->assertArrayNotHasKey('agent_price', $eskalasi->meta ?? [],
            'meta eskalasi tidak boleh menyimpan harga lantai');
        $sebelum = Order::where('conversation_id', $conv->id)->count();
        $agen->handle($conv, 'deal');
        $baru = Order::where('conversation_id', $conv->id)->orderBy('id')->get()->skip($sebelum);
        foreach ($baru as $o) {
            $this->assertGreaterThan(200000, $o->final_price,
                'deal sesudah eskalasi tidak boleh jadi pesanan di harga lantai 200000');
        }
    }

    // 2. Payload persetujuan tidak boleh menyentuh produk/pesanan toko lain.
    public function test_payload_persetujuan_tidak_menyentuh_toko_lain(): void
    {
        $this->sebagaiPenjualDemo();
        $tokoLain = Store::where('id', '!=', Store::first()->id)->firstOrFail();
        $produkLain = $tokoLain->products()->firstOrFail();
        $hargaAwal = $produkLain->price;
        $approval = Approval::create(['store_id' => Store::first()->id, 'type' => 'margin',
            'proposal' => 'x', 'reason' => 'x', 'status' => 'pending',
            'payload' => ['product_id' => $produkLain->id, 'new_price' => 1]]);
        $this->post('/persetujuan/' . $approval->id . '/setujui');
        $this->assertSame($hargaAwal, $produkLain->fresh()->price);

        $orderLain = Order::create(['store_id' => $tokoLain->id, 'product_id' => $produkLain->id,
            'buyer_name' => 'X', 'qty' => 2, 'final_price' => 1000, 'source' => 'agent',
            'status' => 'waiting_approval']);
        $stokAwal = $produkLain->fresh()->stock;
        $conv = Conversation::create(['store_id' => Store::first()->id, 'buyer_name' => 'Rani', 'status' => 'agent']);
        $approval2 = Approval::create(['store_id' => Store::first()->id, 'conversation_id' => $conv->id,
            'type' => 'deal_approval', 'proposal' => 'x', 'reason' => 'x', 'status' => 'pending',
            'payload' => ['order_id' => $orderLain->id]]);
        $this->post('/persetujuan/' . $approval2->id . '/tolak');
        $this->assertSame('waiting_approval', $orderLain->fresh()->status);
        $this->assertSame($stokAwal, $produkLain->fresh()->stock);
    }

    public function test_persetujuan_ganda_tidak_mengeksekusi_dua_kali(): void
    {
        $this->sebagaiPenjualDemo();
        $sepatu = $this->runner();
        $conv = Conversation::create(['store_id' => $sepatu->store_id, 'buyer_name' => 'Rani',
            'product_id' => $sepatu->id, 'status' => 'agent']);
        $approval = Approval::create(['store_id' => $sepatu->store_id, 'conversation_id' => $conv->id,
            'type' => 'below_floor', 'proposal' => 'x', 'reason' => 'x', 'status' => 'pending',
            'payload' => ['product_id' => $sepatu->id, 'floor_price' => 200000, 'last_agent_price' => 208000]]);
        $this->post('/persetujuan/' . $approval->id . '/setujui');
        $this->post('/persetujuan/' . $approval->id . '/setujui');
        $this->post('/persetujuan/' . $approval->id . '/tolak');
        $this->assertSame(1, Order::where('conversation_id', $conv->id)->count());
        $this->assertSame('approved', $approval->fresh()->status);
    }

    // 3. Stok basi tidak boleh membuat pesanan; guardrail kosong tidak boleh error.
    public function test_buat_pesanan_membaca_stok_terbaru_dan_guardrail_kosong_aman(): void
    {
        $sepatu = $this->runner();
        $conv = Conversation::create(['store_id' => $sepatu->store_id, 'buyer_name' => 'Rani',
            'product_id' => $sepatu->id, 'status' => 'agent']);
        Product::whereKey($sepatu->id)->update(['stock' => 0]); // $sepatu di memori masih stok lama
        $hasil = app(BuatPesanan::class)->buat($sepatu->store, $conv, $sepatu, 1, 220000, 'agent');
        $this->assertFalse($hasil['ok']);
        $this->assertSame(0, $sepatu->fresh()->stock);

        $tokoBaru = Store::create(['name' => 'Toko Tanpa Pagar', 'slug' => 'toko-tanpa-pagar', 'city' => 'Semarang']);
        $produk = Product::create(['store_id' => $tokoBaru->id, 'name' => 'Barang Uji', 'price' => 100000,
            'floor_price' => 80000, 'stock' => 5, 'negotiable' => true, 'is_active' => true]);
        $conv2 = Conversation::create(['store_id' => $tokoBaru->id, 'buyer_name' => 'Rani',
            'product_id' => $produk->id, 'status' => 'agent']);
        $hasil2 = app(BuatPesanan::class)->buat($tokoBaru, $conv2, $produk, 1, 90000, 'agent');
        $this->assertFalse($hasil2['ok']);
        $this->assertTrue($hasil2['needs_approval']);
    }

    // 4. Batal dan kedaluwarsa: stok kembali sekali, sold_count ikut turun.
    public function test_batal_dan_kedaluwarsa_restock_sekali_sold_count_turun(): void
    {
        $sepatu = $this->runner();
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $stokAwal = $sepatu->stock;
        $terjualAwal = $sepatu->sold_count;
        $order = Order::create(['store_id' => $sepatu->store_id, 'user_id' => $pembeli->id,
            'product_id' => $sepatu->id, 'buyer_name' => 'Rani', 'qty' => 2, 'final_price' => 400000,
            'source' => 'agent', 'status' => 'created']);
        $sepatu->decrement('stock', 2);
        $sepatu->increment('sold_count', 2);
        $this->actingAs($pembeli)->post('/toko/pesanan/' . $order->id . '/batal');
        $this->actingAs($pembeli)->post('/toko/pesanan/' . $order->id . '/batal');
        $this->assertSame($stokAwal, $sepatu->fresh()->stock);
        $this->assertSame($terjualAwal, $sepatu->fresh()->sold_count);

        $conv = Conversation::create(['store_id' => $sepatu->store_id, 'buyer_name' => 'Rani',
            'product_id' => $sepatu->id, 'status' => 'agent']);
        $order2 = Order::create(['store_id' => $sepatu->store_id, 'conversation_id' => $conv->id,
            'product_id' => $sepatu->id, 'buyer_name' => 'Rani', 'qty' => 1, 'final_price' => 210000,
            'source' => 'agent', 'status' => 'created', 'deal_expires_at' => now()->subHour()]);
        $sepatu->decrement('stock', 1);
        $sepatu->increment('sold_count', 1);
        DealKedaluwarsa::cek();
        DealKedaluwarsa::cek();
        $this->assertSame($stokAwal, $sepatu->fresh()->stock);
        $this->assertSame($terjualAwal, $sepatu->fresh()->sold_count);
        $this->assertSame(1, $conv->messages()->where('sender', 'system')->count());
    }

    public function test_batal_dari_konsol_penjual_sold_count_turun(): void
    {
        $this->sebagaiPenjualDemo();
        $sepatu = $this->runner();
        $order = Order::create(['store_id' => $sepatu->store_id, 'product_id' => $sepatu->id,
            'buyer_name' => 'Rani', 'qty' => 3, 'final_price' => 600000, 'source' => 'human', 'status' => 'paid']);
        $sepatu->decrement('stock', 3);
        $sepatu->increment('sold_count', 3);
        $stok = $sepatu->fresh()->stock;
        $terjual = $sepatu->fresh()->sold_count;
        $this->post('/pesanan/' . $order->id . '/status', ['status' => 'cancelled']);
        $this->post('/pesanan/' . $order->id . '/status', ['status' => 'cancelled']);
        $this->assertSame($stok + 3, $sepatu->fresh()->stock);
        $this->assertSame($terjual - 3, $sepatu->fresh()->sold_count);
    }

    // 5. Checkout memakai harga dan kupon terbaru dari server.
    public function test_checkout_memakai_harga_terbaru_dan_kupon(): void
    {
        $this->sebagaiPembeliDemo();
        $sepatu = $this->runner();
        session(['cart' => [$sepatu->id => 1], 'checkout_token' => 'token-uji-checkout']);
        $sepatu->update(['price' => 300000]);
        $kupon = \App\Models\Kupon::where('store_id', $sepatu->store_id)->where('aktif', true)->first();
        $data = ['buyer_name' => 'Rani', 'alamat' => 'Jl. X Semarang', 'tujuan' => 'semarang', 'metode' => 'cod', 'checkout_token' => 'token-uji-checkout'];
        if ($kupon) $data['kupon'] = $kupon->kode;
        $this->post('/toko/checkout', $data);
        $order = Order::where('product_id', $sepatu->id)->latest('id')->firstOrFail();
        $diskon = $kupon ? intdiv(300000 * $kupon->persen, 100) : 0;
        $this->assertSame(300000 - $diskon, $order->final_price);
        $this->assertSame($diskon, (int) $order->diskon_kupon);
    }

    // 6. Hapus chat wajib login dan hanya pemilik akun.
    public function test_hapus_chat_wajib_login_dan_milik_sendiri(): void
    {
        $sepatu = $this->runner();
        $legacy = Conversation::create(['store_id' => $sepatu->store_id, 'buyer_name' => 'Rani', 'status' => 'agent']);
        $this->withSession(['buyer_name' => 'Rani'])
            ->post('/toko/chat/' . $legacy->id . '/hapus')
            ->assertRedirect('/toko/masuk');
        $this->assertDatabaseHas('conversations', ['id' => $legacy->id]);

        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $milik = Conversation::create(['store_id' => $sepatu->store_id, 'user_id' => $pembeli->id,
            'buyer_name' => 'Rani', 'status' => 'agent']);
        $lain = User::create(['name' => 'Orang Lain', 'email' => 'lain@contoh.id', 'password' => bcrypt('rahasia123')]);
        $this->actingAs($lain)->post('/toko/chat/' . $milik->id . '/hapus')->assertForbidden();
        $this->assertDatabaseHas('conversations', ['id' => $milik->id]);
        $this->actingAs($pembeli)->post('/toko/chat/' . $milik->id . '/hapus');
        $this->assertDatabaseMissing('conversations', ['id' => $milik->id]);
    }
}
