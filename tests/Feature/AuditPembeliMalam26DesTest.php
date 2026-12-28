<?php
namespace Tests\Feature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AuditPembeliMalam26DesTest extends TestCase {
    use RefreshDatabase;
    public function test_saran_cari_tidak_innerhtml(): void {
        $this->get('/')->assertOk()->assertDontSee('x.label+\'</span>', false);
        $this->assertStringContainsString('s.textContent=x.label', file_get_contents(resource_path('views/shop/index.blade.php')));
    }
    public function test_api_produk_arsip_404(): void {
        $this->seed();
        $p = \App\Models\Product::first();
        $p->update(['archived_at' => now()]);
        $this->getJson('/api/v1/produk/' . $p->id)->assertNotFound();
    }
    public function test_nominal_jutaan(): void {
        $this->assertSame(1500000, \App\Services\Agent\IntentStub::nominal('tawar 1.500.000 ya'));
    }
    public function test_404_bermerek(): void {
        $this->get('/toko/produk/999999')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }
}
