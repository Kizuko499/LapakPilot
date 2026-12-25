<?php
namespace Tests\Feature;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class DriveOauthServiceWorkerTest extends TestCase {
    use RefreshDatabase;
    public function test_sw_bypass_oauth_callback_dan_env_kosong_jujur(): void {
        $sw = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("url.pathname === '/sambungan/drive/oauth'", $sw);
        $this->assertStringContainsString("url.pathname === '/sambungan/drive/callback'", $sw);
        $this->assertLessThan(strpos($sw, "e.request.mode === 'navigate'"), strpos($sw, '/sambungan/drive/oauth'));
        $this->seed(DatabaseSeeder::class);
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        config(['services.google_drive.client_id' => null, 'services.google_drive.client_secret' => null]);
        $this->actingAs($pemilik)->get('/sambungan')->assertOk()
            ->assertSee('Belum bisa dihubungkan')->assertDontSee('href="/sambungan/drive/oauth"', false);
        $this->get('/sambungan/drive/oauth')->assertRedirect()->assertSessionHas('gagal');
        config(['services.google_drive.client_id' => 'client-uji', 'services.google_drive.client_secret' => 'secret-uji',
            'services.sambungan_env_store_id' => $pemilik->store_id]);
        $this->get('/sambungan')->assertOk()->assertSee('href="/sambungan/drive/oauth" data-no-loading', false);
        $this->get('/sambungan/drive/oauth')->assertRedirectContains('accounts.google.com/o/oauth2/v2/auth');
        $this->get('/sambungan/drive/callback?error=access_denied')->assertRedirect('/sambungan')->assertSessionHas('gagal');
    }
}
