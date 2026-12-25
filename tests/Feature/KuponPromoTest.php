<?php
namespace Tests\Feature;
use App\Models\AgentLog;
use App\Models\Kupon;
use App\Models\KuponEvent;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Support\KuponPromo;
use App\Support\QrSvg;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KuponPromoTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function pembeli(): User { return User::where('email', 'pembeli@contoh.id')->firstOrFail(); }
    private function penjual(): User { return User::where('role', 'seller')->firstOrFail(); }
    private function runner(): Product { return Product::where('name', 'Sepatu Runner X')->firstOrFail(); }
    private function buatKupon(array $data): Kupon {
        return Kupon::create($data + ['store_id' => $this->runner()->store_id, 'persen' => 0,
            'aktif' => true, 'status' => 'aktif', 'statistik_mulai_at' => now()]);
    }
    private function pembeliBaru(): User {
        return User::create(['name' => 'Pembeli Uji', 'email' => 'uji' . uniqid() . '@contoh.id',
            'password' => bcrypt('rahasia123'), 'role' => 'buyer', 'city' => 'Semarang']);
    }
    private function checkout(User $user, string $kode) {
        return $this->actingAs($user)->post('/toko/checkout', ['buyer_name' => $user->name,
            'alamat' => 'Jl. Contoh 1', 'metode' => 'cod', 'kupon' => $kode]);
    }

    public function test_jenis_nominal_gratis_ongkir_dan_batas_potongan(): void {
        $p = $this->runner(); $user = $this->pembeli();
        $this->buatKupon(['kode' => 'NOMINAL50', 'jenis' => 'nominal', 'nominal' => 50000]);
        $this->actingAs($user)->post('/toko/keranjang/' . $p->id);
        $this->checkout($user, 'NOMINAL50')->assertSessionHas('sukses');
        $order = Order::latest('id')->first();
        $this->assertSame(50000, (int) $order->diskon_kupon);
        $this->assertSame($p->price - 50000, (int) $order->final_price);

        // Nominal melebihi subtotal dipangkas ke subtotal, tidak negatif.
        $kecil = Product::where('store_id', $p->store_id)->where('id', '!=', $p->id)->orderBy('price')->firstOrFail();
        $this->buatKupon(['kode' => 'NOMINALGEDE', 'jenis' => 'nominal', 'nominal' => 999999999]);
        $this->actingAs($user)->post('/toko/keranjang/' . $kecil->id);
        $this->checkout($user, 'NOMINALGEDE')->assertSessionHas('sukses');
        $order = Order::latest('id')->first();
        $this->assertSame((int) $kecil->price, (int) $order->diskon_kupon);
        $this->assertSame(0, (int) $order->final_price);

        // Gratis ongkir dibatasi ongkir toko, persen dibatasi maks potongan.
        $store = Store::findOrFail($p->store_id);
        $this->buatKupon(['kode' => 'ONGKIRGRATIS', 'jenis' => 'gratis_ongkir', 'nominal' => 0]);
        $this->actingAs($user)->post('/toko/keranjang/' . $p->id);
        $this->checkout($user, 'ONGKIRGRATIS')->assertSessionHas('sukses');
        $order = Order::latest('id')->first();
        $ongkir = strtolower(trim((string) $user->city)) === strtolower(trim($store->city))
            ? $store->shipping_local_fee : $store->shipping_outside_fee;
        $this->assertSame((int) $ongkir, (int) $order->diskon_kupon);

        $this->buatKupon(['kode' => 'PERSENMAKS', 'jenis' => 'persen', 'persen' => 90, 'maks_potongan' => 10000]);
        $this->actingAs($user)->post('/toko/keranjang/' . $p->id);
        $this->checkout($user, 'PERSENMAKS')->assertSessionHas('sukses');
        $this->assertSame(10000, (int) Order::latest('id')->first()->diskon_kupon);
    }

    public function test_bogo_dan_paket_dari_toko_sama(): void {
        $p = $this->runner(); $user = $this->pembeli();
        $lain = Product::where('store_id', $p->store_id)->where('id', '!=', $p->id)->orderBy('price')->firstOrFail();
        $this->buatKupon(['kode' => 'BOGO11', 'jenis' => 'bogo', 'beli_qty' => 1, 'gratis_qty' => 1]);
        $this->actingAs($user)->post('/toko/keranjang/' . $p->id);
        $this->actingAs($user)->post('/toko/keranjang/' . $lain->id);
        $this->checkout($user, 'BOGO11')->assertSessionHas('sukses');
        // Yang termurah dalam pasangan yang gratis.
        $this->assertSame(min($p->price, $lain->price),
            (int) Order::where('kupon_kode', 'BOGO11')->sum('diskon_kupon'));

        $this->buatKupon(['kode' => 'PAKET3', 'jenis' => 'paket', 'paket_qty' => 3, 'paket_harga' => 100000]);
        $this->actingAs($user)->post('/toko/keranjang/' . $p->id, ['qty' => 3]);
        $this->checkout($user, 'PAKET3')->assertSessionHas('sukses');
        $order = Order::where('kupon_kode', 'PAKET3')->latest('id')->first();
        $this->assertSame(3 * $p->price - 100000, (int) $order->diskon_kupon);
        $this->assertSame(100000, (int) $order->final_price);

        // BOGO belum cukup item ditolak jujur tanpa pesanan baru.
        $jumlah = Order::count();
        $this->actingAs($user)->post('/toko/keranjang/' . $p->id);
        $this->checkout($user, 'BOGO11')->assertSessionHas('gagal');
        $this->assertSame($jumlah, Order::count());
    }

    public function test_kuota_total_per_pembeli_dan_atomik(): void {
        $p = $this->runner(); $user = $this->pembeli();
        $k = $this->buatKupon(['kode' => 'KUOTA1', 'jenis' => 'persen', 'persen' => 10,
            'kuota_total' => 1, 'kuota_per_pembeli' => 1]);
        $this->actingAs($user)->post('/toko/keranjang/' . $p->id);
        $this->checkout($user, 'KUOTA1')->assertSessionHas('sukses');
        $this->assertSame(1, (int) $k->fresh()->terpakai_count);
        $jumlah = Order::count();
        $this->actingAs($user)->post('/toko/keranjang/' . $p->id);
        $this->checkout($user, 'KUOTA1')->assertSessionHas('gagal');
        $this->assertSame($jumlah, Order::count());
        $this->assertSame(1, (int) $k->fresh()->terpakai_count);
    }

    public function test_jadwal_status_syarat_dan_target(): void {
        $p = $this->runner(); $user = $this->pembeliBaru();
        $this->buatKupon(['kode' => 'BESOK10', 'jenis' => 'persen', 'persen' => 10,
            'status' => 'terjadwal', 'mulai_pada' => now()->addDay()]);
        $this->buatKupon(['kode' => 'DRAFT10', 'jenis' => 'persen', 'persen' => 10,
            'status' => 'draft', 'aktif' => false]);
        $this->buatKupon(['kode' => 'BARU10', 'jenis' => 'persen', 'persen' => 10, 'target' => 'baru']);
        $this->buatKupon(['kode' => 'SETIA10', 'jenis' => 'persen', 'persen' => 10, 'target' => 'langganan']);
        $this->buatKupon(['kode' => 'MAKS10', 'jenis' => 'persen', 'persen' => 10, 'maks_belanja' => 1000]);
        $this->actingAs($user)->post('/toko/keranjang/' . $p->id);
        foreach (['BESOK10', 'DRAFT10', 'SETIA10', 'MAKS10'] as $kode) {
            $this->actingAs($user)->postJson('/toko/kupon/redeem', ['kode' => $kode])->assertStatus(422);
        }
        // Pembeli baru belum pernah pesan di toko ini, jadi target baru lolos.
        $this->actingAs($user)->postJson('/toko/kupon/redeem', ['kode' => 'BARU10'])->assertOk();
        // Syarat produk dan kategori.
        $lain = Product::where('store_id', $p->store_id)->where('id', '!=', $p->id)->firstOrFail();
        $this->buatKupon(['kode' => 'PRODUK10', 'jenis' => 'persen', 'persen' => 10, 'product_id' => $lain->id]);
        $this->actingAs($user)->postJson('/toko/kupon/redeem', ['kode' => 'PRODUK10'])->assertStatus(422);
        $this->buatKupon(['kode' => 'KAT10', 'jenis' => 'persen', 'persen' => 10, 'kategori' => 'KategoriNgaco']);
        $this->actingAs($user)->postJson('/toko/kupon/redeem', ['kode' => 'KAT10'])->assertStatus(422);
    }

    public function test_penjual_template_duplikat_pratinjau_qr_dan_hapus(): void {
        $penjual = $this->penjual();
        $this->actingAs($penjual)->get('/kupon')->assertOk()
            ->assertSee('Template kupon')->assertSee('Kupon otomatis Nara')->assertSee('Statistik dicatat')
            ->assertSee('data-ikon-slot="hemat10"', false)->assertSee('data-ikon-slot="gratis-ongkir"', false)->assertSee('data-ikon-slot="keranjang-ditinggalkan"', false)
            ->assertSee('Hemat 10%')->assertSee('Pakai template')
            ->assertSee('Kode, jenis, dan nilai')->assertSee('data-jenis-pilih="gratis_ongkir"', false)
            ->assertSee('Pratinjau pembeli langsung')->assertSee('Pagar margin penjual')
            ->assertSee('id="tombol-salin-kode-form"', false);
        $this->actingAs($penjual)->get('/kupon?template=1')->assertOk()->assertSee('Pengguna Baru')->assertSee('PENGGUNABARU')
            ->assertSee('Sedang dipakai')->assertSee('aria-current="true"', false);
        $this->actingAs($penjual)->post('/kupon', ['kode' => 'TEMPLATE20', 'jenis' => 'nominal',
            'nominal' => 20000, 'min_belanja' => 150000, 'sumber' => 'template', 'konfirmasi_margin' => 1])
            ->assertRedirect('/kupon')->assertSessionHas('sukses');
        $k = Kupon::where('kode', 'TEMPLATE20')->firstOrFail();
        $this->assertSame('template', $k->sumber);
        $this->actingAs($penjual)->post('/kupon/' . $k->id . '/duplikat')->assertSessionHas('sukses');
        $salinan = Kupon::where('id', '!=', $k->id)->where('jenis', 'nominal')->latest('id')->firstOrFail();
        $this->assertSame('draft', $salinan->status);
        $this->actingAs($penjual)->get('/kupon/' . $k->id . '/pratinjau')->assertOk()
            ->assertSee('Pratinjau pembeli')->assertSee('QR tautan redeem')
            ->assertSee('/toko/kupon?kode=TEMPLATE20', false)
            ->assertDontSee('harga lantai ' . number_format((int) $this->runner()->floor_price, 0, ',', '.'));
        $this->actingAs($penjual)->getJson('/kupon/acak')->assertOk()->assertJsonStructure(['ok', 'kode']);
        // QR lokal menghasilkan SVG dan matriks versi yang benar.
        $svg = QrSvg::svg('https://lapakpilot.my.id/toko/kupon?kode=TEMPLATE20');
        $this->assertStringStartsWith('<svg', $svg);
        $this->assertCount(33, QrSvg::matriks('https://lapakpilot.my.id/toko/kupon?kode=HEMAT10'));
        $this->actingAs($penjual)->post('/kupon/' . $salinan->id . '/hapus')->assertSessionHas('sukses');
        $this->assertDatabaseMissing('kupons', ['id' => $salinan->id]);
    }

    public function test_peringatan_margin_wajib_konfirmasi(): void {
        $penjual = $this->penjual(); $p = $this->runner();
        $this->assertNotNull($p->floor_price);
        $this->actingAs($penjual)->post('/kupon', ['kode' => 'TEMBUS90', 'jenis' => 'persen', 'persen' => 90])
            ->assertSessionHas('peringatan_margin');
        $this->assertDatabaseMissing('kupons', ['kode' => 'TEMBUS90']);
        $this->actingAs($penjual)->post('/kupon', ['kode' => 'TEMBUS90', 'jenis' => 'persen',
            'persen' => 90, 'konfirmasi_margin' => 1])->assertSessionHas('sukses');
        $this->assertDatabaseHas('kupons', ['kode' => 'TEMBUS90']);
    }

    public function test_statistik_event_asli_dan_konversi(): void {
        $p = $this->runner(); $user = $this->pembeli();
        $k = $this->buatKupon(['kode' => 'STAT10', 'jenis' => 'persen', 'persen' => 10]);
        $this->actingAs($user)->get('/toko/kupon')->assertOk()->assertSee('STAT10');
        $this->actingAs($user)->post('/toko/keranjang/' . $p->id);
        $this->actingAs($user)->postJson('/toko/kupon/redeem', ['kode' => 'STAT10'])->assertOk();
        $this->checkout($user, 'STAT10')->assertSessionHas('sukses');
        $stat = KuponPromo::statistik($k->fresh());
        $this->assertSame(1, $stat['dilihat']);
        $this->assertSame(1, $stat['klaim']);
        $this->assertSame(1, $stat['pakai']);
        $this->assertSame(100.0, $stat['konversi']);
        $this->assertSame(intdiv($p->price * 10, 100), $stat['potongan']);
        $this->assertGreaterThan(0, $stat['omzet']);
        $this->actingAs($this->penjual())->get('/kupon')->assertOk()->assertSee('konversi 100%');
    }

    public function test_kupon_otomatis_agen_dalam_pagar_pemilik(): void {
        $penjual = $this->penjual();
        // Tanpa persetujuan, tidak ada kupon agen.
        $this->actingAs($penjual)->post('/kupon/pagar-agen', [
            'kupon_otomatis_maks_persen' => 10, 'kupon_otomatis_min_belanja' => 100000,
            'kupon_otomatis_kuota' => 20, 'kupon_otomatis_hari' => 7])->assertSessionHas('sukses');
        $this->assertSame(0, Kupon::where('sumber', 'agen')->count());
        $this->actingAs($penjual)->post('/kupon/pagar-agen', [
            'kupon_otomatis' => 1, 'kupon_otomatis_maks_persen' => 10,
            'kupon_otomatis_min_belanja' => 100000, 'kupon_otomatis_kuota' => 20,
            'kupon_otomatis_hari' => 7])->assertSessionHas('sukses');
        $k = Kupon::where('sumber', 'agen')->firstOrFail();
        $this->assertLessThanOrEqual(10, (int) $k->persen);
        $this->assertSame(20, (int) $k->kuota_total);
        $this->assertSame(1, (int) $k->kuota_per_pembeli);
        $this->assertStringContainsString('Disetujui pemilik', $k->catatan_pagar);
        $this->assertTrue(AgentLog::where('action', 'kupon_otomatis:dibuat')->exists());
    }

    public function test_kupon_lama_persen_tetap_jalan_dan_asisten(): void {
        $p = $this->runner(); $user = $this->pembeli();
        Kupon::create(['store_id' => $p->store_id, 'kode' => 'LAMA10', 'persen' => 10, 'aktif' => true]);
        $this->actingAs($user)->post('/toko/keranjang/' . $p->id);
        $this->actingAs($user)->get('/toko/checkout')->assertOk()->assertSee('LAMA10');
        $this->checkout($user, 'LAMA10')->assertSessionHas('sukses');
        $this->assertSame(intdiv($p->price * 10, 100), (int) Order::latest('id')->first()->diskon_kupon);
    }

    public function test_daftar_kupon_dibatasi_dan_panel_semua_kupon(): void {
        for ($i = 1; $i <= 7; $i++) {
            $this->buatKupon(['kode' => 'BATAS' . $i, 'jenis' => 'persen', 'persen' => 5,
                'berlaku_sampai' => now()->addDays($i)]);
        }
        $res = $this->actingAs($this->penjual())->get('/kupon')->assertOk()
            ->assertSee('Menampilkan 4 dari 7 kupon')
            ->assertSee('Lihat semua kupon (7)')
            ->assertSee('data-panel-semua-kupon', false)
            ->assertSee('BATAS7');
        // Kartu awal hanya 4 di grid utama, sisanya hanya di panel semua kupon.
        $this->assertSame(11, substr_count($res->getContent(), 'data-salin-kode='));
    }
}
