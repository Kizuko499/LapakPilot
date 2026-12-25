<?php
namespace Tests\Feature;
use App\Models\SambunganToko;
use App\Models\User;
use App\Services\Asisten\AsistenToko;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
class SambunganEmailDriveTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;
    protected function setUp(): void {
        parent::setUp(); $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }
    public function test_kartu_email_drive_sidebar_tutup_dan_mode(): void {
        $this->actingAs($this->pemilik)->get('/sambungan')->assertOk()
            ->assertSee('Email Otomatis')->assertSee('Google Drive')
            ->assertSee('Hubungkan Google sekali')->assertSee('semua lewat chat Nara')
            ->assertDontSee('Semua folder Drive')->assertSee('drive.file')->assertSee('link siapa pun bisa edit berisiko')->assertSee('Pesanan baru')
            ->assertSee('Deal menunggu persetujuan')->assertSee('Rekap harian dan mingguan')
                        ->assertSee('id="buka-drawer-konsol"', false)
            ->assertSee('konsol-indikator', false)
            ->assertDontSee('saklar-sidebar-konsol', false)
            ->assertDontSee('☀ Terang')->assertDontSee('☾ Gelap')
            ->assertSee('konsol-mode-ikon', false)
            ->assertSee('Jurnal Sambungan');
        $this->assertDatabaseHas('sambungan_toko', ['channel' => 'email', 'status' => 'persiapan']);
        $this->assertDatabaseHas('sambungan_toko', ['channel' => 'drive', 'status' => 'persiapan']);
    }
    public function test_email_persiapan_tidak_diklaim_terkirim_lalu_verifikasi_saat_pengirim_aktif(): void {
        config(['mail.default' => 'log']);
        $this->actingAs($this->pemilik)->post('/sambungan/email', ['email' => 'Toko@Contoh.id'])
            ->assertRedirect()->assertSessionHas('gagal');
        $s = SambunganToko::where('channel', 'email')->firstOrFail();
        $this->assertSame('menunggu_verifikasi', $s->status);
        $this->assertSame('toko@contoh.id', $s->external_id);
        $this->post('/sambungan/email/uji')->assertRedirect()->assertSessionHas('gagal');
        $this->assertDatabaseHas('jurnal_sambungan', ['channel' => 'email', 'status' => 'persiapan']);
        // Saklar jenis dan jam tenang tersimpan.
        $this->post('/sambungan/email/pengaturan', ['notifikasi_aktif' => '1',
            'jenis' => ['pesanan' => '1', 'stok' => '1'],
            'jam_tenang_mulai' => '22:00', 'jam_tenang_selesai' => '06:00'])->assertRedirect();
        $s->refresh();
        $this->assertTrue($s->saklar('jenis_pesanan'));
        $this->assertFalse($s->saklar('jenis_deal'));
        $this->assertSame('22:00', substr($s->jam_tenang_mulai, 0, 5));
        // Pengirim aktif: kode benar-benar dikirim, verifikasi jalan, uji terkirim.
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.contoh.id',
            'services.sambungan_env_store_id' => $this->pemilik->store_id,
            'mail.mailers.smtp.username' => 'toko', 'mail.mailers.smtp.password' => 'rahasia-uji']);
        Mail::fake();
        $this->post('/sambungan/email', ['email' => 'toko@contoh.id'])->assertSessionHas('sukses');
        Mail::assertSentCount(1);
        SambunganToko::where('channel', 'email')->update(['kode_hash' => hash('sha256', '123456'),
            'kode_kedaluwarsa_at' => now()->addMinutes(30)]);
        $this->post('/sambungan/email/verifikasi', ['kode' => '000000'])->assertSessionHas('gagal');
        $this->post('/sambungan/email/verifikasi', ['kode' => '123456'])->assertSessionHas('sukses');
        $this->assertSame('terhubung', SambunganToko::where('channel', 'email')->first()->status);
        $this->post('/sambungan/email/uji')->assertSessionHas('sukses');
        Mail::assertSentCount(2);
    }
    public function test_drive_pilihan_folder_oauth_token_tersembunyi_dan_cabut(): void {
        config(['services.google_drive.client_id' => null, 'services.google_drive.client_secret' => null]);
        $this->actingAs($this->pemilik)->post('/sambungan/drive/pilihan',
            ['lingkup' => 'folder', 'folder_nama' => 'LapakPilot Toko', 'folder_id' => 'folder-123'])
            ->assertRedirect()->assertSessionHas('gagal');
        $s = SambunganToko::where('channel', 'drive')->firstOrFail();
        $this->assertSame('persiapan', $s->status);
        $this->assertSame('LapakPilot Toko', $s->folder_nama);
        $this->post('/sambungan/drive/uji')->assertSessionHas('gagal');
        $this->assertDatabaseHas('jurnal_sambungan', ['channel' => 'drive', 'status' => 'persiapan']);
        $this->post('/sambungan/drive/pengaturan', ['notifikasi_aktif' => '1',
            'saklar' => ['baca_katalog' => '1', 'ekspor_rekap' => '1']])->assertRedirect();
        $s->refresh();
        $this->assertTrue($s->saklar('baca_katalog'));
        $this->assertFalse($s->saklar('ekspor_invoice'));
        $this->assertTrue($s->saklar('tulis_perlu_persetujuan'));
        // OAuth siap env: redirect scope folder tertentu, callback simpan token terenkripsi.
        config(['services.google_drive.client_id' => 'client-uji', 'services.google_drive.client_secret' => 'secret-uji',
            'services.sambungan_env_store_id' => $this->pemilik->store_id,
            'services.google_drive.redirect' => 'https://lapakpilot.my.id/sambungan/drive/callback']);
        $oauth = $this->get('/sambungan/drive/oauth')->assertRedirectContains('accounts.google.com')
            ->assertRedirectContains('drive.file');
        parse_str(parse_url($oauth->headers->get('Location'), PHP_URL_QUERY), $queryOauth);
        $this->assertSame('https://www.googleapis.com/auth/drive.file', $queryOauth['scope']);
        $this->assertSame('https://lapakpilot.my.id/sambungan/drive/callback', $queryOauth['redirect_uri']);
        $this->post('/sambungan/drive/pilihan', ['lingkup' => 'semua'])->assertSessionHasErrors('lingkup');
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'token-akses-rahasia', 'refresh_token' => 'token-refresh-rahasia'], 200),
            'openidconnect.googleapis.com/*' => Http::response(['email' => 'pemilik@gmail.com'], 200),
            'www.googleapis.com/*' => Http::response(['files' => []], 200),
        ]);
        // State dari sesi redirect di atas.
        $stateHash = session('drive_oauth_state');
        $this->assertNotEmpty($stateHash);
        // Callback state salah ditolak.
        $this->get('/sambungan/drive/callback?code=abc&state=salah')->assertRedirect('/sambungan');
        $this->assertNotSame('terhubung', SambunganToko::where('channel', 'drive')->first()->status);
        // Ulangi OAuth untuk state segar, lalu callback benar memakai state mentah dari URL.
        $res = $this->get('/sambungan/drive/oauth');
        parse_str(parse_url($res->headers->get('Location'), PHP_URL_QUERY), $q);
        $this->get('/sambungan/drive/callback?code=kode-uji&state=' . $q['state'])
            ->assertRedirect('/sambungan')->assertSessionHas('sukses');
        $s->refresh();
        $this->assertSame('terhubung', $s->status);
        $this->assertSame('Akun Google', $s->external_label);
        $this->assertStringNotContainsString('token-akses-rahasia', (string) $s->token_encrypted);
        $this->get('/sambungan')->assertOk()->assertDontSee('token-akses-rahasia')
            ->assertDontSee('token-refresh-rahasia')->assertSee('Folder bersama Nara');
        $this->post('/sambungan/drive/uji')->assertSessionHas('sukses');
        $this->post('/sambungan/drive/putuskan')->assertRedirect();
        $s->refresh();
        $this->assertNull($s->token_encrypted);
        $this->assertSame('persiapan', $s->status);
    }
    public function test_asisten_penjual_status_sambungan_email_drive(): void {
        $this->actingAs($this->pemilik)->get('/sambungan');
        $this->post('/sambungan/drive/pilihan', ['lingkup' => 'folder', 'folder_nama' => 'Katalog Toko']);
        $store = $this->pemilik->store;
        $jawaban = app(AsistenToko::class)->jawabPenjual($store, 'status sambungan email dan google drive bagaimana, folder apa yang dipilih?');
        $this->assertStringContainsString('Email', $jawaban);
        $this->assertStringContainsString('Google Drive', $jawaban);
        $this->assertStringContainsString('Katalog Toko', $jawaban);
        $this->assertStringContainsString('belum ada email terkirim', $jawaban);
        $this->assertStringContainsString('belum membaca berkas Drive', $jawaban);
    }
public function test_privacy_terms_publik_menjelaskan_drive_file(): void {
        $this->get('/privacy')->assertOk()->assertSee('Google Drive')->assertSee('drive.file');
        $this->get('/terms')->assertOk()->assertSee('Sambungan Google Drive')->assertSee('drive.file');
        $this->get('/toko/pemberitahuan-privasi')->assertOk();
        $this->get('/toko/syarat')->assertOk();
    }
}
