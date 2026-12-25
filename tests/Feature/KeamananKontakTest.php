<?php
namespace Tests\Feature;
use App\Models\PerubahanKontak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeamananKontakTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function pembeli(): User { return User::where('email', 'pembeli@contoh.id')->firstOrFail(); }

    public function test_halaman_keamanan_tampil_email_nomor_dan_status_fondasi(): void {
        $this->actingAs($this->pembeli())->get('/toko/pengaturan/keamanan')->assertOk()
            ->assertSee('pembeli@contoh.id')->assertSee('081234567890')
            ->assertSee('Belum terverifikasi')->assertSee('pengirim email belum aktif')
            ->assertSee('Minta Persetujuan Ganti Email')->assertSee('Minta Persetujuan Ganti Nomor')
            ->assertSee('Unduh data akun')->assertSee('Hapus akun');
    }

    public function test_ganti_nomor_menunggu_persetujuan_dan_token_tidak_tampil(): void {
        $this->actingAs($this->pembeli())->post('/toko/pengaturan/keamanan/kontak', [
            'jenis' => 'nomor', 'nilai' => '+62 812-9999-8888', 'sandi' => 'password',
        ])->assertRedirect()->assertSessionHas('sukses');
        $pending = PerubahanKontak::firstOrFail();
        $this->assertSame('081299998888', $pending->nilai_baru);
        $this->assertSame('menunggu_smtp', $pending->status_kirim);
        $this->assertSame('081234567890', $this->pembeli()->fresh()->phone);
        $this->actingAs($this->pembeli())->get('/toko/pengaturan/keamanan')->assertOk()
            ->assertSee('menunggu persetujuan email')->assertSee('email belum terkirim')
            ->assertDontSee($pending->token_hash);
    }

    public function test_persetujuan_email_menerapkan_nomor_dan_email(): void {
        $token = str_repeat('a', 64);
        PerubahanKontak::create(['user_id' => $this->pembeli()->id, 'jenis' => 'nomor',
            'nilai_baru' => '081299998888', 'email_tujuan' => 'pembeli@contoh.id',
            'token_hash' => hash('sha256', $token), 'status_kirim' => 'terkirim',
            'kedaluwarsa_at' => now()->addHour()]);
        $this->actingAs($this->pembeli())->get('/toko/pengaturan/keamanan/kontak/setujui/' . $token)
            ->assertOk()->assertSee('Setujui Perubahan');
        $this->assertSame('081234567890', $this->pembeli()->fresh()->phone);
        $this->actingAs($this->pembeli())->post('/toko/pengaturan/keamanan/kontak/setujui/' . $token)
            ->assertRedirect('/toko/pengaturan/keamanan');
        $this->assertSame('081299998888', $this->pembeli()->fresh()->phone);

        $tokenEmail = str_repeat('b', 64);
        PerubahanKontak::create(['user_id' => $this->pembeli()->id, 'jenis' => 'email',
            'nilai_baru' => 'rani.baru@contoh.id', 'email_tujuan' => 'pembeli@contoh.id',
            'token_hash' => hash('sha256', $tokenEmail), 'status_kirim' => 'terkirim',
            'kedaluwarsa_at' => now()->addHour()]);
        $idPembeli = $this->pembeli()->id;
        $this->actingAs($this->pembeli())->post('/toko/pengaturan/keamanan/kontak/setujui/' . $tokenEmail);
        $user = User::findOrFail($idPembeli);
        $this->assertSame('rani.baru@contoh.id', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_token_kedaluwarsa_dan_milik_orang_lain_ditolak(): void {
        $token = str_repeat('c', 64);
        PerubahanKontak::create(['user_id' => $this->pembeli()->id, 'jenis' => 'nomor',
            'nilai_baru' => '081299998888', 'email_tujuan' => 'pembeli@contoh.id',
            'token_hash' => hash('sha256', $token), 'status_kirim' => 'terkirim',
            'kedaluwarsa_at' => now()->subMinute()]);
        $this->actingAs($this->pembeli())->post('/toko/pengaturan/keamanan/kontak/setujui/' . $token)
            ->assertSessionHasErrors('nilai');
        $this->assertSame('081234567890', $this->pembeli()->fresh()->phone);
        $penjual = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->actingAs($penjual)->get('/toko/pengaturan/keamanan/kontak/setujui/' . $token)->assertRedirect('/konsol');
    }

    public function test_validasi_kontak_sandi_salah_duplikat_dan_format(): void {
        $this->actingAs($this->pembeli())->post('/toko/pengaturan/keamanan/kontak', [
            'jenis' => 'nomor', 'nilai' => '081299998888', 'sandi' => 'salah',
        ])->assertSessionHasErrors('sandi');
        $this->actingAs($this->pembeli())->post('/toko/pengaturan/keamanan/kontak', [
            'jenis' => 'email', 'nilai' => 'pemilik@berkahsneakers.id', 'sandi' => 'password',
        ])->assertSessionHasErrors('nilai');
        $this->actingAs($this->pembeli())->post('/toko/pengaturan/keamanan/kontak', [
            'jenis' => 'nomor', 'nilai' => '12345', 'sandi' => 'password',
        ])->assertSessionHasErrors('nilai');
        $this->assertSame(0, PerubahanKontak::count());
    }

    public function test_pendaftaran_email_wajib_nomor_opsional_format_indonesia(): void {
        $this->post('/toko/daftar', ['name' => 'Tes', 'phone' => '',
            'password' => 'rahasia12345', 'password_confirmation' => 'rahasia12345'])
            ->assertSessionHasErrors('email');
        $this->post('/toko/daftar', ['name' => 'Tes', 'email' => 'tes@contoh.id', 'phone' => '123',
            'password' => 'rahasia12345', 'password_confirmation' => 'rahasia12345'])
            ->assertSessionHasErrors('phone');
        $this->post('/toko/daftar', ['name' => 'Tes', 'email' => 'TES@contoh.id', 'phone' => '+6281299997777',
            'password' => 'rahasia12345', 'password_confirmation' => 'rahasia12345'])->assertRedirect('/');
        $user = User::where('email', 'tes@contoh.id')->firstOrFail();
        $this->assertSame('081299997777', $user->phone);
    }

    public function test_kunci_sesudah_lima_gagal_masuk(): void {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/toko/masuk', ['identitas' => 'pembeli@contoh.id', 'password' => 'salah']);
        }
        $this->post('/toko/masuk', ['identitas' => 'pembeli@contoh.id', 'password' => 'password'])
            ->assertSessionHasErrors('identitas');
        $this->assertGuest();
    }

    public function test_unduh_data_dan_hapus_akun(): void {
        $this->actingAs($this->pembeli())->post('/toko/pengaturan/keamanan/unduh-data', ['sandi' => 'password'])
            ->assertOk()->assertHeader('Content-Type', 'application/json');
        $id = $this->pembeli()->id;
        $this->actingAs($this->pembeli())->post('/toko/pengaturan/keamanan/hapus-akun', [
            'sandi' => 'password', 'konfirmasi' => 'HAPUS',
        ])->assertRedirect('/');
        $user = User::findOrFail($id);
        $this->assertSame('Akun dihapus', $user->name);
        $this->assertNull($user->phone);
        $this->assertGuest();
    }
}
