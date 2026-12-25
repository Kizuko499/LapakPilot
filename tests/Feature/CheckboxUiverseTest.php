<?php

namespace Tests\Feature;

use App\Models\Catatan;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckboxUiverseTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkbox_uiverse_di_tugas_catatan_dan_keranjang(): void
    {
        $this->seed();
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $produk = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $catatan = Catatan::create([
            'store_id' => $pemilik->store_id,
            'judul' => 'Catatan Tugas Checkbox',
            'isi_html' => '<p>Isi tugas.</p>',
            'isi_teks' => 'Isi tugas.',
            'tugas' => [
                ['teks' => 'Cek stok', 'selesai' => true, 'status' => 'selesai', 'tempo' => null],
                ['teks' => 'Siapkan promo', 'selesai' => false, 'status' => 'belum', 'tempo' => null],
            ],
        ]);

        $this->actingAs($pemilik)->get('/catatan/' . $catatan->id)->assertOk()
            ->assertSee('lp-check', false)
            ->assertSee('lp-check-mark', false)
            ->assertSee('aria-label="Tugas selesai"', false)
            ->assertSee("querySelector('.lp-check > input')", false);

        $this->actingAs($pembeli)->post('/toko/keranjang/' . $produk->id)->assertRedirect();
        $this->actingAs($pembeli)->get('/toko/keranjang')->assertOk()
            ->assertSee('id="pilih-semua"', false)
            ->assertSee('name="pilih[]"', false)
            ->assertSee('data-pilih', false)
            ->assertSee('lp-check-mark', false)
            ->assertSee('Pilih Sepatu Runner X untuk dibeli');

        foreach ([
            resource_path('css/app.css'),
            resource_path('views/shop/cart.blade.php'),
            resource_path('views/catatan/editor.blade.php'),
        ] as $berkas) {
            $isi = file_get_contents($berkas);
            $this->assertStringContainsString('From Uiverse.io by elijahgummer', $isi);
            $this->assertStringContainsString('friendly-wombat-2', $isi);
            $this->assertStringContainsString('MIT License, Copyright (c) Farrel Putra', $isi);
        }

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('.lp-check>input:checked+.lp-check-mark', $css);
        $this->assertStringContainsString('.lp-check>input:focus-visible+.lp-check-mark', $css);
        $this->assertStringContainsString('html.gelap .lp-check', $css);
        $this->assertStringContainsString('@media(prefers-reduced-motion:reduce){.lp-check-mark{transition:none}}', $css);
    }
}
