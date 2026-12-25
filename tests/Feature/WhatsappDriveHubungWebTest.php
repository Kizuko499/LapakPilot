<?php
namespace Tests\Feature;
use App\Models\SambunganToko;
use App\Models\User;
use App\Services\Sambungan\SambunganService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class WhatsappDriveHubungWebTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;
    protected function setUp(): void {
        parent::setUp(); $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        config(['app.url' => 'https://lapakpilot.my.id',
            'services.whatsapp.verify_token' => null, 'services.whatsapp.access_token' => null,
            'services.whatsapp.phone_number_id' => null, 'services.whatsapp.app_secret' => null,
            'services.google_drive.client_id' => null, 'services.google_drive.client_secret' => null,
            'services.google_drive.redirect' => 'https://lapakpilot.my.id/sambungan/drive/callback']);
    }
    private function fakeMeta(): void {
        Http::fake([
            'graph.facebook.com/*/123456789012345/messages' => Http::response(['messages' => [['id' => 'wamid.uji']]]),
            'graph.facebook.com/*/123456789012345*' => Http::response([
                'id' => '123456789012345', 'display_phone_number' => '+62 812-3456-7890',
                'verified_name' => 'Berkah Sneakers', 'quality_rating' => 'GREEN']),
        ]);
    }
    public function test_whatsapp_di_web_terenkripsi_webhook_dan_kode_nomor_pemilik(): void {
        $this->fakeMeta();
        $this->actingAs($this->pemilik)->get('/sambungan')->assertOk()
            ->assertSee('Phone number ID dari Meta')->assertSee('Hubungkan WhatsApp')
            ->assertSee('https://lapakpilot.my.id/api/webhook/whatsapp')
            ->assertSee('Client ID OAuth Google')->assertSee('Hubungkan Google');
        $this->post('/sambungan/whatsapp', [
            'phone_number_id' => '123456789012345',
            'access_token' => 'EAAtoken-meta-uji-abcdefghijklmnopqrstuvwxyz',
            'app_secret' => 'app-secret-meta-uji-123456',
            'verify_token' => 'verify-token-toko-uji',
        ])->assertRedirect()->assertSessionHas('sukses');
        $s = SambunganToko::where('channel', 'whatsapp')->firstOrFail();
        $this->assertSame('menunggu_webhook', $s->status);
        $this->assertStringNotContainsString('EAAtoken-meta-uji', $s->kredensial_encrypted);
        $this->assertStringNotContainsString('app-secret-meta-uji', $s->kredensial_encrypted);
        $k = json_decode(Crypt::decryptString($s->kredensial_encrypted), true);
        $this->assertSame('123456789012345', $k['phone_number_id']);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'graph.facebook.com/v23.0/123456789012345')
            && $r->hasHeader('Authorization', 'Bearer EAAtoken-meta-uji-abcdefghijklmnopqrstuvwxyz'));
        // Verify token tampil untuk dipasang di Meta, token dan secret tidak.
        $this->get('/sambungan')->assertOk()->assertSee('verify-token-toko-uji')
            ->assertSee('Kredensial terverifikasi, webhook belum terpasang')
            ->assertDontSee('EAAtoken-meta-uji')->assertDontSee('app-secret-meta-uji')
            ->assertSee('tersimpan terenkripsi');
        $this->post('/sambungan/whatsapp/uji')->assertRedirect()->assertSessionHas('sukses');
        // Verifikasi webhook Meta salah token ditolak, benar memasang webhook.
        $this->get('/api/webhook/whatsapp?hub_mode=subscribe&hub_verify_token=salah&hub_challenge=abc')
            ->assertStatus(403);
        $this->get('/api/webhook/whatsapp?hub_mode=subscribe&hub_verify_token=verify-token-toko-uji&hub_challenge=tantangan-123')
            ->assertOk()->assertSee('tantangan-123');
        $this->assertSame('menunggu_chat', $s->fresh()->status);
        // Kode pasangan dari nomor pemilik, tanda tangan wajib sah.
        $this->actingAs($this->pemilik)->post('/sambungan/whatsapp/kode')
            ->assertRedirect()->assertSessionHas('kode_sambungan');
        $kode = session('kode_sambungan')['kode'];
        $payload = ['entry' => [['changes' => [['value' => [
            'metadata' => ['phone_number_id' => '123456789012345'],
            'messages' => [['from' => '628999888777', 'text' => ['body' => $kode]]]]]]]]];
        $this->postJson('/api/webhook/whatsapp', $payload,
            ['X-Hub-Signature-256' => 'sha256=salah'])->assertStatus(403);
        $tanda = 'sha256=' . hash_hmac('sha256', json_encode($payload), 'app-secret-meta-uji-123456');
        $this->call('POST', '/api/webhook/whatsapp', [], [], [],
            ['HTTP_X_HUB_SIGNATURE_256' => $tanda, 'CONTENT_TYPE' => 'application/json'],
            json_encode($payload))->assertOk();
        $s->refresh();
        $this->assertSame('terhubung', $s->status);
        $this->assertSame('628999888777', $s->external_id);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/messages')
            && ($r['to'] ?? null) === '628999888777'
            && str_contains($r['text']['body'] ?? '', 'WhatsApp terhubung'));
        // Uji kirim sesudah terhubung mengirim pesan sungguhan lewat Graph API.
        $this->actingAs($this->pemilik)->post('/sambungan/whatsapp/uji')
            ->assertRedirect()->assertSessionHas('sukses');
        // Perintah pemilik dibalas, nomor lain diabaikan.
        $perintah = ['entry' => [['changes' => [['value' => [
            'metadata' => ['phone_number_id' => '123456789012345'],
            'messages' => [['from' => '628999888777', 'text' => ['body' => '/ringkasan']]]]]]]]];
        $tanda = 'sha256=' . hash_hmac('sha256', json_encode($perintah), 'app-secret-meta-uji-123456');
        $this->call('POST', '/api/webhook/whatsapp', [], [], [],
            ['HTTP_X_HUB_SIGNATURE_256' => $tanda, 'CONTENT_TYPE' => 'application/json'],
            json_encode($perintah))->assertOk();
        Http::assertSent(fn ($r) => str_contains($r['text']['body'] ?? '', 'Ringkasan'));
        // Putuskan menghapus kredensial dan nomor.
        $this->actingAs($this->pemilik)->post('/sambungan/whatsapp/putuskan')->assertRedirect();
        $s->refresh();
        $this->assertSame('belum', $s->status);
        $this->assertNull($s->kredensial_encrypted);
        $this->assertNull($s->external_id);
    }
    public function test_whatsapp_kredensial_ditolak_meta_tidak_disimpan(): void {
        Http::fake(['graph.facebook.com/*' => Http::response(
            ['error' => ['code' => 190, 'message' => 'Invalid OAuth access token']], 401)]);
        $this->actingAs($this->pemilik)->post('/sambungan/whatsapp', [
            'phone_number_id' => '123456789012345',
            'access_token' => 'token-salah-abcdefghijklmnopqrstuvwxyz',
            'app_secret' => 'app-secret-meta-uji-123456',
        ])->assertRedirect()->assertSessionHas('gagal');
        $s = SambunganToko::where('channel', 'whatsapp')->firstOrFail();
        $this->assertNull($s->kredensial_encrypted);
        $this->assertSame('belum', $s->status);
        $this->assertDatabaseHas('jurnal_sambungan',
            ['channel' => 'whatsapp', 'aksi' => 'hubungkan_whatsapp', 'status' => 'gagal']);
    }
    public function test_drive_kredensial_per_toko_oauth_dan_refresh(): void {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::sequence()
                ->push(['access_token' => 'akses-drive-uji', 'refresh_token' => 'refresh-drive-uji',
                    'expires_in' => 3600, 'scope' => 'https://www.googleapis.com/auth/drive.file'])
                ->push(['access_token' => 'akses-drive-baru', 'expires_in' => 3600]),
            'www.googleapis.com/drive/v3/files*' => Http::response(['files' => []]),
        ]);
        $this->actingAs($this->pemilik)->post('/sambungan/drive/kredensial', [
            'client_id' => '123456789-abcdef.apps.googleusercontent.com',
            'client_secret' => 'client-secret-drive-uji-123',
        ])->assertRedirect()->assertSessionHas('sukses');
        $s = SambunganToko::where('channel', 'drive')->firstOrFail();
        $this->assertSame('menunggu_oauth', $s->status);
        $this->assertStringNotContainsString('client-secret-drive-uji', $s->kredensial_encrypted);
        $this->get('/sambungan')->assertOk()
            ->assertSee('https://lapakpilot.my.id/sambungan/drive/callback')
            ->assertDontSee('client-secret-drive-uji')
            ->assertDontSee('123456789-abcdef.apps.googleusercontent.com');
        $res = $this->get('/sambungan/drive/oauth');
        $res->assertRedirect();
        $url = $res->headers->get('Location');
        $this->assertStringContainsString('client_id=123456789-abcdef.apps.googleusercontent.com', $url);
        $this->assertStringContainsString('drive.file', urldecode($url));
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->get('/sambungan/drive/callback?code=kode-oauth-uji&state=' . $query['state'])
            ->assertRedirect('/sambungan')->assertSessionHas('sukses');
        $s->refresh();
        $this->assertSame('terhubung', $s->status);
        $token = $s->tokenDrive();
        $this->assertSame('akses-drive-uji', $token['access_token']);
        $this->assertGreaterThan(time(), $token['expires_at']);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'oauth2.googleapis.com/token')
            && ($r['client_secret'] ?? null) === 'client-secret-drive-uji-123');
        $this->post('/sambungan/drive/uji')->assertRedirect()->assertSessionHas('sukses');
        // Token kedaluwarsa di-refresh memakai client per toko, bukan env.
        $token['expires_at'] = time() - 10;
        $s->update(['token_encrypted' => Crypt::encryptString(json_encode($token))]);
        $hasil = app(\App\Services\Sambungan\DriveNaraService::class)
            ->daftar($this->pemilik->store()->firstOrFail() ?? \App\Models\Store::findOrFail($this->pemilik->store_id));
        // Folder belum disimpan, jadi daftar menolak sebelum refresh. Simpan folder dulu.
        $this->assertFalse($hasil['ok']);
        $s->update(['folder_id' => 'folder-uji-123']);
        $hasil = app(\App\Services\Sambungan\DriveNaraService::class)
            ->daftar(\App\Models\Store::findOrFail($this->pemilik->store_id));
        $this->assertTrue($hasil['ok']);
        $this->assertSame('akses-drive-baru', $s->fresh()->tokenDrive()['access_token']);
        // Mengganti client membatalkan token lama.
        $this->actingAs($this->pemilik)->post('/sambungan/drive/kredensial', [
            'client_id' => '987654321-xyzabc.apps.googleusercontent.com',
            'client_secret' => 'client-secret-baru-uji-456',
        ])->assertRedirect()->assertSessionHas('sukses');
        $s->refresh();
        $this->assertNull($s->token_encrypted);
        $this->assertSame('menunggu_oauth', $s->status);
        $this->post('/sambungan/drive/putuskan')->assertRedirect();
        $this->assertNull($s->fresh()->kredensial_encrypted);
    }
    public function test_kesiapan_terpadu_per_toko_tanpa_secret(): void {
        $this->fakeMeta();
        $this->actingAs($this->pemilik)->post('/sambungan/whatsapp', [
            'phone_number_id' => '123456789012345',
            'access_token' => 'EAAtoken-meta-uji-abcdefghijklmnopqrstuvwxyz',
            'app_secret' => 'app-secret-meta-uji-123456',
            'verify_token' => 'verify-token-toko-uji',
        ]);
        $this->post('/sambungan/drive/kredensial', [
            'client_id' => '123456789-abcdef.apps.googleusercontent.com',
            'client_secret' => 'client-secret-drive-uji-123',
        ]);
        $store = \App\Models\Store::findOrFail($this->pemilik->store_id);
        $k = app(SambunganService::class)->kesiapanServer($store);
        $this->assertTrue($k['whatsapp']['siap']);
        $this->assertStringContainsString('Callback URL', $k['whatsapp']['catatan']);
        $this->assertTrue($k['drive']['siap']);
        $json = json_encode($k);
        $this->assertStringNotContainsString('EAAtoken-meta-uji', $json);
        $this->assertStringNotContainsString('app-secret-meta-uji', $json);
        $this->assertStringNotContainsString('client-secret-drive-uji', $json);
        $this->assertStringNotContainsString('verify-token-toko-uji', $json);
    }
}
