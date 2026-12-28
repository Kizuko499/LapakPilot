<?php
namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SkalaEtalaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_etalase_tetap_terpaginasi_saat_data_besar(): void
    {
        $this->seed();
        $now = now();
        $toko = [];
        for ($i = 1; $i <= 200; $i++) {
            $toko[] = ['name' => "Toko Skala {$i}", 'slug' => "toko-skala-{$i}", 'city' => 'Semarang',
                'category' => 'Elektronik', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('stores')->insert($toko);
        $ids = DB::table('stores')->where('slug', 'like', 'toko-skala-%')->pluck('id')->all();
        $produk = [];
        for ($i = 1; $i <= 5000; $i++) {
            $produk[] = ['store_id' => $ids[$i % count($ids)], 'name' => "Produk Skala {$i}",
                'description' => str_repeat('Deskripsi produk skala yang cukup panjang. ', 2),
                'price' => 10000 + $i, 'stock' => 5, 'negotiable' => $i % 2 === 0,
                'sold_count' => $i, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
            if (count($produk) === 500) { DB::table('products')->insert($produk); $produk = []; }
        }
        if ($produk) DB::table('products')->insert($produk);

        $beranda = $this->get('/')->assertOk();
        $this->assertSame(24, $beranda->viewData('products')->count());
        $this->assertGreaterThanOrEqual(5000, $beranda->viewData('products')->total());
        $this->assertLessThan(600000, strlen($beranda->getContent()));
        $this->assertStringNotContainsString('data:image/jpeg;base64,', $beranda->getContent());

        $semua = $this->get('/semua-toko')->assertOk();
        $this->assertSame(24, $semua->viewData('toko')->count());
        $this->assertGreaterThanOrEqual(200, $semua->viewData('toko')->total());
    }
}
