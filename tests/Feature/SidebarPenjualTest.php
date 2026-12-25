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
            '/rekap-optimasi' => 'Rekap dan Optimasi', '/pengaturan-nara?tab=lanjutan' => 'Pengaturan Nara',
            '/sambungan' => 'Sambungan', '/kotak-masuk' => 'Kotak Masuk',
        ];
        foreach ($kasus as $url => $label) {
            $html = $this->actingAs($this->pemilik)->get($url)->assertOk()->getContent();
            preg_match_all('/class="konsol-menu aktif" data-label="([^"]+)"/', $html, $m);
            $this->assertSame([$label], $m[1], $url);
        }
    }
    public function test_kartu_toko_ringkas_nama_dan_jam_utuh(): void {
        $toko = $this->pemilik->store;
        $toko->update([
            'name' => 'KicksHub Semarang Sepatu Original',
            'city' => 'Semarang',
            'category' => 'Olahraga',
            'agent_open_time' => '07:00:00',
            'agent_close_time' => '21:00:00',
            'is_active' => true,
        ]);

        $this->actingAs($this->pemilik)->get('/konsol')->assertOk()
            ->assertDontSee('konsol-kartu-toko-atas', false)
            ->assertDontSee('>Olahraga</p>', false)
            ->assertSee('Selalu aktif 24 jam')
            ->assertSee('class="konsol-lihat-toko"', false)
            ->assertSee('Lihat toko')
            ->assertSee('id="lipat-kartu-sidebar"', false)
            ->assertSee('aria-controls="isi-kartu-sidebar"', false)
            ->assertSee('lp-kartu-sidebar-terbuka', false);

        $css = file_get_contents(resource_path('css/app.css'));
        foreach (['.konsol-kartu-gabung .konsol-kartu-toko-nama,.konsol-kartu-gabung .konsol-kartu-toko-meta{white-space:normal;overflow:visible;text-overflow:clip;overflow-wrap:anywhere}', '.konsol-menu-profil{position:fixed', 'calc(100vw - 24px)',
                  '.konsol-kartu-toko-bawah{', '.konsol-lihat-toko{display:inline-flex', '.konsol-kartu-isi{display:grid;grid-template-rows:1fr', '.konsol-kartu-gabung.terlipat .konsol-kartu-isi', 'html.kartu-sidebar-terlipat .konsol-kartu-gabung .konsol-kartu-isi', '.konsol-kartu-gabung .konsol-kartu-isi-dalam{margin-top:10px;padding:0;border-top:0}', '.konsol-kartu-gabung .konsol-kartu-toko-bawah{margin-top:0;padding:10px 12px;border-top:0;border-radius:14px'] as $penanda) {
            $this->assertStringContainsString($penanda, $css);
        }
    }
    public function test_kartu_gabungan_pemilik_toko_di_atas_tanpa_duplikat_kaki(): void {
        $this->pemilik->update(['name' => 'Pemilik KicksHub Semarang Sepatu Original']);
        $this->pemilik->store->update(['name' => 'KicksHub Semarang', 'city' => 'Semarang']);

        $html = $this->actingAs($this->pemilik)->get('/konsol')->assertOk()->getContent();
        $this->assertStringContainsString('class="konsol-kartu-nama">Pemilik KicksHub Semarang Sepatu Original</span>', $html);
        $this->assertStringContainsString('class="konsol-kartu-peran">Pemilik toko</span>', $html);
        $this->assertSame(1, substr_count($html, 'konsol-kartu-chevron'));
        $this->assertStringNotContainsString('tombol-profil-konsol', $html);
        $this->assertStringNotContainsString('konsol-profil-chevron', $html);
        $this->assertStringContainsString('class="konsol-kartu-menu"', $html);
        $this->assertStringContainsString('>Profil pengguna</span>', $html);
        $this->assertStringNotContainsString('Pemilik toko · Semarang', $html);
        $this->assertStringNotContainsString('konsol-kartu-toko-atas', $html);
        $this->assertStringNotContainsString('Semarang · Olahraga', $html);
        $this->assertStringContainsString('Selalu aktif 24 jam', $html);
        $this->assertStringNotContainsString('Pemilik KicksHub Semarang</p>', $html);
        $this->assertStringContainsString('class="konsol-avatar-gambar', $html);
        $this->assertStringNotContainsString('konsol-tema-indikator', $html);
        $this->assertSame(1, substr_count($html, '>Pemilik KicksHub Semarang Sepatu Original</span>'));
        $this->assertSame(1, substr_count($html, 'id="lipat-kartu-sidebar"'));
        $this->assertLessThan(strpos($html, 'konsol-nav'), strpos($html, 'konsol-kartu-pemilik'));
        $this->assertStringContainsString('konsol-kartu-gabung', $html);

        $css = file_get_contents(resource_path('css/app.css'));
        foreach ([
            '.konsol-kartu-kepala-tombol{display:grid;grid-template-columns:42px minmax(0,1fr) 30px',
            '.konsol-kartu-avatar{display:grid;place-items:center;width:42px;height:42px',
            '.konsol-kartu-nama{display:block;min-width:0',
            'white-space:normal;overflow:visible;text-overflow:clip;overflow-wrap:anywhere',
            '.konsol-kartu-menu a{display:flex;align-items:center;min-height:42px',
            '.konsol-tema-titik.aktif{box-shadow:0 0 0 2px var(--sb-tema-bg,#e8f4ff),0 0 0 4px var(--sb-aksen,#1d4ed8)}',
        ] as $penanda) {
            $this->assertStringContainsString($penanda, $css);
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
