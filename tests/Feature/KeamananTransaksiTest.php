<?php
namespace Tests\Feature;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KeamananTransaksiTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }

    private function pembeliLain(string $nama = 'Rani'): User {
        return User::create(['name' => $nama, 'email' => 'lain' . uniqid() . '@contoh.id',
            'password' => Hash::make('password'), 'role' => 'buyer']);
    }

    public function test_chat_milik_orang_lain_403(): void {
        $pemilik = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $conv = Conversation::create(['store_id' => Store::first()->id, 'user_id' => $pemilik->id,
            'buyer_name' => 'Rani', 'status' => 'agent']);
        $this->actingAs($this->pembeliLain('Bima'));
        $this->get('/toko/chat/' . $conv->id)->assertForbidden();
        $this->post('/toko/chat/' . $conv->id . '/pesan', ['body' => 'halo'])->assertForbidden();
    }

    public function test_nama_sama_tidak_melihat_pesanan_akun_lain(): void {
        // Akun baru bernama persis Rani, sama dengan pembeli demo.
        $this->actingAs($this->pembeliLain('Rani'));
        $this->get('/toko/pesanan')->assertOk()->assertDontSee('Linimasa status pesanan', false);
        $this->get('/toko/akun')->assertOk()->assertSee('Rp0');
    }

    public function test_checkout_menambah_sold_count_dan_mengurangi_stok(): void {
        $this->actingAs(User::where('email', 'pembeli@contoh.id')->firstOrFail());
        $sepatu = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $stokAwal = $sepatu->stock; $terjualAwal = $sepatu->sold_count;
        $this->post('/toko/keranjang/' . $sepatu->id);
        $this->post('/toko/keranjang/' . $sepatu->id);
        $this->post('/toko/checkout', ['buyer_name' => 'Rani', 'alamat' => 'Jl. Uji 1',
            'tujuan' => 'semarang', 'metode' => 'cod'])->assertRedirect();
        $sepatu->refresh();
        $this->assertSame($stokAwal - 2, $sepatu->stock);
        $this->assertSame($terjualAwal + 2, $sepatu->sold_count);
    }

    public function test_produk_dan_toko_nonaktif_404_dan_chat_ditolak(): void {
        $this->actingAs(User::where('email', 'pembeli@contoh.id')->firstOrFail());
        $produk = Product::firstOrFail();
        $produk->update(['is_active' => false]);
        $this->get('/toko/produk/' . $produk->id)->assertNotFound();
        $this->post('/toko/chat', ['buyer_name' => 'Rani', 'product_id' => $produk->id])->assertNotFound();
        $toko = Store::firstOrFail();
        $toko->update(['is_active' => false]);
        $this->get('/toko/' . $toko->slug)->assertNotFound();
        $produkTokoMati = Product::where('store_id', $toko->id)->where('is_active', true)->first();
        if ($produkTokoMati) $this->get('/toko/produk/' . $produkTokoMati->id)->assertNotFound();
    }

    public function test_service_worker_memakai_allsettled(): void {
        $sw = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString('Promise.allSettled', $sw);
        $this->assertStringNotContainsString('addAll', $sw);
    }

    public function test_panduan_dan_info_hanya_tampil_bila_diaktifkan_pemilik(): void {
        $produk = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $this->get('/toko/produk/' . $produk->id)->assertOk()
            ->assertSee('Detail Produk')->assertSee('Panduan')->assertSee('Info Penting')
            ->assertSee('Panduan ukuran')->assertSee('Syarat dan ketentuan garansi');
        $produk->update(['panduan' => null, 'info_penting' => null]);
        $this->get('/toko/produk/' . $produk->id)->assertOk()
            ->assertDontSee('Panduan ukuran')->assertDontSee('data-tab="panduan"', false);
    }
}
