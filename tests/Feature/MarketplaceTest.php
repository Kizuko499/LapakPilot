<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_halaman_utama_marketplace_banyak_toko(): void
    {
        $this->assertSame(4, Store::count());
        $this->get('/')->assertOk()
            ->assertSee('Sepatu Runner X')
            ->assertSee('TWS Earbuds Pro')
            ->assertSee('Kemeja Flanel Pria')
            ->assertSee('GadgetKita')
            ->assertSee('Aruna Fashion')
            ->assertSee('DapurRapi');
        // Angka audit toko utama tidak berubah walau namanya ganti.
        $utama = Store::where('slug', 'kickshub-semarang')->firstOrFail();
        $this->assertSame(66, Order::where('store_id', $utama->id)->count());
        $this->assertSame(13613000, (int) Order::where('store_id', $utama->id)->sum('final_price'));
    }

    public function test_semua_toko_label_saringan_dan_kartu_utuh(): void
    {
        $this->get('/semua-toko')->assertOk()
            ->assertSee('Semua kategori')
            ->assertSee('Semua kota')
            ->assertSee('Rating tertinggi')
            ->assertSee('KicksHub Semarang')
            ->assertSee('Bisa Nego')
            ->assertSee('Agen aktif');
        $this->get('/semua-toko?kategori=Elektronik&kota=Jakarta&urut=rating')->assertOk()
            ->assertSee('GadgetKita')
            ->assertDontSee('KicksHub Semarang');
    }

    public function test_halaman_toko_hanya_produknya_sendiri(): void
    {
        $this->get('/toko/gadgetkita')->assertOk()
            ->assertSee('TWS Earbuds Pro')
            ->assertSee('GadgetKita')
            ->assertDontSee('Sepatu Runner X');
        $this->get('/toko/kickshub-semarang')->assertOk()
            ->assertSee('Sepatu Runner X')
            ->assertDontSee('TWS Earbuds Pro')
            ->assertSee('kepala-toko-geser', false)
            ->assertSee('data-toko-sebelum=', false)->assertSee('data-toko-sesudah=', false)
            ->assertSee('Geser kartu')->assertSee('Toko sebelumnya,')->assertSee('Toko berikutnya,')
            ->assertSee('touch-action:pan-y', false)->assertSee('pointermove', false);
    }

    public function test_chat_produk_dilayani_agen_toko_pemiliknya(): void
    {
        $this->actingAs(\App\Models\User::where('email', 'pembeli@contoh.id')->firstOrFail());
        $tws = Product::where('name', 'TWS Earbuds Pro')->firstOrFail();
        $this->post('/toko/chat', ['buyer_name' => 'Rani', 'product_id' => $tws->id])->assertRedirect();
        $conv = Conversation::where('buyer_name', 'Rani')->firstOrFail();
        $this->assertSame($tws->store_id, $conv->store_id);
    }

    public function test_checkout_lintas_toko_mencatat_store_yang_benar(): void
    {
        $this->actingAs(\App\Models\User::where('email', 'pembeli@contoh.id')->firstOrFail());
        $sepatu = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $tws = Product::where('name', 'TWS Earbuds Pro')->firstOrFail();
        $this->post('/toko/keranjang/' . $sepatu->id);
        $this->post('/toko/keranjang/' . $tws->id);
        $this->post('/toko/checkout', [
            'buyer_name' => 'Rani', 'alamat' => 'Jl. Uji No. 1', 'tujuan' => 'luar', 'metode' => 'va_bca',
        ])->assertRedirect();
        $this->assertDatabaseHas('orders', ['buyer_name' => 'Rani', 'product_id' => $sepatu->id, 'store_id' => $sepatu->store_id]);
        $this->assertDatabaseHas('orders', ['buyer_name' => 'Rani', 'product_id' => $tws->id, 'store_id' => $tws->store_id]);
    }

    public function test_pesan_acak_diarahkan_ke_konteks_dan_deal_membuat_pesanan(): void
    {
        $this->actingAs(\App\Models\User::where('email', 'pembeli@contoh.id')->firstOrFail());
        $kyo = Product::where('name', 'Sepatu Kanvas Kyo')->firstOrFail();
        $this->post('/toko/chat', ['buyer_name' => 'Rani', 'product_id' => $kyo->id])->assertRedirect();
        $conv = Conversation::where('buyer_name', 'Rani')->where('product_id', $kyo->id)->firstOrFail();
        $this->post('/toko/chat/' . $conv->id . '/pesan', ['body' => '158.000 bisa?']);
        $this->post('/toko/chat/' . $conv->id . '/pesan', ['body' => 'khkh']);
        $balasan = $conv->messages()->where('sender', 'agent')->latest('id')->first();
        $this->assertStringContainsString('belum paham', $balasan->body);
        $this->assertStringNotContainsString('Produk yang tersedia', $balasan->body);
        $this->post('/toko/chat/' . $conv->id . '/pesan', ['body' => 'deal']);
        $this->assertDatabaseHas('orders', ['buyer_name' => 'Rani', 'product_id' => $kyo->id, 'source' => 'agent']);
    }
}
