<?php
namespace Tests\Feature;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Regresi audit bug sisi pembeli 26 Des 2026. */
class AuditPembeli26DesTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function pembeli(): User { return User::where('email', 'pembeli@contoh.id')->firstOrFail(); }
    private function runner(): Product { return Product::where('name', 'Sepatu Runner X')->firstOrFail(); }
    private function produkUnik(string $nama, array $ubah = []): Product {
        $p = $this->runner();
        return Product::create(array_merge([
            'store_id' => $p->store_id, 'name' => $nama, 'description' => 'Produk uji audit.',
            'price' => 100000, 'floor_price' => 80000, 'cost_price' => 70000,
            'stock' => 5, 'negotiable' => true, 'sold_count' => 0, 'is_active' => true,
        ], $ubah));
    }

    public function test_produk_toko_nonaktif_tidak_tampil_di_etalase_dan_pencarian(): void {
        $p = $this->produkUnik('ProdukTokoMatiUnik');
        Store::whereKey($p->store_id)->update(['is_active' => false]);
        // Nama tetap muncul sebagai nilai kotak cari, jadi yang dicek data grid.
        $r = $this->get('/?q=ProdukTokoMatiUnik')->assertOk();
        $this->assertCount(0, $r->viewData('products')->items());
        $r = $this->get('/')->assertOk();
        $this->assertNotContains($p->id, collect($r->viewData('products')->items())->pluck('id')->all());
        $this->assertNotContains($p->id, $r->viewData('grupNego')->pluck('id')->all());
        $this->actingAs($this->pembeli())->post('/toko/produk/' . $p->id . '/wishlist')->assertNotFound();
        $this->assertSame(0, Wishlist::where('product_id', $p->id)->count());
        $this->actingAs($this->pembeli())->post('/toko/keranjang/' . $p->id)
            ->assertSessionHas('gagal');
        $this->assertEmpty(session('cart', []));
    }

    public function test_pencarian_wildcard_dan_kategori_laris(): void {
        $this->produkUnik('ProdukBelumTerjualUnik', ['sold_count' => 0]);
        // "%" adalah teks biasa, bukan wildcard semua produk. Saran cari
        // tetap memuat nama produk, jadi yang dicek data grid dan grup.
        $r = $this->get('/?q=%25')->assertOk();
        $this->assertCount(0, $r->viewData('products')->items());
        $this->assertCount(0, $r->viewData('grupLaris'));
        // Kategori Terlaris hanya produk yang pernah terjual.
        $r = $this->get('/?kategori=laris&q=ProdukBelumTerjualUnik')->assertOk();
        $this->assertCount(0, $r->viewData('products')->items());
    }

    public function test_beli_langsung_hanya_barang_itu_yang_checkout(): void {
        $a = $this->produkUnik('BarangKeranjangAUnik');
        $b = $this->produkUnik('BarangBeliLangsungBUnik');
        $this->actingAs($this->pembeli())->post('/toko/keranjang/' . $a->id);
        $this->actingAs($this->pembeli())->post('/toko/keranjang-pilih', ['pilih' => []]);
        $this->actingAs($this->pembeli())->post('/toko/beli/' . $b->id)
            ->assertRedirect('/toko/checkout');
        $this->actingAs($this->pembeli())->get('/toko/checkout')->assertOk()
            ->assertSee('BarangBeliLangsungBUnik')->assertDontSee('BarangKeranjangAUnik');
    }

    public function test_keranjang_qty_dijepit_stok_dan_tambah_hanya_yang_sudah_ada(): void {
        $p = $this->produkUnik('BarangQtyJepitUnik', ['stock' => 2, 'price' => 50000]);
        $this->actingAs($this->pembeli())
            ->withSession(['cart' => [$p->id => 999]])
            ->get('/toko/checkout')->assertOk()->assertSee('Rp100.000');
        $this->assertSame(2, session('cart')[$p->id]);

        $habis = $this->produkUnik('BarangHabisUnik', ['stock' => 0]);
        $this->actingAs($this->pembeli())->withSession(['cart' => []])
            ->post('/toko/keranjang-ubah', ['product_id' => $habis->id, 'aksi' => 'tambah']);
        $this->assertEmpty(session('cart', []));
    }

    public function test_tamu_tidak_membuka_data_lama_dengan_nama_sesi(): void {
        $p = $this->produkUnik('ProdukLegacyRahasiaUnik');
        Order::create(['store_id' => $p->store_id, 'user_id' => null, 'product_id' => $p->id,
            'buyer_name' => 'NamaLegacyUnik', 'qty' => 1, 'final_price' => 100000,
            'source' => 'human', 'status' => 'done']);
        $this->post('/toko/akun', ['buyer_name' => 'NamaLegacyUnik']);
        $this->get('/toko/akun')->assertOk()->assertDontSee('ProdukLegacyRahasiaUnik');
        $this->get('/toko/notifikasi')->assertOk()->assertDontSee('ProdukLegacyRahasiaUnik');
    }

    public function test_nomor_profil_dinormalisasi_dan_tidak_boleh_ganda(): void {
        $lain = User::create(['name' => 'Lain', 'email' => 'lain-audit@contoh.id',
            'phone' => '081200001111', 'password' => Hash::make('rahasia123'), 'role' => 'buyer']);
        $this->actingAs($this->pembeli())->post('/toko/akun/profil', [
            'name' => 'Rani', 'phone' => '+62 812-9999-8888', 'city' => 'Semarang', 'address' => 'Jl. Uji',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('081299998888', $this->pembeli()->fresh()->phone);
        $this->actingAs($this->pembeli())->post('/toko/akun/profil', [
            'name' => 'Rani', 'phone' => $lain->phone, 'city' => 'Semarang', 'address' => 'Jl. Uji',
        ])->assertSessionHasErrors('phone');
        $this->assertSame('081299998888', $this->pembeli()->fresh()->phone);
    }

    public function test_masuk_identitas_bukan_nomor_tidak_menunjuk_akun_tanpa_nomor(): void {
        User::create(['name' => 'Tanpa Nomor', 'email' => 'tanpa-nomor@contoh.id',
            'phone' => null, 'password' => Hash::make('rahasia123'), 'role' => 'buyer']);
        $this->post('/toko/masuk', ['identitas' => '---', 'password' => 'rahasia123'])
            ->assertSessionHasErrors('identitas');
        $this->assertGuest();
    }

    public function test_batal_via_asisten_mengembalikan_stok_dan_terjual_sekali(): void {
        $runner = $this->runner();
        $stokAwal = $runner->stock; $terjualAwal = $runner->sold_count;
        $order = Order::create(['store_id' => $runner->store_id, 'user_id' => $this->pembeli()->id,
            'product_id' => $runner->id, 'buyer_name' => 'Rani', 'qty' => 2,
            'final_price' => $runner->price * 2, 'source' => 'human', 'status' => 'created']);
        $runner->decrement('stock', 2); $runner->increment('sold_count', 2);
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'batalkan pesanan #' . $order->id]);
        $this->actingAs($this->pembeli())->post('/toko/asisten/izin', ['keputusan' => 'setuju']);
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame($stokAwal, $runner->fresh()->stock);
        $this->assertSame($terjualAwal, $runner->fresh()->sold_count);
    }
}
