<?php
namespace Tests\Feature;
use App\Models\SambunganToko;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class DriveHubungWebTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;
    protected function setUp(): void {
        parent::setUp(); $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        config(['app.url' => 'https://lapakpilot.my.id',
            'services.google_drive.client_id' => null, 'services.google_drive.client_secret' => null,
            'services.google_drive.redirect' => 'https://lapakpilot.my.id/sambungan/drive/callback']);
    }
    public function test_panel_drive_callback_privacy_terms_dan_panduan_google_cloud(): void {
        $this->actingAs($this->pemilik)->get('/sambungan')->assertOk()
            ->assertSee('Client ID OAuth Google')->assertSee('Client secret OAuth Google')
            ->assertSee('https://lapakpilot.my.id/sambungan/drive/callback')
            ->assertSee('https://lapakpilot.my.id/privacy')
            ->assertSee('https://lapakpilot.my.id/terms')
            ->assertSee('Publish app')->assertSee('drive.file')
            ->assertSee('Hubungkan Google')->assertSee('Uji akses')->assertSee('Cabut token');
        $this->get('/privacy')->assertOk()->assertSee('drive.file');
        $this->get('/terms')->assertOk()->assertSee('drive.file');
    }
    public function test_uji_drive_refresh_token_dan_putuskan_mencabut_google(): void {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'akses-drive-segar', 'expires_in' => 3600]),
            'oauth2.googleapis.com/revoke' => Http::response('', 200),
            'www.googleapis.com/drive/v3/files*' => Http::response(['files' => []]),
        ]);
        $this->actingAs($this->pemilik)->post('/sambungan/drive/kredensial', [
            'client_id' => '123456789-abcdef.apps.googleusercontent.com',
            'client_secret' => 'client-secret-drive-uji-123',
        ])->assertRedirect()->assertSessionHas('sukses');
        $s = SambunganToko::where('channel', 'drive')->firstOrFail();
        $s->update(['status' => 'terhubung', 'folder_id' => 'folder-uji-123', 'folder_nama' => 'Folder Uji',
            'pengaturan' => array_merge($s->pengaturan ?? [], [
                'drive_folder_link' => 'https://drive.google.com/drive/folders/folder-uji-123',
                'drive_folder_bersama' => true]),
            'token_encrypted' => Crypt::encryptString(json_encode([
                'access_token' => 'akses-drive-lama', 'refresh_token' => 'refresh-drive-uji',
                'expires_at' => time() - 10]))]);
        $this->post('/sambungan/drive/uji')->assertRedirect()->assertSessionHas('sukses');
        $this->assertSame('akses-drive-segar', $s->fresh()->tokenDrive()['access_token']);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'oauth2.googleapis.com/token')
            && ($r['grant_type'] ?? null) === 'refresh_token'
            && ($r['client_secret'] ?? null) === 'client-secret-drive-uji-123');
        $this->post('/sambungan/drive/putuskan')->assertRedirect();
        Http::assertSent(fn ($r) => str_contains($r->url(), 'oauth2.googleapis.com/revoke')
            && ($r['token'] ?? null) === 'refresh-drive-uji');
        $s->refresh();
        $this->assertNull($s->kredensial_encrypted);
        $this->assertNull($s->token_encrypted);
        $this->assertNull($s->folder_id);
        $this->assertNull($s->folder_nama);
        $this->assertArrayNotHasKey('drive_client_id_akhir', $s->pengaturan ?? []);
        $this->assertArrayNotHasKey('drive_folder_link', $s->pengaturan ?? []);
        $this->get('/sambungan')->assertOk()->assertDontSee('client-secret-drive-uji')
            ->assertDontSee('123456789-abcdef.apps.googleusercontent.com');
    }
    public function test_callback_scope_selain_drive_file_ditolak(): void {
        Http::fake(['oauth2.googleapis.com/token' => Http::response([
            'access_token' => 'akses-terlalu-luas', 'refresh_token' => 'refresh-terlalu-luas',
            'expires_in' => 3600, 'scope' => 'https://www.googleapis.com/auth/drive.readonly'])]);
        $this->actingAs($this->pemilik)->post('/sambungan/drive/kredensial', [
            'client_id' => '123456789-abcdef.apps.googleusercontent.com',
            'client_secret' => 'client-secret-drive-uji-123',
        ]);
        $res = $this->get('/sambungan/drive/oauth')->assertRedirect();
        parse_str(parse_url($res->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->get('/sambungan/drive/callback?code=kode-uji&state=' . $query['state'])
            ->assertRedirect('/sambungan')->assertSessionHas('gagal');
        $s = SambunganToko::where('channel', 'drive')->firstOrFail();
        $this->assertNotSame('terhubung', $s->status);
        $this->assertNull($s->token_encrypted);
    }
}
