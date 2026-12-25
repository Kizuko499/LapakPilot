<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PolesHpAnimasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->actingAs($pemilik);
    }

    public function test_kartu_produk_dan_form_tambah_rapi_di_hp(): void
    {
        $this->get('/katalog')->assertOk()
            ->assertSee('lp-produk-kartu', false)
            ->assertSee('lp-produk-stat', false)
            ->assertSee('lp-produk-harga', false)
            ->assertSee('lp-produk-aksi', false)
            ->assertSee('Dilihat')->assertSee('Keranjang')->assertSee('Konversi')->assertSee('Rating')
            ->assertSee('data-segmented', false);
        $this->get('/katalog/baru')->assertOk()
            ->assertSee('Tambah produk')
            ->assertSee('lp-form-harga', false)
            ->assertSee('lp-cek-produk', false)
            ->assertSee('lp-form-aksi', false)
            ->assertSee('Tambahkan Panduan')->assertSee('Tambahkan Info Penting')
            ->assertSee('Harga modal')->assertSee('Harga lantai')->assertSee('Simpan produk')->assertSee('Batal');
    }

    public function test_animasi_segmented_accordion_metrik_dan_roda_tanggal(): void
    {
        foreach (['/konsol', '/pesanan', '/rekap-optimasi', '/katalog', '/pagar'] as $url) {
            $this->get($url)->assertOk()->assertSee('data-segmented', false)
                ->assertSee('lp-tanggal-pill', false);
        }
        $this->get('/konsol')->assertOk()
            ->assertSee('data-count-up', false)
            ->assertSee('data-teks-akhir', false)
            ->assertSee('lp-bento', false)
            ->assertSee('lp-bar-isi', false)
            ->assertSee('aria-expanded', false);
        $this->get('/pesanan')->assertOk()->assertSee('data-status-tanggal="Dari"', false);
        $this->get('/rekap-optimasi?tab=ringkasan')->assertOk()
            ->assertSee('data-status-tanggal="Sampai"', false)
            ->assertSee('data-stagger', false);
        $this->get('/kupon')->assertOk()
            ->assertSee('data-status-tanggal="Mulai"', false)
            ->assertSee('data-status-tanggal="Berlaku sampai"', false);
        $this->get('/catatan')->assertOk()->assertSee('data-stagger', false);
        $this->get('/sambungan')->assertOk()
            ->assertSee('data-accordion-grup', false)
            ->assertSee('data-accordion', false)
            ->assertSee('lp-chevron', false);

        $css = file_get_contents(resource_path('css/app.css'));
        foreach ([
            'grid-template-columns:repeat(3,minmax(0,1fr))',
            'grid-template-columns:repeat(2,minmax(0,1fr))',
            '@keyframes lp-geser-kanan',
            'scroll-snap-type:y mandatory',
            'mask-image:linear-gradient(180deg,transparent',
            '@keyframes lp-bento-zoom',
            'transition:transform 250ms',
            'rotate(180deg)',
            'prefers-reduced-motion:reduce',
            'overflow-x:clip',
        ] as $penanda) {
            $this->assertStringContainsString($penanda, $css);
        }
        $js = file_get_contents(resource_path('views/partials/poles-animasi.blade.php'));
        foreach (['IntersectionObserver', 'aria-activedescendant', 'ArrowDown', 'Ketik tanggal', 'tutupGrupLain', 'sessionStorage'] as $penanda) {
            $this->assertStringContainsString($penanda, $js . file_get_contents(resource_path('views/layouts/console.blade.php')));
        }
    }
}
