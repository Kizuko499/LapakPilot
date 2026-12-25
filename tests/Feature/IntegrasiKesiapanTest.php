<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\Sambungan\SambunganService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class IntegrasiKesiapanTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void {
        parent::setUp(); $this->seed(DatabaseSeeder::class);
        config(['services.telegram.bot_token' => null, 'services.telegram.webhook_secret' => null,
            'services.whatsapp.verify_token' => null, 'services.whatsapp.access_token' => null,
            'services.whatsapp.phone_number_id' => null, 'services.whatsapp.app_secret' => null,
            'services.google_drive.client_id' => null, 'services.google_drive.client_secret' => null,
            'services.gemini.key' => null, 'mail.default' => 'log']);
    }
    public function test_webhook_whatsapp_fail_closed_tanpa_kredensial(): void {
        $this->postJson('/api/webhook/whatsapp', ['entry' => [['changes' => [['value' => ['messages' => [
            ['from' => '628123', 'text' => ['body' => 'ABCD-1234']]]]]]]]])
            ->assertStatus(403)->assertJsonPath('ok', false);
        $this->get('/api/webhook/whatsapp?hub_mode=subscribe&hub_verify_token=x&hub_challenge=1')->assertStatus(403);
    }
    public function test_webhook_whatsapp_tanda_tangan_salah_ditolak(): void {
        config(['services.whatsapp.verify_token' => 'v', 'services.whatsapp.access_token' => 'a',
            'services.whatsapp.phone_number_id' => '1', 'services.whatsapp.app_secret' => 'rahasia-uji']);
        $this->postJson('/api/webhook/whatsapp', ['entry' => []],
            ['X-Hub-Signature-256' => 'sha256=salah'])->assertStatus(403);
    }
    public function test_kesiapan_server_status_saja_tanpa_nama_variabel(): void {
        $k = app(SambunganService::class)->kesiapanServer();
        $this->assertArrayNotHasKey('gemini', $k);
        foreach (['telegram', 'whatsapp', 'email', 'drive', 'aws'] as $nama) {
            $this->assertFalse($k[$nama]['siap'], $nama);
            $this->assertSame('Belum terhubung', $k[$nama]['status'], $nama);
            $this->assertArrayNotHasKey('env_kurang', $k[$nama], $nama);
            $this->assertStringContainsString('Panduan pemilik', $k[$nama]['panduan'], $nama);
        }
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->actingAs($pemilik)->get('/sambungan')->assertOk()
            ->assertSee('Kesiapan integrasi server')->assertSee('Belum terhubung')
            ->assertSee('Panduan pemilik')
            ->assertDontSee('Gemini')->assertDontSee('Agen AI siap dipakai di server.')
            ->assertDontSee('TELEGRAM_BOT_TOKEN')->assertDontSee('TELEGRAM_WEBHOOK_SECRET')
            ->assertDontSee('WHATSAPP_ACCESS_TOKEN')->assertDontSee('WHATSAPP_VERIFY_TOKEN')
            ->assertDontSee('GOOGLE_DRIVE_CLIENT_SECRET')->assertDontSee('MAIL_PASSWORD')
            ->assertDontSee('AWS_SECRET_ACCESS_KEY')->assertDontSee('GEMINI_API_KEY')
            ->assertDontSee('Env yang perlu diisi');
    }
    public function test_gemini_uji_tanpa_kunci_jujur_dan_dengan_kunci_palsu_terbaca(): void {
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->actingAs($pemilik)->postJson('/sambungan/gemini/uji')->assertStatus(503)
            ->assertJsonPath('ok', false);
        config(['services.gemini.key' => 'kunci-uji-bukan-asli']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(
            ['candidates' => [['content' => ['parts' => [['text' => 'halo']]]]]], 200)]);
        $this->postJson('/sambungan/gemini/uji')->assertOk()->assertJsonPath('ok', true)
            ->assertDontSee('kunci-uji-bukan-asli');
    }
}
