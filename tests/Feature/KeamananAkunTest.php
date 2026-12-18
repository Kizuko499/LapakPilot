<?php
namespace Tests\Feature;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
class KeamananAkunTest extends TestCase {
    use RefreshDatabase;
    private function rani(): User { $this->seed(); return User::where('email', 'pembeli@contoh.id')->firstOrFail(); }
    public function test_sandi_lemah_dan_sama_ditolak(): void {
        $rani = $this->rani();
        $this->actingAs($rani)->post('/toko/pengaturan/keamanan/sandi', [
            'sandi_lama' => 'password', 'sandi_baru' => 'lemah12345', 'sandi_baru_confirmation' => 'lemah12345',
        ])->assertSessionHasErrors('sandi_baru');
        $this->actingAs($rani)->post('/toko/pengaturan/keamanan/sandi', [
            'sandi_lama' => 'password', 'sandi_baru' => 'password', 'sandi_baru_confirmation' => 'password',
        ])->assertSessionHasErrors('sandi_baru');
    }
    public function test_akhiri_sesi_lain_dan_aktivitas_tercatat(): void {
        $rani = $this->rani();
        DB::table('sessions')->insert([
            ['id' => 'sesi-lain', 'user_id' => $rani->id, 'ip_address' => '127.0.0.2', 'user_agent' => 'uji', 'payload' => 'x', 'last_activity' => time()],
        ]);
        $this->actingAs($rani)->post('/toko/pengaturan/keamanan/sesi-lain', ['sandi' => 'password'])->assertSessionHas('sukses');
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-lain']);
        $this->assertDatabaseHas('aktivitas_keamanan', ['user_id' => $rani->id, 'jenis' => 'Sesi perangkat lain diakhiri']);
    }
    public function test_dua_faktor_aktif_lalu_login_butuh_kode(): void {
        $rani = $this->rani();
        $this->actingAs($rani)->post('/toko/pengaturan/keamanan/2fa/aktifkan', ['sandi' => 'password'])->assertSessionHas('sukses');
        $secret = $rani->fresh()->two_factor_secret;
        $this->assertNotEmpty($secret);
        $this->actingAs($rani)->post('/toko/pengaturan/keamanan/2fa/konfirmasi', ['kode' => Totp::kode($secret)])
            ->assertSessionHas('kode_pemulihan');
        $this->assertNotNull($rani->fresh()->two_factor_confirmed_at);
        $this->post('/keluar');
        $this->post('/toko/masuk', ['identitas' => 'pembeli@contoh.id', 'password' => 'password'])
            ->assertRedirect('/toko/masuk/verifikasi');
        $this->assertGuest();
        $this->post('/toko/masuk/verifikasi', ['kode' => '000000'])->assertSessionHasErrors('kode');
        $this->post('/toko/masuk/verifikasi', ['kode' => Totp::kode($secret)])->assertRedirect('/');
        $this->assertAuthenticatedAs($rani);
    }
    public function test_halaman_keamanan_menampilkan_opsi(): void {
        $rani = $this->rani();
        $this->actingAs($rani)->get('/toko/pengaturan/keamanan')->assertOk()
            ->assertSee('Verifikasi dua langkah')->assertSee('Sesi perangkat')->assertSee('Aktivitas keamanan');
    }
}
