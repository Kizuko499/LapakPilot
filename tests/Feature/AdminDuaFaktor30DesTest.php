<?php
namespace Tests\Feature;

use App\Models\AuditAdminPlatform;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDuaFaktor30DesTest extends TestCase
{
    use RefreshDatabase;

    private string $secret = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(string $email, string $tingkat = 'admin', bool $demo = false, bool $duaFaktor = true): User
    {
        $u = new User();
        $u->name = 'Admin Dua Faktor';
        $u->email = $email;
        $u->role = 'admin_platform';
        $u->admin_tingkat = $tingkat;
        $u->admin_izin = $tingkat === 'head' ? null : array_keys(User::TAB_ADMIN);
        $u->admin_demo_baca = $demo;
        $u->password = bcrypt('kata-sandi-admin-dua-faktor');
        $u->two_factor_secret = $duaFaktor ? $this->secret : null;
        $u->two_factor_recovery_codes = $duaFaktor ? [hash('sha256', 'ABCDE-FGHIJ')] : null;
        $u->two_factor_confirmed_at = $duaFaktor ? now() : null;
        $u->save();
        return $u;
    }

    private function masuk(User $u)
    {
        return $this->actingAs($u)->withSession([
            'admin_2fa_terverifikasi' => true,
            'admin_2fa_pada' => time(),
            'admin_masuk_pada' => time(),
        ]);
    }

    private function buatSesi(User $u, string $id): void
    {
        DB::table('sessions')->insert([
            'id' => $id, 'user_id' => $u->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'uji', 'payload' => 'x', 'last_activity' => time(),
        ]);
    }

    public function test_pengaturan_administrator_memastikan_status_2fa_tiap_admin(): void
    {
        $head = $this->admin('head-dua-faktor@lapakpilot.my.id', 'head');
        $this->admin('aktif-dua-faktor@lapakpilot.my.id');
        $this->admin('belum-dua-faktor@lapakpilot.my.id', 'admin', false, false);
        $this->admin('demo-dua-faktor@lapakpilot.my.id', 'admin', true, false);

        $this->masuk($head)->get('/admin/kelola-admin')->assertOk()
            ->assertSee('Kepastian 2FA administrator')
            ->assertSee('2FA aktif')
            ->assertSee('2FA belum diatur')
            ->assertSee('Demo hanya baca, tanpa 2FA')
            ->assertSee('Kode pemulihan tersisa')
            ->assertSee('wajib mengatur 2FA saat masuk berikutnya')
            ->assertSee('Peringatan, mematikan 2FA')
            ->assertSee('kata sandi Pengelola Utama')
            ->assertSee('kode 2FA Pengelola Utama saat ini');
    }

    public function test_head_mematikan_2fa_admin_lain_wajib_sandi_kode_peringatan_audit_dan_cabut_sesi(): void
    {
        $head = $this->admin('head-mati-2fa@lapakpilot.my.id', 'head');
        $target = $this->admin('target-mati-2fa@lapakpilot.my.id');
        $target->forceFill([
            'admin_api_token_hash' => hash('sha256', 'token-target'),
            'admin_api_token_kedaluwarsa_pada' => now()->addDays(30),
        ])->save();
        $this->buatSesi($target, 'sesi-target-mati-2fa');

        $this->masuk($head)->post('/admin/kelola-admin/' . $target->id . '/reset-2fa', [
            'alasan' => 'Authenticator target hilang',
            'konfirmasi' => '1',
            'paham_risiko' => '1',
            'password' => 'salah',
            'kode_2fa' => Totp::kode($this->secret),
        ])->assertSessionHasErrors('password');
        $this->assertNotNull($target->fresh()->two_factor_confirmed_at);

        $this->masuk($head)->post('/admin/kelola-admin/' . $target->id . '/reset-2fa', [
            'alasan' => 'Authenticator target hilang',
            'konfirmasi' => '1',
            'paham_risiko' => '1',
            'password' => 'kata-sandi-admin-dua-faktor',
            'kode_2fa' => '000000',
        ])->assertSessionHasErrors('kode_2fa');
        $this->assertNotNull($target->fresh()->two_factor_confirmed_at);

        $this->masuk($head)->post('/admin/kelola-admin/' . $target->id . '/reset-2fa', [
            'alasan' => 'Authenticator target hilang',
            'konfirmasi' => '1',
            'paham_risiko' => '1',
            'password' => 'kata-sandi-admin-dua-faktor',
            'kode_2fa' => Totp::kode($this->secret),
        ])->assertSessionHas('sukses');

        $target = $target->fresh();
        $this->assertNull($target->two_factor_secret);
        $this->assertNull($target->two_factor_recovery_codes);
        $this->assertNull($target->two_factor_confirmed_at);
        $this->assertNull($target->admin_api_token_hash);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-target-mati-2fa']);
        $this->assertTrue(AuditAdminPlatform::where('aksi', 'like', 'Mematikan verifikasi dua langkah admin%')->exists());

        $this->actingAs($target)->get('/admin')->assertRedirect('/admin/atur-2fa');
    }

    public function test_admin_biasa_dan_demo_tidak_bisa_mematikan_2fa_admin_lain(): void
    {
        $biasa = $this->admin('biasa-mati-2fa@lapakpilot.my.id');
        $target = $this->admin('target-biasa-mati-2fa@lapakpilot.my.id');
        $demo = $this->admin('demo-mati-2fa@lapakpilot.my.id', 'admin', true, false);

        $data = [
            'alasan' => 'Uji ditolak', 'konfirmasi' => '1', 'paham_risiko' => '1',
            'password' => 'kata-sandi-admin-dua-faktor', 'kode_2fa' => Totp::kode($this->secret),
        ];
        $this->masuk($biasa)->post('/admin/kelola-admin/' . $target->id . '/reset-2fa', $data)
            ->assertForbidden();
        $this->masuk($demo)->post('/admin/kelola-admin/' . $target->id . '/reset-2fa', $data)
            ->assertForbidden();
        $this->masuk($demo)->post('/admin/profil/matikan-2fa', $data)->assertForbidden();
        $this->assertNotNull($target->fresh()->two_factor_confirmed_at);
    }

    public function test_matikan_2fa_sendiri_wajib_sandi_kode_peringatan_lalu_wajib_atur_ulang(): void
    {
        $admin = $this->admin('sendiri-mati-2fa@lapakpilot.my.id', 'head');
        $this->buatSesi($admin, 'sesi-sendiri-mati-2fa');

        $this->masuk($admin)->get('/admin/profil')->assertOk()
            ->assertSee('Status verifikasi dua langkah')
            ->assertSee('2FA aktif')
            ->assertSee('Peringatan, mematikan 2FA')
            ->assertSee('sesi dicabut')
            ->assertSee('wajib mengatur ulang 2FA saat masuk berikutnya');

        $this->masuk($admin)->post('/admin/profil/matikan-2fa', [
            'password' => 'salah',
            'kode_2fa' => Totp::kode($this->secret),
            'paham_risiko' => '1',
        ])->assertSessionHasErrors('password');
        $this->assertNotNull($admin->fresh()->two_factor_confirmed_at);

        $this->masuk($admin)->post('/admin/profil/matikan-2fa', [
            'password' => 'kata-sandi-admin-dua-faktor',
            'kode_2fa' => Totp::kode($this->secret),
            'paham_risiko' => '1',
        ])->assertRedirect('/admin/masuk')->assertSessionHas('sukses');

        $admin = $admin->fresh();
        $this->assertNull($admin->two_factor_secret);
        $this->assertNull($admin->two_factor_confirmed_at);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-sendiri-mati-2fa']);
        $this->assertTrue(AuditAdminPlatform::where('aksi', 'Mematikan verifikasi dua langkah admin sendiri')->exists());

        $this->actingAs($admin)->get('/admin')->assertRedirect('/admin/atur-2fa');
    }
}
