<?php
namespace Tests\Feature;
use App\Models\SambunganToko;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class TelegramHubungWebTest extends TestCase {
    use RefreshDatabase;
    public function test_hubungkan_telegram_di_web_terenkripsi_webhook_otomatis_dan_kode_chat(): void {
        $this->seed(DatabaseSeeder::class);
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        config(['app.url' => 'https://lapakpilot.my.id']);
        Http::fake([
            'api.telegram.org/*/getMe' => Http::response(['ok' => true, 'result' => ['id' => 123, 'first_name' => 'Bot Toko', 'username' => 'bot_toko_uji']]),
            'api.telegram.org/*/setWebhook' => Http::response(['ok' => true, 'result' => true]),
            'api.telegram.org/*/sendMessage' => Http::response(['ok' => true, 'result' => []]),
            'api.telegram.org/*/deleteWebhook' => Http::response(['ok' => true, 'result' => true]),
        ]);
        $token = '123456789:AAEtokenbotuji-abcdefghijklmnopqrstuvwxyz';
        $this->actingAs($pemilik)->get('/sambungan')->assertOk()
            ->assertSee('Token bot dari BotFather')->assertSee('Hubungkan Telegram');
        $this->post('/sambungan/telegram', ['bot_token' => $token, 'webhook_secret' => 'secret-webhook-uji-123'])
            ->assertRedirect()->assertSessionHas('sukses');
        $s = SambunganToko::where('channel', 'telegram')->firstOrFail();
        $this->assertSame('menunggu_chat', $s->status);
        $this->assertStringNotContainsString($token, $s->token_encrypted);
        $this->assertStringNotContainsString('secret-webhook-uji-123', $s->token_encrypted);
        $kredensial = json_decode(Crypt::decryptString($s->token_encrypted), true);
        $this->assertSame($token, $kredensial['bot_token']);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/setWebhook')
            && $r['url'] === 'https://lapakpilot.my.id/api/webhook/telegram'
            && $r['secret_token'] === 'secret-webhook-uji-123');
        $this->get('/sambungan')->assertOk()->assertSee('@bot_toko_uji')
            ->assertDontSee($token)->assertDontSee('secret-webhook-uji-123')
            ->assertSee('tersimpan terenkripsi')->assertSee('Terpasang otomatis');
        $this->post('/sambungan/telegram/uji')->assertRedirect()->assertSessionHas('sukses');
        $this->post('/sambungan/telegram/kode')->assertRedirect()->assertSessionHas('kode_sambungan');
        $kode = session('kode_sambungan')['kode'];
        $this->postJson('/api/webhook/telegram', ['message' => ['chat' => ['id' => 888, 'type' => 'private', 'username' => 'pemilik'], 'from' => ['id' => 888], 'text' => '/start ' . $kode]])
            ->assertForbidden();
        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'secret-webhook-uji-123')
            ->postJson('/api/webhook/telegram', ['message' => ['chat' => ['id' => 888, 'type' => 'private', 'username' => 'pemilik'], 'from' => ['id' => 888], 'text' => '/start ' . $kode]])
            ->assertOk()->assertJson(['terhubung' => true]);
        $this->assertDatabaseHas('sambungan_toko', ['channel' => 'telegram', 'status' => 'terhubung', 'external_id' => '888']);
        $this->assertDatabaseHas('jurnal_sambungan', ['channel' => 'telegram', 'aksi' => 'hubungkan_telegram', 'status' => 'ok']);
        $this->actingAs($pemilik)->post('/sambungan/telegram/putuskan')->assertRedirect();
        $s->refresh();
        $this->assertNull($s->token_encrypted);
        $this->assertNull($s->external_id);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/deleteWebhook'));
    }
    public function test_token_ditolak_tidak_disimpan(): void {
        $this->seed(DatabaseSeeder::class);
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false], 401)]);
        $this->actingAs($pemilik)->post('/sambungan/telegram', ['bot_token' => '123456789:token-salah-abcdefghijklmnopqrstuvwxyz'])
            ->assertRedirect()->assertSessionHas('gagal');
        $this->assertNull(SambunganToko::where('channel', 'telegram')->first()?->token_encrypted);
    }
}
