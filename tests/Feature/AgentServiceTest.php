<?php
namespace Tests\Feature;
use App\Models\Conversation;
use App\Models\Store;
use App\Services\Agent\AgentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AgentServiceTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }
    private function conv(): Conversation {
        $store = Store::first();
        $sepatu = $store->products()->where('name', 'Sepatu Runner X')->first();
        return Conversation::create(['store_id' => $store->id, 'buyer_name' => 'Rani', 'product_id' => $sepatu->id, 'status' => 'agent']);
    }
    public function test_pertanyaan_stok_dijawab_dari_katalog(): void {
        $msg = app(AgentService::class)->handle($this->conv(), 'Sepatu Runner X masih ada stoknya?');
        $this->assertStringContainsString('stoknya 14', $msg->body);
        $this->assertDatabaseHas('agent_logs', ['action' => 'tool:cari_produk']);
    }
    public function test_nego_di_bawah_lantai_berakhir_eskalasi_dan_persetujuan(): void {
        $conv = $this->conv();
        $svc = app(AgentService::class);
        $svc->handle($conv, 'Sepatu Runner X masih ada stoknya?');
        $m1 = $svc->handle($conv->fresh(), '180rb bisa?');
        $this->assertStringContainsString('228.000', $m1->body);
        $svc->handle($conv->fresh(), '190rb ya'); $svc->handle($conv->fresh(), '195rb deh'); $m2 = $svc->handle($conv->fresh(), '198rb ya, terakhir nih');
        $this->assertSame('waiting_human', $conv->fresh()->status);
        $this->assertDatabaseHas('approvals', ['type' => 'below_floor', 'status' => 'pending']);
        $this->assertDatabaseHas('agent_logs', ['action' => 'tool:eskalasi']);
    }
}
