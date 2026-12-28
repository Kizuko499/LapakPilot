<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PengajuanRefund;
use App\Models\Product;
use App\Support\OmzetSah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OmzetDemoRefundTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function pesanan(Product $produk, string $metode, int $harga): Order
    {
        return Order::create(['store_id' => $produk->store_id, 'product_id' => $produk->id,
            'buyer_name' => 'Uji omzet', 'qty' => 1, 'final_price' => $harga,
            'source' => 'human', 'status' => 'paid', 'payment_method' => $metode]);
    }

    public function test_omzet_mengeluarkan_demo_dan_mengurangi_refund_selesai(): void
    {
        $produk = Product::orderBy('id')->firstOrFail();
        $nyata = $this->pesanan($produk, 'qris_manual', 200000);
        $this->pesanan($produk, 'ewallet_gopay', 150000);
        $this->pesanan($produk, 'va_bca', 100000);
        PengajuanRefund::create(['order_id' => $nyata->id, 'store_id' => $produk->store_id,
            'jenis' => 'refund', 'alasan' => 'Uji', 'nominal' => 50000,
            'status' => 'selesai_manual', 'refund_selesai_pada' => now()]);
        PengajuanRefund::create(['order_id' => $nyata->id, 'store_id' => $produk->store_id,
            'jenis' => 'refund', 'alasan' => 'Belum selesai', 'nominal' => 30000,
            'status' => 'disetujui']);

        $orders = Order::where('store_id', $produk->store_id)->get();
        $this->assertSame(150000, OmzetSah::total($orders));
        $this->assertSame(250000, OmzetSah::totalDemo($orders));
        $this->assertSame(150000, OmzetSah::totalQuery(Order::where('store_id', $produk->store_id)));
    }
}
