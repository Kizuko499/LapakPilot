<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTutorialAuthenticator29DesTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }

    private function assertTutorial($respons): void {
        $respons->assertOk()
            ->assertSee('Tutorial Google Authenticator')
            ->assertSee('Salin kunci manual')
            ->assertSee('Jangan screenshot kunci')
            ->assertSee('Enter manually')
            ->assertSee('LapakPilot Admin')
            ->assertSee('Time based')
            ->assertSee('kode 6 angka')
            ->assertSee('recovery code')
            ->assertSee('jam HP otomatis');
    }

    public function test_tutorial_tampil_di_atur_2fa(): void {
        $admin = new User();
        $admin->name = 'Admin Tutorial';
        $admin->email = 'admin-tutorial@lapakpilot.my.id';
        $admin->role = 'admin_platform';
        $admin->admin_tingkat = 'head';
        $admin->password = bcrypt('kata-sandi-admin-tutorial');
        $admin->save();
        $this->assertTutorial($this->actingAs($admin)->get('/admin/atur-2fa'));
    }

    public function test_tutorial_tampil_di_kode_undangan(): void {
        $this->assertTutorial($this->get('/admin/kode-undangan'));
    }
}
