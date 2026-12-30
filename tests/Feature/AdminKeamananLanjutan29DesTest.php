<?php
namespace Tests\Feature;
use App\Models\Store;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Temuan audit defensif administrator seq 257. */
class AdminKeamananLanjutan29DesTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function buatAdmin(string $email, string $tingkat = 'admin', ?array $izin = null): User {
        $a = new User(); $a->name = 'Admin Uji'; $a->email = $email; $a->role = 'admin_platform';
        $a->admin_tingkat = $tingkat; $a->admin_izin = $izin; $a->password = bcrypt('kata-sandi-admin-uji');
        $a->two_factor_secret = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
        $a->two_factor_recovery_codes = [hash('sha256', 'ABCDE-FGHIJ')];
        $a->two_factor_confirmed_at = now(); $a->save(); return $a;
    }
    private function masuk(User $a) {
        return $this->actingAs($a)->withSession(['admin_2fa_terverifikasi' => true, 'admin_2fa_pada' => time(), 'admin_masuk_pada' => time()]);
    }
    private function buatSesi(User $u, string $id): void {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $u->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'uji', 'payload' => 'x', 'last_activity' => time()]);
    }

    public function test_login_demo_ditolak_bila_akun_demo_jadi_admin_atau_dibatasi(): void {
        $demo = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $demo->forceFill(['role' => 'admin_platform', 'admin_tingkat' => 'head'])->save();
        $this->post('/toko/masuk/demo')->assertSessionHasErrors('identitas');
        $this->assertGuest();
        $penjual = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $penjual->forceFill(['dibatasi_pada' => now()])->save();
        $this->post('/konsol/login/demo')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_email_demo_tidak_bisa_dipromosikan_admin(): void {
        $head = $this->buatAdmin('head@lapakpilot.my.id', 'head');
        $demo = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->masuk($head)->post('/admin/kelola-admin/pilih-akun',
            ['user_id' => $demo->id, 'konfirmasi' => '1'])->assertSessionHas('gagal');
        $this->assertSame('buyer', $demo->fresh()->role);
        $this->masuk($head)->post('/admin/kelola-admin/undangan-tautan',
            ['email' => 'pembeli@contoh.id', 'konfirmasi' => '1'])->assertSessionHas('gagal');
    }

    public function test_reset_2fa_dan_nonaktif_mencabut_sesi_dan_token(): void {
        $head = $this->buatAdmin('head@lapakpilot.my.id', 'head');
        $target = $this->buatAdmin('target@lapakpilot.my.id');
        $target->forceFill(['admin_api_token_hash' => hash('sha256', 'token-uji'),
            'admin_api_token_kedaluwarsa_pada' => now()->addDays(30)])->save();
        $this->buatSesi($target, 'sesi-target-1');
        $this->masuk($head)->post('/admin/kelola-admin/' . $target->id . '/reset-2fa',
            ['alasan' => 'uji reset', 'konfirmasi' => '1', 'paham_risiko' => '1',
             'password' => 'kata-sandi-admin-uji', 'kode_2fa' => Totp::kode('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP')])
            ->assertSessionHas('sukses');
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-target-1']);
        $this->assertNull($target->fresh()->admin_api_token_hash);
        $target->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(), 'admin_api_token_hash' => hash('sha256', 'token-2')])->save();
        $this->buatSesi($target, 'sesi-target-2');
        $this->masuk($head)->post('/admin/kelola-admin/' . $target->id . '/nonaktifkan',
            ['alasan' => 'uji nonaktif', 'konfirmasi' => '1'])->assertSessionHas('sukses');
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-target-2']);
        $this->assertNull($target->fresh()->admin_api_token_hash);
    }

    public function test_enroll_ulang_wajib_kata_sandi_dan_ganti_sandi_cabut_sesi_lain(): void {
        $a = $this->buatAdmin('enroll@lapakpilot.my.id');
        $a->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        $secret = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
        $this->actingAs($a)->withSession(['admin_2fa_secret_baru' => $secret])
            ->post('/admin/atur-2fa', ['kode' => Totp::kode($secret)])
            ->assertSessionHasErrors('password');
        $this->actingAs($a)->withSession(['admin_2fa_secret_baru' => $secret])
            ->post('/admin/atur-2fa', ['kode' => Totp::kode($secret), 'password' => 'salah'])
            ->assertSessionHasErrors('password');
        $this->buatSesi($a, 'sesi-lain-uji');
        $b = $this->buatAdmin('ganti@lapakpilot.my.id', 'head');
        $this->buatSesi($b, 'sesi-lain-ganti');
        $this->masuk($b)->post('/admin/profil/kata-sandi', [
            'kata_sandi_lama' => 'kata-sandi-admin-uji', 'password' => 'kata-sandi-baru-uji',
            'password_confirmation' => 'kata-sandi-baru-uji'])->assertSessionHas('sukses');
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-lain-ganti']);
    }

    public function test_admin_ditolak_buka_toko_profil_avatar(): void {
        $a = $this->buatAdmin('blokir@lapakpilot.my.id');
        $this->actingAs($a)->get('/buka-toko')->assertForbidden();
        $this->actingAs($a)->post('/buka-toko', ['store_name' => 'Toko Admin', 'city' => 'Rembang'])->assertForbidden();
        $this->actingAs($a)->post('/toko/akun/profil', ['name' => 'Baru'])->assertForbidden();
        $this->actingAs($a)->post('/toko/akun/avatar', [])->assertForbidden();
        $this->assertSame('admin_platform', $a->fresh()->role);
    }

    public function test_operasional_cek_izin_per_aksi_dan_ringkasan_tersaring(): void {
        $ops = $this->buatAdmin('ops@lapakpilot.my.id', 'admin', ['ringkasan', 'operasional']);
        $toko = Store::firstOrFail();
        $banding = \App\Models\BandingModerasi::create(['user_id' => User::where('role', 'buyer')->first()->id,
            'jenis' => 'toko', 'target_id' => $toko->id, 'alasan' => 'mohon dibuka', 'status' => 'menunggu']);
        $this->masuk($ops)->post('/admin/operasional/banding/' . $banding->id . '/putuskan',
            ['keputusan' => 'terima', 'alasan' => 'uji', 'konfirmasi' => '1'])->assertForbidden();
        $this->masuk($ops)->get('/admin')->assertOk()->assertDontSee($toko->name);
    }

    public function test_token_legacy_tanpa_kedaluwarsa_ditolak_dan_header_keamanan(): void {
        $a = $this->buatAdmin('api@lapakpilot.my.id', 'admin', ['ringkasan']);
        $a->forceFill(['admin_api_token_hash' => hash('sha256', 'token-legacy'),
            'admin_api_token_kedaluwarsa_pada' => null])->save();
        $this->withHeader('Authorization', 'Bearer token-legacy')
            ->getJson('/api/admin/v1/ringkasan')->assertUnauthorized();
        $this->get('/admin/masuk')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertTrue(config('session.encrypt'));
    }

    public function test_bootstrap_env_tidak_menimpa_akun_ada(): void {
        $a = $this->buatAdmin('bootstrap@lapakpilot.my.id', 'admin', ['ringkasan']);
        config(['app.admin_platform_email' => 'bootstrap@lapakpilot.my.id',
            'app.admin_platform_password' => 'kata-sandi-env-baru', 'app.admin_platform_nama' => 'Penimpa']);
        $this->artisan('admin-platform:buat', ['--dari-env' => true])->assertSuccessful();
        $segar = $a->fresh();
        $this->assertSame('admin', $segar->admin_tingkat);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('kata-sandi-admin-uji', $segar->password));
    }

    public function test_sesi_admin_batas_absolut(): void {
        $a = $this->buatAdmin('absolut@lapakpilot.my.id', 'head');
        $this->actingAs($a)->withSession(['admin_2fa_terverifikasi' => true,
            'admin_2fa_pada' => time(), 'admin_masuk_pada' => time() - 9 * 3600])
            ->get('/admin')->assertRedirect('/admin/masuk');
    }
}
