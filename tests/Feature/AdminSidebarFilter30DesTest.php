<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AdminSidebarFilter30DesTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function admin(string $email, string $tingkat='head', bool $demo=false): User {
        $u=new User(); $u->name='Ahmad Fikri'; $u->email=$email; $u->role='admin_platform';
        $u->admin_tingkat=$tingkat; $u->admin_izin=$tingkat==='head'?null:array_keys(User::TAB_ADMIN);
        $u->admin_demo_baca=$demo; $u->password=bcrypt('kata-sandi-admin-uji');
        $u->two_factor_secret=encrypt('JBSWY3DPEHPK3PXP');
        $u->two_factor_recovery_codes=[hash('sha256','ABCDE-FGHIJ')];
        $u->two_factor_confirmed_at=now(); $u->save(); return $u;
    }
    private function masuk(User $u){ return $this->actingAs($u)->withSession(['admin_2fa_terverifikasi'=>true,'admin_2fa_pada'=>time(),'admin_masuk_pada'=>time()]); }
    public function test_head_admin_akses_semua_tab_dan_dari_pengguna(): void {
        $head=$this->admin('raka@lapakpilot.my.id');
        $this->assertSame(array_keys(User::TAB_ADMIN), $head->izinAdmin());
        foreach(array_keys(User::TAB_ADMIN) as $tab){ $this->assertTrue($head->bolehTabAdmin($tab), $tab); }
        $this->masuk($head)->get('/admin/pengguna')->assertOk()
            ->assertSee('Pengelola Utama')->assertSee('Akses penuh semua tab')
            ->assertSee('Atur akses di Kelola Admin')
            ->assertSee('alih-sidebar')->assertSee('lp-sidebar-admin');
        $this->masuk($head)->get('/admin/kelola-admin')->assertOk();
        $this->masuk($head)->get('/admin/database')->assertOk();
    }
    public function test_demo_tetap_hanya_baca_dan_admin_biasa_terbatas(): void {
        $this->admin('raka@lapakpilot.my.id');
        $demo=$this->admin('demo-uji@lapakpilot.my.id','admin',true);
        $this->masuk($demo)->get('/admin/pengguna')->assertOk()->assertDontSee('Atur akses di Kelola Admin');
        $target=User::where('role','buyer')->first();
        if($target){
            $this->masuk($demo)->post('/admin/pengguna/'.$target->id.'/batasi',['alasan'=>'uji demo','konfirmasi'=>1])->assertForbidden();
        }
        $biasa=$this->admin('biasa-uji@lapakpilot.my.id','admin');
        $biasa->admin_izin=['ringkasan']; $biasa->save();
        $this->assertFalse($biasa->bolehTabAdmin('pengguna'));
        $this->masuk($biasa)->get('/admin/pengguna')->assertForbidden();
    }
    public function test_data_contoh_laporan_sengketa_pengumuman_tanpa_label_khusus(): void {
        $head=$this->admin('raka@lapakpilot.my.id');
        $this->masuk($head)->get('/admin/laporan')->assertOk()->assertSee('Foto produk tidak sesuai barang');
        $this->masuk($head)->get('/admin/sengketa?saring=semua')->assertOk()->assertSee('Ukuran sepatu kekecilan');
        $this->masuk($head)->get('/admin/pengumuman')->assertOk()->assertSee('Selamat datang di LapakPilot')
            ->assertSee('Pratinjau banner')->assertSee('roda-jadwal');
        $this->masuk($head)->get('/admin/sistem')->assertOk()->assertSee('Grafik antrean gagal 7 hari')
            ->assertSee('Riwayat backup')->assertSee('chip-kata');
        $this->masuk($head)->get('/admin/ai')->assertOk()->assertSee('Profil Raka')->assertSee('Usul tindakan');
    }
    public function test_produk_bergambar_scroll_dan_pagination_indonesia(): void {
        $head=$this->admin('raka@lapakpilot.my.id');
        $this->masuk($head)->get('/admin/produk')->assertOk()
            ->assertSee('produk-foto')->assertSee('Menampilkan')
            ->assertSee('Sebelumnya')->assertSee('Berikutnya')
            ->assertDontSee('pagination.previous')->assertDontSee('pagination.next');
    }
}
