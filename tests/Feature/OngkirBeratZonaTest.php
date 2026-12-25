<?php
namespace Tests\Feature;
use App\Models\Alamat;
use App\Models\IzinStafToko;
use App\Models\Kupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\ZonaOngkir;
use App\Support\OngkirToko;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ongkir berat dan zona: mode flat lama tetap default, mode berat opt-in,
 * pembulatan kg, zona kota/provinsi/pulau, ambang gratis, kurir pilihan,
 * snapshot pesanan, kupon gratis ongkir, deal checkout, dan IDOR staf/zona.
 */
class OngkirBeratZonaTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function pembeli(): User { return User::where('email', 'pembeli@contoh.id')->firstOrFail(); }
    private function pemilik(): User { return User::where('role', 'seller')->firstOrFail(); }
    private function runner(): Product { return Product::where('name', 'Sepatu Runner X')->firstOrFail(); }
    private function toko(): Store { return Store::findOrFail($this->runner()->store_id); }

    private function aktifkanBerat(array $tokoData = []): Store
    {
        $toko = $this->toko();
        $toko->update($tokoData + ['shipping_mode' => 'berat', 'province' => 'Jawa Tengah']);
        ZonaOngkir::create(['store_id' => $toko->id, 'nama' => 'Dalam kota Semarang', 'jenis' => 'dalam_kota',
            'tarif_kg_pertama' => 8000, 'tarif_kg_berikutnya' => 4000, 'urutan' => 0, 'aktif' => true]);
        ZonaOngkir::create(['store_id' => $toko->id, 'nama' => 'Jabodetabek', 'jenis' => 'khusus',
            'kota_list' => 'Jakarta, Bogor, Depok', 'provinsi_list' => 'Banten',
            'tarif_kg_pertama' => 12000, 'tarif_kg_berikutnya' => 6000, 'urutan' => 1, 'aktif' => true]);
        ZonaOngkir::create(['store_id' => $toko->id, 'nama' => 'Sepulau Jawa', 'jenis' => 'sepulau',
            'tarif_kg_pertama' => 15000, 'tarif_kg_berikutnya' => 7000, 'urutan' => 2, 'aktif' => true]);
        ZonaOngkir::create(['store_id' => $toko->id, 'nama' => 'Luar pulau', 'jenis' => 'luar_pulau',
            'tarif_kg_pertama' => 30000, 'tarif_kg_berikutnya' => 20000, 'urutan' => 3, 'aktif' => true]);
        return $toko->fresh()->load('zonaOngkir');
    }

    private function item(int $gram, int $qty = 1, int $total = 100000): array
    {
        return [['product' => new Product(['weight_gram' => $gram, 'price' => $total]),
            'qty' => $qty, 'total' => $total]];
    }

    public function test_mode_flat_lama_tetap_default_dan_tidak_berubah(): void
    {
        $toko = $this->toko();
        $this->assertSame('flat', $toko->shipping_mode ?? 'flat');
        $lokal = OngkirToko::hitung($toko, $this->item(5000), 'Semarang');
        $luar = OngkirToko::hitung($toko, $this->item(5000), 'Rembang', 'Jawa Tengah');
        $this->assertSame((int) $toko->shipping_local_fee, $lokal['fee']);
        $this->assertSame((int) $toko->shipping_outside_fee, $luar['fee']);
        // Pilihan manual lama tanpa kota tetap bekerja.
        $manual = OngkirToko::hitung($toko, $this->item(100), null, null, null, 'luar');
        $this->assertSame((int) $toko->shipping_outside_fee, $manual['fee']);
    }

    public function test_pembulatan_kg_dan_tarif_pertama_berikutnya(): void
    {
        $toko = $this->aktifkanBerat();
        // Batas persis: 1.000 gram = 1 kg, 1.001 gram = 2 kg.
        $this->assertSame(8000, OngkirToko::hitung($toko, $this->item(1000), 'Semarang')['fee']);
        $dua = OngkirToko::hitung($toko, $this->item(1001), 'Semarang');
        $this->assertSame(2, $dua['kg_ditagih']);
        $this->assertSame(12000, $dua['fee']);
        // 2 pcs x 1.200 gram = 2.400 gram dihitung 3 kg.
        $tiga = OngkirToko::hitung($toko, $this->item(1200, 2), 'Semarang');
        $this->assertSame(2400, $tiga['berat_gram']);
        $this->assertSame(16000, $tiga['fee']);
        // Berat belum diisi: perkiraan jujur 1 kg per pcs dan ditandai.
        $perkiraan = OngkirToko::hitung($toko,
            [['product' => new Product(['price' => 1000]), 'qty' => 2, 'total' => 2000]], 'Semarang');
        $this->assertTrue($perkiraan['berat_diperkirakan']);
        $this->assertSame(2000, $perkiraan['berat_gram']);
        $this->assertStringContainsString('perkiraan', $perkiraan['label']);
    }

    public function test_prioritas_zona_kota_khusus_sepulau_luar_pulau(): void
    {
        $toko = $this->aktifkanBerat();
        $this->assertSame('Dalam kota Semarang',
            OngkirToko::hitung($toko, $this->item(500), 'Kota Semarang', 'Jawa Tengah')['zona']);
        // Kota khusus mengalahkan sepulau walau sama-sama Jawa.
        $this->assertSame('Jabodetabek',
            OngkirToko::hitung($toko, $this->item(500), 'Bogor', 'Jawa Barat')['zona']);
        // Provinsi khusus cocok walau kota tidak terdaftar.
        $this->assertSame('Jabodetabek',
            OngkirToko::hitung($toko, $this->item(500), 'Tangerang', 'Banten')['zona']);
        $this->assertSame('Sepulau Jawa',
            OngkirToko::hitung($toko, $this->item(500), 'Surabaya', 'Jawa Timur')['zona']);
        $this->assertSame('Luar pulau',
            OngkirToko::hitung($toko, $this->item(500), 'Makassar', 'Sulawesi Selatan')['zona']);
        // Provinsi tidak dikenal dan bukan kota toko: penampung luar pulau.
        $this->assertSame('Luar pulau',
            OngkirToko::hitung($toko, $this->item(500), 'Kota Antah', null)['zona']);
    }

    public function test_ambang_gratis_dan_kurir_pilihan_dari_server(): void
    {
        $toko = $this->aktifkanBerat([
            'shipping_free_threshold' => 200000,
            'shipping_couriers' => [['nama' => 'Reguler', 'biaya_dasar' => 0],
                ['nama' => 'Ekspres', 'biaya_dasar' => 15000]],
        ]);
        $ekspres = OngkirToko::hitung($toko, $this->item(500, 1, 100000), 'Semarang', null, 'Ekspres');
        $this->assertSame(8000 + 15000, $ekspres['fee']);
        $this->assertSame('Ekspres', $ekspres['kurir']);
        // Kurir asing tidak pernah dipakai, jatuh ke kurir pertama toko.
        $asing = OngkirToko::hitung($toko, $this->item(500, 1, 100000), 'Semarang', null, 'Kurir Palsu');
        $this->assertSame('Reguler', $asing['kurir']);
        $this->assertSame(8000, $asing['fee']);
        // Tepat di ambang: gratis. Satu rupiah di bawah: bayar.
        $this->assertSame(0, OngkirToko::hitung($toko, $this->item(500, 1, 200000), 'Semarang', null, 'Ekspres')['fee']);
        $this->assertGreaterThan(0, OngkirToko::hitung($toko, $this->item(500, 1, 199999), 'Semarang')['fee']);
    }

    public function test_checkout_berat_zona_snapshot_dan_kupon_gratis_ongkir(): void
    {
        $toko = $this->aktifkanBerat(['shipping_couriers' => [
            ['nama' => 'Reguler', 'biaya_dasar' => 0], ['nama' => 'Ekspres', 'biaya_dasar' => 15000]]]);
        $produk = $this->runner();
        $produk->update(['weight_gram' => 1600]);
        Kupon::create(['store_id' => $toko->id, 'kode' => 'ONGKIRZONA', 'jenis' => 'gratis_ongkir',
            'nominal' => 0, 'persen' => 0, 'aktif' => true, 'status' => 'aktif', 'statistik_mulai_at' => now()]);
        $user = $this->pembeli();
        $this->actingAs($user)->post('/toko/keranjang/' . $produk->id, ['qty' => 2]);
        // Pratinjau server: 3.200 gram ke Surabaya sepulau = 4 kg.
        $this->actingAs($user)->postJson('/toko/checkout/ongkir', [
            'kota' => 'Surabaya', 'provinsi' => 'Jawa Timur',
            'kurir' => [$toko->id => 'Ekspres'], 'kupon' => 'ONGKIRZONA',
        ])->assertOk()->assertJsonPath('total_ongkir', 15000 + 3 * 7000 + 15000)
            ->assertJsonPath('diskon_kupon', 51000)
            ->assertJsonPath('per_toko.0.zona', 'Sepulau Jawa')
            ->assertJsonPath('per_toko.0.kg_ditagih', 4);
        $this->actingAs($user)->post('/toko/checkout', [
            'buyer_name' => $user->name, 'alamat' => 'Jl. Contoh 1', 'metode' => 'cod',
            'kota' => 'Surabaya', 'provinsi' => 'Jawa Timur',
            'kurir' => [$toko->id => 'Ekspres'], 'kupon' => 'ONGKIRZONA',
            // Angka ongkir kiriman klien harus diabaikan server.
            'shipping_fee' => 1,
        ])->assertSessionHas('sukses');
        $order = Order::latest('id')->firstOrFail();
        $this->assertSame(51000, (int) $order->shipping_fee);
        $this->assertSame(51000, (int) $order->diskon_kupon);
        $this->assertSame(3200, (int) $order->shipping_weight_gram);
        $this->assertSame('Sepulau Jawa', $order->shipping_zone);
        $this->assertSame('Ekspres', $order->courier);
        $this->assertSame(4, $order->shipping_detail['kg_ditagih']);
        $this->assertSame(15000, $order->shipping_detail['tarif_kg_pertama']);
        // Snapshot tidak ikut berubah saat tarif toko diubah sesudahnya.
        ZonaOngkir::where('store_id', $toko->id)->update(['tarif_kg_pertama' => 99000]);
        $this->assertSame(15000, $order->fresh()->shipping_detail['tarif_kg_pertama']);
        // Rincian snapshot tampil ke pembeli tanpa lantai atau modal.
        $this->actingAs($user)->get('/toko/pesanan/' . $order->id)
            ->assertOk()->assertSee('Rincian ongkir saat checkout')->assertSee('Sepulau Jawa')
            ->assertDontSee('harga lantai')->assertDontSee('Harga modal');
    }

    public function test_checkout_alamat_tersimpan_mengalahkan_isian_kota(): void
    {
        $this->aktifkanBerat();
        $produk = $this->runner();
        $produk->update(['weight_gram' => 500]);
        $user = $this->pembeli();
        $alamat = Alamat::create(['user_id' => $user->id, 'label' => 'Kos', 'kota' => 'Makassar',
            'provinsi' => 'Sulawesi Selatan', 'alamat' => 'Jl. Kos 2', 'utama' => true]);
        // Alamat milik pembeli lain tidak bisa dipakai.
        $lain = User::create(['name' => 'Lain', 'email' => 'lain' . uniqid() . '@contoh.id',
            'password' => bcrypt('rahasia123'), 'role' => 'buyer']);
        $alamatLain = Alamat::create(['user_id' => $lain->id, 'label' => 'Rumah', 'kota' => 'Semarang',
            'provinsi' => 'Jawa Tengah', 'alamat' => 'Jl. Lain', 'utama' => true]);
        $this->actingAs($user)->post('/toko/keranjang/' . $produk->id);
        $this->actingAs($user)->post('/toko/checkout', [
            'buyer_name' => $user->name, 'alamat' => 'Jl. Manual', 'metode' => 'cod',
            'alamat_id' => $alamat->id, 'kota' => 'Semarang', 'provinsi' => 'Jawa Tengah',
        ])->assertSessionHas('sukses');
        $order = Order::latest('id')->firstOrFail();
        $this->assertSame('Luar pulau', $order->shipping_zone);
        $this->assertSame(30000, (int) $order->shipping_fee);
        $this->assertStringContainsString('Makassar', $order->shipping_address);
        $this->actingAs($user)->post('/toko/keranjang/' . $produk->id);
        $this->actingAs($user)->postJson('/toko/checkout/ongkir', [
            'alamat_id' => $alamatLain->id, 'kota' => 'Surabaya', 'provinsi' => 'Jawa Timur',
        ])->assertOk()->assertJsonPath('per_toko.0.zona', 'Sepulau Jawa');
    }

    public function test_deal_checkout_konsisten_dengan_berat_zona(): void
    {
        $this->aktifkanBerat();
        $produk = $this->runner();
        $produk->update(['weight_gram' => 2100]);
        $user = $this->pembeli();
        $deal = Order::create(['store_id' => $produk->store_id, 'user_id' => $user->id,
            'product_id' => $produk->id, 'buyer_name' => $user->name, 'qty' => 1,
            'final_price' => 200000, 'source' => 'agent', 'status' => 'created',
            'deal_expires_at' => now()->addHours(5)]);
        $this->actingAs($user)->get('/toko/pesanan/' . $deal->id . '/checkout')
            ->assertOk()->assertSee('Kota tujuan')->assertSee('gram');
        $this->actingAs($user)->postJson('/toko/pesanan/' . $deal->id . '/checkout/ongkir', [
            'kota' => 'Jakarta', 'provinsi' => 'DKI Jakarta',
        ])->assertOk()->assertJsonPath('fee', 12000 + 2 * 6000)
            ->assertJsonPath('zona', 'Jabodetabek')->assertJsonPath('total', 224000);
        // Deal milik pembeli lain ditolak di pratinjau dan checkout.
        $lain = User::create(['name' => 'Lain', 'email' => 'deal' . uniqid() . '@contoh.id',
            'password' => bcrypt('rahasia123'), 'role' => 'buyer']);
        $this->actingAs($lain)->postJson('/toko/pesanan/' . $deal->id . '/checkout/ongkir', [])
            ->assertForbidden();
        $this->actingAs($user)->post('/toko/pesanan/' . $deal->id . '/checkout', [
            'buyer_name' => $user->name, 'alamat' => 'Jl. Deal 1', 'metode' => 'cod',
            'kota' => 'Jakarta', 'provinsi' => 'DKI Jakarta',
        ])->assertRedirect('/toko/pesanan/' . $deal->id);
        $deal->refresh();
        $this->assertSame(24000, (int) $deal->shipping_fee);
        $this->assertSame(2100, (int) $deal->shipping_weight_gram);
        $this->assertSame('Jabodetabek', $deal->shipping_zone);
        $this->assertSame(224000, (int) $deal->payment_total);
    }

    public function test_pengaturan_ongkir_dan_simulasi_pemilik_saja_idor_zona(): void
    {
        $toko = $this->toko();
        $zonaLain = ZonaOngkir::create(['store_id' => Store::where('id', '!=', $toko->id)->firstOrFail()->id,
            'nama' => 'Zona toko lain', 'jenis' => 'sepulau', 'tarif_kg_pertama' => 1111,
            'tarif_kg_berikutnya' => 1111, 'aktif' => true]);
        $this->actingAs($this->pemilik())->post('/profil-toko/ongkir', [
            'shipping_mode' => 'berat', 'province' => 'Jawa Tengah',
            'shipping_local_fee' => 10000, 'shipping_outside_fee' => 20000,
            'shipping_free_threshold' => 300000,
            'zona' => [
                ['id' => $zonaLain->id, 'nama' => 'Bajakan', 'jenis' => 'sepulau',
                    'tarif_kg_pertama' => 1, 'tarif_kg_berikutnya' => 1, 'aktif' => 1],
                ['nama' => 'Dalam kota', 'jenis' => 'dalam_kota',
                    'tarif_kg_pertama' => 8000, 'tarif_kg_berikutnya' => 4000, 'aktif' => 1],
            ],
            'kurir' => [['nama' => 'Reguler', 'biaya_dasar' => 0],
                ['nama' => 'Ekspres', 'biaya_dasar' => 15000]],
        ])->assertSessionHas('sukses');
        // Zona toko lain tidak tersentuh, ID asing jadi zona baru toko ini.
        $this->assertSame('Zona toko lain', $zonaLain->fresh()->nama);
        $this->assertSame(1111, (int) $zonaLain->fresh()->tarif_kg_pertama);
        $toko->refresh();
        $this->assertSame('berat', $toko->shipping_mode);
        $this->assertSame(300000, (int) $toko->shipping_free_threshold);
        $this->assertCount(2, OngkirToko::kurirToko($toko));
        $this->actingAs($this->pemilik())->post('/profil-toko/ongkir/simulasi', [
            'sim_kota' => 'Semarang', 'sim_provinsi' => 'Jawa Tengah',
            'sim_berat_gram' => 1500, 'sim_subtotal' => 100000,
        ])->assertSessionHas('simulasiOngkir', fn ($h) => $h['fee'] === 12000 && $h['kg_ditagih'] === 2);

        // Staf non-Admin tidak bisa mengubah tarif maupun simulasi.
        $staf = User::create(['name' => 'Staf Kasir', 'email' => 'kasirongkir@contoh.id',
            'password' => bcrypt('rahasia12345'), 'role' => 'staff', 'store_id' => $toko->id]);
        IzinStafToko::create(['store_id' => $toko->id, 'user_id' => $staf->id,
            'email' => $staf->email, 'peran' => 'kasir', 'izin' => ['pesanan'],
            'aktif' => true, 'diundang_pada' => now(), 'diterima_pada' => now()]);
        $this->actingAs($staf)->post('/profil-toko/ongkir', [
            'shipping_mode' => 'flat', 'shipping_local_fee' => 1, 'shipping_outside_fee' => 1,
        ])->assertForbidden();
        $this->actingAs($staf)->post('/profil-toko/ongkir/simulasi', [
            'sim_berat_gram' => 1000,
        ])->assertForbidden();
        $this->assertSame('berat', $toko->fresh()->shipping_mode);
        // Pembeli juga ditolak middleware penjual dan tarif tidak berubah.
        $this->actingAs($this->pembeli())->post('/profil-toko/ongkir', [
            'shipping_mode' => 'flat', 'shipping_local_fee' => 1, 'shipping_outside_fee' => 1,
        ])->assertRedirect();
        $this->assertSame('berat', $toko->fresh()->shipping_mode);
    }

    public function test_form_katalog_berat_dan_halaman_pengaturan(): void
    {
        $produk = $this->runner();
        $this->actingAs($this->pemilik())->get('/katalog/' . $produk->id . '/ubah')
            ->assertOk()->assertSee('Berat per pcs (gram)')->assertSee('perkiraan jujur');
        $this->actingAs($this->pemilik())->put('/katalog/' . $produk->id, [
            'name' => $produk->name, 'description' => $produk->description,
            'category' => $produk->category, 'price' => $produk->price,
            'cost_price' => $produk->cost_price, 'floor_price' => $produk->floor_price,
            'stock' => $produk->stock, 'weight_gram' => 750, 'is_active' => 1, 'negotiable' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertSame(750, (int) $produk->fresh()->weight_gram);
        $this->actingAs($this->pemilik())->put('/katalog/' . $produk->id, [
            'name' => $produk->name, 'price' => $produk->price, 'stock' => $produk->stock,
            'weight_gram' => 0,
        ])->assertSessionHasErrors('weight_gram');
        $this->actingAs($this->pemilik())->get('/pengaturan-nara?tab=lanjutan')
            ->assertOk()->assertSee('Ongkir toko')->assertSee('Berat dan zona')
            ->assertSee('Zona tarif per kg')->assertSee('Simulasi tarif')
            ->assertSee('Kurir pilihan pembeli');
    }
}
