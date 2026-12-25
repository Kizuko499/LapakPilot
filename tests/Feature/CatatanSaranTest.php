<?php
namespace Tests\Feature;

use App\Models\Catatan;
use App\Models\CatatanTautan;
use App\Models\Kupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatatanSaranTest extends TestCase {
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

    public function test_catatan_cepat_tautan_dua_arah_dan_idor(): void {
        $produk = Product::where('store_id', $this->store->id)->firstOrFail();
        $pesanan = Order::where('store_id', $this->store->id)->firstOrFail();
        $kupon = Kupon::create(['store_id' => $this->store->id, 'kode' => 'UJI10', 'jenis' => 'persen', 'persen' => 10, 'aktif' => true]);

        foreach ([['produk', $produk->id], ['pesanan', $pesanan->id], ['kupon', $kupon->id]] as [$jenis, $id]) {
            $this->post('/catatan/cepat', ['jenis' => $jenis, 'target_id' => $id])->assertRedirect();
            $this->assertDatabaseHas('catatans', ['store_id' => $this->store->id, 'sumber_jenis' => $jenis, 'sumber_id' => $id]);
            $this->assertDatabaseHas('catatan_tautans', ['store_id' => $this->store->id, 'jenis' => $jenis, 'target_id' => $id]);
        }
        $this->get('/katalog/' . $produk->id . '/ubah')->assertOk()->assertSee('Catatan terkait')->assertSee('Catatan produk:');
        $this->get('/kupon')->assertOk()->assertSee('Catatan kupon UJI10');
        $this->get('/catatan')->assertOk()->assertSee('Kalender')->assertSee('Kanban tugas')->assertSee('Template siap pakai');

        $asing = Store::create(['name' => 'Toko Asing Saran', 'slug' => 'toko-asing-saran-' . uniqid()]);
        $produkAsing = Product::create(['store_id' => $asing->id, 'name' => 'Produk Rahasia Asing', 'price' => 100000, 'stock' => 1]);
        $this->post('/catatan/cepat', ['jenis' => 'produk', 'target_id' => $produkAsing->id])->assertNotFound();
        $catatan = Catatan::where('store_id', $this->store->id)->firstOrFail();
        $this->post('/catatan/' . $catatan->id . '/tautan', ['jenis' => 'produk', 'target_id' => $produkAsing->id])->assertNotFound();
        $this->assertDatabaseMissing('catatan_tautans', ['target_id' => $produkAsing->id]);
    }

    public function test_simpan_otomatis_pengingat_berulang_kanban_dan_kalender(): void {
        $c = Catatan::create(['store_id' => $this->store->id, 'judul' => 'Operasional',
            'isi_html' => '<p>Awal</p>', 'isi_teks' => 'Awal',
            'pengingat_at' => now()->startOfMonth()->addDays(2)->setTime(9, 0), 'pengingat_ulang' => 'mingguan',
            'tugas' => [['teks' => 'Cek stok', 'status' => 'belum', 'selesai' => false, 'tempo' => now()->toDateString()]]]);

        $this->postJson('/catatan/' . $c->id . '/simpan-otomatis', [
            'judul' => 'Operasional Baru', 'isi_html' => '<p>Isi otomatis tersimpan</p>',
            'pengingat_at' => $c->pengingat_at->format('Y-m-d\TH:i'), 'pengingat_ulang' => 'mingguan',
            'tugas' => json_encode([['teks' => 'Cek stok', 'status' => 'proses', 'tempo' => now()->toDateString()]]),
        ])->assertOk()->assertJsonPath('ok', true);
        $c->refresh();
        $this->assertSame('Operasional Baru', $c->judul);
        $this->assertSame('mingguan', $c->pengingat_ulang);
        $this->assertSame('proses', $c->tugas[0]['status']);

        $this->get('/catatan/kanban')->assertOk()->assertSee('Sedang proses')->assertSee('Cek stok');
        $this->post('/catatan/' . $c->id . '/tugas/status', ['indeks' => 0, 'status' => 'selesai'])->assertRedirect();
        $this->assertTrue($c->fresh()->tugas[0]['selesai']);
        $this->get('/catatan/kalender?bulan=' . now()->format('Y-m'))->assertOk()
            ->assertSee('Kalender tugas dan pengingat')->assertSee('Pengingat mingguan')->assertSee('Operasional Baru');
        $this->get('/catatan/' . $c->id)->assertOk()->assertSee('Mode fokus')->assertSee('Tautan dua arah')
            ->assertSee('Pengingat berulang')->assertSee('Tabel data toko dari Nara');
    }

    public function test_dropdown_tautan_satu_chevron_dan_template_judul_utuh(): void {
        $c = Catatan::create(['store_id' => $this->store->id, 'judul' => 'Uji tampilan', 'isi_html' => '<p>Isi</p>', 'isi_teks' => 'Isi']);
        $this->get('/catatan')->assertOk()
            ->assertSee('lp-template-catatan-grid', false)
            ->assertSee('lp-template-catatan-judul', false)
            ->assertSee('Cek stok mingguan')->assertSee('Rekap keuangan')->assertSee('SOP toko')
            ->assertSee('stroke-width="1.5"', false)->assertDontSee('bg-lp-deep text-lp-sky', false);
        $this->get('/catatan/' . $c->id)->assertOk()
            ->assertSee('lp-catatan-pilih', false)
            ->assertSee('Pilih produk')->assertSee('Pilih pesanan')->assertSee('Pilih kupon');
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString("select.lp-catatan-pilih{appearance:none", $css);
        $this->assertStringContainsString("background-position:right 14px center", $css);
        $this->assertStringContainsString(".lp-template-catatan-judul{overflow:visible", $css);
        $this->assertStringContainsString(".lp-template-catatan-ikon{display:grid;place-items:center;width:42px;height:42px;flex:none;border:1px solid #dbeafe", $css);
        $this->assertStringContainsString("html.gelap .lp-template-catatan-ikon{background:rgb(125 211 252/.1)", $css);
    }
}
