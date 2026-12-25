<?php

namespace Tests\Feature;

use App\Models\Catatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UploadUiverseTest extends TestCase
{
    use RefreshDatabase;

    public function test_visual_upload_uiverse_di_catatan_nara_dan_media_produk(): void
    {
        $this->seed();
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $catatan = Catatan::create([
            'store_id' => $pemilik->store_id,
            'judul' => 'Catatan Upload',
            'isi_html' => '<p>Isi catatan upload.</p>',
            'isi_teks' => 'Isi catatan upload.',
        ]);

        $this->actingAs($pemilik)->get('/catatan/' . $catatan->id)->assertOk()
            ->assertSee('lp-upload', false)
            ->assertSee('Seret berkas ke sini')
            ->assertSee('Belum ada berkas dipilih')
            ->assertSee('Unggah lampiran')
            ->assertSee('data-lp-upload-catatan', false);

        $this->actingAs($pemilik)->get('/chat-agen')->assertOk()
            ->assertSee('upload-nara-penuh', false)
            ->assertSee('upload-panel-agen', false)
            ->assertSee('Seret berkas ke Nara')
            ->assertSee('data-lp-upload-toggle', false)
            ->assertSee('lp-upload-files', false);

        $this->actingAs($pemilik)->get('/katalog/baru')->assertOk()
            ->assertSee('Seret foto produk')
            ->assertSee('maksimal 9 foto dan 1 video')
            ->assertSee('data-media-input-foto', false)
            ->assertSee('data-media-video-row', false)
            ->assertSee('Belum ada video');

        $css = file_get_contents(resource_path('css/app.css'));
        $partial = file_get_contents(resource_path('views/partials/lp-upload-drop.blade.php'));
        foreach ([$css, $partial] as $isi) {
            $this->assertStringContainsString('From Uiverse.io by Yaya12085', $isi);
            $this->assertStringContainsString('MIT License, Copyright (c) Yaya12085 (Yaya Mohamed)', $isi);
        }
        $this->assertStringContainsString('.lp-upload-drop', $css);
        $this->assertStringContainsString('html.gelap .lp-upload-drop', $css);
    }
}
