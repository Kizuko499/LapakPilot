<?php
namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Store;
use App\Services\Agent\AgentService;
use App\Services\Agent\GeminiIntentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiIntentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['services.gemini.key' => 'kunci-uji']);
    }

    private function fakeGeminiIntent(string $intent, ?int $offer = null): void
    {
        $args = ['intent' => $intent];
        if ($offer !== null) {
            $args['offer'] = $offer;
        }
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['functionCall' => ['name' => 'ambil_keputusan', 'args' => $args]]]]]],
        ], 200)]);
    }

    public function test_gemini_memilih_niat_nego_dan_nominal(): void
    {
        $this->fakeGeminiIntent('negotiate', 180000);
        $det = app(GeminiIntentService::class)->detect('bisa kurang jauh nggak kak');
        $this->assertSame(['type' => 'negotiate', 'offer' => 180000], $det);
    }

    public function test_api_gagal_mengembalikan_null(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response('error', 500)]);
        $this->assertNull(app(GeminiIntentService::class)->detect('180rb bisa?'));
    }

    public function test_tanpa_kunci_mengembalikan_null(): void
    {
        config(['services.gemini.key' => null]);
        Http::fake();
        $this->assertNull(app(GeminiIntentService::class)->detect('180rb bisa?'));
        Http::assertNothingSent();
    }

    public function test_agent_memakai_gemini_lalu_pagar_tetap_ditegakkan_server(): void
    {
        $this->fakeGeminiIntent('negotiate', 180000);
        $store = Store::first();
        $sepatu = $store->products()->where('name', 'Sepatu Runner X')->first();
        $conv = Conversation::create(['store_id' => $store->id, 'buyer_name' => 'Rani', 'product_id' => $sepatu->id, 'status' => 'agent']);
        $msg = app(AgentService::class)->handle($conv, 'bisa kurang jauh nggak kak');
        $this->assertSame('gemini', $msg->meta['mesin']);
        $this->assertStringContainsString('215.000', $msg->body);
    }

    public function test_api_jatuh_agen_tetap_menjawab_lewat_stub(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response('error', 500)]);
        $store = Store::first();
        $sepatu = $store->products()->where('name', 'Sepatu Runner X')->first();
        $conv = Conversation::create(['store_id' => $store->id, 'buyer_name' => 'Rani', 'product_id' => $sepatu->id, 'status' => 'agent']);
        $msg = app(AgentService::class)->handle($conv, 'Sepatu Runner X masih ada stoknya?');
        $this->assertSame('stub-lokal', $msg->meta['mesin']);
        $this->assertStringContainsString('stoknya 14', $msg->body);
    }
}
