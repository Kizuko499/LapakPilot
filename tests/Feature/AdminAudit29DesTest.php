<?php
namespace Tests\Feature;
use App\Models\PengajuanRefund;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Support\QrSvg;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Perbaikan 20 temuan audit admin 29 Des 2026. */
class AdminAudit29DesTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }

    private function buatAdmin(string $email, string $tingkat, ?array $izin = null): User {
        $a = new User();
        $a->name = 'Admin Uji';
        $a->email = $email;
        $a->role = 'admin_platform';
        $a->admin_tingkat = $tingkat;
        $a->admin_izin = $izin;
        $a->password = bcrypt('kata-sandi-admin-uji');
        $a->two_factor_secret = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
        $a->two_factor_recovery_codes = [hash('sha256', 'ABCDE-FGHIJ')];
        $a->two_factor_confirmed_at = now();
        $a->save();
        return $a;
    }
    private function masuk(User $a, bool $segar = true) {
        return $this->actingAs($a)->withSession([
            'admin_2fa_terverifikasi' => true,
            'admin_2fa_pada' => $segar ? time() : time() - 3600,
        ]);
    }

    public function test_admin_biasa_sistem_tidak_bisa_backup_antrean_dan_tidak_lihat_versi(): void {
        $biasa = $this->buatAdmin('pantau@lapakpilot.my.id', 'admin',
            ['ringkasan', 'pantau', 'sistem', 'audit']);
        $this->masuk($biasa)->get('/admin/sistem/backup/contoh.sql')->assertForbidden();
        $this->masuk($biasa)->post('/admin/sistem/backup', ['alasan' => 'coba backup', 'konfirmasi' => '1'])->assertForbidden();
        $this->masuk($biasa)->post('/admin/sistem/antrean/1/ulang', ['alasan' => 'coba ulang', 'konfirmasi' => '1'])->assertForbidden();
        $this->masuk($biasa)->post('/admin/sistem/antrean/1/hapus', ['alasan' => 'coba hapus', 'konfirmasi' => '1'])->assertForbidden();
        $this->masuk($biasa)->get('/admin/sistem')->assertOk()
            ->assertDontSee('Backup database')->assertDontSee('Mode pemeliharaan')
            ->assertDontSee('Kata terlarang')->assertDontSee('PHP ' . PHP_VERSION);
    }

    public function test_tingkat_kosong_bukan_head(): void {
        $a = $this->buatAdmin('kosong@lapakpilot.my.id', 'admin');
        $a->forceFill(['admin_tingkat' => null])->save();
        $this->assertFalse($a->fresh()->pengelolaUtama());
    }

    public function test_step_up_aksi_sensitif_dan_totp_tidak_bisa_dipakai_ulang(): void {
        $head = $this->buatAdmin('head@lapakpilot.my.id', 'head');
        $this->masuk($head, false)->get('/admin/kelola-admin')->assertRedirect('/admin/verifikasi');
        $this->masuk($head, false)->get('/admin')->assertOk();
        $kode = Totp::kode('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP');
        $this->actingAs($head)->post('/admin/verifikasi', ['kode' => $kode])->assertRedirect('/admin/kelola-admin');
        $this->actingAs($head)->post('/admin/verifikasi', ['kode' => $kode])
            ->assertSessionHasErrors('kode');
    }

    public function test_pencarian_ringkasan_mengikuti_izin_tab(): void {
        $biasa = $this->buatAdmin('ringkas@lapakpilot.my.id', 'admin', ['ringkasan']);
        $toko = Store::firstOrFail();
        $this->masuk($biasa)->get('/admin?q=' . urlencode($toko->name))->assertOk()
            ->assertDontSee('pembeli@contoh.id');
    }

    public function test_operasional_sensitif_khusus_head_dan_form_terkunci_disembunyikan(): void {
        $biasa = $this->buatAdmin('ops@lapakpilot.my.id', 'admin', ['ringkasan', 'operasional', 'ai']);
        $this->masuk($biasa)->post('/admin/operasional/kategori',
            ['dari' => 'Sepatu', 'ke' => 'Alas Kaki', 'konfirmasi' => '1'])->assertForbidden();
        $this->masuk($biasa)->post('/admin/operasional/kupon-platform',
            ['kode' => 'COBA10', 'jenis' => 'persen', 'nilai' => 10, 'konfirmasi' => '1'])->assertForbidden();
        $this->masuk($biasa)->post('/admin/operasional/api-token', ['konfirmasi' => '1'])->assertForbidden();
        $this->masuk($biasa)->get('/admin/operasional')->assertOk()
            ->assertDontSee('Buat kupon platform')->assertDontSee('Ganti kategori')
            ->assertDontSee('Buat token API admin');
        $this->masuk($biasa)->get('/admin/ai')->assertOk()->assertDontSee('Simpan pengaturan Raka');
    }

    public function test_token_api_kedaluwarsa_dan_bisa_dicabut(): void {
        $head = $this->buatAdmin('token@lapakpilot.my.id', 'head');
        $this->masuk($head)->post('/admin/operasional/api-token',
            ['konfirmasi' => '1', 'masa_hari' => 30])->assertSessionHas('sukses');
        $this->assertNotNull($head->fresh()->admin_api_token_kedaluwarsa_pada);
        $token = 'token-kedaluwarsa-uji';
        $head->forceFill(['admin_api_token_hash' => hash('sha256', $token),
            'admin_api_token_kedaluwarsa_pada' => now()->subDay()])->save();
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/admin/v1/ringkasan')->assertUnauthorized();
        $head->forceFill(['admin_api_token_kedaluwarsa_pada' => now()->addDays(5)])->save();
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/admin/v1/ringkasan')->assertOk();
        $this->assertNotNull($head->fresh()->admin_api_token_terakhir_dipakai_pada);
        $this->masuk($head)->post('/admin/operasional/api-token/cabut', ['konfirmasi' => '1'])
            ->assertSessionHas('sukses');
        $this->assertNull($head->fresh()->admin_api_token_hash);
    }

    public function test_ekspor_audit_email_disamarkan_untuk_admin_biasa(): void {
        $biasa = $this->buatAdmin('audit@lapakpilot.my.id', 'admin', ['ringkasan', 'audit']);
        \App\Models\AuditAdminPlatform::catat($biasa, 'Tindakan uji ekspor', null, null);
        $isi = $this->masuk($biasa)->get('/admin/audit/ekspor.csv')->assertOk()->streamedContent();
        $this->assertStringNotContainsString('audit@lapakpilot.my.id', $isi);
        $this->assertStringContainsString('a***@lapakpilot.my.id', $isi);
    }

    public function test_profil_rotasi_dan_kata_sandi_sendiri(): void {
        $head = $this->buatAdmin('profil@lapakpilot.my.id', 'head');
        $this->masuk($head)->get('/admin/profil')->assertOk()->assertSee('Profil keamanan admin');
        $this->masuk($head)->post('/admin/profil/kata-sandi', [
            'kata_sandi_lama' => 'kata-sandi-admin-uji',
            'password' => 'kata-sandi-baru-12345',
            'password_confirmation' => 'kata-sandi-baru-12345',
        ])->assertSessionHas('sukses');
        $kodeLama = Totp::kode('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP');
        $this->masuk($head)->post('/admin/profil/mulai-rotasi', ['kode_lama' => $kodeLama])
            ->assertSessionHas('sukses');
        $secretBaru = session('admin_2fa_secret_rotasi');
        $this->assertNotEmpty($secretBaru);
        $this->masuk($head)->withSession(['admin_2fa_secret_rotasi' => $secretBaru])
            ->post('/admin/profil/rotasi-2fa', ['kode_baru' => Totp::kode($secretBaru)])
            ->assertSessionHas('sukses');
        $this->assertSame($secretBaru, $head->fresh()->two_factor_secret);
    }

    public function test_qr_authenticator_tampil_dan_filter_daftar(): void {
        $url = Totp::url('admin@lapakpilot.my.id', Totp::buatSecret());
        $this->assertNotNull(QrSvg::svg($url, 180));
        $head = $this->buatAdmin('filter@lapakpilot.my.id', 'head');
        $this->masuk($head)->get('/admin/toko?saring=beku')->assertOk();
        $this->masuk($head)->get('/admin/produk?saring=sembunyi&urut=nama')->assertOk();
        $this->masuk($head)->get('/admin/pengguna?saring=dibatasi')->assertOk();
        $this->masuk($head)->get('/admin/moderasi?jenis=produk&petugas=belum&q=uji')->assertOk();
        $this->masuk($head)->get('/admin/audit?target=produk&dari=2026-01-01&sampai=2026-12-31')->assertOk();
        $this->masuk($head)->get('/admin/operasional?status_banding=menunggu')->assertOk();
        // Wildcard pencarian tidak berperilaku liar.
        $this->masuk($head)->get('/admin/produk?q=%25')->assertOk()->assertDontSee(Product::firstOrFail()->name);
    }

    public function test_bukti_sengketa_hanya_admin_dan_bahasa_post(): void {
        Storage::fake('local');
        Storage::disk('local')->put('bukti/uji.jpg', 'isi-bukti');
        $order = \App\Models\Order::firstOrFail();
        $refund = PengajuanRefund::create([
            'order_id' => $order->id, 'store_id' => $order->store_id, 'user_id' => User::where('email', 'pembeli@contoh.id')->firstOrFail()->id,
            'jenis' => 'refund', 'alasan' => 'Barang rusak uji', 'bukti_path' => 'bukti/uji.jpg',
            'nominal' => 10000, 'status' => 'diajukan', 'sengketa_pada' => now(),
        ]);
        $head = $this->buatAdmin('sengketa@lapakpilot.my.id', 'head');
        $this->masuk($head)->get('/admin/sengketa/' . $refund->id . '/bukti')->assertOk();
        $this->masuk($head)->get('/admin/bahasa/en')->assertStatus(405);
        $this->masuk($head)->post('/admin/bahasa/en')->assertRedirect();
    }
}
