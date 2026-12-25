<?php
namespace Tests\Feature;
use App\Models\Kupon;
use App\Models\KuponEvent;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapPenjualTest extends TestCase
{
    use RefreshDatabase;
    private User $pemilik;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }

    public function test_semua_bab_rekap_tampil_di_tab_gabungan(): void
    {
        $bab = ['keseluruhan' => 'Omzet per produk', 'penjualan' => 'Tren omzet harian',
            'produk' => 'Pangsa omzet produk', 'pesanan' => 'Funnel alur pesanan',
            'pembayaran' => 'Omzet per metode', 'nego' => 'Funnel nego',
            'kupon' => 'Funnel kupon', 'pelanggan' => 'Pelanggan teratas',
            'agen' => 'Funnel kerja Nara'];
        foreach ($bab as $kunci => $teks) {
            $tabBab = \App\Support\RekapOptimasiTab::tabUntukBab($kunci);
            $this->actingAs($this->pemilik)->get('/rekap-optimasi?tab=' . $tabBab . '&bab=' . $kunci)->assertOk()
                ->assertSee($teks)
                ->assertSee('data-label="Rekap dan Optimasi"', false)
                ->assertSee('Bandingkan periode');
        }
        // Menu gabungan aktif di sidebar walau ada saringan tanggal.
        $this->get('/rekap-optimasi?tab=nara&bab=kupon&dari=' . today()->subDays(6)->toDateString()
            . '&sampai=' . today()->toDateString())
            ->assertOk()->assertSee('konsol-menu aktif" data-label="Rekap dan Optimasi"', false);
        // Bab tidak dikenal jatuh ke Keseluruhan, bukan error.
        $this->get('/rekap-optimasi?tab=ngawur&bab=ngawur')->assertOk()->assertSee('Omzet per produk');
    }

    public function test_saring_tanggal_dan_banding_periode_sebelumnya(): void
    {
        $store = $this->pemilik->store;
        $produk = $store->products()->firstOrFail();
        Order::where('store_id', $store->id)->delete();
        $buat = function ($hariLalu, $harga) use ($store, $produk) {
            $o = Order::create(['store_id' => $store->id, 'product_id' => $produk->id,
                'buyer_name' => 'Uji Rekap', 'qty' => 1, 'final_price' => $harga, 'source' => 'manual',
                'status' => 'done']);
            $o->forceFill(['created_at' => today()->subDays($hariLalu),
                'updated_at' => today()->subDays($hariLalu)])->save();
            return $o;
        };
        $buat(1, 200000);   // periode ini (7 hari)
        $buat(10, 100000);  // periode sebelumnya
        $buat(60, 999000);  // di luar keduanya
        $this->actingAs($this->pemilik)
            ->get('/rekap-optimasi?tab=penjualan&bab=penjualan&rentang=7')
            ->assertOk()->assertSee('Rp200.000')->assertSee('100,0% dari periode sebelumnya')
            ->assertDontSee('Rp999.000');
        // Banding dimatikan: delta hilang.
        $this->get('/rekap-optimasi?tab=penjualan&bab=penjualan&rentang=7&banding=0')
            ->assertOk()->assertDontSee('dari periode sebelumnya');
    }

    public function test_periode_kosong_tampil_keadaan_kosong_bukan_grafik_karangan(): void
    {
        Order::where('store_id', $this->pemilik->store_id)->delete();
        $dari = today()->subDays(400)->toDateString();
        $sampai = today()->subDays(380)->toDateString();
        $this->actingAs($this->pemilik)
            ->get("/rekap-optimasi?tab=penjualan&bab=penjualan&dari=$dari&sampai=$sampai")
            ->assertOk()->assertSee('Belum ada data pada periode ini')
            ->assertSee('Grafik hanya digambar dari data asli toko')
            ->assertDontSee('polyline', false);
    }

    public function test_ekspor_mengikuti_bab_dan_periode(): void
    {
        $csv = $this->actingAs($this->pemilik)
            ->get('/rekap/ekspor.csv?bab=produk&rentang=30')->assertOk();
        $isi = $csv->getContent();
        $this->assertStringContainsString('Produk,Kategori', $isi);
        $this->assertStringNotContainsString('sep=', $isi);
        $this->assertStringContainsString('Sepatu', $isi);
        $pdf = $this->get('/rekap/ekspor.pdf?bab=pelanggan&rentang=30')->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        // Ekspor bawaan tetap tabel pesanan lama.
        $bawaan = $this->get('/rekap/ekspor.csv')->assertOk()->getContent();
        $this->assertStringContainsString('Harga Final (Rp)', $bawaan);
    }

    public function test_data_toko_lain_tidak_bocor_ke_rekap(): void
    {
        $tokoLain = Store::create(['name' => 'Toko Sebelah Rekap', 'slug' => 'toko-sebelah-rekap']);
        $produkLain = $tokoLain->products()->create(['name' => 'Produk Rahasia Sebelah', 'price' => 50000,
            'stock' => 5, 'description' => 'x', 'is_active' => true]);
        Order::create(['store_id' => $tokoLain->id, 'product_id' => $produkLain->id,
            'buyer_name' => 'Pembeli Sebelah', 'qty' => 1, 'final_price' => 777000,
            'source' => 'manual', 'status' => 'done']);
        foreach (['keseluruhan', 'produk', 'pelanggan', 'penjualan'] as $bab) {
            $this->actingAs($this->pemilik)->get('/rekap-optimasi?tab=' . \App\Support\RekapOptimasiTab::tabUntukBab($bab) . '&bab=' . $bab)->assertOk()
                ->assertDontSee('Produk Rahasia Sebelah')->assertDontSee('Rp777.000');
        }
    }

    public function test_bab_kupon_dari_event_asli(): void
    {
        $kupon = Kupon::where('store_id', $this->pemilik->store_id)->first()
            ?? Kupon::create(['store_id' => $this->pemilik->store_id, 'kode' => 'UJIREKAP',
                'jenis' => 'persen', 'persen' => 10, 'aktif' => true]);
        KuponEvent::catat($kupon, 'dilihat');
        KuponEvent::catat($kupon, 'klaim');
        KuponEvent::catat($kupon, 'pakai', null, 15000, 135000);
        $this->actingAs($this->pemilik)->get('/rekap-optimasi?tab=nara&bab=kupon')->assertOk()
            ->assertSee($kupon->kode)->assertSee('Rp15.000')->assertSee('Rp135.000');
    }

    public function test_penjualan_heatmap_scatter_tabel_rapi_dan_jujur(): void
    {
        $this->actingAs($this->pemilik)
            ->get('/rekap-optimasi?tab=penjualan&bab=penjualan&rentang=30')
            ->assertOk()
            ->assertSee('Jam pesanan masuk')
            ->assertSee('Paling ramai')
            ->assertSee('rekap-heatmap-skala', false)
            ->assertSee('Qty lawan harga final')
            ->assertSee('titik tampil')
            ->assertSee('rekap-scatter-titik', false)
            ->assertSee('Penjualan per hari')
            ->assertSee('Hari terlaris')
            ->assertSee('rekap-tabel-bungkus', false);
    }
}
