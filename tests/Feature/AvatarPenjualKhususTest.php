<?php
namespace Tests\Feature;

use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Support\AvatarPreset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvatarPenjualKhususTest extends TestCase
{
    use RefreshDatabase;

    public function test_pool_pp_penjual_terpisah_dan_berkasnya_ada(): void
    {
        $this->assertCount(8, AvatarPreset::penjual());
        foreach (AvatarPreset::penjual() as $id => $preset) {
            $this->assertStringStartsWith('penjual-', $id);
            $this->assertFileExists(public_path($preset['berkas']));
            $this->assertSame('/images/avatar-penjual/' . $id . '.webp', $preset['gambar']);
        }
    }

    public function test_setiap_toko_baru_mendapat_pp_penjual_random_dari_server(): void
    {
        $toko = Store::create([
            'name' => 'Toko PP Random', 'slug' => 'toko-pp-random',
            'city' => 'Rembang', 'is_active' => true,
        ]);

        $this->assertNotNull(AvatarPreset::idPenjualResmi($toko->avatar));

        Product::create([
            'store_id' => $toko->id, 'name' => 'Produk PP', 'price' => 100000,
            'stock' => 5, 'is_active' => true,
        ]);
        $this->get('/toko/' . $toko->slug)->assertOk()
            ->assertSee('data-avatar-toko="penjual"', false)
            ->assertSee(AvatarPreset::penjual()[AvatarPreset::idPenjualResmi($toko->avatar)]['gambar'], false)
            ->assertDontSee('data-avatar-toko="inisial"', false);
    }

    public function test_buka_toko_mengisi_profil_penjual_dan_tetap_bisa_diganti(): void
    {
        $this->post('/toko/daftar', [
            'name' => 'Penjual Baru', 'email' => 'penjual-baru@contoh.id',
            'phone' => '081298765401', 'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123', 'peran' => 'penjual',
        ])->assertRedirect('/buka-toko');

        $this->post('/buka-toko', [
            'store_name' => 'Toko Penjual Baru', 'city' => 'Rembang',
        ])->assertRedirect('/konsol');

        $user = User::where('email', 'penjual-baru@contoh.id')->firstOrFail();
        $toko = Store::where('name', 'Toko Penjual Baru')->firstOrFail();
        $this->assertNotNull(AvatarPreset::idPenjualResmi($user->avatar));
        $this->assertSame($user->avatar, $toko->avatar);

        $this->get('/toko/pengaturan/profil')->assertOk()
            ->assertSee('PP penjual khusus')
            ->assertSee('otomatis mendapat satu PP penjual secara random')
            ->assertSee('Pakai Penjual Kasir');

        $this->post('/toko/akun/avatar', ['preset' => 'penjual-kasir'])->assertRedirect();
        $this->assertSame('preset:penjual-kasir', $user->fresh()->avatar);
        $this->assertSame('preset:penjual-kasir', $toko->fresh()->avatar);
    }

    public function test_avatar_pilihan_lama_tidak_ditimpa_saat_buka_toko(): void
    {
        $this->post('/toko/daftar', [
            'name' => 'Penjual Lama', 'email' => 'penjual-lama@contoh.id',
            'phone' => '081298765402', 'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123', 'peran' => 'penjual',
        ]);
        $user = User::where('email', 'penjual-lama@contoh.id')->firstOrFail();
        $user->update(['avatar' => 'preset:hoodie-biru']);

        $this->post('/buka-toko', [
            'store_name' => 'Toko Pilihan Lama', 'city' => 'Rembang',
        ])->assertRedirect('/konsol');

        $toko = Store::where('name', 'Toko Pilihan Lama')->firstOrFail();
        $this->assertSame('preset:hoodie-biru', $user->fresh()->avatar);
        $this->assertNotNull(AvatarPreset::idPenjualResmi($toko->avatar));
    }
}
