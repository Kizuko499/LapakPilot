<?php
namespace Tests\Feature;
use App\Models\JurnalSambungan;
use App\Models\SambunganToko;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class SambunganPanelTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;
    protected function setUp(): void {
        parent::setUp(); $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }
    public function test_ikon_logo_panel_masonry_kesehatan_dan_panduan(): void {
        $res = $this->actingAs($this->pemilik)->get('/sambungan')->assertOk()
            ->assertSee('Pusat Sambungan')->assertSee('Buka semua')->assertSee('Tutup semua')
            ->assertSee('Uji semua')->assertSee('Jam tenang bersama')
            ->assertSee('lp-sambungan-masonry', false)->assertSee('lp-sambungan-ikon', false)
            ->assertSee('aria-expanded', false)->assertSee('Panduan hubungkan Telegram')
            ->assertSee('Panduan hubungkan Google Drive')->assertSee('Saring jurnal')
            ->assertSee('Jenis notifikasi Telegram')->assertSee('Jenis notifikasi Discord')
            ->assertSee('Jenis notifikasi WhatsApp')->assertSee('Jenis notifikasi Email')
            ->assertSee('Folder bersama Nara')->assertSee('Hubungkan Google')
            ->assertSee('0 dari 5')->assertSee('3 layanan')->assertSee('2 layanan')
            ->assertSee('tidak dihitung terhubung');
        foreach (['telegram', 'discord', 'whatsapp', 'email', 'drive'] as $channel) {
            $res->assertSee('data-sambungan-tombol="' . $channel . '"', false)
                ->assertSee('id="panel-sambungan-' . $channel . '"', false)
                ->assertSee('aria-label="Logo ' . $channel . '"', false);
        }
        // Logo SVG digambar sendiri, tanpa aset eksternal.
        $res->assertDontSee('simpleicons')->assertDontSee('logo-telegram');
    }
    public function test_saklar_jenis_per_layanan_dan_jam_tenang_bersama(): void {
        $this->actingAs($this->pemilik)->get('/sambungan');
        foreach (['telegram', 'discord', 'whatsapp'] as $channel) {
            $this->post("/sambungan/{$channel}/pengaturan", ['notifikasi_aktif' => '1',
                'jenis' => ['pesanan' => '1', 'ulasan' => '1']])->assertRedirect();
            $s = SambunganToko::where('channel', $channel)->firstOrFail();
            $this->assertTrue($s->saklar('jenis_pesanan'), $channel);
            $this->assertTrue($s->saklar('jenis_ulasan'), $channel);
            $this->assertFalse($s->saklar('jenis_deal'), $channel);
        }
        $this->post('/sambungan/jam-tenang-bersama', ['jam_tenang_mulai' => '22:00', 'jam_tenang_selesai' => '06:00'])
            ->assertRedirect()->assertSessionHas('sukses');
        $this->assertSame(5, SambunganToko::where('jam_tenang_mulai', '22:00')->count());
        $this->assertSame(5, SambunganToko::where('jam_tenang_selesai', '06:00')->count());
        $this->post('/sambungan/jam-tenang-bersama', ['jam_tenang_mulai' => '22:00'])
            ->assertRedirect()->assertSessionHas('gagal');
        $this->post('/sambungan/jam-tenang-bersama', [])->assertRedirect()->assertSessionHas('sukses');
        $this->assertSame(0, SambunganToko::whereNotNull('jam_tenang_mulai')->count());
    }
    public function test_uji_semua_jujur_fondasi_dan_peringatan_coba_lagi(): void {
        Http::fake(['discord.com/*' => Http::response('', 204)]);
        $this->actingAs($this->pemilik)->post('/sambungan/discord',
            ['webhook_url' => 'https://discord.com/api/webhooks/123456/token-rahasia-9999']);
        $this->post('/sambungan/uji-semua')->assertRedirect()->assertSessionHas('gagal');
        $pesan = session('gagal');
        $this->assertStringContainsString('Uji semua selesai', $pesan);
        $this->assertStringContainsString('Discord: berhasil', $pesan);
        $this->assertStringContainsString('WhatsApp: belum berhasil', $pesan);
        $this->assertStringContainsString('WhatsApp belum terhubung', $pesan);
        $this->assertStringContainsString('pengirim email belum aktif', $pesan);
        $this->assertStringContainsString('client ID dan secret OAuth Google di panel', $pesan);
        $this->assertDatabaseHas('jurnal_sambungan', ['channel' => 'whatsapp', 'status' => 'persiapan']);
        // Kegagalan terakhir tampil sebagai peringatan dengan tombol Coba lagi.
        $discord = SambunganToko::where('channel', 'discord')->firstOrFail();
        JurnalSambungan::create(['store_id' => $discord->store_id, 'sambungan_id' => $discord->id,
            'channel' => 'discord', 'aksi' => 'uji_kirim', 'status' => 'gagal',
            'pesan' => 'Discord HTTP 500 saat uji terakhir.']);
        $this->get('/sambungan')->assertOk()->assertSee('Peringatan Discord gagal')
            ->assertSee('Discord HTTP 500 saat uji terakhir.')->assertSee('Coba lagi');
        $this->post('/sambungan/discord/uji')->assertRedirect()->assertSessionHas('sukses');
        $this->get('/sambungan')->assertOk()->assertDontSee('Peringatan Discord gagal');
    }
    public function test_jurnal_saring_layanan_dan_status(): void {
        $this->actingAs($this->pemilik)->get('/sambungan');
        $storeId = $this->pemilik->store_id;
        JurnalSambungan::create(['store_id' => $storeId, 'channel' => 'telegram', 'aksi' => 'pengaturan',
            'status' => 'ok', 'pesan' => 'Catatan telegram unik saring.']);
        JurnalSambungan::create(['store_id' => $storeId, 'channel' => 'discord', 'aksi' => 'pengaturan',
            'status' => 'gagal', 'pesan' => 'Catatan discord unik saring.']);
        $this->get('/sambungan?jurnal_channel=telegram')->assertOk()
            ->assertSee('Catatan telegram unik saring.')->assertDontSee('Catatan discord unik saring.')
            ->assertSee('Reset saringan');
        $this->get('/sambungan?jurnal_status=gagal')->assertOk()
            ->assertSee('Catatan discord unik saring.')->assertDontSee('Catatan telegram unik saring.');
        $this->get('/sambungan?jurnal_channel=ngawur&jurnal_status=ngawur')->assertOk()
            ->assertSee('Catatan telegram unik saring.');
    }
    public function test_jurnal_kartu_label_manusia_dan_pesan_lebar_penuh(): void {
        $this->actingAs($this->pemilik)->get('/sambungan');
        JurnalSambungan::create(['store_id' => $this->pemilik->store_id, 'channel' => 'drive',
            'aksi' => 'uji_akses', 'status' => 'persiapan',
            'pesan' => 'Fondasi persiapan: kredensial OAuth Google belum diatur di server, Drive belum terhubung dan belum ada berkas yang dibaca.']);
        $this->get('/sambungan')->assertOk()
            ->assertSee('lp-jurnal-kartu', false)->assertSee('lp-jurnal-filter', false)
            ->assertSee('Uji akses')->assertDontSee('uji_akses')
            ->assertSee('Fondasi persiapan: kredensial OAuth Google belum diatur di server, Drive belum terhubung dan belum ada berkas yang dibaca.');
    }
    public function test_token_drive_tersamar_dan_cabut_menghapus_token(): void {
        $this->actingAs($this->pemilik)->get('/sambungan');
        SambunganToko::where('channel', 'drive')->update(['status' => 'terhubung',
            'external_label' => 'pemilik@gmail.com',
            'token_encrypted' => Crypt::encryptString(json_encode(['access_token' => 'token-drive-rahasia']))]);
        $this->get('/sambungan')->assertOk()->assertDontSee('token-drive-rahasia')
            ->assertSee('Status Google')->assertSee('Cabut token');
        $this->post('/sambungan/drive/putuskan')->assertRedirect();
        $s = SambunganToko::where('channel', 'drive')->firstOrFail();
        $this->assertNull($s->token_encrypted);
        $this->assertSame('persiapan', $s->status);
    }
}
