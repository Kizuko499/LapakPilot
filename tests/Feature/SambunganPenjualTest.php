<?php
namespace Tests\Feature;
use App\Models\Approval;
use App\Models\SambunganToko;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class SambunganPenjualTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;
    protected function setUp(): void {
        parent::setUp(); $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }
    public function test_konsol_sidebar_submenu_lencana_dan_panel_kanan(): void {
        $this->actingAs($this->pemilik)->get('/konsol')->assertOk()
            ->assertSee('id="sidebar-konsol"', false)->assertSee('Antrean Persetujuan')
            ->assertSee('Pengaturan Nara')->assertSee('Sambungan')->assertSee('Tambah Produk')
            ->assertSee('konsol-panel-kanan', false)->assertSee('Pesanan Terbaru')
            ->assertSee('Stok menipis')->assertSee('Pengaturan Nara');
        $this->get('/katalog?stok=menipis')->assertOk();
        $this->get('/katalog?q=Runner')->assertOk()->assertSee('Sepatu Runner X');
    }
    public function test_pusat_sambungan_kode_discord_tersamar_jam_tenang_dan_whatsapp_demo(): void {
        config(['services.telegram.bot_token' => 'token-uji', 'services.telegram.webhook_secret' => 'rahasia-uji',
            'services.sambungan_env_store_id' => $this->pemilik->store_id]);
        Http::fake(['discord.com/*' => Http::response('', 204)]);
        $this->actingAs($this->pemilik)->get('/sambungan')->assertOk()
            ->assertSee('Pusat Sambungan')->assertSee('Telegram Bot')->assertSee('Discord Webhook')
            ->assertSee('Belum terhubung')->assertSee('Jurnal Sambungan');
        $this->post('/sambungan/telegram/kode')->assertRedirect()->assertSessionHas('kode_sambungan');
        $kode = session('kode_sambungan')['kode'];
        $s = SambunganToko::where('channel', 'telegram')->firstOrFail();
        $this->assertNotSame($kode, $s->kode_hash);
        $this->assertTrue($s->kode_kedaluwarsa_at->isFuture());
        $url = 'https://discord.com/api/webhooks/123456/token-rahasia-9999';
        $this->post('/sambungan/discord', ['webhook_url' => $url])->assertRedirect();
        $this->get('/sambungan')->assertOk()->assertDontSee($url)->assertDontSee('token-rahasia')->assertSee('••••9999');
        $this->post('/sambungan/discord/uji')->assertRedirect()->assertSessionHas('sukses');
        Http::assertSent(fn ($r) => str_contains($r->url(), 'discord.com/api/webhooks'));
        $this->post('/sambungan/discord/pengaturan', ['notifikasi_aktif' => '1', 'jam_tenang_mulai' => '22:00', 'jam_tenang_selesai' => '06:00'])->assertRedirect();
        $this->assertDatabaseHas('sambungan_toko', ['channel' => 'discord', 'jam_tenang_mulai' => '22:00']);
        $this->post('/sambungan/whatsapp/uji')->assertRedirect()->assertSessionHas('gagal');
        $this->assertDatabaseHas('jurnal_sambungan', ['channel' => 'whatsapp', 'aksi' => 'uji_kirim', 'status' => 'persiapan']);
        $this->post('/sambungan/discord/putuskan')->assertRedirect();
        $this->assertNull(SambunganToko::where('channel', 'discord')->first()->webhook_url_encrypted);
    }
    public function test_telegram_kode_perintah_dan_tombol_keputusan_pemilik(): void {
        config(['services.telegram.bot_token' => 'token-uji', 'services.telegram.webhook_secret' => 'rahasia-uji',
            'services.sambungan_env_store_id' => $this->pemilik->store_id]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);
        $this->actingAs($this->pemilik)->post('/sambungan/telegram/kode');
        $kode = session('kode_sambungan')['kode'];
        $this->postJson('/api/webhook/telegram', ['message' => ['chat' => ['id' => 777, 'type' => 'private', 'username' => 'pemilik'], 'from' => ['id' => 777], 'text' => '/start ' . $kode]])
            ->assertForbidden();
        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'rahasia-uji')
            ->postJson('/api/webhook/telegram', ['message' => ['chat' => ['id' => 777, 'type' => 'private', 'username' => 'pemilik'], 'from' => ['id' => 777], 'text' => '/start ' . $kode]])
            ->assertOk()->assertJson(['terhubung' => true]);
        $this->assertDatabaseHas('sambungan_toko', ['channel' => 'telegram', 'status' => 'terhubung', 'external_id' => '777']);
        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'rahasia-uji')
            ->postJson('/api/webhook/telegram', ['message' => ['chat' => ['id' => 777, 'type' => 'private'], 'from' => ['id' => 777], 'text' => '/ringkasan']])->assertOk();
        Http::assertSent(fn ($r) => str_contains($r['text'] ?? '', 'Ringkasan'));
        $approval = Approval::where('store_id', $this->pemilik->store_id)->where('status', 'pending')->first()
            ?? Approval::create(['store_id' => $this->pemilik->store_id, 'type' => 'refund', 'proposal' => 'Refund uji', 'reason' => 'Uji', 'status' => 'pending']);
        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'rahasia-uji')
            ->postJson('/api/webhook/telegram', ['callback_query' => ['data' => 'tolak:' . $approval->id, 'from' => ['id' => 999], 'message' => ['chat' => ['id' => 999, 'type' => 'private']]]])->assertOk();
        $this->assertSame('pending', $approval->fresh()->status);
        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'rahasia-uji')
            ->postJson('/api/webhook/telegram', ['callback_query' => ['data' => 'tolak:' . $approval->id, 'from' => ['id' => 777], 'message' => ['chat' => ['id' => 777, 'type' => 'private']]]])->assertOk();
        $this->assertSame('rejected', $approval->fresh()->status);
        $this->assertDatabaseHas('jurnal_sambungan', ['channel' => 'telegram', 'aksi' => 'keputusan_telegram', 'status' => 'ok']);
    }
    public function test_kode_whatsapp_ditolak_dan_webhook_fail_closed_tanpa_kredensial(): void {
        config(['services.whatsapp.verify_token' => null, 'services.whatsapp.access_token' => null,
            'services.whatsapp.phone_number_id' => null, 'services.whatsapp.app_secret' => null]);
        $this->actingAs($this->pemilik)->post('/sambungan/whatsapp/kode')
            ->assertRedirect()->assertSessionHas('gagal')->assertSessionMissing('kode_sambungan');
        $payload = ['entry' => [['changes' => [['value' => ['metadata' => ['phone_number_id' => '123'],
            'messages' => [['from' => '628123', 'text' => ['body' => 'ABCD-1234']]]]]]]]];
        $this->postJson('/api/webhook/whatsapp', $payload)->assertStatus(403)->assertJsonPath('ok', false);
    }
}
