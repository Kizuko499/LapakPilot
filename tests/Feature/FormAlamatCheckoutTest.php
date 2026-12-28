<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormAlamatCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function pembeliDanProduk(): array
    {
        $this->seed(DatabaseSeeder::class);
        $toko = Store::firstOrFail();
        $produk = Product::where('store_id', $toko->id)->where('stock', '>', 0)->firstOrFail();
        $pembeli = User::create([
            'name' => 'Rani', 'email' => 'rani-alamat@contoh.id',
            'password' => bcrypt('rahasia-uji'), 'role' => 'buyer',
            'city' => 'Semarang', 'address' => 'Jl. Kenanga No. 8',
        ]);

        return [$pembeli, $produk];
    }

    public function test_form_alamat_ringkas_dropdown_autocomplete_dan_opsional(): void
    {
        [$pembeli, $produk] = $this->pembeliDanProduk();

        $this->actingAs($pembeli)
            ->withSession(['cart' => [$produk->id => 1], 'cart_pilih' => [$produk->id]])
            ->get('/toko/checkout')
            ->assertOk()
            ->assertSee('lp-alamat-grid', false)
            ->assertSee('Kota atau kabupaten')
            ->assertSee('list="daftar-kota-ongkir"', false)
            ->assertSee('<option value="Semarang"></option>', false)
            ->assertSee('<option value="Rembang"></option>', false)
            ->assertSee('name="provinsi" id="ongkir-provinsi"', false)
            ->assertSee('<option value="Jawa Tengah"', false)
            ->assertSee('<option value="Papua Barat Daya"', false)
            ->assertSee('name="kode_pos"', false)
            ->assertSee('name="patokan"', false)
            ->assertSee('Patokan')
            ->assertDontSee('Kota dan provinsi menentukan zona ongkir')
            ->assertDontSee('Terisi dari profil akunmu')
            ->assertDontSee('Alamat tersimpan yang dipilih mengalahkan isian ini');
    }

    public function test_checkout_menyimpan_kode_pos_dan_patokan(): void
    {
        [$pembeli, $produk] = $this->pembeliDanProduk();

        $this->actingAs($pembeli)
            ->withSession(['cart' => [$produk->id => 1], 'cart_pilih' => [$produk->id]])
            ->post('/toko/checkout', [
                'buyer_name' => 'Rani',
                'alamat' => 'Jl. Kenanga No. 8',
                'kota' => 'Semarang',
                'provinsi' => 'Jawa Tengah',
                'kode_pos' => '50241',
                'patokan' => 'dekat masjid, pagar biru',
                'metode' => 'cod',
            ])
            ->assertRedirect();

        $this->assertSame(
            'Jl. Kenanga No. 8, Semarang, Jawa Tengah, 50241 Patokan: dekat masjid, pagar biru',
            Order::latest('id')->firstOrFail()->shipping_address
        );
    }

    public function test_kode_pos_harus_lima_angka_bila_diisi(): void
    {
        [$pembeli, $produk] = $this->pembeliDanProduk();

        $this->actingAs($pembeli)
            ->withSession(['cart' => [$produk->id => 1], 'cart_pilih' => [$produk->id]])
            ->post('/toko/checkout', [
                'buyer_name' => 'Rani', 'alamat' => 'Jl. Kenanga No. 8',
                'kota' => 'Semarang', 'provinsi' => 'Jawa Tengah',
                'kode_pos' => '5024', 'metode' => 'cod',
            ])
            ->assertSessionHasErrors('kode_pos');
    }
}
