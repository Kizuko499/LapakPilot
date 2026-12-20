<?php
namespace Tests\Feature;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class RekapPaginationAsistenTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;
    protected function setUp(): void {
        parent::setUp(); $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }
    public function test_pagination_pill_pesanan_dan_katalog(): void {
        $this->actingAs($this->pemilik)->get('/pesanan')->assertOk()
            ->assertSee('lp-pagination', false)->assertSee('Ke halaman')->assertSee('GO')
            ->assertSee('aria-label="Halaman berikutnya"', false);
        $this->get('/pesanan?page=2')->assertOk()->assertSee('lp-page-nomor aktif', false);
        $this->get('/katalog')->assertOk();
        // Katalog toko demo 8 produk, pagination hanya bila lebih dari satu halaman.
        for ($i = 1; $i <= 6; $i++) {
            $this->pemilik->store->products()->create(['name' => 'Produk Uji ' . $i, 'price' => 10000 * $i,
                'stock' => 5, 'description' => 'Uji pagination', 'is_active' => true]);
        }
        $this->get('/katalog')->assertOk()->assertSee('lp-pagination', false)->assertSee('Ke halaman');
        $this->get('/katalog?page=2')->assertOk();
    }
    public function test_rekap_grafik_dari_data_asli(): void {
        Order::where('store_id', $this->pemilik->store_id)->take(3)->get()
            ->each(fn ($o, $i) => $o->update(['payment_method' => ['cod', 'ewallet_dana', 'va_bca'][$i]]));
        $this->actingAs($this->pemilik)->get('/rekap')->assertOk()
            ->assertSee('Omzet per produk')->assertSee('Status pesanan')->assertSee('Metode pembayaran')
            ->assertSee('COD')->assertSee('E-Wallet')->assertSee('Virtual Account')->assertSee('Belum tercatat')
            ->assertSee('Hemat dari nego dan kupon per produk')
            ->assertSee('garis biru tua trennya')->assertSee('polyline', false);
    }
    public function test_asisten_pemilik_dua_kolom_panel_ringkasan(): void {
        $this->actingAs($this->pemilik)->get('/asisten')->assertOk()
            ->assertSee('xl:grid-cols-[minmax(0,1fr)_340px]', false)
            ->assertSee('Ringkasan KicksHub Semarang')->assertSee('Omzet 30 hari')
            ->assertSee('Stok menipis')->assertSee('Sambungan')->assertSee('Google Drive')
            ->assertSee('data-komposer-chat', false)->assertDontSee('max-w-2xl', false);
    }
}
