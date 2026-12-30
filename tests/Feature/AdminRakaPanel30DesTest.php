<?php
namespace Tests\Feature;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AdminRakaPanel30DesTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function admin(string $email, bool $demo=false): User {
        $u=new User(); $u->name='Admin Panel'; $u->email=$email; $u->role='admin_platform';
        $u->admin_tingkat=$demo?'admin':'head'; $u->admin_izin=$demo?array_keys(User::TAB_ADMIN):null; $u->admin_demo_baca=$demo; $u->password=bcrypt('kata-sandi-admin-panel');
        $u->two_factor_secret='JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
        $u->two_factor_recovery_codes=[hash('sha256','ABCDE-FGHIJ')];
        $u->two_factor_confirmed_at=now(); $u->save(); return $u;
    }
    private function masuk(User $u){ return $this->actingAs($u)->withSession(['admin_2fa_terverifikasi'=>true,'admin_2fa_pada'=>time(),'admin_masuk_pada'=>time()]); }
    public function test_panel_kanan_full_ai_semua_tab_dan_tema(): void {
        $admin=$this->admin('panel@lapakpilot.my.id');
        foreach(['/admin','/admin/toko','/admin/produk','/admin/pengguna','/admin/sengketa','/admin/pengumuman','/admin/ai','/admin/pantau','/admin/sistem'] as $url){
            $this->masuk($admin)->get($url)->assertOk()
                ->assertDontSee('Mode full AI Raka')->assertSee('raka-panel-kanan')
                ->assertSee('Konteks tab aktif')->assertSee('Mode gelap')->assertSee('kaki-avatar')->assertSee('raka-panel-mic')->assertSee('raka-panel-lampiran')->assertSee('Chats');
        }
        $namaToko=Store::first()?->name;
        $res=$this->masuk($admin)->getJson('/admin/ai/panel')->assertOk()
            ->assertJsonStructure(['aktif','demo_baca','briefing','peringatan','usul','statistik','pin','ambang','chats']);
        if($namaToko) $this->assertStringNotContainsString($namaToko,$res->getContent());
    }
    public function test_konteks_tab_ikut_dan_demo_tidak_bisa_kirim(): void {
        $admin=$this->admin('panel-kirim@lapakpilot.my.id');
        $this->masuk($admin)->postJson('/admin/ai/chat/kirim',['pesan'=>'Ringkasan hari ini','konteks_tab'=>'Sengketa Refund'])
            ->assertOk()->assertJsonPath('pesan_raka.isi', fn($isi)=>str_contains($isi,'Tab aktif: Sengketa Refund'));
        $demo=$this->admin('panel-demo@lapakpilot.my.id',true);
        $this->masuk($demo)->get('/admin/toko')->assertOk()->assertSee('Mode demo hanya baca');
        $this->masuk($demo)->postJson('/admin/ai/chat/kirim',['pesan'=>'Halo','konteks_tab'=>'Toko'])->assertForbidden();
    }
}
