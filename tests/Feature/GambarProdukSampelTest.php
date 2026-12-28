<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductMedia;
use App\Support\GambarProdukSampel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GambarProdukSampelTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_produk_contoh_punya_gambar_dan_video_sampel_idempoten(): void
    {
        $this->seed();

        // Produk live tambahan di luar seeder juga harus kebagian gambar.
        $toko = Product::firstOrFail()->store;
        Product::create([
            'store_id' => $toko->id,
            'name' => 'Keripik Singkong Pedas Budi',
            'price' => 15000,
            'stock' => 10,
            'negotiable' => true,
        ]);

        $hasil = GambarProdukSampel::pasang();
        $this->assertSame(1, $hasil['gambar']);
        $this->assertSame(2, $hasil['video']);

        foreach (GambarProdukSampel::GAMBAR as $nama => $path) {
            $produk = Product::where('name', $nama)->firstOrFail();
            $this->assertSame($path, $produk->image, $nama);
            $this->assertFileExists(public_path(ltrim($path, '/')), $nama);
            $this->assertTrue(
                $produk->media()->where('type', 'foto')->where('is_primary', true)->exists(),
                $nama
            );
        }

        foreach (GambarProdukSampel::VIDEO as $nama => $path) {
            $produk = Product::where('name', $nama)->firstOrFail();
            $this->assertFileExists(public_path(ltrim($path, '/')), $nama);
            $this->assertTrue(
                $produk->media()->where('type', 'video')->where('path', $path)->exists(),
                $nama
            );
            $this->get('/toko/produk/' . $produk->id)->assertOk()
                ->assertSee($path, false)
                ->assertSee('data-carousel-video', false);
        }

        $jumlahMedia = ProductMedia::count();
        $this->assertSame(['gambar' => 0, 'video' => 0], GambarProdukSampel::pasang());
        $this->assertSame($jumlahMedia, ProductMedia::count());
    }
}
