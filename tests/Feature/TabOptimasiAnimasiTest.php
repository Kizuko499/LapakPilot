<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TabOptimasiAnimasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_tab_optimasi_atas_dan_bawah_segmented_sinkron(): void
    {
        $this->seed();
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();

        $html = $this->actingAs($pemilik)->get('/rekap-optimasi?tab=tugas')->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'data-segmented-grup="optimasi"'));
        foreach (['#tugas', '#pesanan', '#katalog', '#nego'] as $hash) {
            $this->assertGreaterThanOrEqual(2, substr_count($html, 'href="' . $hash . '"'));
        }
        $this->assertStringContainsString('opt-tab lp-segmented', $html);
        $this->assertStringContainsString('opt-bawah lp-segmented', $html);
    }

    public function test_segmented_sejenis_dan_animasi_isi_terpasang(): void
    {
        $this->seed();
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->actingAs($pemilik);

        $this->get('/ulasan')->assertOk()
            ->assertSee('lp-tab-ulasan lp-segmented', false)
            ->assertSee('data-segmented', false);
        $this->get('/rekap-optimasi?tab=ringkasan')->assertOk()
            ->assertSee('rekap-rentang lp-segmented lp-thumb-lembut', false);

        $js = file_get_contents(resource_path('views/partials/poles-animasi.blade.php'));
        foreach ([
            'data-segmented',
            'segmentedGrup',
            'lp-tab-isi-masuk',
            'hashchange',
            'ResizeObserver',
            "behavior: gerak() ? 'smooth' : 'auto'",
            "t.setAttribute('aria-current', 'true')",
        ] as $penanda) {
            $this->assertStringContainsString($penanda, $js);
        }

        $css = file_get_contents(resource_path('css/app.css'));
        foreach ([
            '@keyframes lp-tab-isi-masuk',
            '.lp-segmented.lp-thumb-lembut .lp-thumb',
            'prefers-reduced-motion:reduce',
        ] as $penanda) {
            $this->assertStringContainsString($penanda, $css);
        }
        $this->assertMatchesRegularExpression(
            '/prefers-reduced-motion:reduce\)\{[^}]*\.lp-tab-isi-masuk[^}]*animation:none!important/s',
            $css
        );
    }
}
