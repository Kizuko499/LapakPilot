<?php
namespace Tests\Feature;
use App\Models\Approval;
use App\Models\SambunganToko;
use App\Models\Store;
use App\Models\User;
use App\Services\Sambungan\SambunganService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DiscordHubungWebTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;
    private Store $toko;
    protected function setUp(): void {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->toko = Store::findOrFail($this->pemilik->store_id);
    }

    public function test_hubungkan_discord_uji_dulu_tersamar_dan_putuskan(): void {
        Http::fake(['discord.com/*' => Http::response(
            ['id' => '111', 'channel_id' => '987654321', 'webhook_id' => '123456789'], 200)]);
        $url = 'https://discord.com/api/webhooks/123456789/token-rahasia-discord-9999';
        $this->actingAs($this->pemilik)->get('/sambungan')->assertOk()
            ->assertSee('Hubungkan Discord dan kirim uji')
            ->assertSee('Jangan kirim URL webhook lewat chat');
        $this->post('/sambungan/discord', ['webhook_url' => $url])
            ->assertRedirect()->assertSessionHas('sukses');
        $s = SambunganToko::where('channel', 'discord')->firstOrFail();
        $this->assertSame('terhubung', $s->status);
        $this->assertSame($url, Crypt::decryptString($s->webhook_url_encrypted));
        $this->assertSame('4321', $s->pengaturan['discord_channel_id_akhir']);
        $this->get('/sambungan')->assertOk()
            ->assertDontSee($url)->assertDontSee('token-rahasia-discord')
            ->assertSee('••••9999')->assertSee('••••4321')
            ->assertSee('Hubungkan ulang dan kirim uji');
        Http::assertSent(fn ($r) => str_contains($r->url(), '?wait=true')
            && ($r['allowed_mentions']['parse'] ?? null) === []
            && ($r['embeds'][0]['color'] ?? null) === 0x1E40AF);
        $this->assertDatabaseHas('jurnal_sambungan',
            ['channel' => 'discord', 'aksi' => 'hubungkan_discord', 'status' => 'ok']);

        // Kosong berarti uji webhook tersimpan, tidak perlu tempel ulang.
        $this->post('/sambungan/discord', ['webhook_url' => ''])
            ->assertRedirect()->assertSessionHas('sukses');
        $this->post('/sambungan/discord/uji')->assertRedirect()->assertSessionHas('sukses');

        $this->post('/sambungan/discord/putuskan')->assertRedirect();
        $s->refresh();
        $this->assertNull($s->webhook_url_encrypted);
        $this->assertArrayNotHasKey('discord_channel_id_akhir', $s->pengaturan ?? []);
    }

    public function test_webhook_ditolak_discord_tidak_disimpan_dan_url_palsu_ditolak(): void {
        Http::fake(['discord.com/*' => Http::response(['message' => 'Unknown Webhook'], 404)]);
        $this->actingAs($this->pemilik)
            ->post('/sambungan/discord', ['webhook_url' => 'https://discord.com/api/webhooks/123456789/token-salah-panjang-1234'])
            ->assertRedirect()->assertSessionHas('gagal');
        $s = SambunganToko::where('channel', 'discord')->firstOrFail();
        $this->assertNotSame('terhubung', $s->status);
        $this->assertNull($s->webhook_url_encrypted);

        foreach ([
            'http://discord.com/api/webhooks/123456789/token-panjang-123456',
            'https://discord.com.evil.test/api/webhooks/123456789/token-panjang-123456',
            'https://discord.com/api/webhooks/123456789/token-panjang-123456?x=1',
            'https://discord.com/channels/123/456',
        ] as $palsu) {
            $this->post('/sambungan/discord', ['webhook_url' => $palsu])
                ->assertRedirect()->assertSessionHas('gagal');
            $this->assertNull($s->fresh()->webhook_url_encrypted);
        }
    }

    public function test_notifikasi_jenis_menghormati_saklar_dan_jam_tenang(): void {
        Http::fake(['discord.com/*' => Http::response(['channel_id' => '5555'], 200)]);
        $svc = app(SambunganService::class);
        $s = $svc->satu($this->toko, 'discord');
        $s->update(['status' => 'terhubung', 'notifikasi_aktif' => true,
            'webhook_url_encrypted' => Crypt::encryptString(
                'https://discord.com/api/webhooks/123456789/token-rahasia-discord-9999'),
            'pengaturan' => ['jenis_deal' => true, 'jenis_ulasan' => false]]);
        $approval = Approval::create(['store_id' => $this->toko->id, 'type' => 'refund',
            'proposal' => 'Refund uji @everyone', 'reason' => 'Uji', 'status' => 'pending']);

        $hasil = $svc->notifikasiJenis($this->toko, 'deal', 'Antrean menunggu @everyone', $approval);
        $this->assertTrue(collect($hasil)->firstWhere('channel', 'discord')['ok']);
        Http::assertSent(fn ($r) => ($r['allowed_mentions']['parse'] ?? null) === []
            && str_contains($r['embeds'][0]['description'] ?? '', '/persetujuan'));

        $sebelum = Http::recorded()->count();
        $svc->notifikasiJenis($this->toko, 'ulasan', 'Ulasan baru');
        $this->assertSame($sebelum, Http::recorded()->count(), 'Saklar ulasan mati tidak boleh mengirim.');

        $s->update(['jam_tenang_mulai' => '00:00', 'jam_tenang_selesai' => '23:59']);
        $hasil = $svc->notifikasiJenis($this->toko, 'deal', 'Antrean lagi', $approval);
        $this->assertFalse(collect($hasil)->firstWhere('channel', 'discord')['ok']);
    }
}
