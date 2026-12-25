<?php
namespace Tests\Feature;
use App\Models\SambunganToko;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
class EmailHubungWebTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;
    protected function setUp(): void {
        parent::setUp(); $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        config(['mail.default' => 'log']);
    }
    private function smtp(array $ganti = []): array {
        return array_merge([
            'email' => 'tujuan@toko.id', 'from_address' => 'notifikasi@toko.id', 'from_name' => 'KicksHub',
            'smtp_host' => 'smtp.gmail.com', 'smtp_port' => 587, 'smtp_encryption' => 'tls',
            'smtp_username' => 'notifikasi@toko.id', 'smtp_password' => 'password-aplikasi-rahasia',
        ], $ganti);
    }
    public function test_form_smtp_panduan_dns_dan_saklar_notifikasi(): void {
        $this->actingAs($this->pemilik)->get('/sambungan')->assertOk()
            ->assertSee('Host SMTP')->assertSee('Password aplikasi SMTP')
            ->assertSee('Aktifkan email otomatis dan kirim kode')->assertSee('Gmail / Google Workspace')->assertSee('SPF, DKIM, dan DMARC')
            ->assertSee('Pesanan baru')->assertSee('Deal menunggu persetujuan')
            ->assertSee('Nego lanjutan')->assertSee('Stok menipis')
            ->assertSee('Rekap harian dan mingguan')->assertSee('Ulasan baru')
            ->assertDontSee('password-aplikasi-rahasia');
    }
    public function test_smtp_uji_kirim_tersimpan_terenkripsi_verifikasi_uji_dan_putuskan(): void {
        Mail::fake();
        $this->actingAs($this->pemilik)->post('/sambungan/email', $this->smtp())
            ->assertRedirect()->assertSessionHas('sukses');
        Mail::assertSentCount(1);
        $s = SambunganToko::where('channel', 'email')->firstOrFail();
        $this->assertSame('menunggu_verifikasi', $s->status);
        $this->assertNotEmpty($s->token_encrypted);
        $this->assertStringNotContainsString('password-aplikasi-rahasia', (string) $s->token_encrypted);
        $this->assertSame('smtp.gmail.com', $s->pengaturan['email_smtp_meta']['host']);
        $this->get('/sambungan')->assertOk()->assertSee('Password SMTP')
            ->assertSee('tersimpan terenkripsi')->assertDontSee('password-aplikasi-rahasia');
        $s->update(['kode_hash' => hash('sha256', '654321'), 'kode_kedaluwarsa_at' => now()->addMinutes(30)]);
        $this->post('/sambungan/email/verifikasi', ['kode' => '654321'])->assertSessionHas('sukses');
        $this->assertSame('terhubung', $s->fresh()->status);
        $this->post('/sambungan/email/uji')->assertSessionHas('sukses');
        Mail::assertSentCount(2);
        $this->post('/sambungan/email/putuskan')->assertRedirect();
        $s->refresh();
        $this->assertNull($s->token_encrypted);
        $this->assertSame('persiapan', $s->status);
        $this->assertArrayNotHasKey('email_smtp_meta', $s->pengaturan ?? []);
    }
    public function test_preset_gmail_setup_sekali_dan_notifikasi_otomatis_aktif(): void {
        Mail::fake();
        $this->actingAs($this->pemilik)->post('/sambungan/email', [
            'email_provider' => 'gmail', 'from_address' => 'toko@gmail.com',
            'smtp_password' => 'password-aplikasi-rahasia',
        ])->assertRedirect()->assertSessionHas('sukses');
        Mail::assertSentCount(1);
        $s = SambunganToko::where('channel', 'email')->firstOrFail();
        $this->assertSame('toko@gmail.com', $s->external_id);
        $this->assertSame('smtp.gmail.com', $s->pengaturan['email_smtp_meta']['host']);
        $this->assertSame(587, $s->pengaturan['email_smtp_meta']['port']);
        $this->assertSame('toko@gmail.com', $s->pengaturan['email_smtp_meta']['username']);
        $s->update(['kode_hash' => hash('sha256', '123456'), 'kode_kedaluwarsa_at' => now()->addMinutes(30),
            'notifikasi_aktif' => false, 'pengaturan' => array_merge($s->pengaturan ?? [], ['jenis_stok' => false])]);
        $this->post('/sambungan/email/verifikasi', ['kode' => '123456'])->assertSessionHas('sukses');
        $s->refresh();
        $this->assertTrue($s->notifikasi_aktif);
        foreach (['pesanan', 'deal', 'nego', 'rekap', 'ulasan'] as $jenis) {
            $this->assertTrue($s->pengaturan['jenis_' . $jenis]);
        }
        $this->assertFalse($s->pengaturan['jenis_stok'], 'Pilihan eksplisit pemilik tidak ditimpa');
    }
    public function test_host_lokal_ditolak_dan_kredensial_tidak_disimpan(): void {
        Mail::fake();
        $this->actingAs($this->pemilik)->post('/sambungan/email', $this->smtp(['smtp_host' => 'localhost']))
            ->assertRedirect()->assertSessionHas('gagal');
        Mail::assertNothingSent();
        $s = SambunganToko::where('channel', 'email')->firstOrFail();
        $this->assertNull($s->token_encrypted);
        $this->assertSame('persiapan', $s->status);
        $this->assertDatabaseHas('jurnal_sambungan', ['channel' => 'email', 'aksi' => 'hubungkan_email', 'status' => 'gagal']);
    }
}

