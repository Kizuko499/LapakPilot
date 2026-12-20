<?php
namespace Tests\Feature;
use App\Models\User;
use App\Support\IkonGelapGambar;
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

    public function test_tiga_puluh_ikon_gelap_urutan_prompt_dan_aman(): void {
        $semua = IkonGelapGambar::semua();
        $this->assertCount(30, $semua);
        $this->assertSame(['ubah-profil','level','alamat','keamanan','bahasa','notifikasi','izin-ai','privasi','safe-mode','mode-tampilan','bersihkan-cache','kenali','syarat','pemberitahuan-privasi','api','keluar','buka-toko','keranjang','wishlist','cara-pakai','beranda','pesanan','asisten','akun','kategori','cari','nego','pengaturan','kupon','bantuan'], array_keys($semua));
        foreach ($semua as $svg) {
            $this->assertStringStartsWith('<svg', $svg);
            $this->assertStringNotContainsString('<script', $svg);
            $this->assertStringNotContainsString('href=', $svg);
        }
        $this->get('/')->assertOk()->assertSee('Lihat produk yang bisa ditawar')->assertDontSee('Lihat produk yang bisa ditawar<span', false);
    }

    public function test_lima_ikon_transaksi_gelap_navy_dan_tampil_di_akun(): void {
        $semua = \App\Support\IkonTransaksiGelapGambar::semua();
        $this->assertSame(['menunggu-bayar', 'dibayar', 'dikemas', 'dikirim', 'selesai'], array_keys($semua));
        foreach ($semua as $svg) {
            $this->assertStringStartsWith('<svg', $svg);
            $this->assertStringContainsString('#16233C', $svg);
            $this->assertStringContainsString('#7DD3FC', $svg);
            $this->assertStringContainsString('#E2EEFF', $svg);
            $this->assertStringNotContainsString('<script', $svg);
            $this->assertStringNotContainsString('href=', $svg);
        }
        $rani = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->actingAs($rani)->get('/toko/akun')->assertOk()
            ->assertSee('Transaksi')->assertSee('Menunggu bayar')->assertSee('ikon-gelap', false);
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
