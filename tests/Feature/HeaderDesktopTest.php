<?php
namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderDesktopTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_header_desktop_penjual_satu_baris_nama_ringkas(): void
    {
        $penjual = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $penjual->forceFill(['name' => 'Pemilik KicksHub Semarang Sepatu Original'])->save();

        $this->actingAs($penjual)->get('/cara-pakai')->assertOk()
            ->assertSee('data-header-desktop', false)
            ->assertSee('data-nama-header', false)
            ->assertSee('max-w-32 truncate', false)
            ->assertSee('xl:max-w-40', false)
            ->assertSee('aria-label="Semua Toko"', false)
            ->assertSee('<span class="hidden whitespace-nowrap lg:inline">Semua Toko</span>', false)
            ->assertSee('title="Pemilik KicksHub Semarang Sepatu Original"', false);
    }

    public function test_header_desktop_pembeli_label_tablet_ikon_saja(): void
    {
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();

        $this->actingAs($pembeli)->get('/')->assertOk()
            ->assertSee('aria-label="Keranjang"', false)
            ->assertSee('<span class="hidden whitespace-nowrap lg:inline">Notifikasi</span>', false)
            ->assertSee('data-nama-header', false);
    }
}
