<?php
namespace Tests\Feature;

use App\Models\Store;
use App\Models\TokoDiikuti;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KartuTokoProdukTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_dan_semua_toko_memakai_kartu_data_server_asli(): void
    {
        $this->seed(DatabaseSeeder::class);
        $toko = Store::where('name', 'KicksHub Semarang')->firstOrFail();
        $pengikut = User::factory()->create();
        TokoDiikuti::create(['user_id' => $pengikut->id, 'store_id' => $toko->id]);

        foreach (['/', '/semua-toko'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('data-kartu-toko="' . $toko->slug . '"', false)
                ->assertSee('lp-kartu-toko-sampul', false)
                ->assertSee('lp-kartu-toko-avatar', false)
                ->assertSee('<strong>1</strong><span class="lp-kata-pengikut"> pengikut</span>', false)
                ->assertSee('Lihat toko')
                ->assertSee('Ikuti');
        }
    }

    public function test_kartu_produk_rasio_baris_tetap_dan_tombol_bawah(): void
    {
        $this->seed(DatabaseSeeder::class);
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('lp-kartu-produk', $html);
        $this->assertStringContainsString('lp-kartu-produk-foto', $html);
        $this->assertStringContainsString('lp-kartu-produk-nama', $html);
        $this->assertStringContainsString('lp-kartu-produk-aksi', $html);
        $this->assertStringContainsString('Bisa Nego', $html);
        $this->assertStringContainsString('Harga Pas', $html);
        $this->assertStringContainsString('+ Keranjang', $html);
        $this->assertStringContainsString('<span class="lp-tombol-nego-teks">Nego</span>', $html);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('aspect-ratio:4/3', $css);
        $this->assertStringContainsString('.lp-kartu-produk-aksi{display:flex;gap:7px;margin-top:auto', $css);
        $this->assertStringContainsString('html.gelap .lp-kartu-toko', $css);
        $this->assertStringContainsString('.lp-tombol-nego,.lp-tombol-keranjang{display:inline-flex;height:36px;align-items:center;justify-content:center;gap:4px', $css);
        $this->assertStringContainsString('.lp-kartu-produk-aksi form{display:flex;flex:1 1 0;min-width:0}', $css);
        $this->assertStringContainsString('.lp-tombol-nego,.lp-tombol-keranjang{padding:0 2px;font-size:10.5px}', $css);
        $this->assertStringNotContainsString('.lp-tombol-nego{border:1px solid transparent;background:var(--kartu-soft);color:#1d4ed8;padding-left:2px', $css);
    }
}
