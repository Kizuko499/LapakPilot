<?php
namespace Tests\Feature;

use App\Models\Approval;
use App\Models\SambunganToko;
use App\Models\User;
use App\Models\WhatsappTautPesan;
use App\Models\WhatsappTautSesi;
use App\Services\Sambungan\SambunganService;
use App\Services\Sambungan\WhatsappTautService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsappPerangkatTertautTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;

    protected function setUp(): void {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        config(['app.url' => 'https://lapakpilot.my.id']);
    }

    private function worker(string $path, array $payload = []) {
        $body = json_encode($payload);
        $time = (string) time();
        $secret = hash_hmac('sha256', 'lapakpilot-whatsapp-taut-worker-v1', (string) config('app.key'));
        $signature = hash_hmac('sha256', $time . '.' . $body, $secret);
        return $this->call('POST', $path, [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_LAPAKPILOT_WORKER_TIME' => $time,
            'HTTP_X_LAPAKPILOT_WORKER_SIGNATURE' => $signature,
        ], $body);
    }

    private function hubungkanTaut(): WhatsappTautSesi {
        $this->actingAs($this->pemilik)->post('/sambungan/whatsapp/taut/mulai', [
            'paham_risiko' => '1',
        ])->assertRedirect()->assertSessionHas('sukses');
        $sesi = WhatsappTautSesi::firstOrFail();
        $this->worker('/api/internal/whatsapp-taut/sinkron')->assertOk()
            ->assertJsonPath('sesi.0.id', $sesi->id);
        $qr = 'data:image/png;base64,' . base64_encode('qr-rahasia-uji');
        $this->worker('/api/internal/whatsapp-taut/sesi/' . $sesi->id . '/peristiwa', [
            'jenis' => 'qr', 'qr' => $qr,
        ])->assertOk();
        $this->assertStringNotContainsString('qr-rahasia-uji', $sesi->fresh()->qr_encrypted);
        $this->actingAs($this->pemilik)->get('/sambungan/whatsapp/taut/status')
            ->assertOk()->assertJsonPath('taut.qr', $qr);
        $auth = json_encode(['creds' => ['me' => ['id' => '6281111111111@s.whatsapp.net']], 'keys' => []]);
        $this->worker('/api/internal/whatsapp-taut/sesi/' . $sesi->id . '/auth', [
            'auth_state' => $auth,
        ])->assertOk();
        $this->assertStringNotContainsString('6281111111111', $sesi->fresh()->auth_state_encrypted);
        $this->worker('/api/internal/whatsapp-taut/sesi/' . $sesi->id . '/peristiwa', [
            'jenis' => 'terhubung', 'jid' => '6281111111111:4@s.whatsapp.net',
        ])->assertOk()->assertJsonPath('status', 'terhubung');
        return $sesi->fresh();
    }

    public function test_dua_opsi_animasi_peringatan_qr_dan_worker_hmac(): void {
        $this->actingAs($this->pemilik)->get('/sambungan')->assertOk()
            ->assertSee('Perangkat tertaut nomor tumbal')
            ->assertSee('Business API resmi')
            ->assertSee('Peringatan jalur tidak resmi')
            ->assertSee('nomor bisa dibatasi atau diblokir')
            ->assertSee('data-wa-mode="taut"', false)
            ->assertSee('data-wa-mode="resmi"', false)
            ->assertSee('lp-wa-opsi-masuk', false)
            ->assertSee('data-sambungan-tutup="whatsapp"', false);
        $this->post('/sambungan/whatsapp/taut/mulai', [])
            ->assertRedirect()->assertSessionHas('gagal');
        $this->call('POST', '/api/internal/whatsapp-taut/sinkron', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], '{}')->assertStatus(403);

        $sesi = $this->hubungkanTaut();
        $this->assertSame('terhubung', $sesi->status);
        $this->assertSame('••••1111', $sesi->nomor_tumbal_tersamar);
        $this->assertDatabaseHas('sambungan_toko', [
            'channel' => 'whatsapp', 'status' => 'terhubung']);
        $this->get('/sambungan')->assertOk()
            ->assertSee('••••1111')->assertDontSee('6281111111111');
        $this->post('/sambungan/whatsapp/mode', ['mode' => 'resmi'])
            ->assertRedirect()->assertSessionHas('sukses');
        $this->assertSame('resmi', app(SambunganService::class)
            ->whatsappMode(SambunganToko::where('channel', 'whatsapp')->firstOrFail()));
        $this->post('/sambungan/whatsapp/mode', ['mode' => 'taut'])
            ->assertRedirect()->assertSessionHas('sukses');
    }

    public function test_command_nara_persetujuan_notifikasi_dan_penolakan_asing(): void {
        $sesi = $this->hubungkanTaut();
        $this->actingAs($this->pemilik)->post('/sambungan/whatsapp/taut/kode')
            ->assertRedirect()->assertSessionHas('kode_sambungan');
        $kode = session('kode_sambungan')['kode'];
        $this->worker('/api/internal/whatsapp-taut/sesi/' . $sesi->id . '/masuk', [
            'message_id' => 'hubung-1',
            'remote_jid' => '6282222222222@s.whatsapp.net',
            'pengirim_jid' => '6282222222222@s.whatsapp.net',
            'dari_sendiri' => false,
            'teks' => '/hubung ' . $kode,
        ])->assertOk()->assertJsonPath('terpasang', true);
        $this->assertSame('••••2222', $sesi->fresh()->nomor_pemilik_tersamar);
        $this->assertStringNotContainsString('6282222222222', $sesi->fresh()->jid_pemilik_encrypted);

        $sebelum = WhatsappTautPesan::where('arah', 'keluar')->count();
        $this->worker('/api/internal/whatsapp-taut/sesi/' . $sesi->id . '/masuk', [
            'message_id' => 'asing-1',
            'remote_jid' => '6283333333333@s.whatsapp.net',
            'pengirim_jid' => '6283333333333@s.whatsapp.net',
            'dari_sendiri' => false, 'teks' => '/pesanan',
        ])->assertOk()->assertJsonPath('diabaikan', true);
        $this->worker('/api/internal/whatsapp-taut/sesi/' . $sesi->id . '/masuk', [
            'message_id' => 'grup-1',
            'remote_jid' => '120363000000000000@g.us',
            'pengirim_jid' => '6282222222222@s.whatsapp.net',
            'dari_sendiri' => false, 'teks' => '/pesanan',
        ])->assertOk()->assertJsonPath('diabaikan', true);
        $this->assertSame($sebelum, WhatsappTautPesan::where('arah', 'keluar')->count());

        foreach (['/bantuan', '/status', '/ringkasan', '/pesanan', '/stok', '/produk',
            '/terlaris', '/nego', '/persetujuan', '/kupon', '/ulasan', '/rekap',
            '/omzet', '/chat', '/sambungan', '/ping', 'stok apa yang menipis'] as $i => $teks) {
            $this->worker('/api/internal/whatsapp-taut/sesi/' . $sesi->id . '/masuk', [
                'message_id' => 'cmd-' . $i,
                'remote_jid' => '6282222222222@s.whatsapp.net',
                'pengirim_jid' => '6282222222222@s.whatsapp.net',
                'dari_sendiri' => false, 'teks' => $teks,
            ])->assertOk();
        }
        $balasan = WhatsappTautPesan::where('arah', 'keluar')->latest('id')->firstOrFail();
        $this->assertStringNotContainsString('harga lantai', strtolower($balasan->teks()));
        $this->assertStringNotContainsString('stok apa yang menipis', $balasan->teks_encrypted);

        $approval = Approval::create(['store_id' => $this->pemilik->store_id,
            'type' => 'refund', 'proposal' => 'Refund uji WhatsApp', 'reason' => 'Uji',
            'status' => 'pending']);
        $sambungan = SambunganToko::where('channel', 'whatsapp')->firstOrFail();
        $hasil = app(SambunganService::class)->kirim($sambungan,
            'Antrean persetujuan menunggu keputusan pemilik.', $approval);
        $this->assertFalse($hasil['ok']);
        $this->assertTrue($hasil['antre']);
        $klaim = $this->worker('/api/internal/whatsapp-taut/sesi/' . $sesi->id . '/pesan/klaim')
            ->assertOk()->json('pesan');
        $this->assertNotEmpty($klaim);
        $pesanApproval = collect($klaim)->first(fn ($p) => str_contains($p['teks'], '/setujui ' . $approval->id));
        $this->assertNotNull($pesanApproval);
        $this->worker('/api/internal/whatsapp-taut/pesan/' . $pesanApproval['id'] . '/hasil', [
            'ok' => true, 'message_id' => 'keluar-approval',
        ])->assertOk()->assertJsonPath('status', 'terkirim');

        $this->worker('/api/internal/whatsapp-taut/sesi/' . $sesi->id . '/masuk', [
            'message_id' => 'tolak-1',
            'remote_jid' => '6282222222222@s.whatsapp.net',
            'pengirim_jid' => '6282222222222@s.whatsapp.net',
            'dari_sendiri' => false, 'teks' => '/tolak ' . $approval->id,
        ])->assertOk();
        $this->assertSame('rejected', $approval->fresh()->status);
    }

    public function test_putuskan_menghapus_sesi_dan_business_api_tetap_bekerja(): void {
        $sesi = $this->hubungkanTaut();
        $this->actingAs($this->pemilik)->post('/sambungan/whatsapp/taut/putuskan')
            ->assertRedirect()->assertSessionHas('sukses');
        $sesi = $sesi->fresh();
        $this->assertSame('putus', $sesi->status);
        $this->assertFalse($sesi->diinginkan);
        $this->assertNull($sesi->auth_state_encrypted);
        $this->assertNull($sesi->qr_encrypted);
        $this->assertNull($sesi->jid_tumbal_encrypted);
        $this->assertSame(0, WhatsappTautPesan::where('sesi_id', $sesi->id)
            ->where('arah', 'keluar')->whereIn('status', ['antre', 'mengirim'])->count());

        Http::fake([
            'graph.facebook.com/v23.0/123456789/messages' => Http::response([
                'messages' => [['id' => 'wamid.uji']]], 200),
            'graph.facebook.com/v23.0/123456789*' => Http::response([
                'id' => '123456789', 'display_phone_number' => '+62 812-0000-0000',
                'verified_name' => 'Toko Uji', 'quality_rating' => 'GREEN'], 200),
        ]);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->post('/sambungan/whatsapp', [
            'phone_number_id' => '123456789',
            'access_token' => str_repeat('a', 40),
            'app_secret' => str_repeat('b', 32),
            'verify_token' => 'verify-token-uji',
        ])->assertRedirect()->assertSessionHas('sukses');
        $s = SambunganToko::where('channel', 'whatsapp')->firstOrFail();
        $this->assertSame('resmi', app(SambunganService::class)->whatsappMode($s));
        $s->update(['status' => 'terhubung', 'external_id' => '6282222222222']);
        $hasil = app(SambunganService::class)->kirimWhatsapp($s->fresh(), 'Uji resmi', true);
        $this->assertTrue($hasil['ok']);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/123456789/messages'));
    }
}
