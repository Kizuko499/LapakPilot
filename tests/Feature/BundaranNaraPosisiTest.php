<?php

namespace Tests\Feature;

use Tests\TestCase;

class BundaranNaraPosisiTest extends TestCase
{
    public function test_bundaran_nara_tidak_terlalu_mojok_dan_panel_sejajar(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $chat = file_get_contents(resource_path('views/partials/agen-melayang.blade.php'));
        $status = file_get_contents(resource_path('views/partials/nara-status-bundaran.blade.php'));

        foreach ([$css, $chat, $status] as $isi) {
            $this->assertStringContainsString('var(--lp-nara-right,28px)', str_replace(' ', '', $isi));
            $this->assertStringContainsString('var(--lp-nara-bottom,28px)', str_replace(' ', '', $isi));
        }
        $this->assertStringContainsString('--lp-nara-right:20px;--lp-nara-bottom:20px', str_replace(' ', '', $css));
        $this->assertStringContainsString('.nara-status-panel{position:fixed;right:calc(var(--lp-nara-right,28px)', str_replace(' ', '', $css));
        $this->assertStringNotContainsString('right:calc(16px+env(safe-area-inset-right,0px));bottom:calc(var(--lp-nara-bottom,16px)', str_replace(' ', '', $chat.$status));
    }
}
