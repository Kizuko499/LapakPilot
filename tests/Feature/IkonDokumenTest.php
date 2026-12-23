<?php

namespace Tests\Feature;

use App\Support\IkonDokumenGambar;
use Tests\TestCase;

class IkonDokumenTest extends TestCase
{
    public function test_semua_format_punya_ikon_data_uri_webp(): void
    {
        foreach (['pdf', 'xlsx', 'docx', 'csv', 'md', 'zip'] as $format) {
            $uri = IkonDokumenGambar::uri($format);
            $this->assertNotNull($uri, $format);
            $this->assertStringStartsWith('data:image/webp;base64,', $uri);
            $this->assertFileExists(public_path("images/ikon-dokumen/{$format}.webp"));
        }
    }

    public function test_alias_dan_nama_berkas_dikenali(): void
    {
        $this->assertSame(IkonDokumenGambar::uri('xlsx'), IkonDokumenGambar::uri('excel'));
        $this->assertSame(IkonDokumenGambar::uri('docx'), IkonDokumenGambar::uri('laporan.docx'));
        $this->assertSame(IkonDokumenGambar::uri('md'), IkonDokumenGambar::uri('markdown'));
        $this->assertNull(IkonDokumenGambar::uri('exe'));
    }

    public function test_kartu_berkas_memakai_ikon_gambar_bukan_label_generik(): void
    {
        $html = view('partials.kartu-berkas', ['berkas' => [
            'format' => 'pdf',
            'format_label' => 'PDF',
            'judul' => 'Ringkasan laba',
            'nama' => 'ringkasan.pdf',
            'ukuran' => '6 KB',
            'berlaku_sampai' => '30 Des 2026',
            'url' => '/unduh',
        ]])->render();

        $this->assertStringContainsString('kartu-berkas-ikon-gambar', $html);
        $this->assertStringContainsString('data:image/webp;base64,', $html);
        $this->assertStringContainsString('Unduh PDF', $html);
        $this->assertStringNotContainsString('class="kartu-berkas-ikon"', $html);
    }
}
