<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TombolKembaliTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_komponen_kembali_besar_disentuh_dan_fokus_keyboard(): void
    {
        $isi = file_get_contents(resource_path('views/partials/tombol-kembali.blade.php'));
        $this->assertStringContainsString('data-tombol-kembali', $isi);
        $this->assertStringContainsString('min-h-11', $isi);
        $this->assertStringContainsString('focus-visible:outline-lp-primary', $isi);
        $this->assertStringNotContainsString('history.back', $isi);
    }

    public function test_detail_pesanan_dan_riwayat_nego_punya_kembali_ke_pesanan(): void
    {
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $produk = Product::where('store_id', $pemilik->store_id)->orderBy('id')->firstOrFail();
        $chat = Conversation::create([
            'store_id' => $produk->store_id, 'user_id' => $pembeli->id,
            'product_id' => $produk->id, 'buyer_name' => 'Pembeli Uji', 'status' => 'agent',
        ]);
        $order = Order::create([
            'store_id' => $produk->store_id, 'user_id' => $pembeli->id,
            'product_id' => $produk->id, 'conversation_id' => $chat->id,
            'buyer_name' => 'Pembeli Uji', 'qty' => 1, 'final_price' => 150000,
            'source' => 'agent', 'status' => 'paid', 'payment_method' => 'cod',
        ]);

        $this->actingAs($pemilik)->get('/pesanan/' . $order->id . '/detail')
            ->assertOk()
            ->assertSee('data-tombol-kembali', false)
            ->assertSee('href="/pesanan"', false)
            ->assertSee('Kembali ke Pesanan')
            ->assertSee('Riwayat nego dan chat');

        $this->actingAs($pemilik)->get('/kotak-masuk/' . $chat->id)
            ->assertOk()->assertSee('Kembali ke Kotak Masuk');
    }

    public function test_halaman_detail_pembeli_punya_tujuan_induk_logis(): void
    {
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $produk = Product::orderBy('id')->firstOrFail();
        $order = Order::where('user_id', $pembeli->id)->orderBy('id')->firstOrFail();

        $this->get('/toko/produk/' . $produk->id)->assertOk()->assertSee('Kembali ke Semua produk');
        $this->actingAs($pembeli)->get('/toko/pesanan/' . $order->id)
            ->assertOk()->assertSee('Kembali ke Pesanan Saya');
    }
}
