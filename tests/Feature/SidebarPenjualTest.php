<?php
namespace Tests\Feature;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class SidebarPenjualTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;
    protected function setUp(): void {
        parent::setUp(); $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }
    public function test_satu_menu_aktif_sesuai_rute_termasuk_nego_dan_sambungan(): void {
        $kasus = [
            '/konsol' => 'Ringkasan', '/pesanan' => 'Pesanan', '/katalog' => 'Produk',
            '/kupon' => 'Produk', '/persetujuan' => 'Antrean Persetujuan',
            '/nego-lanjutan' => 'Nego Lanjutan', '/ulasan' => 'Ulasan Pembeli',
            '/rekap' => 'Rekap', '/pagar' => 'Pengaturan Agen', '/asisten' => 'Pengaturan Agen',
            '/sambungan' => 'Sambungan', '/kotak-masuk' => 'Kotak Masuk',
        ];
        foreach ($kasus as $url => $label) {
            $html = $this->actingAs($this->pemilik)->get($url)->assertOk()->getContent();
            preg_match_all('/class="konsol-menu aktif" data-label="([^"]+)"/', $html, $m);
            $this->assertSame([$label], $m[1], $url);
        }
    }
    public function test_rail_mini_overlay_hamburger_tooltip_dan_indikator(): void {
        $this->actingAs($this->pemilik)->get('/konsol')->assertOk()
            ->assertSee('id="buka-drawer-konsol"', false)
            ->assertSee('aria-controls="sidebar-konsol"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('id="latar-drawer-konsol" class="konsol-latar"', false)
            ->assertSee('konsol-indikator', false)
            ->assertSee('id="konsol-tooltip"', false)
            ->assertSee('data-label="Nego Lanjutan"', false)
            ->assertSee('data-label="Sambungan"', false)
            ->assertSee('konsol-tutup-hamburger', false)
            ->assertDontSee('saklar-sidebar-konsol', false)
            ->assertDontSee('sidebar-konsol-tertutup', false);
        $css = file_get_contents(resource_path('css/app.css'));
        foreach (['width:76px', 'width:288px', 'sidebar-konsol-terbuka', 'konsol-indikator',
                  'transition:transform 200ms ease-out,width 200ms ease-out',
                  'prefers-reduced-motion:reduce', 'translateY(6px)'] as $penanda) {
            $this->assertStringContainsString($penanda, $css);
        }
    }
}
