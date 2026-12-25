<?php

namespace Tests\Feature;

use Tests\TestCase;

class PersetujuanNaraGelapTest extends TestCase
{
    public function test_tombol_dan_lencana_persetujuan_mode_malam_navy_kontras(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        foreach ([
            'html.gelap .antrean-chip{',
            'html.gelap .antrean-chip-mendesak{',
            'html.gelap .antrean-sensitif{color:#7dd3fc}',
            'html.gelap .antrean-tolak{',
            'background:#16233c;',
            'html.gelap .antrean-detail{',
            'background:#1a2947;',
            'html.gelap .konsol-shell main :is(a,button).border-slate-300',
            'html.gelap .konsol-shell main label.border-slate-200',
            'html.gelap .konsol-shell main :is(input[type="checkbox"],input[type="radio"])',
            'accent-color:#38bdf8;',
            'html.gelap .konsol-shell main .bg-sky-100',
            'html.gelap .konsol-shell main .bg-emerald-100',
        ] as $aturan) {
            $this->assertStringContainsString($aturan, $css);
        }
    }

    public function test_bar_kepala_nara_tepat_tengah_tanpa_offset(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $panel = file_get_contents(resource_path('views/partials/agen-melayang.blade.php'));

        $this->assertStringContainsString('class="panel-agen-aksi-bar"', $panel);
        $this->assertStringContainsString('grid-template-columns:auto minmax(0,1fr) auto;', $css);
        $this->assertStringContainsString('.panel-agen-aksi-bar{', $css);
        $this->assertStringContainsString('align-items:center;', $css);
        $this->assertStringContainsString('justify-content:center;', $css);
        $this->assertStringContainsString('margin:0;', $css);
        $this->assertStringContainsString('transform:none;', $css);
        $this->assertStringContainsString('.panel-agen-konteks{', $css);
        $this->assertStringContainsString('grid-column:1/-1;', $css);
    }
}
