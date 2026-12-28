<?php
namespace Tests\Feature;

use App\Models\Approval;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\WebPushLangganan;
use App\Services\Push\PushNotifikasi;
use App\Services\Push\WebPushService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebPushTest extends TestCase
{
    use RefreshDatabase;

    private User $penjual;
    private User $pembeli;
    private Store $toko;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->penjual = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->toko = Store::findOrFail($this->penjual->store_id);
    }

    /** Langganan browser palsu dengan kunci EC sungguhan. */
    private function langgananPalsu(string $endpoint = 'https://fcm.googleapis.com/fcm/send/uji-1'): array
    {
        $kunci = WebPushService::buatPasanganKunci();

        return [
            'endpoint' => $endpoint,
            'keys' => [
                'p256dh' => WebPushService::b64url($kunci['public']),
                'auth' => WebPushService::b64url(random_bytes(16)),
            ],
        ];
    }

    private function daftarkan(User $pengguna, string $endpoint = 'https://fcm.googleapis.com/fcm/send/uji-1'): void
    {
        $this->actingAs($pengguna)
            ->postJson('/push/langganan', $this->langgananPalsu($endpoint))
            ->assertOk()->assertJson(['ok' => true]);
    }

    public function test_konfigurasi_membuat_vapid_server_dan_private_tidak_tampil(): void
    {
        $respons = $this->actingAs($this->penjual)->getJson('/push/konfigurasi')->assertOk();
        $publik = $respons->json('public_key');
        $this->assertSame(65, strlen(WebPushService::b64urlDecode($publik)));
        $this->assertSame(0, $respons->json('perangkat'));
        $this->assertTrue($respons->json('saklar.persetujuan'));

        // Kunci dibuat sekali per instalasi, private terenkripsi di DB.
        $baris = DB::table('web_push_kunci')->get();
        $this->assertCount(1, $baris);
        $this->assertStringNotContainsString('PRIVATE KEY', $baris[0]->private_key_terenkripsi);
        $this->assertStringNotContainsString($baris[0]->private_key_terenkripsi, $respons->getContent());

        $kedua = $this->actingAs($this->pembeli)->getJson('/push/konfigurasi')->assertOk();
        $this->assertSame($publik, $kedua->json('public_key'));
        $this->assertCount(1, DB::table('web_push_kunci')->get());
    }

    public function test_pem_dari_skalar_env_berformat_sah(): void
    {
        $pasangan = WebPushService::buatPasanganKunci();
        $pem = WebPushService::pemDariSkalar(random_bytes(32), $pasangan['public']);
        $label = 'EC ' . 'PRIVATE' . ' KEY';
        $this->assertStringStartsWith("-----BEGIN {$label}-----", $pem);
        $this->assertStringEndsWith("-----END {$label}-----\n", $pem);
        $this->assertNotFalse(openssl_pkey_get_private($pem));
    }

    public function test_langganan_privat_per_pengguna_dan_endpoint_asing_ditolak(): void
    {
        $this->postJson('/push/langganan', $this->langgananPalsu())->assertUnauthorized();

        // Endpoint bukan layanan push resmi ditolak, anti SSRF.
        $this->actingAs($this->penjual)
            ->postJson('/push/langganan', $this->langgananPalsu('https://contoh.id/push'))
            ->assertStatus(422);
        $this->actingAs($this->penjual)
            ->postJson('/push/langganan', $this->langgananPalsu('http://fcm.googleapis.com/fcm/send/x'))
            ->assertStatus(422);

        $this->daftarkan($this->penjual);
        $this->assertDatabaseHas('web_push_langganan', ['user_id' => $this->penjual->id, 'peran' => 'penjual']);

        // Pengguna lain tidak bisa menghapus langganan pemiliknya.
        $endpoint = 'https://fcm.googleapis.com/fcm/send/uji-1';
        $this->actingAs($this->pembeli)
            ->deleteJson('/push/langganan', ['endpoint' => $endpoint])
            ->assertOk()->assertJson(['dihapus' => 0]);
        $this->assertDatabaseHas('web_push_langganan', ['user_id' => $this->penjual->id]);

        $this->actingAs($this->penjual)
            ->deleteJson('/push/langganan', ['endpoint' => $endpoint])
            ->assertOk()->assertJson(['dihapus' => 1, 'perangkat' => 0]);
    }

    public function test_uji_kirim_mock_dan_kedaluwarsa_410_dihapus(): void
    {
        $this->daftarkan($this->penjual);
        Http::fake(['fcm.googleapis.com/*' => Http::sequence()
            ->push('', 201)
            ->push('', 410)]);

        $this->actingAs($this->penjual)->postJson('/push/uji')
            ->assertOk()->assertJson(['ok' => true, 'terkirim' => 1, 'perangkat' => 1]);

        Http::assertSent(function ($request) {
            $auth = $request->header('Authorization')[0] ?? '';
            // VAPID JWT + public key, payload terenkripsi aes128gcm.
            return str_starts_with($auth, 'vapid t=')
                && str_contains($auth, ', k=')
                && ($request->header('Content-Encoding')[0] ?? '') === 'aes128gcm'
                && strlen($request->body()) > 86
                && ! str_contains($request->body(), 'Notifikasi uji');
        });

        // Layanan push menjawab 410, langganan kedaluwarsa dihapus.
        $this->actingAs($this->penjual)->postJson('/push/uji')
            ->assertOk()->assertJson(['terkirim' => 0, 'kedaluwarsa' => 1]);
        $this->assertDatabaseCount('web_push_langganan', 0);
    }

    public function test_pindai_persetujuan_tanpa_dobel_dan_saklar_dihormati(): void
    {
        $this->daftarkan($this->penjual);
        Http::fake(['fcm.googleapis.com/*' => Http::response('', 201)]);

        // Peristiwa baru sesudah perangkat aktif.
        Approval::create([
            'store_id' => $this->toko->id, 'type' => 'below_floor',
            'proposal' => 'uji', 'reason' => 'uji', 'status' => 'pending',
        ]);

        $notifikasi = app(PushNotifikasi::class);
        $pertama = $notifikasi->pindaiPengguna($this->penjual->fresh());
        $this->assertSame(1, $pertama['terkirim']);

        // Pemindaian kedua tidak mengirim peristiwa yang sama lagi.
        $kedua = $notifikasi->pindaiPengguna($this->penjual->fresh());
        $this->assertSame(0, $kedua['terkirim']);
        Http::assertSentCount(1);

        // Saklar persetujuan mati, peristiwa berikutnya dilewati tercatat.
        $this->actingAs($this->penjual)
            ->postJson('/push/jenis', ['jenis' => ['persetujuan' => false]])
            ->assertOk()->assertJsonPath('saklar.persetujuan', false);
        Approval::create([
            'store_id' => $this->toko->id, 'type' => 'refund',
            'proposal' => 'uji2', 'reason' => 'uji2', 'status' => 'pending',
        ]);
        $ketiga = $notifikasi->pindaiPengguna($this->penjual->fresh());
        $this->assertSame(0, $ketiga['terkirim']);
        $this->assertGreaterThanOrEqual(1, $ketiga['dilewati']);
        Http::assertSentCount(1);
    }

    public function test_peristiwa_lama_saat_baru_aktif_tidak_membanjiri(): void
    {
        // Persetujuan lama sudah ada sebelum perangkat aktif.
        Approval::create([
            'store_id' => $this->toko->id, 'type' => 'below_floor',
            'proposal' => 'lama', 'reason' => 'lama', 'status' => 'pending',
        ]);
        $this->daftarkan($this->penjual);
        Http::fake(['fcm.googleapis.com/*' => Http::response('', 201)]);

        $hasil = app(PushNotifikasi::class)->pindaiPengguna($this->penjual->fresh());
        $this->assertSame(0, $hasil['terkirim']);
        Http::assertNothingSent();
    }

    public function test_pembeli_mendapat_push_status_pesanan_sendiri(): void
    {
        $this->daftarkan($this->pembeli, 'https://updates.push.services.mozilla.com/wpush/v2/uji');
        Http::fake(['updates.push.services.mozilla.com/*' => Http::response('', 201)]);

        $produk = Product::where('store_id', $this->toko->id)->firstOrFail();
        Order::create([
            'store_id' => $this->toko->id, 'user_id' => $this->pembeli->id,
            'product_id' => $produk->id, 'buyer_name' => $this->pembeli->name,
            'qty' => 1, 'final_price' => $produk->price, 'source' => 'uji',
            'status' => 'shipped', 'status_diubah_pada' => now(),
        ]);

        $hasil = app(PushNotifikasi::class)->pindaiPengguna($this->pembeli->fresh());
        $this->assertSame(1, $hasil['terkirim']);
        Http::assertSentCount(1);
    }

    public function test_panel_push_tampil_di_sambungan_dan_pengaturan_pembeli(): void
    {
        $this->actingAs($this->penjual)->get('/sambungan')
            ->assertOk()->assertSee('panel-push')->assertSee('Aktifkan notifikasi')
            ->assertSee('Notifikasi push perangkat');
        // Label saklar jenis datang dari konfigurasi panel.
        $this->actingAs($this->penjual)->getJson('/push/konfigurasi')
            ->assertOk()->assertJsonFragment(['label' => 'Persetujuan mendesak'])
            ->assertJsonFragment(['label' => 'Bukti bayar']);
        $this->actingAs($this->pembeli)->get('/toko/pengaturan/notifikasi')
            ->assertOk()->assertSee('panel-push')->assertSee('Aktifkan notifikasi');
    }

    public function test_sw_memuat_push_dan_tidak_merusak_offline_oauth(): void
    {
        $sw = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("addEventListener('push'", $sw);
        $this->assertStringContainsString("addEventListener('notificationclick'", $sw);
        $this->assertStringContainsString("addEventListener('pushsubscriptionchange'", $sw);
        $this->assertStringContainsString('/sambungan/drive/oauth', $sw);
        $this->assertStringContainsString("caches.match('/offline')", $sw);
    }
}
