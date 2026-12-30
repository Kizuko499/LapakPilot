<?php
namespace Tests\Feature;
use App\Models\PengaturanPlatform;
use App\Models\User;
use App\Support\AiAdminPlatform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRakaUi30DesTest extends TestCase {
    use RefreshDatabase;
    private function admin(array $izin = ['ai']): User {
        $u = new User();
        $u->name = 'Admin Raka Uji'; $u->email = 'admin-raka-' . uniqid() . '@lapakpilot.my.id';
        $u->role = 'admin_platform'; $u->admin_tingkat = 'admin'; $u->admin_izin = $izin;
        $u->password = bcrypt('kata-sandi-uji-raka');
        $u->two_factor_secret = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
        $u->two_factor_confirmed_at = now(); $u->save(); return $u;
    }
    public function test_ui_raka_seperti_nara_dibedakan_admin(): void {
        $this->actingAs($this->admin())->withSession(['admin_2fa_terverifikasi' => true, 'admin_2fa_pada' => time()])
            ->get('/admin/ai/chat')->assertOk()
            ->assertSee('Penjaga Platform · agregat anonim · ringkas dan usul saja')
            ->assertSee('raka-kepala', false)->assertSee('raka-titik-aktif', false)
            ->assertSee('Kanvas agregat, tabel grafik diagram')
            ->assertDontSee('raka-bundaran lp-uiverse-denyut', false);
    }
    public function test_agregat_tidak_membuka_domain_tanpa_izin(): void {
        $a = AiAdminPlatform::agregat($this->admin(['ai']));
        $this->assertFalse($a['disertakan']['sengketa']);
        $this->assertFalse($a['disertakan']['pantau']);
        $this->assertSame(0, $a['sengketa']['nominal_total']);
    }
    public function test_raka_mati_menolak_chat_baru_dan_kirim(): void {
        PengaturanPlatform::simpan('raka', ['aktif' => false, 'sertakan_laporan' => true, 'sertakan_sengketa' => true, 'sertakan_pantau' => true, 'gaya' => 'singkat']);
        $u = $this->admin();
        $this->actingAs($u)->withSession(['admin_2fa_terverifikasi' => true, 'admin_2fa_pada' => time()])
            ->postJson('/admin/ai/chat/baru')->assertStatus(403);
        $this->actingAs($u)->withSession(['admin_2fa_terverifikasi' => true, 'admin_2fa_pada' => time()])
            ->postJson('/admin/ai/chat/kirim', ['pesan' => 'halo'])->assertStatus(403);
        $this->assertDatabaseCount('raka_chat', 0);
    }
    public function test_pagar_eksekusi_deterministik(): void {
        $h = AiAdminPlatform::jawab('Tolong bekukan toko itu sekarang');
        $this->assertSame('pagar', $h['mesin']);
        $this->assertStringContainsString('tidak bisa mengeksekusi', $h['teks']);
    }
}
