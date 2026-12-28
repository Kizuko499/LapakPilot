<?php
namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KelengkapanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->sebagaiPenjualDemo();
    }

    public function test_penjual_memajukan_status_dan_pembeli_melihat_labelnya(): void
    {
        $order = Order::where('status', 'created')->firstOrFail();
        $this->get('/pesanan')->assertOk()->assertSee('Semua pesanan toko');
        $this->post('/pesanan/' . $order->id . '/status', ['status' => 'paid']);
        $this->post('/pesanan/' . $order->id . '/status', ['status' => 'packed']);
        $this->post('/pesanan/' . $order->id . '/status', ['status' => 'shipped']);
        $this->assertSame('shipped', $order->fresh()->status);
        $order->update(['user_id' => User::where('email', 'pembeli@contoh.id')->value('id')]);
        $this->actingAs(User::where('email', 'pembeli@contoh.id')->firstOrFail())
            ->get('/toko/pesanan?nama=' . urlencode($order->buyer_name))->assertOk()->assertSee('Dikirim');
    }

    public function test_batalkan_pesanan_mengembalikan_stok(): void
    {
        $sepatu = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $order = Order::create(['store_id' => Store::first()->id, 'product_id' => $sepatu->id,
            'buyer_name' => 'Uji', 'qty' => 2, 'final_price' => 500000, 'source' => 'human', 'status' => 'created']);
        $sepatu->decrement('stock', 2);
        $stokSebelum = $sepatu->fresh()->stock;
        $this->post('/pesanan/' . $order->id . '/status', ['status' => 'cancelled']);
        $this->assertSame($stokSebelum + 2, $sepatu->fresh()->stock);
    }

    public function test_kelola_pemasok_crud_dan_daftar_po_tampil(): void
    {
        $this->post('/pemasok', ['name' => 'Grosir Uji', 'product_id' => null, 'unit_price' => 90000, 'moq' => 4, 'lead_days' => 2])
            ->assertRedirect('/pengaturan-nara?tab=pemasok');
        $s = Supplier::where('name', 'Grosir Uji')->firstOrFail();
        $this->put('/pemasok/' . $s->id, ['name' => 'Grosir Uji', 'product_id' => null, 'unit_price' => 88000, 'moq' => 4, 'lead_days' => 2]);
        $this->assertSame(88000, (int) $s->fresh()->unit_price);
        $this->followingRedirects()->get('/pemasok')->assertOk()->assertSee('Grosir Uji')->assertSee('Purchase Order');
        $this->delete('/pemasok/' . $s->id);
        $this->assertDatabaseMissing('suppliers', ['name' => 'Grosir Uji']);
    }

    public function test_profil_toko_mengubah_ongkir_yang_dikutip_agen_dan_checkout(): void
    {
        $this->post('/profil-toko', ['name' => 'KicksHub Semarang', 'city' => 'Semarang',
            'shipping_local_fee' => 12000, 'shipping_outside_fee' => 20000])->assertRedirect();
        $this->assertSame(12000, (int) Store::first()->shipping_local_fee);
        $sepatu = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $this->actingAs(User::where('email', 'pembeli@contoh.id')->firstOrFail());
        session(['cart' => [$sepatu->id => 1]]);
        $this->get('/toko/checkout')->assertOk()->assertSee('Rp12.000');
        $desk = app(\App\Services\Agent\Tools\RapikanKatalog::class)->susun($sepatu->fresh());
        $this->assertStringContainsString('Rp12.000', $desk);
    }
}
