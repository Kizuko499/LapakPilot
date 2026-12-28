<?php
namespace Tests\Feature;

use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvatarTokoTest extends TestCase
{
    use RefreshDatabase;

    private function buatToko(?string $avatar): array
    {
        $toko = Store::create([
            'name' => 'Zebra Uji Avatar', 'slug' => 'zebra-uji-avatar', 'city' => 'Semarang',
            'category' => 'Olahraga', 'is_active' => true,
        ]);
        $pemilik = User::factory()->create([
            'name' => 'Pemilik Zebra', 'store_id' => $toko->id,
            'role' => 'seller', 'avatar' => $avatar,
        ]);
        $produk = Product::create([
            'store_id' => $toko->id, 'name' => 'Produk Avatar', 'price' => 100000,
            'stock' => 5, 'is_active' => true,
        ]);

        return [$toko, $pemilik, $produk];
    }

    public function test_avatar_custom_penjual_sinkron_di_kartu_sidebar_dan_header_toko(): void
    {
        [$toko, $pemilik, $produk] = $this->buatToko('avatars/pemilik-zebra.jpg');
        $src = 'storage/avatars/pemilik-zebra.jpg';

        foreach (['/', '/semua-toko', '/toko/' . $toko->slug, '/toko/produk/' . $produk->id] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('data-avatar-toko="custom"', false)
                ->assertSee($src, false)
                ->assertSee('Profil toko Zebra Uji Avatar, mengikuti avatar penjual');
        }

        $this->actingAs($pemilik)->get('/konsol')->assertOk()
            ->assertSee('data-avatar-toko="custom"', false)
            ->assertSee($src, false);
    }

    public function test_avatar_preset_penjual_dipakai_profil_toko(): void
    {
        [$toko] = $this->buatToko('preset:hoodie-biru');

        $this->get('/toko/' . $toko->slug)->assertOk()
            ->assertSee('data-avatar-toko="preset"', false)
            ->assertSee('Profil toko Zebra Uji Avatar, mengikuti avatar penjual');
    }

    public function test_avatar_penjual_kosong_memakai_pp_penjual_toko(): void
    {
        [$toko, $pemilik] = $this->buatToko(null);
        $pp = \App\Support\AvatarPreset::penjual()[\App\Support\AvatarPreset::idPenjualResmi($toko->avatar)];

        foreach (['/', '/semua-toko', '/toko/' . $toko->slug] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('data-avatar-toko="penjual"', false)
                ->assertSee($pp['gambar'], false)
                ->assertSee('lp-avatar-gambar-utuh', false)
                ->assertDontSee('data-avatar-toko="inisial"', false);
        }

        $this->actingAs($pemilik)->get('/konsol')->assertOk()
            ->assertSee('data-avatar-toko="penjual"', false)
            ->assertSee($pp['gambar'], false)
            ->assertDontSee('data-avatar-toko="inisial"', false);
    }

    public function test_preset_penjual_tidak_valid_memakai_pp_penjual_toko(): void
    {
        [$toko] = $this->buatToko('preset:tidak-ada');

        $this->get('/toko/' . $toko->slug)->assertOk()
            ->assertSee('data-avatar-toko="penjual"', false)
            ->assertDontSee('data-avatar-toko="inisial"', false);
    }

    public function test_path_custom_dengan_awalan_storage_tidak_dobel(): void
    {
        [$toko] = $this->buatToko('/storage/avatars/pemilik-zebra.jpg');

        $this->get('/toko/' . $toko->slug)->assertOk()
            ->assertSee('data-avatar-toko="custom"', false)
            ->assertSee('storage/avatars/pemilik-zebra.jpg', false)
            ->assertDontSee('storage/storage/avatars/pemilik-zebra.jpg', false)
            ->assertSee("this.dataset.avatarToko='anonim'", false);
    }

    public function test_toko_tanpa_pemilik_memakai_pp_penjual_random(): void
    {
        $toko = Store::create([
            'name' => 'Zebra Tanpa Pemilik', 'slug' => 'zebra-tanpa-pemilik', 'city' => 'Semarang',
            'category' => 'Olahraga', 'is_active' => true,
        ]);
        Product::create([
            'store_id' => $toko->id, 'name' => 'Produk Tanpa Pemilik', 'price' => 100000,
            'stock' => 5, 'is_active' => true,
        ]);

        $this->get('/toko/' . $toko->slug)->assertOk()
            ->assertSee('data-avatar-toko="penjual"', false)
            ->assertDontSee('data-avatar-toko="inisial"', false);
    }

    public function test_avatar_preset_mengisi_bingkai_tanpa_padding_persen(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString(
            '.lp-avatar-gambar-utuh{object-fit:cover!important;padding:0!important}',
            $css
        );
        $this->assertStringNotContainsString('lp-avatar-gambar-utuh{object-fit:contain!important;padding:7%}', $css);
    }
}
