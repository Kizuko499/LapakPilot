<?php
namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubtabNaraTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail());
    }

    public function test_bar_subtab_tetap_tampil_di_semua_subhalaman_pengaturan_nara(): void
    {
        foreach ([
            '/pengaturan-nara?tab=lanjutan' => 'Pengaturan Nara',
            '/pengaturan-nara?tab=margin' => 'Audit Margin',
            '/pengaturan-nara?tab=pemasok' => 'Pemasok',
            '/pemasok/baru' => 'Pemasok',
        ] as $url => $aktif) {
            $html = $this->get($url)->assertOk()
                ->assertSee('aria-label="Subtab Pengaturan Nara"', false)
                ->assertSee('lp-subtab', false)
                ->getContent();
            // Tiga tab, satu fungsi tiap tab. Chat dan statistik bukan tab lagi.
            foreach (['Pengaturan Nara', 'Audit Margin', 'Pemasok'] as $label) {
                $this->assertStringContainsString('>' . $label . '</a>', $html, "$url kehilangan subtab $label");
            }
            $this->assertSame(3, substr_count($html, 'class="lp-subtab-item'));
            $this->assertStringNotContainsString('>Pengaturan lanjutan</a>', $html);
            $this->assertStringNotContainsString('>Pagar harga dan jam kerja</a>', $html);
            $this->assertMatchesRegularExpression(
                '/aria-current="page"\s*>\s*' . preg_quote($aktif, '/') . '<\/a>/',
                $html,
                "$url subtab aktif harus $aktif"
            );
            // Statistik tetap bisa dibuka dari chip aksi halaman Pengaturan
            // Nara, bukan tab dobel. Subhalaman lain cukup bundaran Nara.
            if (str_starts_with($url, '/pengaturan-nara')) {
                $this->assertStringContainsString('data-buka-nara data-perintah-nara="Statistik Nara"', $html);
            }
        }
    }

    public function test_subtab_nara_pill_bergeser_hover_fokus_dan_fade_konten(): void
    {
        $html = $this->get('/pengaturan-nara?tab=margin')->assertOk()
            ->assertSee('lp-subtab-nara', false)
            ->assertSee('data-subtab-nara', false)
            ->assertSee('data-aktif-kunci="margin"', false)
            ->assertSee('data-kunci="margin" class="lp-subtab-item aktif-seg"', false)
            ->getContent();
        // Route tab pagar lama redirect ke tab gabungan, anchor pagar harga.
        $this->get('/pengaturan-nara?tab=pagar')->assertRedirect('/pengaturan-nara?tab=lanjutan#pagar-harga');
        $this->get('/pagar')->assertRedirect('/pengaturan-nara?tab=lanjutan#pagar-harga');
        $gabungan = $this->get('/pengaturan-nara?tab=lanjutan')->assertOk()
            ->assertSee('data-aktif-kunci="lanjutan"', false)
            ->assertSee('Pagar harga dan aturan Nara')->assertSee('Harga lantai per produk')
            ->assertSee('Ongkir toko')->getContent();
        // Jam aktif dan batas nominal hanya satu tempat, tidak dobel di pagar.
        $this->assertStringNotContainsString('Jam kerja Nara mulai', $gabungan);
        $this->assertStringNotContainsString('Batas pesanan mandiri', $gabungan);
        $this->get('/margin')->assertRedirect('/pengaturan-nara?tab=margin');
        $this->get('/pengaturan-nara?tab=pemasok')->assertOk()->assertSee('data-aktif-kunci="pemasok"', false);
        $this->get('/pemasok')->assertRedirect('/pengaturan-nara?tab=pemasok');
        // Pill meluncur dari tab sebelumnya, konten crossfade, reduced motion dihormati.
        $this->assertStringContainsString('lp-subtab-dari', $html);
        $this->assertStringContainsString('lp-crossfade-keluar', $html);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $html);
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('.lp-subtab-nara .lp-thumb{transition:transform 320ms', $css);
        $this->assertStringContainsString('.lp-subtab-nara.lp-thumb-siap>.lp-subtab-item:hover', $css);
    }

    public function test_pill_aktif_tidak_hilang_saat_bar_digeser(): void
    {
        // Hover hanya pratinjau: aktif-seg tetap di tab aktif, geser bar
        // (roda/swipe) membatalkan pratinjau mouse dan pill pulang.
        $html = $this->get('/pengaturan-nara?tab=pemasok')->assertOk()->getContent();
        $this->assertStringContainsString("t.classList.toggle('aktif-seg', t === pilihanTetap)", $html);
        $this->assertStringContainsString("t.classList.toggle('pratinjau-seg', t === pratinjauEl)", $html);
        $this->assertStringContainsString("nav.addEventListener('scroll', batalPratinjauGeser", $html);
        $this->assertStringContainsString("nav.addEventListener('wheel', batalPratinjauGeser", $html);
        $this->assertStringContainsString("nav.addEventListener('pointercancel'", $html);
        $this->assertStringContainsString("if (e.pointerType === 'touch') return;", $html);
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('.lp-segmented.lp-thumb-siap>a.pratinjau-seg', $css);
        $this->assertStringContainsString('.lp-segmented.lp-thumb-siap.lp-pratinjau>a.aktif-seg', $css);
    }

    public function test_grup_subtab_penjual_lain_lebar_pas_isi(): void
    {
        foreach (['/katalog', '/pesanan', '/rekap-optimasi'] as $url) {
            $this->get($url)->assertOk()->assertSee('lp-segmented lp-subtab', false);
        }
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('.lp-subtab{display:flex', $css);
        $this->assertStringContainsString('width:fit-content;max-width:100%;overflow-x:auto', $css);
    }

    public function test_tutup_pengaturan_nara_peringatan_belum_simpan_dan_lipat_seksi(): void
    {
        $html = $this->get('/pengaturan-nara?tab=lanjutan')->assertOk()
            ->assertSee('data-pengaturan-nara-panel', false)
            ->assertSee('aria-label="Tutup Pengaturan Nara"', false)
            ->assertSee('data-tutup-pengaturan-nara', false)
            ->assertSee('Perubahan belum disimpan')
            ->assertSee('Buang perubahan dan tutup')
            ->assertSee('Tetap di sini')
            ->assertSee('data-lipat-seksi="ongkir"', false)
            ->assertSee('data-lipat-seksi="pagar"', false)
            ->assertSee('data-lipat-seksi="lantai"', false)
            ->assertSee('aria-controls="isi-ongkir-nara"', false)
            ->assertSee('aria-controls="isi-pagar-nara"', false)
            ->assertSee('Simpan ongkir')->assertSee('Simpan Pagar')
            ->getContent();
        // Tutup kembali ke konsol, Escape dan klik latar modal ditangani,
        // perubahan kotor dibandingkan dari potret formulir awal.
        $this->assertStringContainsString("var tujuan = '/konsol';", $html);
        $this->assertStringContainsString("e.key === 'Escape'", $html);
        $this->assertStringContainsString('data-nara-panel-batal', $html);
        $this->assertStringContainsString('function kotor()', $html);
        $this->assertStringContainsString('lp-lipat-nara-', $html);
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('@keyframes naraPanelMasuk', $css);
        $this->assertStringContainsString('.nara-seksi.terlipat .nara-seksi-isi{grid-template-rows:0fr', $css);
        $this->assertStringContainsString('@media(prefers-reduced-motion:reduce)', $css);
        // Tab lain tetap punya tombol tutup halaman.
        $this->get('/pengaturan-nara?tab=margin')->assertOk()
            ->assertSee('aria-label="Tutup Pengaturan Nara"', false);
    }
}
