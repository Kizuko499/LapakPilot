<?php
namespace Tests\Feature;
use App\Models\Kupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class RedeemKuponTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function pembeli(): User { return User::where('email', 'pembeli@contoh.id')->firstOrFail(); }
    private function runner(): Product { return Product::where('name', 'Sepatu Runner X')->firstOrFail(); }

    public function test_redeem_di_halaman_kupon_dan_checkout_terpakai_banner_lepas(): void {
        $p = $this->runner();
        $k = Kupon::create(['store_id' => $p->store_id, 'kode' => 'REDEEM10', 'persen' => 10, 'aktif' => true,
            'min_belanja' => 100000, 'berlaku_sampai' => now()->addDays(2)]);
        $this->get('/toko/kupon')->assertOk()->assertSee('Masuk untuk redeem kupon');
        $this->post('/toko/kupon/redeem', ['kode' => 'REDEEM10'])->assertRedirect('/toko/masuk');
        $this->actingAs($this->pembeli())->get('/toko/kupon')->assertOk()
            ->assertSee('Punya kode kupon?')->assertSee('Redeem')->assertSee('min. belanja Rp100.000');
        $this->actingAs($this->pembeli())->post('/toko/keranjang/' . $p->id);
        $diskon = intdiv($p->price * 10, 100);
        $this->actingAs($this->pembeli())->postJson('/toko/kupon/redeem', ['kode' => ' redeem10 ', 'asal' => 'checkout'])
            ->assertOk()->assertJson(['ok' => true, 'kode' => 'REDEEM10', 'kupon_id' => $k->id, 'diskon' => $diskon]);
        $this->assertSame($k->id, session('kupon_pilihan_id'));
        $this->actingAs($this->pembeli())->get('/toko/checkout')->assertOk()
            ->assertSee('Kupon <span id="kupon-terpakai-kode">REDEEM10</span> sedang dipakai', false)
            ->assertSee('id="kupon-redeem"', false)->assertSee('Lepas');
        $this->actingAs($this->pembeli())->get('/toko/kupon')->assertOk()
            ->assertSee('sedang dipakai')->assertSee('Lepas');
        $this->actingAs($this->pembeli())->postJson('/toko/kupon/lepas')->assertOk();
        $this->assertNull(session('kupon_pilihan'));
        $this->assertNull(session('kupon_pilihan_id'));
        // Redeem dari halaman Kupon tetap di halaman itu dan banner tampil.
        $this->actingAs($this->pembeli())->post('/toko/kupon/redeem', ['kode' => 'REDEEM10', 'asal' => 'kupon'])
            ->assertRedirect('/toko/kupon')->assertSessionHas('sukses');
    }

    public function test_redeem_salah_kedaluwarsa_dan_belum_memenuhi_syarat_jujur(): void {
        $p = $this->runner();
        $tokoLain = Store::where('id', '!=', $p->store_id)->firstOrFail();
        Kupon::create(['store_id' => $p->store_id, 'kode' => 'LALU10', 'persen' => 10, 'aktif' => true,
            'berlaku_sampai' => now()->subHour()]);
        Kupon::create(['store_id' => $p->store_id, 'kode' => 'BESAR20', 'persen' => 20, 'aktif' => true,
            'min_belanja' => $p->price + 50000]);
        Kupon::create(['store_id' => $tokoLain->id, 'kode' => 'LAIN15', 'persen' => 15, 'aktif' => true]);
        $this->actingAs($this->pembeli())->post('/toko/keranjang/' . $p->id);
        $this->actingAs($this->pembeli())->postJson('/toko/kupon/redeem', ['kode' => 'NGACO99'])
            ->assertStatus(422)->assertJsonPath('pesan', 'Kode kupon NGACO99 tidak ditemukan. Periksa lagi tulisannya ya.');
        $this->actingAs($this->pembeli())->postJson('/toko/kupon/redeem', ['kode' => 'LALU10'])
            ->assertStatus(422)->assertJsonFragment(['ok' => false]);
        $this->assertStringContainsString('sudah kedaluwarsa', session('gagal') ?? json_encode($this->actingAs($this->pembeli())->postJson('/toko/kupon/redeem', ['kode' => 'LALU10'])->json()));
        $r = $this->actingAs($this->pembeli())->postJson('/toko/kupon/redeem', ['kode' => 'BESAR20'])->assertStatus(422);
        $this->assertStringContainsString('belum memenuhi syarat', $r->json('pesan'));
        $this->assertStringContainsString('kurang Rp50.000', $r->json('pesan'));
        $r = $this->actingAs($this->pembeli())->postJson('/toko/kupon/redeem', ['kode' => 'LAIN15'])->assertStatus(422);
        $this->assertStringContainsString($tokoLain->name, $r->json('pesan'));
        $this->assertNull(session('kupon_pilihan'));
        // Checkout manual juga menolak kupon kedaluwarsa dan belum memenuhi syarat, tanpa pesanan baru.
        $jumlah = Order::count();
        $this->actingAs($this->pembeli())->post('/toko/checkout', ['buyer_name' => 'Rani', 'alamat' => 'Jl. Contoh 1',
            'metode' => 'cod', 'kupon' => 'LALU10'])->assertSessionHas('gagal');
        $this->actingAs($this->pembeli())->post('/toko/checkout', ['buyer_name' => 'Rani', 'alamat' => 'Jl. Contoh 1',
            'metode' => 'cod', 'kupon' => 'BESAR20'])->assertSessionHas('gagal');
        $this->assertSame($jumlah, Order::count());
    }
}
