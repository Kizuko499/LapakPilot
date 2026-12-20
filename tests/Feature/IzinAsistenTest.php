<?php
namespace Tests\Feature;
use App\Models\PeringatanProduk;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IzinAsistenTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function pembeli(): User { return User::where('email', 'pembeli@contoh.id')->firstOrFail(); }
    private function aturIzin(array $izin): void {
        $u = $this->pembeli();
        $u->update(['preferences' => array_merge($u->preferences ?? [], $izin)]);
    }

    public function test_halaman_izin_ai_dan_saklar_tersimpan_di_akun(): void {
        $this->actingAs($this->pembeli())->get('/toko/pengaturan/izin-ai')->assertOk()
            ->assertSee('Izin Asisten AI')->assertSee('Minta izin untuk aksi tertentu')
            ->assertSee('Selalu minta izin')->assertSee('Memasukkan ke keranjang')
            ->assertSee('Memakai alamat tersimpan untuk ongkir');
        $this->actingAs($this->pembeli())->post('/toko/pengaturan/saklar', ['ai_keranjang' => 0, 'ai_mode_izin' => 'selalu']);
        $pref = $this->pembeli()->fresh()->preferences;
        $this->assertFalse($pref['ai_keranjang']);
        $this->assertSame('selalu', $pref['ai_mode_izin']);
        $this->get('/toko/pengaturan')->assertSee('Izin Asisten AI');
    }

    public function test_saklar_mati_menolak_keranjang_dan_riwayat(): void {
        $this->aturIzin(['ai_keranjang' => false, 'ai_riwayat_pesanan' => false]);
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'masukkan Sepatu Runner X ke keranjang']);
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('sedang mati di Pengaturan, Izin Asisten AI');
        $this->assertSame([], session('cart', []));
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'riwayat pembelianku']);
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('Melihat riwayat dan status pesanan');
    }

    public function test_mode_tertentu_minta_persetujuan_sebelum_keranjang_dan_peringatan(): void {
        $runner = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'masukkan Sepatu Runner X ke keranjang']);
        $this->assertSame([], session('cart', []));
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('Asisten meminta izinmu')->assertSee('Setuju, jalankan');
        $this->actingAs($this->pembeli())->post('/toko/asisten/izin', ['keputusan' => 'setuju']);
        $this->assertSame(1, session('cart')[$runner->id] ?? 0);

        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'kabari kalau Sepatu Runner X turun harga']);
        $this->assertDatabaseMissing('peringatan_produk', ['product_id' => $runner->id, 'jenis' => 'harga']);
        $this->actingAs($this->pembeli())->post('/toko/asisten/izin', ['keputusan' => 'batal']);
        $this->assertDatabaseMissing('peringatan_produk', ['product_id' => $runner->id, 'jenis' => 'harga']);
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('tidak saya jalankan');
    }

    public function test_mode_selalu_minta_persetujuan_sebelum_mencari(): void {
        $this->aturIzin(['ai_mode_izin' => 'selalu']);
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'Cari sepatu lari sekitar 200 ribu']);
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('Asisten meminta izinmu')
            ->assertDontSee('Sudah saya carikan');
        $this->actingAs($this->pembeli())->post('/toko/asisten/izin', ['keputusan' => 'setuju']);
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('Sepatu Runner X');
    }

    public function test_alamat_ongkir_mati_tidak_memakai_kota_akun(): void {
        $this->aturIzin(['ai_alamat_ongkir' => false]);
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'ongkir Sepatu Runner X berapa']);
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('belum tahu kota tujuanmu');
    }
}
