<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PengaturanTest extends TestCase {
    use RefreshDatabase;

    public function test_halaman_pengaturan_dan_subhalaman_terbuka(): void {
        $this->seed();
        foreach (['/toko/pengaturan', '/toko/pengaturan/profil', '/toko/pengaturan/alamat',
                  '/toko/pengaturan/keamanan', '/toko/pengaturan/bahasa',
                  '/toko/pengaturan/notifikasi', '/toko/pengaturan/privasi',
                  '/toko/syarat', '/toko/pemberitahuan-privasi'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/toko/pengaturan')->assertSee('Safe mode')->assertSee('Seputar LapakPilot');
        $rani = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->actingAs($rani)->get('/toko/pengaturan/alamat')
            ->assertOk()->assertSee('id="tombol-tambah-alamat"', false)
            ->assertSee('Tambah alamat baru');
    }

    public function test_saklar_dan_bahasa_tersimpan_di_akun(): void {
        $this->seed();
        $rani = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->actingAs($rani)->post('/toko/pengaturan/saklar', ['safe_mode' => 1, 'mode_tampilan' => 'gelap']);
        $this->actingAs($rani)->post('/toko/pengaturan/bahasa', ['bahasa' => 'en']);
        $pref = $rani->fresh()->preferences;
        $this->assertTrue($pref['safe_mode']);
        $this->assertSame('gelap', $pref['mode_tampilan']);
        $this->assertSame('en', $pref['bahasa']);
    }

    public function test_ubah_kata_sandi_butuh_sandi_lama_yang_benar(): void {
        $this->seed();
        $rani = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->actingAs($rani)->post('/toko/pengaturan/keamanan/sandi', [
            'sandi_lama' => 'salah', 'sandi_baru' => 'Rahasia-Baru-1', 'sandi_baru_confirmation' => 'Rahasia-Baru-1',
        ])->assertSessionHasErrors('sandi_lama');
        $this->actingAs($rani)->post('/toko/pengaturan/keamanan/sandi', [
            'sandi_lama' => 'password', 'sandi_baru' => 'Rahasia-Baru-1', 'sandi_baru_confirmation' => 'Rahasia-Baru-1',
        ])->assertSessionHas('sukses');
        $this->assertTrue(Hash::check('Rahasia-Baru-1', $rani->fresh()->password));
    }

    public function test_beli_langsung_masuk_keranjang_lalu_checkout(): void
    {
        $this->seed();
        $this->actingAs(\App\Models\User::where('email', 'pembeli@contoh.id')->firstOrFail());
        $produk = \App\Models\Product::where('stock', '>', 0)->first();
        $this->post('/toko/beli/' . $produk->id)
            ->assertRedirect('/toko/checkout')
            ->assertSessionHas('cart', fn ($cart) => ($cart[$produk->id] ?? 0) === 1);
        $this->get('/toko/produk/' . $produk->id)->assertOk()->assertSee('Beli')->assertSee('Tawar ke Agen');
        $this->get('/toko/akun')->assertOk()->assertSee('aria-label="Pengaturan"', false);
    }

    public function test_tamu_beli_dan_chat_harus_masuk_dulu(): void
    {
        $this->seed();
        $produk = \App\Models\Product::where('stock', '>', 0)->first();
        $this->post('/toko/beli/' . $produk->id)->assertRedirect('/toko/masuk');
        $this->post('/toko/chat', ['buyer_name' => 'Rani', 'product_id' => $produk->id])->assertRedirect('/toko/masuk');
        $this->get('/toko/checkout')->assertRedirect('/toko/masuk');
        $this->get('/cara-pakai')->assertOk()->assertSee('Skenario demo terpandu')->assertDontSee('Agen AI toko kamu');
    }
}
