<?php
namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MetodePembayaranRingkasTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengguna_baru_cod_qris_dan_panel_semua_metode_berikon(): void
    {
        $this->seed(DatabaseSeeder::class);
        $toko = Store::firstOrFail();
        $toko->update([
            'qris_enabled' => true,
            'qris_image_path' => 'qris/uji.png',
            'qris_receiver_name' => 'Toko Uji',
        ]);
        $produk = Product::where('store_id', $toko->id)->where('stock', '>', 0)->firstOrFail();
        $pembeli = User::create([
            'name' => 'Pembeli Baru', 'email' => 'baru-metode@contoh.id',
            'password' => bcrypt('rahasia-uji'), 'role' => 'buyer',
        ]);

        $html = $this->actingAs($pembeli)
            ->withSession(['cart' => [$produk->id => 1], 'cart_pilih' => [$produk->id]])
            ->get('/toko/checkout')
            ->assertOk()
            ->assertSee('Lihat semua')
            ->assertSee('data-metode-kartu="cod"', false)
            ->assertSee('data-metode-kartu="qris_manual"', false)
            ->assertSee('data-metode-pilih="ewallet_dana"', false)
            ->assertSee('lp-metode-ikon-dana', false)
            ->assertDontSee('data-metode-kartu="ewallet_dana"', false)
            ->getContent();

        $this->assertSame(2, substr_count($html, 'data-metode-kartu='));
        foreach (['qris.svg', 'gopay.svg', 'ovo.svg', 'dana.svg', 'shopeepay.jpg', 'linkaja.svg',
            'bca.svg', 'mandiri.svg', 'bri.svg', 'bni.svg', 'bsi.svg', 'permata.svg'] as $logo) {
            $this->assertStringContainsString('/images/metode-pembayaran/' . $logo, $html);
            $this->assertFileExists(public_path('images/metode-pembayaran/' . $logo));
        }
        $this->assertFileExists(public_path('images/metode-pembayaran/SUMBER-LISENSI.md'));
        $this->assertStringNotContainsString('upload.wikimedia.org', $html);
        $this->assertStringNotContainsString('mzstatic.com', $html);
    }

    public function test_metode_terakhir_dipakai_menjadi_satu_satunya_kartu_ringkas(): void
    {
        $this->seed(DatabaseSeeder::class);
        $toko = Store::firstOrFail();
        $produk = Product::where('store_id', $toko->id)->where('stock', '>', 0)->firstOrFail();
        $pembeli = User::create([
            'name' => 'Pembeli Lama', 'email' => 'lama-metode@contoh.id',
            'password' => bcrypt('rahasia-uji'), 'role' => 'buyer',
        ]);
        Order::create([
            'store_id' => $toko->id, 'user_id' => $pembeli->id, 'product_id' => $produk->id,
            'buyer_name' => $pembeli->name, 'qty' => 1, 'final_price' => $produk->price,
            'source' => 'human', 'status' => 'paid', 'payment_method' => 'ewallet_dana',
            'deal_checkout_at' => now(),
        ]);

        $html = $this->actingAs($pembeli)
            ->withSession(['cart' => [$produk->id => 1], 'cart_pilih' => [$produk->id]])
            ->get('/toko/checkout')
            ->assertOk()
            ->assertSee('Kami tampilkan yang terakhir kamu pakai biar cepat.')
            ->assertSee('TERAKHIR DIPAKAI')
            ->assertSee('Hampir selesai, Pembeli')
            ->assertSee('Dikirim ke mana?')
            ->assertSee('lp-co-ringkasan', false)
            ->assertSee('lp-co-bar', false)
            ->assertSee('Lihat rincian')
            ->assertSee('data-metode-kartu="ewallet_dana"', false)
            ->assertDontSee('data-metode-kartu="cod"', false)
            ->getContent();

        $this->assertSame(1, substr_count($html, 'data-metode-kartu='));
        $this->assertMatchesRegularExpression('/value="ewallet_dana" checked/', $html);
    }
}
