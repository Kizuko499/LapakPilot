<?php
namespace Tests\Feature;

use App\Http\Controllers\NaraController;
use App\Models\AgenChat;
use App\Models\AgenChatPesan;
use App\Models\Approval;
use App\Models\DailyRecap;
use App\Models\JurnalSambungan;
use App\Models\NaraLampiran;
use App\Models\Order;
use App\Models\Product;
use App\Models\SambunganToko;
use App\Models\Store;
use App\Models\User;
use App\Services\Sambungan\SambunganService;
use App\Support\BatasanNara;
use App\Support\BerkasAgen;
use App\Support\RekapPenjual;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Regresi jalur C: webhook, secret, env lintas toko, batasan, angka, 500. */
class SambunganAngkaKeamananTest extends TestCase
{
    use RefreshDatabase;

    private User $pemilik;
    private Store $toko;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->toko = $this->pemilik->store()->with('guardrail')->firstOrFail();
        config(['services.sambungan_env_store_id' => null,
            'services.telegram.bot_token' => null, 'services.telegram.webhook_secret' => null,
            'services.whatsapp.verify_token' => null, 'services.whatsapp.access_token' => null,
            'services.whatsapp.phone_number_id' => null, 'services.whatsapp.app_secret' => null,
            'services.google_drive.client_id' => null, 'services.google_drive.client_secret' => null]);
    }

    private function telegramTerhubung(string $externalId = '777'): SambunganToko
    {
        $s = app(SambunganService::class)->satu($this->toko, 'telegram');
        $s->update(['status' => 'terhubung', 'external_id' => $externalId,
            'notifikasi_aktif' => true,
            'token_encrypted' => Crypt::encryptString(json_encode([
                'bot_token' => '123456:token-bot-rahasia-uji', 'webhook_secret' => 'secret-webhook-uji']))]);
        return $s->fresh();
    }

    public function test_tombol_telegram_grup_dan_pengirim_asing_ditolak_pemilik_private_diterima(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);
        $this->telegramTerhubung('-100777');
        $approval = Approval::create(['store_id' => $this->toko->id, 'type' => 'refund',
            'proposal' => 'Refund uji', 'reason' => 'Uji', 'status' => 'pending']);

        // Anggota grup menekan tombol yang chat-nya cocok: tetap ditolak.
        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'secret-webhook-uji')
            ->postJson('/api/webhook/telegram', ['callback_query' => [
                'data' => 'setuju:' . $approval->id, 'from' => ['id' => 999],
                'message' => ['chat' => ['id' => -100777, 'type' => 'supergroup']]]])
            ->assertOk();
        $this->assertSame('pending', $approval->fresh()->status);

        // Chat pribadi tetapi pengirim bukan pemilik terhubung: ditolak.
        SambunganToko::where('channel', 'telegram')->update(['external_id' => '777']);
        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'secret-webhook-uji')
            ->postJson('/api/webhook/telegram', ['callback_query' => [
                'data' => 'setuju:' . $approval->id, 'from' => ['id' => 999],
                'message' => ['chat' => ['id' => 777, 'type' => 'private']]]])
            ->assertOk();
        $this->assertSame('pending', $approval->fresh()->status);

        // Pemilik sendiri dari chat pribadi: diterima.
        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'secret-webhook-uji')
            ->postJson('/api/webhook/telegram', ['callback_query' => [
                'data' => 'tolak:' . $approval->id, 'from' => ['id' => 777],
                'message' => ['chat' => ['id' => 777, 'type' => 'private']]]])
            ->assertOk();
        $this->assertSame('rejected', $approval->fresh()->status);
    }

    public function test_secret_sambungan_tidak_terflash_saat_validasi_gagal(): void
    {
        $this->actingAs($this->pemilik)->from('/sambungan')
            ->post('/sambungan/telegram', ['bot_token' => 'pendek',
                'webhook_secret' => 'secret-webhook-yang-tidak-boleh-terflash'])
            ->assertRedirect('/sambungan')->assertSessionHasErrors('bot_token');
        $lama = session('_old_input', []);
        $this->assertArrayNotHasKey('bot_token', $lama);
        $this->assertArrayNotHasKey('webhook_secret', $lama);

        $this->from('/sambungan')->post('/sambungan/whatsapp', [
            'phone_number_id' => 'bukan-angka',
            'access_token' => 'access-token-rahasia-panjang-uji',
            'app_secret' => 'app-secret-rahasia-uji',
            'verify_token' => 'verify-token-rahasia-uji',
        ])->assertRedirect('/sambungan')->assertSessionHasErrors('phone_number_id');
        $lama = session('_old_input', []);
        foreach (['access_token', 'app_secret', 'verify_token'] as $kunci) {
            $this->assertArrayNotHasKey($kunci, $lama, $kunci);
        }
    }

    public function test_token_telegram_tidak_bocor_lewat_exception_dan_jurnal(): void
    {
        $s = $this->telegramTerhubung();
        Http::fake(function () {
            throw new ConnectionException(
                'cURL error 28 for https://api.telegram.org/bot123456:token-bot-rahasia-uji/sendMessage');
        });
        $hasil = app(SambunganService::class)->kirim($s, 'Halo pemilik');
        $this->assertFalse($hasil['ok']);
        $this->assertStringNotContainsString('token-bot-rahasia-uji', $hasil['pesan']);
        $jurnal = JurnalSambungan::where('channel', 'telegram')->latest('id')->firstOrFail();
        $this->assertStringNotContainsString('token-bot-rahasia-uji', (string) $jurnal->pesan);
        $this->assertStringNotContainsString('token-bot-rahasia-uji',
            (string) SambunganService::pesanAman('gagal https://discord.com/api/webhooks/123/token-discord-rahasia'));
    }

    public function test_env_hanya_toko_pemilik_dan_putuskan_benar_benar_memutus(): void
    {
        config(['services.telegram.bot_token' => 'token-env-uji',
            'services.telegram.webhook_secret' => 'secret-env-uji',
            'services.whatsapp.verify_token' => 'verify-env-uji',
            'services.whatsapp.access_token' => 'access-env-uji',
            'services.whatsapp.phone_number_id' => '12345',
            'services.whatsapp.app_secret' => 'app-secret-env-uji']);
        $svc = app(SambunganService::class);
        $tokoLain = Store::where('slug', 'gadgetkita')->firstOrFail();

        // Tanpa penanda dan banyak toko: env tidak berlaku ke siapa pun,
        // verify token env tidak tampil ke penjual mana pun.
        $this->assertFalse($svc->telegramSiap($svc->satu($this->toko, 'telegram')));
        $this->assertFalse($svc->whatsappSiap($svc->satu($tokoLain, 'whatsapp')));
        $this->actingAs($this->pemilik)->get('/sambungan')->assertOk()
            ->assertDontSee('verify-env-uji')->assertDontSee('token-env-uji');
        $this->get('/api/webhook/whatsapp?hub_mode=subscribe&hub_verify_token=verify-env-uji&hub_challenge=abc')
            ->assertStatus(403);

        // Dengan penanda: hanya toko pemilik env yang siap dan melihatnya.
        config(['services.sambungan_env_store_id' => $this->toko->id]);
        $this->assertTrue($svc->telegramSiap($svc->satu($this->toko, 'telegram')));
        $this->assertFalse($svc->telegramSiap($svc->satu($tokoLain, 'telegram')));
        $this->get('/sambungan')->assertOk()->assertSee('verify-env-uji');
        $this->get('/api/webhook/whatsapp?hub_mode=subscribe&hub_verify_token=verify-env-uji&hub_challenge=abc')
            ->assertOk()->assertSee('abc');

        // Putuskan memutus toko ini walau env server masih ada.
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);
        $this->post('/sambungan/telegram/putuskan')->assertRedirect()->assertSessionHas('sukses');
        $this->assertFalse($svc->telegramSiap($svc->satu($this->toko, 'telegram')));
        $this->assertSame('terputus', $svc->satu($this->toko, 'telegram')->status);
    }

    public function test_batasan_menahan_notifikasi_otomatis_panel_beralasan_dan_putuskan_selalu_boleh(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);
        $this->telegramTerhubung();
        $setelan = BatasanNara::bawaan($this->toko);
        $setelan['kemampuan']['notifikasi'] = false;
        $setelan['kemampuan']['sambungan'] = false;
        $this->toko->guardrail->update(['nara_limits' => $setelan]);

        $hasil = app(SambunganService::class)->notifikasiJenis($this->toko, 'pesanan', 'Pesanan baru uji');
        $this->assertNotEmpty($hasil);
        $this->assertFalse($hasil[0]['ok']);
        Http::assertNothingSent();
        $this->assertDatabaseHas('jurnal_sambungan',
            ['channel' => 'telegram', 'aksi' => 'notifikasi', 'status' => 'ditahan']);

        $this->actingAs($this->pemilik)->getJson('/notifikasi-penjual')->assertOk()
            ->assertJsonPath('item', [])
            ->assertJson(fn ($json) => $json->whereType('alasan', 'string')->etc());
        $alasan = $this->getJson('/notifikasi-penjual')->json('alasan');
        $this->assertStringContainsString('saklar Notifikasi Nara mati', (string) $alasan);

        // Saklar Drive tampil di Pengaturan Nara untuk penjual.
        $this->get('/pengaturan-nara?tab=lanjutan')->assertOk()
            ->assertSee('Google Drive')->assertSee('data-batas-kemampuan="drive"', false);

        // Pemilik tidak terkunci: putuskan tetap jalan saat saklar mati.
        $this->post('/sambungan/telegram/putuskan')->assertRedirect()->assertSessionHas('sukses');
        $this->assertSame('terputus',
            SambunganToko::where('channel', 'telegram')->firstOrFail()->status);
    }

    public function test_rekap_harian_per_toko_dan_omzet_sah(): void
    {
        $produk = Product::where('store_id', $this->toko->id)->firstOrFail();
        $tokoLain = Store::where('slug', 'gadgetkita')->firstOrFail();
        $produkLain = Product::where('store_id', $tokoLain->id)->firstOrFail();
        $buat = fn (Store $toko, Product $p, string $status, int $harga) => Order::create([
            'store_id' => $toko->id, 'product_id' => $p->id, 'buyer_name' => 'Uji',
            'qty' => 1, 'final_price' => $harga, 'source' => 'human', 'status' => $status]);
        $buat($this->toko, $produk, 'paid', 100000);
        $buat($this->toko, $produk, 'waiting_approval', 900000);
        $buat($tokoLain, $produkLain, 'done', 50000);
        $buat($tokoLain, $produkLain, 'created', 700000);

        Artisan::call('lapakpilot:rekap-harian');

        $this->assertSame(100000, (int) DailyRecap::where('store_id', $this->toko->id)
            ->whereDate('date', today())->firstOrFail()->revenue);
        $this->assertSame(50000, (int) DailyRecap::where('store_id', $tokoLain->id)
            ->whereDate('date', today())->firstOrFail()->revenue);
    }

    public function test_definisi_omzet_grafik_rekap_berkas_dan_label_estimasi_laba(): void
    {
        $toko = Store::create(['name' => 'Toko Angka Uji', 'slug' => 'toko-angka-uji']);
        $produk = Product::create(['store_id' => $toko->id, 'name' => 'Produk Angka',
            'price' => 200000, 'cost_price' => 100000, 'floor_price' => 150000, 'stock' => 9]);
        foreach ([['paid', 100000], ['done', 50000], ['waiting_approval', 900000],
                  ['created', 700000], ['cancelled', 800000]] as [$status, $harga]) {
            Order::create(['store_id' => $toko->id, 'product_id' => $produk->id,
                'buyer_name' => 'Uji', 'qty' => 1, 'final_price' => $harga,
                'source' => 'human', 'status' => $status]);
        }

        $bab = (new RekapPenjual($toko, today()->subDays(29), today()))->bab('penjualan');
        $this->assertSame('Rp150.000', $bab['kpi'][0]['nilai']);
        $label = collect($bab['kpi'])->pluck('label')->all();
        $this->assertContains('Estimasi laba kotor', $label);

        $berkas = BerkasAgen::dataset($toko, 'buatkan excel daftar pesanan');
        $kpi = collect($berkas['kpi'])->mapWithKeys(fn ($k) => [$k[0] => $k[1]]);
        $this->assertSame('Rp150.000', $kpi['Omzet sah']);
        $this->assertStringContainsString('Omzet sah hanya pesanan dibayar', $berkas['catatan']);

        $laba = BerkasAgen::dataset($toko, 'buatkan excel ringkasan laba');
        $kpiLaba = collect($laba['kpi'])->mapWithKeys(fn ($k) => [$k[0] => $k[1]]);
        $this->assertSame('Rp150.000', $kpiLaba['Omzet sah']);
        $this->assertArrayHasKey('Estimasi laba kotor', $kpiLaba);
    }

    public function test_berkas_pesanan_terpotong_diberi_tahu(): void
    {
        $toko = Store::create(['name' => 'Toko Potong Uji', 'slug' => 'toko-potong-uji']);
        $produk = Product::create(['store_id' => $toko->id, 'name' => 'Produk Potong',
            'price' => 10000, 'cost_price' => 5000, 'stock' => 9]);
        $baris = [];
        for ($i = 0; $i < 5001; $i++) {
            $baris[] = ['store_id' => $toko->id, 'product_id' => $produk->id,
                'buyer_name' => 'Uji', 'qty' => 1, 'final_price' => 10000,
                'source' => 'human', 'status' => 'paid',
                'created_at' => now(), 'updated_at' => now()];
            if (count($baris) === 1000) { Order::insert($baris); $baris = []; }
        }
        if ($baris) Order::insert($baris);

        $berkas = BerkasAgen::dataset($toko, 'buatkan excel daftar pesanan');
        $this->assertCount(5000, $berkas['baris']);
        $this->assertStringContainsString('terpotong', $berkas['catatan']);
        $this->assertStringContainsString('5.001', $berkas['catatan']);
    }

    public function test_nama_lampiran_sangat_panjang_dan_meta_diagram_rusak_tidak_500(): void
    {
        $namaPanjang = str_repeat('a', 400) . '.txt';
        $aman = NaraController::namaLampiranAman($namaPanjang);
        $this->assertLessThanOrEqual(180, mb_strlen($aman));
        $this->assertStringEndsWith('.txt', $aman);

        Storage::fake('local');
        $this->actingAs($this->pemilik)->postJson('/nara/unggah', [
            'berkas' => [UploadedFile::fake()->createWithContent($namaPanjang, "isi uji\nbaris kedua")],
        ])->assertOk();
        $lampiran = NaraLampiran::where('store_id', $this->toko->id)->latest('id')->firstOrFail();
        $this->assertLessThanOrEqual(180, mb_strlen($lampiran->nama));
        $this->get('/nara/lampiran/' . $lampiran->id . '/unduh')->assertOk();

        $chat = AgenChat::create(['store_id' => $this->toko->id,
            'user_id' => $this->pemilik->id, 'judul' => 'Uji diagram']);
        foreach ([['diagram' => 'rusak'], ['diagram' => ['judul' => ['x'], 'langkah' => 'bukan-array']],
                  'bukan-array', null] as $meta) {
            $pesan = AgenChatPesan::create(['agen_chat_id' => $chat->id, 'peran' => 'agen',
                'teks' => 'diagram lama', 'meta' => $meta]);
            $this->get('/nara/diagram/' . $pesan->id . '/unduh/svg')
                ->assertStatus(404)->assertSee('sudah tidak tersedia');
            $this->get('/nara/diagram/' . $pesan->id . '/unduh/pdf')->assertStatus(404);
        }

        // Meta lama tanpa svg tetapi langkah sah: digambar ulang, bukan 500.
        $pesan = AgenChatPesan::create(['agen_chat_id' => $chat->id, 'peran' => 'agen',
            'teks' => 'diagram lama', 'meta' => ['diagram' => [
                'jenis' => 'flowchart', 'judul' => 'Alur Lama',
                'langkah' => ['Mulai', 'Selesai']]]]);
        $this->get('/nara/diagram/' . $pesan->id . '/unduh/svg')->assertOk()
            ->assertSee('Alur Lama', false);
    }
}
