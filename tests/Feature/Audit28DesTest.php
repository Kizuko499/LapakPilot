<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Support\MediaProduk;
use App\Support\PembayaranQris;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Audit28DesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
    }

    public function test_media_produk_tidak_memakai_ekstensi_nama_klien(): void
    {
        $produk = Product::orderBy('id')->firstOrFail();
        $berkas = UploadedFile::fake()->image('shell.php', 10, 10);
        $media = MediaProduk::simpan($produk, $berkas, 'foto');
        $this->assertStringEndsNotWith('.php', $media->path);
        $this->assertMatchesRegularExpression('/\.(jpg|jpeg|png|webp)$/', $media->path);
    }

    public function test_pembayaran_demo_tidak_bisa_refund(): void
    {
        $produk = Product::orderBy('id')->firstOrFail();
        foreach (['ewallet_gopay', 'va_bca'] as $metode) {
            $order = new Order(['store_id' => $produk->store_id, 'product_id' => $produk->id,
                'buyer_name' => 'Uji', 'qty' => 1, 'final_price' => 100000,
                'source' => 'human', 'status' => 'paid', 'payment_method' => $metode]);
            $this->assertFalse(PembayaranQris::bolehRefund($order), $metode);
        }
    }

    public function test_pesanan_manual_nara_bisa_maju_status(): void
    {
        $this->sebagaiPenjualDemo();
        $produk = Product::where('store_id', auth()->user()->store_id)->orderBy('id')->firstOrFail();
        $order = Order::create(['store_id' => $produk->store_id, 'product_id' => $produk->id,
            'buyer_name' => 'Pembeli manual', 'qty' => 1, 'final_price' => $produk->price,
            'source' => 'nara_manual', 'status' => 'created']);
        $this->post('/pesanan/' . $order->id . '/status', ['status' => 'paid']);
        $this->assertSame('paid', $order->fresh()->status);
    }
}
