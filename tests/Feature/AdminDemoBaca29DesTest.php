<?php
namespace Tests\Feature;
use App\Models\Product;
use App\Models\UndanganAdmin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Demo panitia: Admin biasa semua tab, hanya baca, bukan Head Admin. */
class AdminDemoBaca29DesTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }

    private function demo(): User {
        $demo = new User();
        $demo->name = 'Demo Panitia';
        $demo->email = 'demo-panitia@lapakpilot.my.id';
        $demo->role = 'admin_platform';
        $demo->admin_tingkat = 'admin';
        $demo->admin_izin = array_keys(User::TAB_ADMIN);
        $demo->admin_demo_baca = true;
        $demo->admin_akses_sampai = now()->addDays(21);
        $demo->password = bcrypt('kata-sandi-demo-panitia-uji');
        $demo->save();
        return $demo;
    }

    public function test_demo_bisa_lihat_semua_tab_tanpa_2fa_dan_bukan_head(): void {
        $demo = $this->demo();
        $this->assertFalse($demo->pengelolaUtama());
        $this->assertSame(array_keys(User::TAB_ADMIN), $demo->izinAdmin());
        foreach (['/admin', '/admin/moderasi', '/admin/laporan', '/admin/toko', '/admin/produk',
            '/admin/pengguna', '/admin/sengketa', '/admin/pengumuman', '/admin/ai',
            '/admin/pantau', '/admin/sistem', '/admin/audit', '/admin/operasional'] as $url) {
            $this->actingAs($demo)->get($url)->assertOk();
        }
        // Email pengguna disamarkan untuk demo.
        $this->actingAs($demo)->get('/admin/pengguna')->assertDontSee('pembeli@contoh.id');
    }

    public function test_demo_ditolak_403_untuk_ubah_akses_dan_aksi_tulis(): void {
        $demo = $this->demo();
        $produk = Product::publik()->firstOrFail();
        $this->actingAs($demo)->get('/admin/kelola-admin')->assertForbidden();
        $this->actingAs($demo)->get('/admin/database')->assertForbidden();
        $this->actingAs($demo)->post('/admin/kelola-admin/undangan-kode', [
            'tingkat' => 'head', 'konfirmasi' => '1',
        ])->assertForbidden();
        $this->actingAs($demo)->post('/admin/kelola-admin/' . $demo->id . '/akses', [
            'tingkat' => 'head', 'konfirmasi' => '1',
        ])->assertForbidden();
        $this->actingAs($demo)->post('/admin/produk/' . $produk->id . '/sembunyikan', [
            'alasan' => 'Uji demo hanya baca', 'konfirmasi' => '1',
        ])->assertForbidden();
        $this->assertNull($produk->fresh()->disembunyikan_admin_pada);
        $this->actingAs($demo)->post('/admin/pengumuman', [
            'judul' => 'Uji', 'isi' => 'Uji demo', 'konfirmasi' => '1',
        ])->assertForbidden();
        $this->actingAs($demo)->post('/admin/profil/kata-sandi', [
            'password_lama' => 'kata-sandi-demo-panitia-uji',
            'password' => 'kata-sandi-baru-demo-uji',
            'password_confirmation' => 'kata-sandi-baru-demo-uji',
        ])->assertForbidden();
    }

    public function test_demo_ditolak_unduhan_sensitif(): void {
        $demo = $this->demo();
        $this->actingAs($demo)->get('/admin/audit/ekspor.csv')->assertForbidden();
        $this->actingAs($demo)->get('/admin/sistem/backup/contoh.sql.gz')->assertForbidden();
        $this->actingAs($demo)->get('/admin/sengketa/1/bukti')->assertForbidden();
        $this->actingAs($demo)->get('/admin/ai/chat/lampiran/1')->assertForbidden();
    }

    public function test_kode_panitia_menghasilkan_admin_biasa_hanya_baca(): void {
        $kode = 'PANITIA-UJI-29DES';
        UndanganAdmin::create([
            'cara' => 'kode', 'kode_hash' => hash('sha256', $kode),
            'tingkat' => 'admin', 'preset' => 'lengkap',
            'izin' => array_keys(User::TAB_ADMIN), 'demo_baca' => true,
            'berlaku_sampai' => now()->addDays(21), 'akses_sampai' => now()->addDays(21),
        ]);
        $this->post('/admin/terima-undangan', [
            'kode' => $kode, 'name' => 'Panitia Uji', 'email' => 'panitia-uji@contoh.id',
            'password' => 'kata-sandi-panitia-uji', 'password_confirmation' => 'kata-sandi-panitia-uji',
        ])->assertRedirect('/admin/masuk');
        $panitia = User::where('email', 'panitia-uji@contoh.id')->firstOrFail();
        $this->assertSame('admin', $panitia->admin_tingkat);
        $this->assertTrue($panitia->adminDemoBaca());
        $this->assertFalse($panitia->pengelolaUtama());
        $this->actingAs($panitia)->post('/admin/kelola-admin/undangan-kode', [
            'tingkat' => 'head', 'konfirmasi' => '1',
        ])->assertForbidden();
    }

    public function test_demo_kedaluwarsa_ditolak(): void {
        $demo = $this->demo();
        $demo->forceFill(['admin_akses_sampai' => now()->subMinute()])->save();
        $this->actingAs($demo->fresh())->get('/admin')->assertForbidden();
    }
}
