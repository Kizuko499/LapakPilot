<?php
namespace Tests\Feature;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TabBarFokusTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function pembeli(): User { return User::where('email', 'pembeli@contoh.id')->firstOrFail(); }
    private function runner(): Product { return Product::where('name', 'Sepatu Runner X')->firstOrFail(); }

    public function test_halaman_fokus_menyembunyikan_tab_bar_hp(): void {
        $p = $this->runner();
        $this->get('/toko/produk/' . $p->id)->assertOk()
            ->assertSee('data-halaman-fokus', false)
            ->assertSee('bar-aksi-bawah bar-aksi-fokus', false)
            ->assertSee('panel-varian-terbuka', false)
            ->assertSee('Semua produk');
        $this->actingAs($this->pembeli())->withSession(['cart' => [$p->id => 1]])
            ->get('/toko/checkout')->assertOk()->assertSee('data-halaman-fokus', false)
            ->assertSee('bar-aksi-bawah bar-aksi-fokus', false);
        $conv = Conversation::create(['store_id' => $p->store_id, 'user_id' => $this->pembeli()->id,
            'product_id' => $p->id, 'buyer_name' => 'Pembeli Demo', 'status' => 'agent']);
        $this->actingAs($this->pembeli())->get('/toko/chat/' . $conv->id)->assertOk()
            ->assertSee('data-halaman-fokus', false)
            ->assertSee('bar-aksi-bawah bar-aksi-fokus', false);
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('body.halaman-fokus .bar-bawah', $css);
        $this->assertStringContainsString('body.panel-varian-terbuka .bar-bawah', $css);
        $this->assertStringContainsString('padding-bottom: calc(12px + env(safe-area-inset-bottom))', $css);
    }

    public function test_halaman_utama_tetap_menampilkan_tab_bar(): void {
        foreach (['/', '/semua-toko'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('data-halaman-fokus', false)
                ->assertSee('id="bar-bawah"', false);
        }
        foreach (['/toko/keranjang', '/toko/pesanan', '/toko/asisten', '/toko/akun'] as $url) {
            $this->actingAs($this->pembeli())->get($url)->assertOk()
                ->assertDontSee('data-halaman-fokus', false)
                ->assertSee('id="bar-bawah"', false);
        }
    }
}
