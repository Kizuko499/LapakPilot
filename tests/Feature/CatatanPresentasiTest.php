<?php
namespace Tests\Feature;

use App\Models\Catatan;
use App\Models\Store;
use App\Models\User;
use App\Support\CatatanSlide;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatatanPresentasiTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;
    private Store $store;

    protected function setUp(): void {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->store = $this->pemilik->store;
        $this->actingAs($this->pemilik);
    }

    private function catatan(string $html, string $judul = 'Rencana Promo'): Catatan {
        return Catatan::create(['store_id' => $this->store->id, 'judul' => $judul,
            'isi_html' => $html, 'isi_teks' => strip_tags($html)]);
    }

    public function test_slide_dipecah_heading_paragraf_daftar_tabel_dan_kosong_jujur(): void {
        $html = '<h1>Pembuka</h1><p>Halo pembeli.</p><h2>Stok</h2><ul><li>Sepatu</li><li>Tas</li></ul>'
            . '<h2>Angka</h2><table><tr><th>Produk</th><th>Stok</th></tr><tr><td>Sepatu</td><td>3</td></tr></table>';
        $slide = CatatanSlide::dariCatatan($html, 'Rencana Promo', $this->store);
        $this->assertSame(['Pembuka', 'Stok', 'Angka'], array_column($slide, 'judul'));
        $this->assertStringContainsString('<ul>', $slide[1]['isi_html']);
        $this->assertStringContainsString('<table>', $slide[2]['isi_html']);

        $kosong = CatatanSlide::dariCatatan('<p></p>', 'Catatan Kosong', $this->store);
        $this->assertCount(1, $kosong);
        $this->assertTrue($kosong[0]['kosong']);

        $c = $this->catatan($html);
        $this->get('/catatan/' . $c->id . '/presentasi')->assertOk()
            ->assertSee('Daftar slide', false)->assertSee('Kanvas slide', false)
            ->assertSee('Presentasi')->assertSee('Pembuka');
    }

    public function test_editor_slide_simpan_otomatis_tema_urut_dan_sanitasi(): void {
        $c = $this->catatan('<h2>Lama</h2><p>Isi lama.</p>');
        $this->postJson('/catatan/' . $c->id . '/presentasi/simpan', [
            'judul_catatan' => 'Rencana Baru', 'tema' => 'navy',
            'slides' => [
                ['judul' => 'Kedua', 'isi_html' => '<p>Isi <strong>kedua</strong></p><script>alert(1)</script>'],
                ['judul' => 'Pertama', 'isi_html' => '<ul><li>Satu</li></ul>'],
            ],
        ])->assertOk()->assertJsonPath('ok', true)->assertJsonPath('slide.0.judul', 'Kedua');
        $c->refresh();
        $this->assertSame('Rencana Baru', $c->judul);
        $this->assertSame('navy', $c->presentasi_tema);
        $this->assertStringContainsString('<h2>Kedua</h2>', $c->isi_html);
        $this->assertStringContainsString('<hr>', $c->isi_html);
        $this->assertStringNotContainsString('<script', $c->isi_html);
        $this->assertStringContainsString('Isi kedua', $c->isi_teks);
    }

    public function test_presentasi_catatan_toko_lain_ditolak(): void {
        $lain = Store::create(['name' => 'Toko Asing Slide', 'slug' => 'toko-asing-slide-' . uniqid()]);
        $asing = Catatan::create(['store_id' => $lain->id, 'judul' => 'Rahasia',
            'isi_html' => '<p>rahasia</p>', 'isi_teks' => 'rahasia']);
        $this->get('/catatan/' . $asing->id . '/presentasi')->assertNotFound();
        $this->postJson('/catatan/' . $asing->id . '/presentasi/simpan', [
            'judul_catatan' => 'Bajakan', 'tema' => 'terang',
            'slides' => [['judul' => 'X', 'isi_html' => '<p>x</p>']],
        ])->assertNotFound();
    }
}
