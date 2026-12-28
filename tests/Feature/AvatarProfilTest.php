<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class AvatarProfilTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function pembeli(): User { return User::where('email', 'pembeli@contoh.id')->firstOrFail(); }
    public function test_preset_dan_foto_avatar_tersimpan(): void {
        $u = $this->pembeli();
        $this->actingAs($u)->get('/toko/pengaturan/profil')->assertOk()
            ->assertSee('Edit foto profil')->assertSee('Pilih karakter bawaan')
            ->assertSee('Hijab Biru')->assertSee('Topi Biru')->assertSee('Custom avatar sendiri')->assertSee('Dari album foto')->assertSee('Ambil foto sekarang')
            ->assertSee('getUserMedia', false)->assertSee('capture="user"', false)->assertSee('Izin kamera ditolak', false)->assertSee('dikecilkan otomatis', false)->assertSee('kamera-studio', false)->assertSee('Ganti kamera', false)->assertSee('input-album-kamera', false)->assertSee('environment', false);
        $this->actingAs($u)->post('/toko/akun/avatar', ['preset' => 'robot'])->assertRedirect();
        $this->assertSame('preset:hoodie-biru', $u->fresh()->avatar);
        $this->actingAs($u)->get('/toko/pengaturan/profil')->assertOk()->assertSee('Avatar Hoodie Biru');
        Storage::fake('public');
        $this->actingAs($u)->post('/toko/akun/avatar', ['foto' => UploadedFile::fake()->image('wajah.jpg', 200, 200)])->assertRedirect();
        $path = $u->fresh()->avatar;
        $this->assertStringStartsWith('avatars/', $path);
        Storage::disk('public')->assertExists($path);
        $this->actingAs($u)->post('/toko/akun/avatar', ['preset' => 'tidakada'])->assertSessionHasErrors('preset');
    }
    public function test_render_profil_tanpa_avatar_preset_dan_custom(): void {
        $u = $this->pembeli();
        $this->actingAs($u)->get('/toko/pengaturan/profil')->assertOk();
        $u->update(['avatar' => 'preset:ombak']);
        $this->actingAs($u->fresh())->get('/toko/pengaturan/profil')->assertOk()->assertSee('Avatar Bapak Polo');
        $u->update(['avatar' => 'avatars/contoh.jpg']);
        $this->actingAs($u->fresh())->get('/toko/pengaturan/profil')->assertOk();
    }
    public function test_tamu_tidak_bisa_ubah_avatar(): void {
        $this->post('/toko/akun/avatar', ['preset' => 'robot'])->assertRedirect();
        $this->assertNull($this->pembeli()->avatar);
    }
}
