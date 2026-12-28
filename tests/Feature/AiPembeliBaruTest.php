<?php
namespace Tests\Feature;
use App\Models\Conversation;
use App\Models\Kupon;
use App\Models\Order;
use App\Models\PeringatanProduk;
use App\Models\Product;
use App\Models\Review;
use App\Models\Store;
use App\Models\User;
use App\Models\Wishlist;
use App\Services\Asisten\AsistenToko;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Delapan kemampuan AI pembeli lanjutan, angka server dan pagar izin. */
class AiPembeliBaruTest extends TestCase {
    use RefreshDatabase;
    private User $pembeli;
    protected function setUp(): void {
        parent::setUp();
        $this->seed();
        config(['services.gemini.key' => '']);
        $this->pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->actingAs($this->pembeli);
    }
    private function asisten(): AsistenToko {
        $a = new AsistenToko();
        $a->izinDisetujui = true;
        return $a;
    }

    public function test_nego_pintar_menyusun_tawaran_dan_memulai_chat_agen(): void {
        Store::query()->update(['agent_open_time' => '00:00:00', 'agent_close_time' => '23:59:00']);
        $runner = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $hasil = $this->asisten()->jawabPembeli('nego pintar Sepatu Runner X anggaran 200 ribu');
        $this->assertStringContainsString('Tawaran wajar', $hasil['teks']);
        $this->assertStringContainsString('Rp200.000', $hasil['teks']);
        $this->assertStringNotContainsString('harga lantai Rp', $hasil['teks']);
        $conv = Conversation::where('user_id', $this->pembeli->id)->where('product_id', $runner->id)->latest()->first();
        $this->assertNotNull($conv);
        $this->assertDatabaseHas('messages', ['conversation_id' => $conv->id, 'sender' => 'buyer']);
        $this->assertStringContainsString('/toko/chat/' . $conv->id, $hasil['teks']);
        // Harga pas ditolak jujur, tidak dibuatkan chat nego.
        $pas = $this->asisten()->jawabPembeli('nego pintar Sepatu Skate Corduroy anggaran 50 ribu');
        $this->assertStringContainsString('harganya pas', $pas['teks']);
    }

    public function test_pantau_wishlist_harga_turun_dan_stok_kembali_ke_notifikasi(): void {
        $runner = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $court = Product::where('name', 'Sepatu Court Putih')->firstOrFail();
        $court->update(['stock' => 0]);
        Wishlist::create(['user_id' => $this->pembeli->id, 'product_id' => $runner->id]);
        Wishlist::create(['user_id' => $this->pembeli->id, 'product_id' => $court->id]);
        $hasil = $this->asisten()->jawabPembeli('pantau wishlistku');
        $this->assertStringContainsString('2 produk wishlistmu saya pantau', $hasil['teks']);
        $this->assertSame(4, PeringatanProduk::where('user_id', $this->pembeli->id)->where('aktif', true)->count());
        // Stok yang masih ada tidak memicu kabar stok kembali palsu.
        $this->get('/toko/notifikasi')->assertOk()->assertDontSee('Stok kembali: Sepatu Runner X');
        $runner->update(['price' => 220000]);
        $court->update(['stock' => 5]);
        $this->get('/toko/notifikasi')->assertOk()
            ->assertSee('Harga turun melewati targetmu: Sepatu Runner X')
            ->assertSee('Stok kembali: Sepatu Court Putih');
    }

    public function test_paket_hemat_lintas_toko_dalam_anggaran(): void {
        $hasil = $this->asisten()->jawabPembeli('paket hemat lintas toko di bawah 300 ribu');
        $this->assertStringContainsString('lintas', $hasil['teks']);
        $this->assertGreaterThanOrEqual(2, $hasil['produk']->count());
        $this->assertGreaterThanOrEqual(2, $hasil['produk']->pluck('store_id')->unique()->count());
        $this->assertLessThanOrEqual(300000, $hasil['produk']->sum('price'));
    }

    public function test_bandingkan_ringkasan_ulasan_asli(): void {
        $runner = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $trail = Product::where('name', 'Sepatu Trail Pro')->firstOrFail();
        Review::whereIn('product_id', [$runner->id, $trail->id])->delete();
        Review::create(['product_id' => $runner->id, 'buyer_name' => 'Uji', 'rating' => 5, 'body' => 'Solnya empuk sekali']);
        Review::create(['product_id' => $runner->id, 'buyer_name' => 'Uji', 'rating' => 2, 'body' => 'Ukurannya sempit']);
        Review::create(['product_id' => $trail->id, 'buyer_name' => 'Uji', 'rating' => 4, 'body' => 'Gripnya mantap']);
        $hasil = $this->asisten()->jawabPembeli('bandingkan ulasan Sepatu Runner X dan Sepatu Trail Pro');
        $this->assertStringContainsString('Solnya empuk sekali', $hasil['teks']);
        $this->assertStringContainsString('Ukurannya sempit', $hasil['teks']);
        $this->assertStringContainsString('Gripnya mantap', $hasil['teks']);
        $this->assertStringContainsString('belum ada ulasan negatif tercatat', $hasil['teks']);
    }

    public function test_ingatkan_beli_ulang_dan_siapkan_keranjang(): void {
        $toko = Store::firstOrFail();
        $sabun = Product::create(['store_id' => $toko->id, 'name' => 'Sabun Mandi Cair', 'description' => 'Sabun refill 500 ml',
            'price' => 35000, 'stock' => 10, 'negotiable' => false, 'is_active' => true]);
        $orderSabun = Order::create(['store_id' => $toko->id, 'user_id' => $this->pembeli->id, 'product_id' => $sabun->id,
            'buyer_name' => $this->pembeli->name, 'qty' => 1, 'final_price' => 35000, 'source' => 'human',
            'status' => 'done']);
        $orderSabun->forceFill(['created_at' => now()->subDays(30), 'updated_at' => now()->subDays(30)])->save();
        $hasil = $this->asisten()->jawabPembeli('ingatkan beli ulang');
        $this->assertStringContainsString('Sabun Mandi Cair', $hasil['teks']);
        $this->assertTrue((bool) ($this->pembeli->fresh()->preferences['pengingat_beli_ulang'] ?? false));
        $this->get('/toko/notifikasi')->assertOk()->assertSee('Waktunya beli ulang: Sabun Mandi Cair');
        $siap = $this->asisten()->jawabPembeli('siapkan beli ulang ke keranjang');
        $this->assertStringContainsString('sudah saya siapkan di keranjangmu', $siap['teks']);
        $this->assertSame(1, session('cart')[$sabun->id] ?? 0);
    }

    public function test_cari_dari_foto_warna_jenis_batas_jujur(): void {
        $hasil = $this->asisten()->jawabPembeli('cari dari foto sepatu warna putih');
        $this->assertStringContainsString('Sepatu Court Putih', $hasil['teks']);
        $this->assertStringContainsString('bukan pengenalan gambar AI', $hasil['teks']);
        // Pencarian beranda token warna dan jenis ikut cocok.
        $this->get('/?q=sepatu+putih')->assertOk()->assertSee('Sepatu Court Putih');
    }

    public function test_tanya_jawab_pesanan_data_asli_milik_sendiri(): void {
        Order::where('user_id', $this->pembeli->id)->delete();
        $runner = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $order = Order::create(['store_id' => $runner->store_id, 'user_id' => $this->pembeli->id,
            'product_id' => $runner->id, 'buyer_name' => $this->pembeli->name, 'qty' => 1,
            'final_price' => 230000, 'source' => 'agent', 'status' => 'shipped']);
        $hasil = $this->asisten()->jawabPembeli('di mana pesananku, kapan sampai?');
        $this->assertStringContainsString('Pesanan #' . $order->id, $hasil['teks']);
        $this->assertStringContainsString('Dikirim', $hasil['teks']);
        $this->assertStringContainsString('simulasi demo', $hasil['teks']);
        $lain = $this->asisten()->jawabPembeli('pesanan #999999 gimana?');
        $this->assertStringContainsString('tidak ketemu di akunmu', $lain['teks']);
    }

    public function test_mode_hemat_target_kupon_dan_nego_terbukti(): void {
        Order::where('user_id', $this->pembeli->id)->delete();
        $runner = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        Order::create(['store_id' => $runner->store_id, 'user_id' => $this->pembeli->id,
            'product_id' => $runner->id, 'buyer_name' => $this->pembeli->name, 'qty' => 1,
            'final_price' => 200000, 'source' => 'agent', 'status' => 'done']);
        Kupon::create(['store_id' => $runner->store_id, 'kode' => 'HEMATUJI', 'persen' => 15,
            'aktif' => true, 'min_belanja' => 100000]);
        $hasil = $this->asisten()->jawabPembeli('mode hemat target 100 ribu bulan ini');
        $this->assertStringContainsString('targetmu bulan ini Rp100.000', $hasil['teks']);
        $this->assertStringContainsString('sudah hemat Rp50.000', $hasil['teks']);
        $this->assertStringContainsString('HEMATUJI', $hasil['teks']);
        $this->assertStringContainsString('pernah hemat rata rata Rp50.000', $hasil['teks']);
        $this->assertSame(100000, $this->pembeli->fresh()->preferences['target_hemat_bulan'] ?? null);
    }

    public function test_izin_baru_ditegakkan_server_dan_minta_persetujuan(): void {
        // Saklar mode hemat mati ditolak sopan lewat HTTP.
        $pref = array_merge($this->pembeli->preferences ?? [], ['ai_mode_hemat' => false]);
        $this->pembeli->update(['preferences' => $pref]);
        $this->post('/toko/asisten', ['pesan' => 'mode hemat target 100 ribu bulan ini'])->assertRedirect('/toko/asisten');
        $this->get('/toko/asisten')->assertSee('Mode hemat dan target hemat');
        $this->assertArrayNotHasKey('target_hemat_bulan', $this->pembeli->fresh()->preferences ?? []);
        // Nego pintar mengubah data: mode tertentu minta Setuju dulu, belum ada chat.
        $this->post('/toko/asisten', ['pesan' => 'nego pintar Sepatu Runner X anggaran 200 ribu'])->assertRedirect('/toko/asisten');
        $this->assertSame(0, Conversation::where('user_id', $this->pembeli->id)->count());
        $this->get('/toko/asisten')->assertSee('Asisten meminta izinmu');
        // Halaman izin memuat saklar baru.
        $this->get('/toko/pengaturan/izin-ai')->assertOk()
            ->assertSee('Mode hemat dan target hemat')
            ->assertSee('Mengingatkan dan menyiapkan beli ulang')
            ->assertSee('Mencari dari warna dan jenis foto');
    }
}
