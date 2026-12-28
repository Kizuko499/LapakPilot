<?php
namespace Tests\Feature;

use App\Models\SambunganToko;
use App\Models\Store;
use App\Models\User;
use App\Models\WebPushLangganan;
use App\Services\Push\WebPushService;
use App\Services\Sambungan\SambunganService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Regresi audit keamanan sambungan: replay, SSRF SMTP, kode, WebPush. */
class SambunganKeamananAuditTest extends TestCase {
    use RefreshDatabase;

    private User $pemilik;
    private Store $toko;
    private SambunganService $svc;

    protected function setUp(): void {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->toko = Store::findOrFail($this->pemilik->store_id);
        $this->svc = app(SambunganService::class);
    }

    public function test_tanda_tangan_discord_kedaluwarsa_ditolak_walau_sah(): void {
        // Kunci Ed25519 sungguhan via OpenSSL, jalan juga tanpa sodium.
        $privat = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_ED25519]);
        $pemPublik = openssl_pkey_get_details($privat)['key'];
        $der = base64_decode(preg_replace('/-----[^-]+-----|\s/', '', $pemPublik));
        $s = new SambunganToko(['channel' => 'discord']);
        $s->kredensial_encrypted = Crypt::encryptString(json_encode([
            'jenis' => 'discord_bot', 'application_id' => '123456',
            'public_key' => bin2hex(substr($der, -32)),
            'bot_token' => 'token-uji-tidak-dipakai-di-sini',
        ]));
        $isi = json_encode(['type' => 1, 'application_id' => '123456']);
        foreach ([time() => true, time() - 3600 => false, time() + 3600 => false] as $waktu => $harap) {
            openssl_sign($waktu . $isi, $tanda, $privat, 0);
            $this->assertSame($harap, $this->svc->tandaTanganDiscordSah(
                $s, bin2hex($tanda), (string) $waktu, $isi));
        }
    }

    public function test_kode_pasangan_terkunci_toko_dan_sekali_pakai(): void {
        $telegram = $this->svc->satu($this->toko, 'telegram');
        $kode = $this->svc->buatKode($telegram);
        // Bot toko lain (id sambungan lain) tidak bisa memakai kode ini.
        $this->assertNull($this->svc->pakaiKode('telegram', $kode, '999', 'Penyusup', [$telegram->id + 999]));
        $this->assertNotNull($telegram->fresh()->kode_hash);
        $terhubung = $this->svc->pakaiKode('telegram', $kode, '111', 'Pemilik', [$telegram->id]);
        $this->assertNotNull($terhubung);
        $this->assertSame('111', $terhubung->external_id);
        // Kode yang sama tidak bisa dipakai akun kedua.
        $this->assertNull($this->svc->pakaiKode('telegram', $kode, '222', 'Penyusup', [$telegram->id]));
        $this->assertSame('111', $telegram->fresh()->external_id);
    }

    public function test_kode_verifikasi_email_dibatalkan_sesudah_lima_tebakan(): void {
        $email = $this->svc->satu($this->toko, 'email');
        $email->update(['status' => 'menunggu_verifikasi',
            'external_id' => 'toko@contoh.id', 'external_label' => 'toko@contoh.id',
            'kode_hash' => hash('sha256', '123456'),
            'kode_kedaluwarsa_at' => now()->addMinutes(60),
            'pengaturan' => ['email_verifikasi_gagal' => 0]]);
        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse($this->svc->verifikasiEmail($email->fresh(), '000000')['ok']);
        }
        $this->assertNull($email->fresh()->kode_hash);
        // Kode yang benar pun sudah tidak berlaku sesudah dibatalkan.
        $this->assertFalse($this->svc->verifikasiEmail($email->fresh(), '123456')['ok']);
        $this->assertNotSame('terhubung', $email->fresh()->status);
    }

    public function test_host_smtp_privat_tersimpan_ditolak_saat_kirim(): void {
        Mail::fake();
        $email = $this->svc->satu($this->toko, 'email');
        $email->update(['status' => 'terhubung', 'external_id' => 'toko@contoh.id',
            'token_encrypted' => Crypt::encryptString(json_encode([
                'host' => '127.0.0.1', 'port' => 587, 'encryption' => 'tls',
                'username' => 'toko@contoh.id', 'password' => 'password-aplikasi-uji',
                'from_address' => 'toko@contoh.id', 'from_name' => 'Toko Uji',
            ]))]);
        $hasil = $this->svc->kirim($email->fresh(), 'Uji', null, true);
        $this->assertFalse($hasil['ok']);
        Mail::assertNothingSent();
    }

    public function test_webhook_whatsapp_value_nomor_lain_tidak_diproses(): void {
        Http::fake();
        $wa = $this->svc->satu($this->toko, 'whatsapp');
        $wa->update(['status' => 'terhubung', 'external_id' => '6281111111111',
            'kredensial_encrypted' => Crypt::encryptString(json_encode([
                'phone_number_id' => '1234567890', 'access_token' => 'token-uji',
                'app_secret' => 'app-secret-uji-123456', 'verify_token' => 'verify-uji',
            ]))]);
        $payload = ['entry' => [['changes' => [
            ['value' => ['metadata' => ['phone_number_id' => '1234567890'], 'messages' => []]],
            ['value' => ['metadata' => ['phone_number_id' => '9999999999'], 'messages' => [
                ['from' => '6281111111111', 'text' => ['body' => '/ping']],
            ]]],
        ]]]];
        $isi = json_encode($payload);
        $this->call('POST', '/api/webhook/whatsapp', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256=' . hash_hmac('sha256', $isi, 'app-secret-uji-123456'),
        ], $isi)->assertOk();
        Http::assertNothingSent();
    }

    public function test_langganan_push_dibatasi_dua_puluh_perangkat(): void {
        for ($i = 0; $i < 20; $i++) {
            WebPushLangganan::create([
                'user_id' => $this->pemilik->id,
                'endpoint_hash' => hash('sha256', 'endpoint-' . $i),
                'endpoint' => 'https://fcm.googleapis.com/fcm/send/uji-' . $i,
                'p256dh' => 'x', 'auth' => 'y', 'peran' => 'penjual',
            ]);
        }
        $kunci = WebPushService::buatPasanganKunci();
        $this->actingAs($this->pemilik)->postJson('/push/langganan', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/uji-baru',
            'keys' => [
                'p256dh' => WebPushService::b64url($kunci['public']),
                'auth' => WebPushService::b64url(random_bytes(16)),
            ],
        ])->assertStatus(422);
        $this->assertSame(20, WebPushLangganan::where('user_id', $this->pemilik->id)->count());
    }
}
