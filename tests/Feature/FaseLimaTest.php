<?php
namespace Tests\Feature;

use App\Models\Approval;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Store;
use App\Services\Agent\Tools\AuditMargin;
use App\Services\Agent\Tools\RapikanKatalog;
use App\Services\Agent\Tools\UsulPesananUlang;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaseLimaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->sebagaiPenjualDemo();
    }

    private function produk(string $nama): Product
    {
        return Product::where('name', $nama)->firstOrFail();
    }

    public function test_audit_margin_menandai_tas_dan_usul_memulihkan_ambang(): void
    {
        $store = Store::first();
        $hasil = app(AuditMargin::class)->audit($store);
        $tas = collect($hasil)->firstWhere('product.name', 'Sepatu Kanvas Kyo');
        $this->assertTrue($tas['flagged']);
        $this->assertNotNull($tas['approval']);
        $this->assertSame(187500, (int) $tas['approval']->payload['new_price']);
        $marginBaru = app(AuditMargin::class)->marginPersen($this->produk('Sepatu Kanvas Kyo'), 6, 187500);
        $this->assertGreaterThanOrEqual(15, $marginBaru);
        $sepatu = collect($hasil)->firstWhere('product.name', 'Sepatu Runner X');
        $this->assertFalse($sepatu['flagged']);
        $this->assertDatabaseHas('agent_logs', ['action' => 'tool:audit_margin']);
    }

    public function test_setujui_usul_margin_mengubah_harga_produk(): void
    {
        app(AuditMargin::class)->audit(Store::first());
        $approval = Approval::where('type', 'margin')->firstOrFail();
        $this->post('/persetujuan/' . $approval->id . '/setujui')->assertRedirect();
        $this->assertSame(187500, (int) $this->produk('Sepatu Kanvas Kyo')->price);
    }

    public function test_usul_pesan_ulang_memilih_pemasok_termurah_dan_setujui_membuat_po(): void
    {
        $tas = $this->produk('Sepatu Kanvas Kyo');
        $r = app(UsulPesananUlang::class)->usul(Store::first(), $tas);
        $this->assertTrue($r['created']);
        $payload = $r['approval']->payload;
        $this->assertSame('Grosir Sepatu Semarang', collect($payload['alternatives'])->firstWhere('supplier_id', $payload['supplier_id'])['name']);
        $this->assertSame(1320000, (int) $payload['total_cost']);
        $this->post('/persetujuan/' . $r['approval']->id . '/setujui')->assertRedirect();
        $this->assertDatabaseHas('purchase_orders', ['product_id' => $tas->id, 'total' => 1320000, 'status' => 'dibuat']);
        $this->assertSame(1, PurchaseOrder::count());
    }

    public function test_rapikan_katalog_sebelum_sesudah_dan_setujui_memperbarui_deskripsi(): void
    {
        $tas = $this->produk('Sepatu Kanvas Kyo');
        $r = app(RapikanKatalog::class)->usul(Store::first(), $tas);
        $this->assertTrue($r['created']);
        $this->assertStringContainsString('COD tersedia', $r['approval']->payload['after']);
        $this->post('/persetujuan/' . $r['approval']->id . '/setujui')->assertRedirect();
        $this->assertStringContainsString('Pengiriman: ongkir flat', $this->produk('Sepatu Kanvas Kyo')->description);
    }

    public function test_halaman_margin_dan_laba_kotor_di_rekap_tampil(): void
    {
        $this->followingRedirects()->get('/margin')->assertOk()->assertSee('Audit Margin')->assertSee('Di bawah ambang');
        $this->get('/rekap-optimasi?tab=ringkasan')->assertOk()->assertSee('Estimasi laba kotor 30 hari');
    }

    public function test_mode_rencana_audit_margin(): void
    {
        $store = Store::first();
        $langkah = app(\App\Services\Agent\RencanaService::class)->jalankan($store, 'Tolong audit margin semua produk');
        $this->assertSame('Audit margin', $langkah[0]['judul']);
        $this->assertDatabaseHas('approvals', ['type' => 'margin', 'status' => 'pending']);
    }
}
