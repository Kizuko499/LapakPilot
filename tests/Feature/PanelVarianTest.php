<?php
namespace Tests\Feature;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelVarianTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function pembeli(): User { return User::where('email', 'pembeli@contoh.id')->firstOrFail(); }
    private function runner(): Product { return Product::where('name', 'Sepatu Runner X')->firstOrFail(); }

    public function test_panel_varian_tampil_tanpa_varian_karangan_dan_bar_di_atas_tab(): void {
        $p = $this->runner();
        $this->get('/toko/produk/' . $p->id)->assertOk()
            ->assertSee('Pilih varian dan jumlah')
            ->assertSee('Satu pilihan, produk ini tidak punya varian')
            ->assertSee('data-buka-panel-varian="beli"', false)
            ->assertSee('data-buka-panel-varian="keranjang"', false)
            ->assertSee('bar-aksi-bawah', false)
            ->assertSee('Stok tersedia')
            ->assertSee('Total harga');
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('.bar-aksi-bawah { bottom: calc(92px + env(safe-area-inset-bottom)); }', $css);
    }

    public function test_qty_wajib_integer_minimal_satu_maksimal_stok(): void {
        $p = $this->runner();
        foreach ([0, -1, '1.5', 'abc', $p->stock + 1] as $qty) {
            $this->actingAs($this->pembeli())->post('/toko/keranjang/' . $p->id, ['qty' => $qty])
                ->assertSessionHasErrors('qty');
            $this->actingAs($this->pembeli())->post('/toko/beli/' . $p->id, ['qty' => $qty])
                ->assertSessionHasErrors('qty');
        }
        $this->actingAs($this->pembeli())->post('/toko/keranjang/' . $p->id, ['qty' => 2])
            ->assertRedirect()->assertSessionHas('sukses');
        $this->assertSame(2, session('cart')[$p->id]);
    }
}
