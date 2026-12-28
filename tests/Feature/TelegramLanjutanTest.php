<?php
namespace Tests\Feature;

use App\Models\Approval;
use App\Models\SambunganToko;
use App\Models\User;
use App\Services\Sambungan\PerintahPemilik;
use App\Services\Sambungan\SambunganService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramLanjutanTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;

    protected function setUp(): void {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        config(['app.url' => 'https://lapakpilot.my.id',
            'services.telegram.bot_token' => 'token-uji',
            'services.telegram.webhook_secret' => 'rahasia-uji',
            'services.sambungan_env_store_id' => $this->pemilik->store_id]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => true], 200)]);
    }

    private function telegramTerhubung(array $pengaturan = []): SambunganToko {
        $s = app(SambunganService::class)->satu($this->pemilik->store, 'telegram');
        $s->update(['status' => 'terhubung', 'external_id' => '777',
            'external_label' => 'pemilik', 'notifikasi_aktif' => true,
            'pengaturan' => array_merge($s->pengaturan ?? [], $pengaturan)]);
        return $s->fresh();
    }

    private function webhook(array $payload) {
        return $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'rahasia-uji')
            ->postJson('/api/webhook/telegram', $payload);
    }

    public function test_setmycommands_lengkap_indonesia_dan_sinkron_dari_web(): void {
        $s = $this->telegramTerhubung();
        $this->actingAs($this->pemilik)->get('/sambungan')->assertOk()
            ->assertSee('Ketik')->assertSee('daftar lengkap langsung muncul')
            ->assertSee('Sinkronkan daftar command Telegram')
            ->assertSee('Fitur lanjutan Telegram')
            ->assertSee('Menu tombol inline')->assertSee('Notifikasi kaya')
            ->assertSee('File CSV ikut jadwal rekap');
        $this->post('/sambungan/telegram/menu')->assertRedirect()->assertSessionHas('sukses');
        $commands = collect(PerintahPemilik::TELEGRAM_DAFTAR);
        $this->assertCount(24, $commands);
        foreach (['start','menu','bantuan','status','ringkasan','pesanan','stok','produk',
            'terlaris','nego','persetujuan','kupon','ulasan','rekap','rekapfile','file',
            'omzet','chat','sambungan','jadwal','setujui','tolak','nara','ping'] as $nama) {
            $this->assertArrayHasKey($nama, PerintahPemilik::TELEGRAM_DAFTAR);
        }
        Http::assertSent(function ($r) {
            if (! str_contains($r->url(), '/setMyCommands')) return false;
            $daftar = collect($r['commands']);
            return ($r['language_code'] ?? null) === 'id'
                && ($r['scope']['type'] ?? null) === 'all_private_chats'
                && $daftar->count() === 24
                && $daftar->pluck('command')->contains('menu')
                && $daftar->pluck('command')->contains('jadwal')
                && $daftar->firstWhere('command', 'menu')['description'] === 'Buka menu tombol LapakPilot';
        });
        Http::assertSent(fn ($r) => str_contains($r->url(), '/setChatMenuButton')
            && ($r['menu_button']['type'] ?? null) === 'commands');
        $this->assertSame(24, app(SambunganService::class)
            ->telegramPengaturan($s->fresh())['menu_jumlah']);
        $this->assertDatabaseHas('jurnal_sambungan', [
            'channel' => 'telegram', 'aksi' => 'menu_telegram', 'status' => 'ok']);
    }

    public function test_menu_inline_callback_file_dan_detail_persetujuan_aman(): void {
        $this->telegramTerhubung();
        $approval = Approval::create(['store_id' => $this->pemilik->store_id,
            'type' => 'refund', 'proposal' => 'Refund uji pemilik',
            'reason' => 'Uji', 'status' => 'pending']);
        $this->webhook(['message' => ['chat' => ['id' => 777, 'type' => 'private'],
            'from' => ['id' => 777], 'text' => '/menu']])->assertOk();
        Http::assertSent(fn ($r) => str_contains($r->url(), '/sendMessage')
            && str_contains($r['text'] ?? '', 'Menu LapakPilot')
            && collect($r['reply_markup']['inline_keyboard'] ?? [])->flatten(1)
                ->pluck('callback_data')->contains('menu:persetujuan'));
        $this->webhook(['callback_query' => ['id' => 'cb1', 'data' => 'menu:rekap',
            'from' => ['id' => 777],
            'message' => ['message_id' => 10, 'chat' => ['id' => 777, 'type' => 'private']]]])
            ->assertOk();
        Http::assertSent(fn ($r) => str_contains($r['text'] ?? '', 'Rekap')
            && collect($r['reply_markup']['inline_keyboard'] ?? [])->flatten(1)
                ->pluck('callback_data')->contains('file:rekap:minggu'));
        $this->webhook(['callback_query' => ['id' => 'cb2', 'data' => 'file:stok',
            'from' => ['id' => 777],
            'message' => ['message_id' => 11, 'chat' => ['id' => 777, 'type' => 'private']]]])
            ->assertOk();
        Http::assertSent(fn ($r) => str_contains($r->url(), '/sendDocument'));
        // Pengirim asing dan grup tidak bisa memakai menu atau detail.
        $this->webhook(['callback_query' => ['id' => 'cb3', 'data' => 'detail:' . $approval->id,
            'from' => ['id' => 999],
            'message' => ['message_id' => 12, 'chat' => ['id' => 999, 'type' => 'private']]]])
            ->assertOk();
        $this->webhook(['callback_query' => ['id' => 'cb4', 'data' => 'detail:' . $approval->id,
            'from' => ['id' => 777],
            'message' => ['message_id' => 13, 'chat' => ['id' => -100777, 'type' => 'supergroup']]]])
            ->assertOk();
        $this->assertSame('pending', $approval->fresh()->status);
        // Pemilik melihat detail dulu, belum memutuskan.
        $this->webhook(['callback_query' => ['id' => 'cb5', 'data' => 'detail:' . $approval->id,
            'from' => ['id' => 777],
            'message' => ['message_id' => 14, 'chat' => ['id' => 777, 'type' => 'private']]]])
            ->assertOk();
        Http::assertSent(fn ($r) => str_contains($r['text'] ?? '', 'Detail antrean')
            && collect($r['reply_markup']['inline_keyboard'] ?? [])->flatten(1)
                ->pluck('callback_data')->contains('setuju:' . $approval->id));
        $this->assertSame('pending', $approval->fresh()->status);
        // /tolak ID juga konfirmasi dulu, bukan langsung memutuskan.
        $this->webhook(['message' => ['chat' => ['id' => 777, 'type' => 'private'],
            'from' => ['id' => 777], 'text' => '/tolak ' . $approval->id]])->assertOk();
        Http::assertSent(fn ($r) => str_contains($r['text'] ?? '', 'Konfirmasi tolak'));
        $this->assertSame('pending', $approval->fresh()->status);
    }

    public function test_notifikasi_kaya_pengaturan_web_dan_jadwal_file(): void {
        $s = $this->telegramTerhubung();
        $approval = Approval::create(['store_id' => $this->pemilik->store_id,
            'type' => 'refund', 'proposal' => 'Refund <b>uji</b>',
            'reason' => 'Uji', 'status' => 'pending']);
        $hasil = app(SambunganService::class)->kirim($s,
            "Deal menunggu persetujuan\nAntrean #{$approval->id} perlu keputusan.",
            $approval, false, 'deal');
        $this->assertTrue($hasil['ok']);
        Http::assertSent(fn ($r) => ($r['parse_mode'] ?? null) === 'HTML'
            && str_contains($r['text'] ?? '', '<b>Deal menunggu persetujuan</b>')
            && collect($r['reply_markup']['inline_keyboard'] ?? [])->flatten(1)
                ->pluck('callback_data')->contains('detail:' . $approval->id));

        $this->actingAs($this->pemilik)->post('/sambungan/telegram/pengaturan', [
            'notifikasi_aktif' => '1', 'jenis' => ['rekap' => '1', 'deal' => '1'],
            'jadwal_aktif' => '1', 'jadwal_jenis' => 'rekap_harian',
            'jadwal_jam' => '00:00', 'jadwal_hari' => '1',
            'telegram_menu_inline' => '1', 'telegram_notifikasi_kaya' => '1',
            'telegram_tombol_persetujuan' => '1', 'telegram_file_jadwal' => '1',
        ])->assertRedirect()->assertSessionHas('sukses');
        $s = $s->fresh();
        $this->assertTrue(app(SambunganService::class)->telegramPengaturan($s)['file_jadwal']);
        $terkirim = app(SambunganService::class)->jalankanJadwal(now());
        $this->assertSame(1, $terkirim);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/sendDocument'));
        $this->assertDatabaseHas('jurnal_sambungan', [
            'channel' => 'telegram', 'aksi' => 'jadwal_sambungan', 'status' => 'ok']);
        // Jadwal tidak terkirim dua kali pada periode yang sama.
        $this->assertSame(0, app(SambunganService::class)->jalankanJadwal(now()));
    }
}
