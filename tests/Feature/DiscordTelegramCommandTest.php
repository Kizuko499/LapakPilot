<?php
namespace Tests\Feature;

use App\Models\Approval;
use App\Models\SambunganToko;
use App\Models\User;
use App\Services\Sambungan\SambunganService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DiscordTelegramCommandTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;
    private string $secretKey;
    private string $publicKey;

    protected function setUp(): void {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $pair = sodium_crypto_sign_keypair();
        $this->secretKey = sodium_crypto_sign_secretkey($pair);
        $this->publicKey = sodium_crypto_sign_publickey($pair);
    }

    private function discordSigned(array $payload) {
        $isi = json_encode($payload);
        $waktu = (string) time();
        $tanda = sodium_crypto_sign_detached($waktu . $isi, $this->secretKey);
        return $this->call('POST', '/api/webhook/discord', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SIGNATURE_ED25519' => bin2hex($tanda),
            'HTTP_X_SIGNATURE_TIMESTAMP' => $waktu,
        ], $isi);
    }

    public function test_discord_bot_setup_command_dm_tombol_file_dan_pagar(): void {
        config(['app.url' => 'https://lapakpilot.my.id']);
        Http::fake([
            'discord.com/api/v10/users/@me/channels' => Http::response(['id' => '555'], 200),
            'discord.com/api/v10/channels/*/messages' => Http::response(['id' => '556'], 200),
            'discord.com/api/v10/users/@me' => Http::response(['id' => '123456', 'username' => 'lapakpilot_bot'], 200),
            'discord.com/api/v10/applications/*/commands' => Http::response([], 200),
        ]);
        $token = 'discord-bot-token-uji-abcdefghijklmnopqrstuvwxyz';
        $this->actingAs($this->pemilik)->get('/sambungan')->assertOk()
            ->assertSee('Discord Webhook dan Bot')
            ->assertSee('Interactions Endpoint URL')
            ->assertSee('https://lapakpilot.my.id/api/webhook/discord')
            ->assertSee('Hubungkan bot Discord');
        $this->post('/sambungan/discord/bot', [
            'application_id' => '123456',
            'public_key' => bin2hex($this->publicKey),
            'bot_token' => $token,
        ])->assertRedirect()->assertSessionHas('sukses');
        $s = SambunganToko::where('channel', 'discord')->firstOrFail();
        $this->assertSame('menunggu_chat', $s->status);
        $this->assertStringNotContainsString($token, $s->kredensial_encrypted);
        Http::assertSent(fn ($r) => $r->method() === 'PUT'
            && str_contains($r->url(), '/applications/123456/commands')
            && collect($r->data())->pluck('name')->contains('rekapfile')
            && collect($r->data())->every(fn ($c) => ($c['contexts'] ?? []) === [0, 1])
            && collect($r->data())->pluck('name')->contains('menu')
            && collect($r->data())->pluck('name')->contains('jadwal')
            && collect($r->data())->pluck('name')->contains('file'));
        $this->get('/sambungan')->assertOk()->assertDontSee($token)->assertSee('@lapakpilot_bot');

        $this->discordSigned(['type' => 1, 'application_id' => '123456'])
            ->assertOk()->assertJson(['type' => 1]);
        $this->call('POST', '/api/webhook/discord', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SIGNATURE_ED25519' => str_repeat('0', 128),
            'HTTP_X_SIGNATURE_TIMESTAMP' => (string) time(),
        ], json_encode(['type' => 1, 'application_id' => '123456']))->assertStatus(401);

        $this->post('/sambungan/discord/kode')->assertRedirect()->assertSessionHas('kode_sambungan');
        $kode = session('kode_sambungan')['kode'];
        $hubung = ['type' => 2, 'application_id' => '123456',
            'user' => ['id' => '777', 'username' => 'pemilik'],
            'data' => ['name' => 'hubung', 'options' => [['name' => 'kode', 'value' => $kode]]]];
        $this->discordSigned($hubung)->assertOk()
            ->assertJsonPath('data.flags', 64)
            ->assertJson(fn ($json) => $json->where('type', 4)
                ->where('data.content', fn ($t) => str_contains($t, 'Discord terhubung'))
                ->etc());
        $this->assertDatabaseHas('sambungan_toko', [
            'channel' => 'discord', 'status' => 'terhubung', 'external_id' => '777']);

        foreach (['bantuan', 'status', 'pesanan', 'stok', 'produk', 'terlaris', 'nego',
            'persetujuan', 'kupon', 'ulasan', 'rekap', 'omzet', 'chat', 'sambungan', 'ping'] as $nama) {
            $this->discordSigned(['type' => 2, 'application_id' => '123456',
                'user' => ['id' => '777', 'username' => 'pemilik'],
                'data' => ['name' => $nama, 'options' => []]])
                ->assertOk()->assertJsonPath('type', 4)->assertJsonPath('data.flags', 64);
        }
        $this->discordSigned(['type' => 2, 'application_id' => '123456',
            'user' => ['id' => '777'],
            'data' => ['name' => 'nara', 'options' => [[
                'name' => 'pertanyaan', 'value' => 'stok apa yang menipis']]]])
            ->assertOk()->assertJson(fn ($json) => $json->where('type', 4)
                ->where('data.content', fn ($t) => ! str_contains(strtolower($t), 'harga lantai'))
                ->etc());
        $this->discordSigned(['type' => 2, 'application_id' => '123456',
            'user' => ['id' => '777'],
            'data' => ['name' => 'nara', 'options' => [[
                'name' => 'pertanyaan', 'value' => 'turunkan harga semua produk']]]])
            ->assertOk()->assertJson(fn ($json) => $json->where('type', 4)
                ->where('data.content', fn ($t) => str_contains($t, 'hanya membaca'))
                ->etc());

        $this->discordSigned(['type' => 2, 'application_id' => '123456',
            'user' => ['id' => '999'], 'data' => ['name' => 'pesanan', 'options' => []]])
            ->assertOk()->assertJson(fn ($json) => $json->where('type', 4)
                ->where('data.content', fn ($t) => str_contains($t, 'belum terhubung'))
                ->etc());
        $this->discordSigned(['type' => 2, 'application_id' => '123456', 'guild_id' => '444',
            'member' => ['user' => ['id' => '777']],
            'data' => ['name' => 'pesanan', 'options' => []]])
            ->assertOk()->assertJson(fn ($json) => $json->where('type', 4)
                ->where('data.content', fn ($t) => str_contains($t, 'hanya untuk notifikasi'))
                ->etc());

        $this->discordSigned(['type' => 2, 'application_id' => '123456',
            'user' => ['id' => '777'],
            'data' => ['name' => 'rekapfile', 'options' => [[
                'name' => 'periode', 'value' => 'bulan']]]])
            ->assertOk()->assertJson(fn ($json) => $json->where('type', 4)
                ->where('data.content', fn ($t) => str_contains($t, 'File rekap terkirim'))
                ->etc());
        Http::assertSent(fn ($r) => str_contains($r->url(), '/channels/555/messages')
            && str_contains((string) $r->body(), 'rekap-'));

        $this->discordSigned(['type' => 2, 'application_id' => '123456',
            'user' => ['id' => '777'], 'data' => ['name' => 'menu', 'options' => []]])
            ->assertOk()->assertJsonPath('data.components.0.components.0.custom_id', 'cmd:ringkasan');
        $this->discordSigned(['type' => 3, 'application_id' => '123456',
            'user' => ['id' => '777'], 'data' => ['custom_id' => 'cmd:status']])
            ->assertOk()->assertJson(fn ($json) => $json->where('type', 4)
                ->where('data.content', fn ($t) => str_contains($t, 'Status'))->etc());
        $this->post('/sambungan/discord/menu')->assertRedirect()->assertSessionHas('sukses');

        $approval = Approval::create(['store_id' => $this->pemilik->store_id,
            'type' => 'refund', 'proposal' => 'Refund uji Discord', 'reason' => 'Uji',
            'status' => 'pending']);
        $hasil = app(SambunganService::class)->kirim($s->fresh(),
            'Antrean persetujuan menunggu keputusan pemilik.', $approval);
        $this->assertTrue($hasil['ok']);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/channels/555/messages')
            && str_contains((string) $r->body(), 'setuju:' . $approval->id)
            && str_contains((string) $r->body(), 'tolak:' . $approval->id));

        $this->discordSigned(['type' => 3, 'application_id' => '123456',
            'user' => ['id' => '999'],
            'data' => ['custom_id' => 'tolak:' . $approval->id]])->assertOk();
        $this->assertSame('pending', $approval->fresh()->status);
        $this->discordSigned(['type' => 3, 'application_id' => '123456',
            'user' => ['id' => '777'],
            'data' => ['custom_id' => 'tolak:' . $approval->id]])
            ->assertOk()->assertJsonPath('type', 7);
        $this->assertSame('rejected', $approval->fresh()->status);
        $this->assertDatabaseHas('jurnal_sambungan', [
            'channel' => 'discord', 'aksi' => 'keputusan_discord', 'status' => 'ok']);
    }

    public function test_telegram_command_banyak_chat_nara_dan_file_aman(): void {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);
        $s = SambunganToko::updateOrCreate(
            ['store_id' => $this->pemilik->store_id, 'channel' => 'telegram'],
            ['status' => 'terhubung', 'external_id' => '888',
                'token_encrypted' => Crypt::encryptString(json_encode([
                    'bot_token' => 'token-uji', 'webhook_secret' => 'rahasia-uji']))]);
        foreach (['/bantuan', '/status', '/pesanan', '/stok', '/produk sepatu', '/terlaris',
            '/nego', '/persetujuan', '/kupon', '/ulasan', '/rekap bulan', '/omzet',
            '/chat', '/sambungan', '/nara stok apa yang menipis', '/ping',
            'ringkas toko hari ini', 'turunkan harga semua produk'] as $teks) {
            $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'rahasia-uji')
                ->postJson('/api/webhook/telegram', ['message' => [
                    'chat' => ['id' => 888, 'type' => 'private'],
                    'from' => ['id' => 888], 'text' => $teks]])
                ->assertOk();
        }
        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'rahasia-uji')
            ->postJson('/api/webhook/telegram', ['message' => [
                'chat' => ['id' => 888, 'type' => 'private'],
                'from' => ['id' => 888], 'text' => '/rekapfile bulan']])
            ->assertOk();
        Http::assertSent(fn ($r) => str_contains($r->url(), '/sendDocument')
            && str_contains((string) $r->body(), 'rekap-')
            && ! str_contains(strtolower((string) $r->body()), 'harga lantai'));
        Http::assertSent(fn ($r) => str_contains($r['text'] ?? '', 'hanya membaca'));
        $this->assertDatabaseHas('jurnal_sambungan', [
            'channel' => 'telegram', 'aksi' => 'perintah_telegram', 'status' => 'ok']);
    }
}
