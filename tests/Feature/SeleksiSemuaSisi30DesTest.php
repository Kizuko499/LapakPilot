<?php
namespace Tests\Feature;

use App\Models\Approval;
use App\Models\IzinStafToko;
use App\Models\Kupon;
use App\Models\KuponEvent;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\KuponPromo;
use App\Support\NaraDiagram;
use App\Support\NotifikasiPenjual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeleksiSemuaSisi30DesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_svg_tersimpan_tidak_dipercaya_dirender_ulang(): void
    {
        $meta = NaraDiagram::bersihkanMeta(['diagram' => [
            'jenis' => 'flowchart', 'judul' => 'Uji',
            'langkah' => ['Mulai', 'Selesai'],
            'svg' => '<svg><script>alert(1)</script></svg>',
        ]]);
        $this->assertStringNotContainsString('<script>', $meta['diagram']['svg']);
        $this->assertStringContainsString('Mulai', $meta['diagram']['svg']);
    }

    public function test_kuota_kupon_pulih_per_checkout_walau_ada_pesanan_lain(): void
    {
        $produk = Product::firstOrFail();
        $pembeli = User::where('role', 'buyer')->firstOrFail();
        $kupon = Kupon::create(['store_id' => $produk->store_id, 'kode' => 'SELEKSI30',
            'persen' => 10, 'aktif' => true, 'kuota_total' => 5, 'terpakai_count' => 2]);
        $buat = fn () => Order::create(['store_id' => $produk->store_id, 'user_id' => $pembeli->id,
            'product_id' => $produk->id, 'buyer_name' => $pembeli->name, 'qty' => 1,
            'final_price' => 90000, 'status' => 'created', 'source' => 'human',
            'kupon_id' => $kupon->id, 'kupon_kode' => 'SELEKSI30', 'diskon_kupon' => 10000]);
        $satu = $buat();
        $dua = $buat();
        KuponEvent::catat($kupon, 'pakai', $pembeli->id, 10000, 90000, $satu->id);
        KuponEvent::catat($kupon, 'pakai', $pembeli->id, 10000, 90000, $dua->id);

        $satu->update(['status' => 'cancelled']);
        KuponPromo::pulihkanKuota($satu->fresh());

        $this->assertSame(1, (int) $kupon->fresh()->terpakai_count);
        $this->assertSame(1, KuponPromo::pakaiOleh($kupon, $pembeli->id));
        // Sekali saja per pesanan.
        KuponPromo::pulihkanKuota($satu->fresh());
        $this->assertSame(1, (int) $kupon->fresh()->terpakai_count);
    }

    public function test_notifikasi_staf_hanya_menu_yang_diizinkan(): void
    {
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $store = $pemilik->store;
        Approval::create(['store_id' => $store->id, 'type' => 'refund',
            'proposal' => 'Refund uji seleksi', 'reason' => 'Uji', 'status' => 'pending']);

        $staf = User::create(['name' => 'Staf Katalog Uji', 'email' => 'staf-katalog-seleksi@uji.id',
            'password' => Hash::make('kata-sandi-uji'), 'role' => 'staff', 'store_id' => $store->id]);
        IzinStafToko::create(['store_id' => $store->id, 'user_id' => $staf->id,
            'email' => $staf->email, 'peran' => 'katalog', 'izin' => ['katalog'],
            'aktif' => true, 'diterima_pada' => now()]);

        $jenisStaf = NotifikasiPenjual::untukToko($store, $staf)->pluck('jenis')->all();
        $this->assertNotContains('persetujuan', $jenisStaf);
        $this->assertNotContains('pesanan', $jenisStaf);
        $jenisPemilik = NotifikasiPenjual::untukToko($store, $pemilik)->pluck('jenis')->all();
        $this->assertContains('persetujuan', $jenisPemilik);
    }

    public function test_token_checkout_tidak_hangus_sebelum_pesanan_dibuat(): void
    {
        $kode = file_get_contents(app_path('Http/Controllers/ShopController.php'));
        $posisiHangus = strpos($kode, "session()->forget('checkout_token');");
        $posisiGagal = strpos($kode, "if (isset(\$hasil['gagal']))");
        $this->assertNotFalse($posisiHangus);
        $this->assertNotFalse($posisiGagal);
        $this->assertGreaterThan($posisiGagal, $posisiHangus);
    }
}
