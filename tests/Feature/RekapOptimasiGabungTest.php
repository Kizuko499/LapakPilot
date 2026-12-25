<?php

namespace Tests\Feature;

use App\Models\IzinStafToko;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Gabungan Rekap dan Optimasi: satu menu enam tab, route lama redirect
 * ke tab benar, ekspor tetap, angka satu sumber, RBAC staf tetap.
 */
class RekapOptimasiGabungTest extends TestCase
{
    use RefreshDatabase;

    private User $pemilik;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }

    private function buatStaf(string $email, string $peran, array $izin): User
    {
        $user = User::create(['name' => 'Staf ' . $peran, 'email' => $email,
            'password' => Hash::make('rahasia12345'), 'role' => 'staff',
            'store_id' => $this->pemilik->store_id]);
        IzinStafToko::create(['store_id' => $this->pemilik->store_id, 'user_id' => $user->id,
            'email' => $email, 'peran' => $peran, 'izin' => $izin, 'aktif' => true,
            'diterima_pada' => now()]);
        return $user;
    }

    public function test_enam_tab_tampil_dalam_satu_menu(): void
    {
        $tab = [
            'ringkasan' => 'Digest mingguan',
            'penjualan' => 'Tren omzet harian',
            'produk' => 'Pangsa omzet produk',
            'nara' => 'Funnel kerja Nara',
            'tugas' => 'Tugas prioritas',
            'staf' => 'Staf toko dan izin akses',
        ];
        foreach ($tab as $kunci => $teks) {
            $this->actingAs($this->pemilik)->get('/rekap-optimasi?tab=' . $kunci)
                ->assertOk()->assertSee($teks)
                ->assertSee('Rekap dan Optimasi')
                ->assertSee('href="/rekap-optimasi?tab=tugas"', false)
                ->assertSee('href="/rekap-optimasi?tab=staf"', false);
        }
        // Subtab bab lama tetap utuh di tab yang relevan.
        $this->get('/rekap-optimasi?tab=penjualan&bab=pelanggan')->assertOk()->assertSee('Pelanggan teratas');
        $this->get('/rekap-optimasi?tab=penjualan&bab=pembayaran')->assertOk()->assertSee('Omzet per metode');
        $this->get('/rekap-optimasi?tab=nara&bab=nego')->assertOk()->assertSee('Funnel nego');
        $this->get('/rekap-optimasi?tab=nara&bab=kupon')->assertOk()->assertSee('Funnel kupon');
        // Tab dan bab ngawur jatuh aman, bukan error.
        $this->get('/rekap-optimasi?tab=ngawur&bab=ngawur')->assertOk()->assertSee('Digest mingguan');
        $this->get('/rekap-optimasi?tab=produk&bab=penjualan')->assertOk()->assertSee('Pangsa omzet produk');
    }

    public function test_route_lama_redirect_ke_tab_benar(): void
    {
        $this->actingAs($this->pemilik);
        $this->get('/rekap')->assertRedirect('/rekap-optimasi?tab=ringkasan&bab=keseluruhan');
        $this->get('/rekap?bab=penjualan&rentang=7&banding=0')
            ->assertRedirect('/rekap-optimasi?tab=penjualan&rentang=7&banding=0&bab=penjualan');
        $this->get('/rekap?bab=produk')->assertRedirect('/rekap-optimasi?tab=produk&bab=produk');
        $this->get('/rekap?bab=agen')->assertRedirect('/rekap-optimasi?tab=nara&bab=agen');
        $this->get('/rekap?bab=kupon')->assertRedirect('/rekap-optimasi?tab=nara&bab=kupon');
        $this->get('/rekap?bab=pelanggan')->assertRedirect('/rekap-optimasi?tab=penjualan&bab=pelanggan');
        $this->get('/optimasi')->assertRedirect('/rekap-optimasi?tab=tugas');
        $this->get('/digest')->assertRedirect('/rekap-optimasi?tab=ringkasan#digest');
        $this->get('/statistik-agen')->assertRedirect('/rekap-optimasi?tab=nara&bab=agen');
    }

    public function test_sidebar_satu_menu_tanpa_submenu_rekap(): void
    {
        $html = $this->actingAs($this->pemilik)->get('/rekap-optimasi')->assertOk()->getContent();
        $this->assertStringContainsString('href="/rekap-optimasi"', $html);
        $this->assertStringNotContainsString('href="/optimasi"', $html);
        $this->assertStringNotContainsString('href="/rekap?bab=', $html);
        $this->assertSame(1, substr_count($html, 'data-label="Rekap dan Optimasi"'));
    }

    public function test_angka_tidak_dobel_di_tab_tugas_dan_ekspor_tetap(): void
    {
        $this->actingAs($this->pemilik)->get('/rekap-optimasi?tab=tugas')->assertOk()
            ->assertSee('Angka toko ada di tab rekap')
            ->assertDontSee('Rekap yang bisa ditindak')
            ->assertDontSee('Jam ramai pesanan');
        foreach (['xlsx', 'csv', 'pdf'] as $format) {
            $this->get('/rekap/ekspor.' . $format . '?bab=penjualan&rentang=30')->assertOk();
        }
        // Ekspor tetap terhubung dari tab rekap.
        $this->get('/rekap-optimasi?tab=penjualan')->assertOk()
            ->assertSee('/rekap/ekspor.xlsx', false)
            ->assertSee('/rekap/ekspor.csv', false)
            ->assertSee('/rekap/ekspor.pdf', false);
    }

    public function test_rbac_staf_tetap_di_menu_gabungan(): void
    {
        $kasir = $this->buatStaf('kasir-gabung@contoh.id', 'kasir', ['pesanan', 'kotak']);
        $lihat = $this->buatStaf('lihat-gabung@contoh.id', 'lihat', ['rekap']);
        $admin = $this->buatStaf('admin-gabung@contoh.id', 'admin', []);

        // Tanpa izin rekap: menu gabungan dan route lama sama sama tertutup.
        $this->actingAs($kasir)->get('/rekap-optimasi')->assertForbidden();
        $this->actingAs($kasir)->get('/rekap')->assertForbidden();
        $this->actingAs($kasir)->get('/optimasi')->assertForbidden();
        $this->actingAs($kasir)->get('/rekap/ekspor.csv')->assertForbidden();

        // Staf berizin rekap tetap bisa membaca semua tab, termasuk Staf,
        // tetapi tidak bisa mengelola staf dan statistik lama tetap Admin.
        $this->actingAs($lihat)->get('/rekap-optimasi?tab=ringkasan')->assertOk();
        $this->actingAs($lihat)->get('/rekap-optimasi?tab=tugas')->assertOk();
        $this->actingAs($lihat)->get('/rekap-optimasi?tab=staf')->assertOk()
            ->assertSee('Daftar staf hanya dikelola pemilik atau Admin')
            ->assertDontSee('Undang staf</button>', false);
        $this->actingAs($lihat)->get('/statistik-agen')->assertForbidden();
        $this->actingAs($lihat)->post('/optimasi/staf',
            ['email' => 'baru@contoh.id', 'peran' => 'kasir'])->assertForbidden();
        $this->actingAs($lihat)->get('/optimasi/backup.json')->assertForbidden();

        // Admin tetap bisa mengelola staf dari tab Staf.
        $this->actingAs($admin)->get('/rekap-optimasi?tab=staf')->assertOk()
            ->assertSee('Staf toko dan izin akses')
            ->assertSee('Undang staf');
        $this->actingAs($admin)->get('/statistik-agen')
            ->assertRedirect('/rekap-optimasi?tab=nara&bab=agen');
    }
}
