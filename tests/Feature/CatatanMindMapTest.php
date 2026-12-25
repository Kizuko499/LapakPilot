<?php
namespace Tests\Feature;

use App\Models\Catatan;
use App\Models\Store;
use App\Models\User;
use App\Support\CatatanMindMap;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatatanMindMapTest extends TestCase {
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

    private function catatan(string $html, string $judul = 'Mind Map Toko'): Catatan {
        return Catatan::create(['store_id' => $this->store->id, 'judul' => $judul,
            'isi_html' => $html, 'isi_teks' => strip_tags($html)]);
    }

    public function test_pohon_dari_heading_daftar_dan_teks_bernomor(): void {
        $pohon = CatatanMindMap::dariCatatan(
            '<h2>Produk</h2><ul><li>Sepatu<ul><li>Runner</li></ul></li><li>Tas</li></ul><h2>Promo</h2><p>Kupon akhir pekan.</p>',
            'Mind Map Toko');
        $this->assertSame(['Produk', 'Promo'], array_column($pohon['cabang'], 'teks'));
        $this->assertSame('Sepatu', $pohon['cabang'][0]['anak'][0]['teks']);
        $this->assertSame('Runner', $pohon['cabang'][0]['anak'][0]['anak'][0]['teks']);
        $this->assertSame('Kupon akhir pekan.', $pohon['cabang'][1]['anak'][0]['teks']);

        $bernomor = CatatanMindMap::dariCatatan(
            '<p>Mind Map Toko 1. Toko 2. Produk 3. Promo 4. Pesanan 5. Pembeli 6. Keuangan</p>', 'Mind Map Toko');
        $this->assertSame(['Toko', 'Produk', 'Promo', 'Pesanan', 'Pembeli', 'Keuangan'],
            array_column($bernomor['cabang'], 'teks'));

        $kosong = CatatanMindMap::dariCatatan('<p></p>', 'Catatan Kosong');
        $this->assertSame([], $kosong['cabang']);
        $this->assertSame('', CatatanMindMap::svgMini($kosong));
        $this->assertStringContainsString('Pratinjau mind map', CatatanMindMap::svgMini($bernomor));
    }

    public function test_halaman_mindmap_dan_simpan_edit_node(): void {
        $c = $this->catatan('<p>Mind Map Toko 1. Toko 2. Produk 3. Promo</p>');
        $this->get('/catatan/' . $c->id . '/mindmap')->assertOk()
            ->assertSee('Mind Map')->assertSee('Pas layar')->assertSee('PNG')->assertSee('Produk');

        $this->postJson('/catatan/' . $c->id . '/mindmap/simpan', [
            'judul' => 'Mind Map Baru',
            'cabang' => [
                ['teks' => 'Produk <script>alert(1)</script>', 'anak' => [
                    ['teks' => 'Sepatu', 'anak' => [['teks' => 'Runner X']]],
                ]],
                ['teks' => 'Promo', 'anak' => []],
            ],
        ])->assertOk()->assertJsonPath('ok', true)->assertJsonPath('pohon.cabang.0.anak.0.teks', 'Sepatu');
        $c->refresh();
        $this->assertSame('Mind Map Baru', $c->judul);
        $this->assertStringContainsString('<h2>Promo</h2>', $c->isi_html);
        $this->assertStringContainsString('<li>Runner X</li>', $c->isi_html);
        $this->assertStringNotContainsString('<script>', $c->isi_html);
    }

    public function test_kartu_catatan_pratinjau_dan_toko_lain_ditolak(): void {
        $c = $this->catatan('<p>Mind Map Toko 1. Toko 2. Produk 3. Promo 4. Pesanan</p>');
        $this->get('/catatan')->assertOk()
            ->assertSee('Pratinjau mind map Mind Map Toko', false)
            ->assertSee('/catatan/' . $c->id . '/mindmap', false);

        $tokoLain = Store::where('id', '!=', $this->store->id)->first();
        if ($tokoLain) {
            $asing = Catatan::create(['store_id' => $tokoLain->id, 'judul' => 'Rahasia',
                'isi_html' => '<h2>A</h2><h2>B</h2>', 'isi_teks' => 'A B']);
            $this->get('/catatan/' . $asing->id . '/mindmap')->assertNotFound();
            $this->postJson('/catatan/' . $asing->id . '/mindmap/simpan', ['judul' => 'X', 'cabang' => []])
                ->assertNotFound();
        }
    }
}
