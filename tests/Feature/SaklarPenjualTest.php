<?php
namespace Tests\Feature;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class SaklarPenjualTest extends TestCase {
    use RefreshDatabase;
    public function test_penjual_bisa_simpan_saklar_pengaturan_sendiri(): void {
        $toko = Store::create(['name' => 'Toko Uji', 'slug' => 'toko-uji', 'city' => 'Rembang']);
        $penjual = User::factory()->create(['role' => 'seller', 'store_id' => $toko->id]);
        $this->actingAs($penjual)->post('/toko/pengaturan/saklar', ['privasi_lokasi' => 0])
            ->assertRedirect()->assertSessionHas('sukses');
        $this->assertFalse($penjual->fresh()->preferences['privasi_lokasi']);
        $this->actingAs($penjual)->get('/toko/pengaturan/privasi')->assertOk();
    }
    public function test_pembeli_bisa_simpan_saklar_dan_penjual_tetap_ditolak_belanja(): void {
        $pembeli = User::factory()->create(['role' => 'buyer']);
        $this->actingAs($pembeli)->post('/toko/pengaturan/saklar', ['privasi_promo_personal' => 1])
            ->assertRedirect()->assertSessionHas('sukses');
        $toko = Store::create(['name' => 'Toko Uji 2', 'slug' => 'toko-uji-2', 'city' => 'Rembang']);
        $penjual = User::factory()->create(['role' => 'seller', 'store_id' => $toko->id]);
        $this->actingAs($penjual)->post('/toko/keranjang/1', ['qty' => 1])->assertForbidden();
    }
}
