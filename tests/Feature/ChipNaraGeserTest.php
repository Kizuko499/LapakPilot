<?php

namespace Tests\Feature;

use Tests\TestCase;

class ChipNaraGeserTest extends TestCase
{
    public function test_chip_aksi_cepat_nara_bisa_digeser_mouse_sentuh_dan_roda(): void
    {
        $blade = file_get_contents(resource_path('views/partials/agen-melayang.blade.php'));
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('data-chip-geser', $blade);
        $this->assertStringContainsString('geser untuk melihat pilihan lain', $blade);
        $this->assertStringContainsString("relChip.addEventListener('pointerdown'", $blade);
        $this->assertStringContainsString("relChip.addEventListener('pointermove'", $blade);
        $this->assertStringContainsString("relChip.addEventListener('wheel'", $blade);
        $this->assertStringContainsString('abaikanKlikChipSampai', $blade);
        $this->assertStringContainsString("e.key !== 'ArrowRight'", $blade);

        $this->assertStringContainsString('scroll-snap-type:x proximity', $css);
        $this->assertStringContainsString('scroll-snap-align:start', $css);
        $this->assertStringContainsString('overscroll-behavior-x:contain', $css);
        $this->assertStringContainsString('padding:2px 16px 10px 2px', $css);
        $this->assertStringContainsString('.panel-agen-chip.digeser{cursor:grabbing', $css);
    }
}
