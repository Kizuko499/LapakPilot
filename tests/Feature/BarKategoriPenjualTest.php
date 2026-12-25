<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarKategoriPenjualTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function pemilik(): User
    {
        return User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }

    private function pembeli(): User
    {
        return User::where('email', 'pembeli@contoh.id')->firstOrFail();
    }

    public function test_penjual_melihat_label_pratinjau_bukan_ajakan_beli(): void
    {
        $this->actingAs($this->pemilik())->get('/')->assertOk()
            ->assertSee('data-mode="pratinjau-penjual"', false)
            ->assertSee('Jelajahi pratinjau etalase')
            ->assertSee('Pratinjau toko')
            ->assertSee('Produk bisa nego')
            ->assertSee('Produk nego')
            ->assertDontSee('>Bisa Nego</a>', false);
    }

    public function test_aktif_nego_dan_toko_jelas_untuk_penjual(): void
    {
        $this->actingAs($this->pemilik())->get('/?kategori=nego')->assertOk()
            ->assertSee('lp-chip-kat aktif', false)
            ->assertSee('Produk bisa nego');

        $this->actingAs($this->pemilik())->get('/semua-toko')->assertOk()
            ->assertSee('lp-chip-kat aktif', false)
            ->assertSee('Pratinjau toko');

        $this->actingAs($this->pemilik())->get('/?kategori=olahraga')->assertOk()
            ->assertSee('Kategori: Olahraga');
    }

    public function test_pembeli_tetap_label_biasa(): void
    {
        $this->actingAs($this->pembeli())->get('/')->assertOk()
            ->assertSee('data-mode="pembeli"', false)
            ->assertSee('Semua Toko')
            ->assertSee('Bisa Nego')
            ->assertDontSee('Pratinjau toko')
            ->assertDontSee('Produk bisa nego');
    }
}
