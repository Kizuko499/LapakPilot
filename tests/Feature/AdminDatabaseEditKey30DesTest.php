<?php
namespace Tests\Feature;
use App\Models\AuditAdminPlatform;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class AdminDatabaseEditKey30DesTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function admin(string $email,string $tingkat='head',bool $demo=false): User {
        $u=new User();$u->name='Admin DB';$u->email=$email;$u->role='admin_platform';
        $u->admin_tingkat=$tingkat;$u->admin_izin=$tingkat==='head'?null:array_keys(User::TAB_ADMIN);
        $u->admin_demo_baca=$demo;$u->password=bcrypt('kata-sandi-admin-db');
        $u->two_factor_secret='JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
        $u->two_factor_recovery_codes=[hash('sha256','ABCDE-FGHIJ')];$u->two_factor_confirmed_at=now();$u->save();return $u;
    }
    private function masuk(User $u){return $this->actingAs($u)->withSession(['admin_2fa_terverifikasi'=>true,'admin_2fa_pada'=>time(),'admin_masuk_pada'=>time()]);}
    public function test_edit_database_backup_audit_dan_pagar(): void {
        Storage::fake('local');
        $head=$this->admin('db-head@lapakpilot.my.id');
        $toko=Store::firstOrFail(); $kotaLama=$toko->city;
        $this->masuk($head)->post('/admin/database/stores/ubah',[
            'baris_id'=>$toko->id,'kolom'=>'city','nilai'=>'Rembang Uji','alasan'=>'Koreksi kota uji','konfirmasi'=>'1',
        ])->assertSessionHas('sukses');
        $this->assertSame('Rembang Uji',$toko->fresh()->city);
        $this->assertNotEmpty(Storage::disk('local')->files('database-backup'));
        $this->assertTrue(AuditAdminPlatform::where('aksi','like','Mengedit database stores%')->exists());
        // kolom sensitif dan peran ditolak
        $this->masuk($head)->post('/admin/database/users/ubah',[
            'baris_id'=>$head->id,'kolom'=>'role','nilai'=>'buyer','alasan'=>'Uji pagar peran','konfirmasi'=>'1',
        ])->assertSessionHas('gagal');
        $this->assertSame('admin_platform',$head->fresh()->role);
        // tipe salah ditolak
        $produk=Product::firstOrFail();
        $this->masuk($head)->post('/admin/database/products/ubah',[
            'baris_id'=>$produk->id,'kolom'=>'price','nilai'=>'bukan-angka','alasan'=>'Uji tipe angka','konfirmasi'=>'1',
        ])->assertSessionHasErrors('nilai');
        // admin biasa dan demo 403
        $biasa=$this->admin('db-biasa@lapakpilot.my.id','admin');
        $demo=$this->admin('db-demo@lapakpilot.my.id','admin',true);
        foreach([$biasa,$demo] as $u){
            $this->masuk($u)->post('/admin/database/stores/ubah',[
                'baris_id'=>$toko->id,'kolom'=>'city','nilai'=>'X','alasan'=>'Uji ditolak','konfirmasi'=>'1',
            ])->assertForbidden();
            $this->masuk($u)->postJson('/admin/database/users/lihat-key',[
                'baris_id'=>$head->id,'kolom'=>'two_factor_secret','password'=>'kata-sandi-admin-db','kode_2fa'=>Totp::kode('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP'),
            ])->assertForbidden();
        }
    }
    public function test_lihat_key_step_up_audit_tanpa_nilai(): void {
        $head=$this->admin('db-key@lapakpilot.my.id');
        $this->masuk($head)->postJson('/admin/database/users/lihat-key',[
            'baris_id'=>$head->id,'kolom'=>'two_factor_secret','password'=>'salah','kode_2fa'=>Totp::kode('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP'),
        ])->assertStatus(422);
        $res=$this->masuk($head)->postJson('/admin/database/users/lihat-key',[
            'baris_id'=>$head->id,'kolom'=>'two_factor_secret','password'=>'kata-sandi-admin-db','kode_2fa'=>Totp::kode('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP'),
        ])->assertOk()->assertJsonPath('tampil_detik',20);
        $this->assertSame('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',$res->json('nilai'));
        $audit=AuditAdminPlatform::where('aksi','like','Melihat key database users%')->firstOrFail();
        $this->assertStringNotContainsString('JBSWY3DPEHPK3PXP',($audit->aksi??'').($audit->alasan??''));
    }
}
