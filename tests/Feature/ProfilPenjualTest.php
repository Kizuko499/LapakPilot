<?php
namespace Tests\Feature;

use App\Models\Alamat;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfilPenjualTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function penjual(): User
    {
        return User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }

    private function pembeli(): User
    {
        return User::where('email', 'pembeli@contoh.id')->firstOrFail();
    }

    public function test_profil_penjual_ringkasan_toko_bukan_level_atau_checkout_pembeli(): void
    {
        $penjual = $this->penjual();
        $toko = $penjual->store()->firstOrFail();
        $toko->update([
            'name' => 'KicksHub Semarang', 'city' => 'Semarang', 'category' => 'Fashion',
            'contact_phone' => '081234567890', 'address' => 'Jl. Toko Raya 8',
            'shipping_local_fee' => 9000, 'shipping_outside_fee' => 14000,
        ]);
        Order::where('store_id', $toko->id)->delete();
        Review::whereHas('product', fn ($q) => $q->where('store_id', $toko->id))->delete();
        $produk = Product::where('store_id', $toko->id)->firstOrFail();
        foreach ([['done', 200000], ['paid', 150000], ['created', 100000], ['cancelled', 999000]] as [$status, $harga]) {
            Order::create([
                'store_id' => $toko->id, 'product_id' => $produk->id,
                'buyer_name' => 'Pembeli Uji', 'qty' => 1,
                'final_price' => $harga, 'source' => 'agent', 'status' => $status,
            ]);
        }
        Review::create([
            'product_id' => $produk->id, 'buyer_name' => 'Pembeli Uji',
            'rating' => 5, 'body' => 'Bagus',
        ]);
        Alamat::create([
            'user_id' => $penjual->id, 'label' => 'Rumah', 'kota' => 'Rembang',
            'alamat' => 'Alamat checkout lama', 'utama' => true,
        ]);

        $this->actingAs($penjual)->get('/toko/pengaturan/profil')->assertOk()
            ->assertSee('RINGKASAN TOKO')->assertSee('KicksHub Semarang')
            ->assertSee('Pesanan toko (1 selesai)')->assertSee('2 perlu diproses')
            ->assertSee('Omzet toko')->assertSee('Rp350.000')
            ->assertSee('Ulasan pembeli')->assertSee('rating 5,0')
            ->assertSee('Produk aktif')
            ->assertSee('Info toko')->assertSee('Kontak toko')->assertSee('081234567890')
            ->assertSee('Kota toko')->assertSee('Alamat toko')->assertSee('Jl. Toko Raya 8')
            ->assertSee('Info pribadi')->assertSee('Penjual, mengelola KicksHub Semarang')
            ->assertDontSee('LEVEL PEMBELI')->assertDontSee('Pemula')
            ->assertDontSee('Hemat nego pesanan selesai')->assertDontSee('Produk di wishlist')
            ->assertDontSee('Ulasan yang kamu tulis')
            ->assertDontSee('Info profil')->assertDontSee('Dipakai untuk checkout dan pengiriman')
            ->assertDontSee('Alamat tersimpan')->assertDontSee('Alamat checkout lama')
            ->assertDontSee('Simpan alamat Rumah, Kos, atau Kantor')
            ->assertDontSee('terisi otomatis saat checkout')->assertDontSee('ongkir terdeteksi');
    }

    public function test_simpan_info_toko_tidak_mengubah_ongkir_dan_jalur_checkout_ditolak(): void
    {
        $penjual = $this->penjual();
        $toko = $penjual->store()->firstOrFail();
        $toko->update(['shipping_local_fee' => 9000, 'shipping_outside_fee' => 14000]);

        $this->actingAs($penjual)->post('/profil-toko', [
            'name' => 'KicksHub Baru', 'contact_phone' => '0899000111',
            'city' => 'Rembang', 'address' => 'Jl. Pemuda 12',
        ])->assertRedirect()->assertSessionHas('sukses');
        $toko->refresh();
        $this->assertSame('KicksHub Baru', $toko->name);
        $this->assertSame('0899000111', $toko->contact_phone);
        $this->assertSame('Rembang', $toko->city);
        $this->assertSame('Jl. Pemuda 12', $toko->address);
        $this->assertSame(9000, (int) $toko->shipping_local_fee);
        $this->assertSame(14000, (int) $toko->shipping_outside_fee);

        $alamatAwal = $penjual->address;
        $this->actingAs($penjual)->post('/toko/akun/profil', [
            'name' => 'Nama Checkout', 'phone' => '0800', 'city' => 'Kota Checkout',
            'address' => 'Alamat Checkout',
        ])->assertForbidden();
        $this->assertSame($alamatAwal, $penjual->fresh()->address);
    }

    public function test_akun_penjual_tanpa_toko_tidak_diberi_statistik_pembeli(): void
    {
        $penjual = User::create([
            'name' => 'Penjual Baru', 'email' => 'penjual-baru@contoh.id',
            'password' => 'password', 'role' => 'seller',
        ]);
        $this->actingAs($penjual)->get('/toko/pengaturan/profil')->assertOk()
            ->assertSee('Penjual di LapakPilot')->assertSee('Ringkasan toko')
            ->assertSee('toko belum dibuka')->assertSee('Penjual, toko belum dibuka')
            ->assertDontSee('LEVEL PEMBELI')->assertDontSee('Alamat tersimpan')
            ->assertDontSee('checkout');
    }

    public function test_profil_pembeli_tetap_level_statistik_info_dan_alamat_checkout(): void
    {
        $pembeli = $this->pembeli();
        Alamat::create([
            'user_id' => $pembeli->id, 'label' => 'Rumah', 'kota' => 'Rembang',
            'alamat' => 'Jl. Pembeli 1', 'utama' => true,
        ]);
        $this->actingAs($pembeli)->get('/toko/pengaturan/profil')->assertOk()
            ->assertSee('LEVEL PEMBELI')->assertSee('Hemat nego pesanan selesai')
            ->assertSee('Produk di wishlist')->assertSee('Info profil')
            ->assertSee('Dipakai untuk checkout dan pengiriman')
            ->assertSee('Alamat tersimpan')->assertSee('Rumah')
            ->assertSee('terisi otomatis saat checkout')
            ->assertDontSee('RINGKASAN TOKO')->assertDontSee('Info toko');
    }
}
