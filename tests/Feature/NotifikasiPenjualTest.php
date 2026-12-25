<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\Store;
use App\Models\User;
use App\Support\NotifikasiPenjual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NotifikasiPenjualTest extends TestCase
{
    use RefreshDatabase;

    private User $pemilik;
    private Store $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->store = $this->pemilik->store;
    }

    private function persetujuan(?Store $store = null): Approval
    {
        return Approval::create([
            'store_id' => ($store ?? $this->store)->id,
            'type' => 'refund',
            'proposal' => 'Refund uji notifikasi',
            'reason' => 'Uji',
            'status' => 'pending',
        ]);
    }

    public function test_lonceng_membuka_panel_bukan_langsung_persetujuan_dan_badge_benar(): void
    {
        $a = $this->persetujuan();
        $sebelum = NotifikasiPenjual::belumDibaca($this->store, $this->pemilik);
        $this->assertGreaterThan(0, $sebelum);

        $this->actingAs($this->pemilik)->get('/konsol')->assertOk()
            ->assertSee('data-notif-tombol', false)
            ->assertSee('id="panel-notifikasi-penjual"', false)
            ->assertDontSee('Refund menunggu keputusan')
            ->assertSee('data-notif-badge', false)
            ->assertSee('>' . $sebelum . '</span>', false)
            ->assertDontSee('aria-label="Antrean persetujuan"', false);

        $this->actingAs($this->pemilik)->getJson('/notifikasi-penjual')->assertOk()
            ->assertJsonPath('belum', $sebelum)
            ->assertJsonFragment(['kunci' => 'persetujuan-' . $a->id, 'judul' => 'Refund menunggu keputusan', 'belum' => true]);

        $this->actingAs($this->pemilik)
            ->post('/notifikasi-penjual/tandai', ['kunci' => 'persetujuan-' . $a->id])
            ->assertRedirect('/persetujuan/' . $a->id);

        $this->assertArrayHasKey(
            'persetujuan-' . $a->id,
            $this->pemilik->fresh()->preferences[NotifikasiPenjual::KUNCI_PREFERENSI] ?? []
        );
        $this->assertSame($sebelum - 1, NotifikasiPenjual::belumDibaca($this->store, $this->pemilik->fresh()));
    }

    public function test_tandai_semua_dan_kunci_toko_lain_ditolak(): void
    {
        $this->persetujuan();
        $tokoLain = Store::create(['name' => 'Toko Lain Notif', 'slug' => 'toko-lain-notif-' . uniqid()]);
        $asing = $this->persetujuan($tokoLain);

        $this->actingAs($this->pemilik)
            ->post('/notifikasi-penjual/tandai', ['kunci' => 'persetujuan-' . $asing->id])
            ->assertForbidden();

        $this->actingAs($this->pemilik)
            ->post('/notifikasi-penjual/tandai', ['semua' => 1])
            ->assertRedirect()
            ->assertSessionHas('sukses', 'Semua notifikasi ditandai sudah dibaca.');

        $this->assertSame(0, NotifikasiPenjual::belumDibaca($this->store, $this->pemilik->fresh()));
        $this->actingAs($this->pemilik)->get('/konsol')->assertOk()
            ->assertSee('Semua sudah dibaca')
            ->assertDontSee('data-notif-badge', false);
    }

    public function test_panel_kosong_jujur_tanpa_badge(): void
    {
        $store = Store::create(['name' => 'Toko Sepi Notif', 'slug' => 'toko-sepi-notif-' . uniqid()]);
        $pemilik = User::create([
            'name' => 'Pemilik Sepi',
            'email' => 'sepi-notif-' . uniqid() . '@contoh.id',
            'password' => Hash::make('password-uji'),
            'store_id' => $store->id,
            'role' => 'seller',
        ]);

        $this->actingAs($pemilik)->get('/konsol')->assertOk()
            ->assertSee('Memuat notifikasi')
            ->assertDontSee('data-notif-badge', false);
        $this->actingAs($pemilik)->getJson('/notifikasi-penjual')->assertOk()
            ->assertExactJson(['belum' => 0, 'item' => []]);
    }
}
