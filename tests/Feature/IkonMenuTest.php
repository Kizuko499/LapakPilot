<?php
namespace Tests\Feature;
use App\Models\User;
use App\Support\IkonMenuGambar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IkonMenuTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }

    public function test_lima_belas_ikon_menu_data_uri(): void {
        $semua = IkonMenuGambar::semua();
        $this->assertCount(15, $semua);
        foreach (['buka-toko','keranjang','notifikasi','wishlist','cara-pakai','beranda','pesanan','asisten','akun','kategori','cari','nego','pengaturan','alamat','keamanan'] as $nama) {
            $this->assertArrayHasKey($nama, $semua);
            $this->assertStringStartsWith('data:image/jpeg;base64,', $semua[$nama]);
        }
        $this->assertNull(IkonMenuGambar::ambil('tidak-ada'));
    }

    public function test_ikon_menu_tampil_di_akun_pengaturan_dan_beranda(): void {
        $rani = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->actingAs($rani)->get('/toko/akun')->assertOk()
            ->assertSee('Menu lainnya')->assertSee('Keranjang')->assertSee('Cara Pakai');
        $this->actingAs($rani)->get('/toko/pengaturan')->assertOk()
            ->assertSee('Buka Toko')->assertSee('Keamanan akun')->assertSee('Daftar alamat');
        $this->get('/')->assertOk()->assertSee('Kategori');
    }
}
