<?php
namespace Tests\Feature;
use App\Models\JurnalSambungan;
use App\Models\SambunganToko;
use App\Models\User;
use App\Services\Sambungan\SambunganService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class SambunganOpsiLanjutanTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;
    protected function setUp(): void {
        parent::setUp(); $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->actingAs($this->pemilik)->get('/sambungan')->assertOk();
    }
    public function test_opsi_lanjutan_semua_layanan_dan_audit_mini(): void {
        $telegram = SambunganToko::where('channel', 'telegram')->firstOrFail();
        JurnalSambungan::create(['store_id' => $telegram->store_id, 'sambungan_id' => $telegram->id,
            'channel' => 'telegram', 'aksi' => 'pengaturan', 'status' => 'ok',
            'pesan' => 'Audit telegram opsi lanjutan unik.']);
        $res = $this->get('/sambungan')->assertOk()
            ->assertSee('Opsi lanjutan Telegram')->assertSee('Opsi lanjutan Discord')
            ->assertSee('Opsi lanjutan WhatsApp')->assertSee('Opsi lanjutan Email otomatis')
            ->assertSee('Opsi lanjutan Google Drive')->assertSee('Throttle jeda antar notifikasi')
            ->assertSee('Throttle maks per jam')->assertSee('Pesanan dan deal tetap masuk saat jam tenang')
            ->assertSee('Audit Telegram terakhir')->assertSee('Audit telegram opsi lanjutan unik.')
            ->assertSee('Izin AI di Drive')->assertSee('Simpan opsi lanjutan');
        foreach (SambunganService::CHANNEL as $channel) {
            $res->assertSee('data-lanjutan="' . $channel . '"', false);
        }
    }
    public function test_simpan_throttle_dan_jam_tenang_sepasang(): void {
        $this->post('/sambungan/telegram/pengaturan', [
            'notifikasi_aktif' => '1', 'jenis' => ['pesanan' => '1', 'deal' => '1'],
            'jam_tenang_mulai' => '22:00', 'jam_tenang_selesai' => '06:00',
            'jam_tenang_pengecualian' => '1', 'throttle_jeda_menit' => 15,
            'throttle_maks_per_jam' => 10,
        ])->assertRedirect()->assertSessionHas('sukses');
        $s = SambunganToko::where('channel', 'telegram')->firstOrFail();
        $opsi = app(SambunganService::class)->pengaturanLanjutan($s);
        $this->assertSame(15, $opsi['throttle_jeda_menit']);
        $this->assertSame(10, $opsi['throttle_maks_per_jam']);
        $this->assertTrue($opsi['jam_tenang_pengecualian']);
        $this->assertDatabaseHas('jurnal_sambungan', ['channel' => 'telegram', 'aksi' => 'pengaturan', 'status' => 'ok']);
        $this->post('/sambungan/telegram/pengaturan', ['jam_tenang_mulai' => '22:00'])
            ->assertRedirect()->assertSessionHas('gagal');
        $this->post('/sambungan/telegram/pengaturan', ['throttle_jeda_menit' => 7])
            ->assertRedirect()->assertSessionHasErrors('throttle_jeda_menit');
    }
    public function test_throttle_dan_pengecualian_jam_tenang_ditegakkan_server(): void {
        Http::fake(['discord.com/*' => Http::response('', 204)]);
        $this->post('/sambungan/discord', ['webhook_url' => 'https://discord.com/api/webhooks/123456/token-rahasia-9999'])
            ->assertRedirect();
        $svc = app(SambunganService::class);
        $s = SambunganToko::where('channel', 'discord')->firstOrFail();
        $pengaturan = $s->pengaturan ?? [];
        $pengaturan['throttle_jeda_menit'] = 15;
        $pengaturan['throttle_maks_per_jam'] = 0;
        $s->update(['pengaturan' => $pengaturan, 'notifikasi_aktif' => true]);
        JurnalSambungan::create(['store_id' => $s->store_id, 'sambungan_id' => $s->id,
            'channel' => 'discord', 'aksi' => 'notifikasi', 'status' => 'ok',
            'pesan' => 'Pesan terkirim ke Discord.']);
        $hasil = $svc->kirim($s->fresh(), 'Notifikasi otomatis berikutnya', null, false, 'stok');
        $this->assertFalse($hasil['ok']);
        $this->assertStringContainsString('Ditahan throttle pemilik', $hasil['pesan']);
        // Uji manual pemilik tidak ditahan throttle.
        $uji = $svc->kirim($s->fresh(), 'Uji manual', null, true);
        $this->assertTrue($uji['ok']);
        // Pengecualian jam tenang hanya pesanan dan deal.
        $pengaturan['throttle_jeda_menit'] = 0;
        $pengaturan['jam_tenang_pengecualian'] = true;
        $s->update(['pengaturan' => $pengaturan,
            'jam_tenang_mulai' => now('Asia/Jakarta')->subHour()->format('H:i'),
            'jam_tenang_selesai' => now('Asia/Jakarta')->addHour()->format('H:i')]);
        $stok = $svc->kirim($s->fresh(), 'Stok menipis', null, false, 'stok');
        $this->assertFalse($stok['ok']);
        $this->assertStringContainsString('jam tenang', $stok['pesan']);
        $pesanan = $svc->kirim($s->fresh(), 'Pesanan baru', null, false, 'pesanan');
        $this->assertTrue($pesanan['ok']);
    }
    public function test_drive_opsi_lanjutan_tidak_mematikan_notifikasi(): void {
        SambunganToko::where('channel', 'drive')->update(['notifikasi_aktif' => true]);
        $this->post('/sambungan/drive/pengaturan', [
            'saklar' => ['baca_katalog' => '1'],
            'jam_tenang_mulai' => '23:00', 'jam_tenang_selesai' => '05:00',
        ])->assertRedirect()->assertSessionHas('sukses');
        $s = SambunganToko::where('channel', 'drive')->firstOrFail();
        $this->assertTrue((bool) $s->notifikasi_aktif);
        $this->assertTrue($s->saklar('baca_katalog'));
        $this->assertFalse($s->saklar('ekspor_rekap'));
        $this->assertTrue($s->saklar('tulis_perlu_persetujuan'));
    }
}
