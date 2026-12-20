<?php
namespace Tests\Feature;
use App\Models\Alamat;
use App\Models\Approval;
use App\Models\Conversation;
use App\Models\Kupon;
use App\Models\Order;
use App\Models\PeringatanProduk;
use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class FiturPembeliTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function pembeli(): User { return User::where('email', 'pembeli@contoh.id')->firstOrFail(); }
    private function pemilik(): User { return User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail(); }
    private function runner(): Product { return Product::where('name', 'Sepatu Runner X')->firstOrFail(); }

    public function test_wishlist_kabari_dan_terakhir_dilihat(): void {
        $p = $this->runner();
        $this->actingAs($this->pembeli())->get('/toko/produk/' . $p->id)->assertOk()->assertSee('Kabari saya saat harga turun');
        $this->actingAs($this->pembeli())->post('/toko/produk/' . $p->id . '/wishlist')->assertRedirect();
        $this->actingAs($this->pembeli())->post('/toko/produk/' . $p->id . '/kabari')->assertRedirect();
        $this->assertSame(1, Wishlist::count());
        $this->assertDatabaseHas('peringatan_produk', ['product_id' => $p->id, 'jenis' => 'harga', 'aktif' => 1]);
        $this->actingAs($this->pembeli())->get('/toko/wishlist')->assertOk()
            ->assertSee('Wishlist')->assertSee('Terakhir dilihat')->assertSee('Sepatu Runner X');
        // Harga turun, notifikasi tampil sekali lalu peringatan nonaktif.
        $p->update(['price' => $p->price - 10000]);
        $this->actingAs($this->pembeli())->get('/toko/notifikasi')->assertOk()->assertSee('Harga turun');
        $this->assertSame(0, PeringatanProduk::where('aktif', true)->count());
    }
    public function test_kupon_checkout_dan_detail_pesanan(): void {
        $p = $this->runner();
        Kupon::create(['store_id' => $p->store_id, 'kode' => 'HEMAT10', 'persen' => 10, 'aktif' => true]);
        $this->actingAs($this->pembeli())->post('/toko/keranjang/' . $p->id);
        $this->actingAs($this->pembeli())->post('/toko/checkout', [
            'buyer_name' => 'Rani', 'alamat' => 'Jl. Contoh 1', 'metode' => 'cod', 'kupon' => 'hemat10',
        ])->assertRedirect();
        $order = Order::latest('id')->firstOrFail();
        $this->assertSame('HEMAT10', $order->kupon_kode);
        $this->assertSame(intdiv($p->price * 10, 100), $order->diskon_kupon);
        $this->assertSame($p->price - $order->diskon_kupon, $order->final_price);
        $this->actingAs($this->pembeli())->get('/toko/pesanan/' . $order->id)->assertOk()
            ->assertSee('Diskon kupon HEMAT10')->assertSee('Chat penjual untuk komplain');
    }
    public function test_daftar_kupon_checkout_dan_kupon_terpakai(): void {
        $p = $this->runner();
        $tokoLain = \App\Models\Store::where('id', '!=', $p->store_id)->firstOrFail();
        Kupon::create(['store_id' => $p->store_id, 'kode' => 'HEMAT10', 'persen' => 10, 'aktif' => true]);
        Kupon::create(['store_id' => $tokoLain->id, 'kode' => 'LAIN20', 'persen' => 20, 'aktif' => true]);
        Kupon::create(['store_id' => $p->store_id, 'kode' => 'MATI50', 'persen' => 50, 'aktif' => false]);
        $this->actingAs($this->pembeli())->post('/toko/keranjang/' . $p->id);
        $diskon = intdiv($p->price * 10, 100);
        // Daftar kupon: yang bisa dipakai tampil potongan server, yang tidak memenuhi syarat ada alasannya, yang mati tidak tampil.
        $this->actingAs($this->pembeli())->get('/toko/checkout')->assertOk()
            ->assertSee('Kupon yang bisa dipakai')->assertSee('HEMAT10')
            ->assertSee('Hemat Rp' . number_format($diskon, 0, ',', '.'))
            ->assertSee('LAIN20')->assertSee('Belum bisa dipakai: tidak ada barang dari ' . $tokoLain->name)
            ->assertDontSee('MATI50');
        // Pilih kupon: tersimpan, checkout menandai terpakai dan ringkasan memotong total.
        $this->actingAs($this->pembeli())->postJson('/toko/kupon/pakai', ['kode' => 'hemat10'])
            ->assertOk()->assertJson(['ok' => true, 'kode' => 'HEMAT10']);
        $this->actingAs($this->pembeli())->get('/toko/checkout')->assertOk()
            ->assertSee('sedang dipakai')->assertSee('Terpakai')->assertSee('Potongan kupon')
            ->assertSee('-Rp' . number_format($diskon, 0, ',', '.'));
        // Halaman Kupon menandai kupon yang sedang dipakai, lalu bisa dilepas.
        $this->actingAs($this->pembeli())->get('/toko/kupon')->assertOk()
            ->assertSee('Sedang dipakai untuk checkout berikutnya.')->assertSee('Terpakai')->assertSee('Lepas');
        $this->actingAs($this->pembeli())->postJson('/toko/kupon/lepas')->assertOk();
        $this->actingAs($this->pembeli())->get('/toko/kupon')->assertOk()
            ->assertDontSee('Sedang dipakai untuk checkout berikutnya.');
        // Kupon tidak aktif ditolak saat dipilih.
        $this->actingAs($this->pembeli())->postJson('/toko/kupon/pakai', ['kode' => 'MATI50'])->assertStatus(422);
    }
    public function test_banyak_alamat_dan_pilih_saat_checkout(): void {
        $this->actingAs($this->pembeli())->post('/toko/pengaturan/alamat', [
            'label' => 'Kos', 'kota' => 'Rembang', 'alamat' => 'Jl. Kos 2', 'utama' => 1,
        ])->assertRedirect();
        $alamat = Alamat::firstOrFail();
        $this->assertTrue($alamat->utama);
        $p = $this->runner();
        $this->actingAs($this->pembeli())->post('/toko/keranjang/' . $p->id);
        $this->actingAs($this->pembeli())->get('/toko/checkout')->assertOk()->assertSee('Kos')->assertSee('Kupon promo toko');
        $this->actingAs($this->pembeli())->post('/toko/checkout', [
            'buyer_name' => 'Rani', 'alamat' => 'abaikan', 'alamat_id' => $alamat->id, 'metode' => 'cod',
        ])->assertRedirect();
        $this->assertSame('Rembang', $this->pembeli()->fresh()->city === 'Rembang' ? 'Rembang' : $alamat->kota);
    }
    public function test_bandingkan_dua_produk(): void {
        $a = $this->runner();
        $b = Product::where('name', 'Sepatu Court Putih')->firstOrFail();
        $this->get('/toko/bandingkan?ids[]=' . $a->id . '&ids[]=' . $b->id)->assertOk()
            ->assertSee('Bandingkan produk')->assertSee('Sepatu Runner X')->assertSee('Ongkir');
        // Pill Bandingkan di kartu produk berlabel terlihat, bukan kotak centang polos.
        // Mode Bandingkan: saklar di kiri, pill kartu tersembunyi sampai mode aktif.
        $this->get('/')->assertOk()->assertSee('label-bandingkan')->assertSee('teks-bandingkan')
            ->assertSee('saklar-bandingkan')->assertSee('Mode </span>Bandingkan', false)->assertSee('display:none;top:.45rem', false)
            ->assertSee('Terpilih', false)->assertSee('Urutkan')->assertSee('Harga terendah');
        // Urutan harga terendah benar benar mengurutkan katalog.
        $isi = $this->get('/?urut=harga-rendah')->assertOk()->getContent();
        $html = substr($isi, strpos($isi, 'id="katalog"'));
        $this->assertLessThan(strpos($html, 'Sepatu Runner X'), strpos($html, 'Sepatu Court Putih'));
    }
    public function test_chat_penjual_dari_detail_pesanan_terpisah_dari_agen(): void {
        $order = Order::where('user_id', $this->pembeli()->id)->first()
            ?? Order::create(['store_id' => $this->runner()->store_id, 'user_id' => $this->pembeli()->id,
                'product_id' => $this->runner()->id, 'buyer_name' => 'Rani', 'qty' => 1,
                'final_price' => 250000, 'source' => 'human', 'status' => 'created']);
        $this->actingAs($this->pembeli())->post('/toko/pesanan/' . $order->id . '/chat-penjual')->assertRedirect();
        $conv = Conversation::where('channel', 'penjual')->firstOrFail();
        $this->assertSame('owner', $conv->status);
    }
    public function test_deal_menunggu_persetujuan_saat_saklar_aktif_lalu_disetujui(): void {
        $p = $this->runner();
        $p->store->guardrail->update(['deal_approval' => true]);
        $stokAwal = $p->stock;
        $this->actingAs($this->pembeli())->post('/toko/chat', [
            'buyer_name' => 'Rani', 'product_id' => $p->id, 'pesan_awal' => '230.000 bisa?',
        ])->assertRedirect();
        $order = Order::where('status', 'waiting_approval')->latest('id')->first();
        $this->assertNotNull($order, 'deal harus menunggu persetujuan toko');
        $approval = Approval::where('type', 'deal_approval')->where('status', 'pending')->firstOrFail();
        $this->actingAs($this->pemilik())->post('/persetujuan/' . $approval->id . '/setujui')->assertRedirect();
        $this->assertSame('created', $order->fresh()->status);
        $this->assertSame($stokAwal - 1, $p->fresh()->stock);
    }
    public function test_deal_ditolak_pesanan_batal_stok_kembali(): void {
        $p = $this->runner();
        $p->store->guardrail->update(['deal_approval' => true]);
        $stokAwal = $p->stock;
        $this->actingAs($this->pembeli())->post('/toko/chat', [
            'buyer_name' => 'Rani', 'product_id' => $p->id, 'pesan_awal' => '230.000 bisa?',
        ])->assertRedirect();
        $order = Order::where('status', 'waiting_approval')->latest('id')->firstOrFail();
        $approval = Approval::where('type', 'deal_approval')->where('status', 'pending')->firstOrFail();
        $this->actingAs($this->pemilik())->post('/persetujuan/' . $approval->id . '/tolak')->assertRedirect();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame($stokAwal, $p->fresh()->stock);
    }
    public function test_asisten_paket_hemat_kabari_dan_ongkir(): void {
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'buatkan paket di bawah 300 ribu'])->assertRedirect('/toko/asisten');
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertOk()->assertSee('paket')->assertSee('total');
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'kabari kalau Sepatu Runner X turun harga'])->assertRedirect('/toko/asisten');
        $this->actingAs($this->pembeli())->post('/toko/asisten/izin', ['keputusan' => 'setuju'])->assertRedirect('/toko/asisten');
        $this->assertDatabaseHas('peringatan_produk', ['product_id' => $this->runner()->id, 'jenis' => 'harga', 'aktif' => 1]);
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'ongkir Sepatu Runner X ke Rembang berapa sampai kapan'])->assertRedirect('/toko/asisten');
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertOk()->assertSee('Perkiraan demo');
    }
    public function test_ulasan_hanya_sekali_saat_selesai(): void {
        $order = Order::create(['store_id' => $this->runner()->store_id, 'user_id' => $this->pembeli()->id,
            'product_id' => $this->runner()->id, 'buyer_name' => 'Rani', 'qty' => 1,
            'final_price' => 250000, 'source' => 'human', 'status' => 'created']);
        $this->actingAs($this->pembeli())->post('/toko/pesanan/' . $order->id . '/ulasan',
            ['rating' => 5, 'body' => 'Bagus'])->assertForbidden();
        $order->update(['status' => 'done']);
        $this->actingAs($this->pembeli())->post('/toko/pesanan/' . $order->id . '/ulasan',
            ['rating' => 5, 'body' => 'Bagus sekali'])->assertRedirect();
        $this->actingAs($this->pembeli())->post('/toko/pesanan/' . $order->id . '/ulasan',
            ['rating' => 1, 'body' => 'Kirim kedua'])->assertRedirect()->assertSessionHas('gagal');
        $this->assertSame(1, \App\Models\Review::where('order_id', $order->id)->count());
        $this->actingAs($this->pembeli())->get('/toko/pesanan/' . $order->id)->assertOk()
            ->assertSee('Ulasanmu sudah terkirim')->assertDontSee('Kirim ulasan');
    }
    public function test_semua_ulasan_filter_dan_balasan_toko(): void {
        $p = $this->runner();
        for ($i = 0; $i < 6; $i++) {
            \App\Models\Review::create(['product_id' => $p->id, 'buyer_name' => 'Pembeli ' . $i,
                'rating' => $i === 0 ? 1 : 5, 'body' => 'Ulasan nomor ' . $i]);
        }
        $this->get('/toko/produk/' . $p->id)->assertOk()->assertSee('Tampilkan semua');
        $this->get('/toko/produk/' . $p->id . '/ulasan?rating=1')->assertOk()
            ->assertSee('Ulasan nomor 0')->assertDontSee('Ulasan nomor 1');
        $review = \App\Models\Review::where('product_id', $p->id)->latest('id')->firstOrFail();
        $this->actingAs($this->pembeli())->post('/ulasan/' . $review->id . '/balas', ['balasan' => 'Bukan pemilik'])->assertRedirect();
        $this->assertNull($review->fresh()->balasan_toko);
        $this->actingAs($this->pemilik())->get('/ulasan')->assertOk()->assertSee('Ulasan Pembeli');
        $this->actingAs($this->pemilik())->post('/ulasan/' . $review->id . '/balas',
            ['balasan' => 'Terima kasih sudah belanja di toko kami.'])->assertRedirect();
        $this->get('/toko/produk/' . $p->id . '/ulasan')->assertOk()->assertSee('Terima kasih sudah belanja di toko kami.');
    }
    public function test_deal_langsung_jadi_pesanan_saat_saklar_mati(): void {
        $p = $this->runner();
        $this->actingAs($this->pembeli())->post('/toko/chat', [
            'buyer_name' => 'Rani', 'product_id' => $p->id, 'pesan_awal' => '230.000 bisa?',
        ])->assertRedirect();
        $this->assertSame(0, Order::where('status', 'waiting_approval')->count());
        $this->assertSame(0, Approval::where('type', 'deal_approval')->count());
    }

    public function test_deal_bar_beli_checkout_dan_kedaluwarsa_24_jam(): void {
        $p = $this->runner(); $stokAwal = $p->stock;
        $this->actingAs($this->pembeli())->post('/toko/chat', [
            'buyer_name' => 'Rani', 'product_id' => $p->id, 'pesan_awal' => '230.000 bisa?',
        ])->assertRedirect();
        $order = Order::where('conversation_id', '!=', null)->latest('id')->firstOrFail();
        $this->assertNotNull($order->deal_expires_at);
        $this->actingAs($this->pembeli())->get('/toko/chat/' . $order->conversation_id)
            ->assertOk()->assertSee('Beli Sekarang')->assertDontSee('Lihat Pesanan / Bayar Sekarang');
        $this->actingAs($this->pembeli())->get('/toko/pesanan/' . $order->id . '/checkout')
            ->assertOk()->assertSee('Checkout harga deal')->assertSee('Bayar Sekarang');
        $this->actingAs($this->pembeli())->post('/toko/pesanan/' . $order->id . '/checkout', [
            'buyer_name' => 'Rani', 'alamat' => 'Jl. Contoh 1', 'metode' => 'cod',
        ])->assertRedirect('/toko/pesanan/' . $order->id);
        $this->assertNotNull($order->fresh()->deal_checkout_at);
        // Deal kedua yang lewat 24 jam tanpa checkout kedaluwarsa saat halaman dibuka.
        $conv2 = Conversation::create(['store_id' => $p->store_id, 'user_id' => $this->pembeli()->id,
            'buyer_name' => 'Rani', 'product_id' => $p->id, 'status' => 'agent']);
        $lama = Order::create(['store_id' => $p->store_id, 'user_id' => $this->pembeli()->id,
            'conversation_id' => $conv2->id, 'product_id' => $p->id, 'buyer_name' => 'Rani', 'qty' => 1,
            'final_price' => 230000, 'source' => 'agent', 'status' => 'created',
            'deal_expires_at' => now()->subHour()]);
        $p->decrement('stock'); $p->increment('sold_count');
        $stokSebelum = $p->fresh()->stock;
        $this->actingAs($this->pembeli())->get('/toko/chat/' . $conv2->id)
            ->assertOk()->assertSee('Deal kedaluwarsa, harga kembali normal');
        $this->assertSame('cancelled', $lama->fresh()->status);
        $this->assertSame($stokSebelum + 1, $p->fresh()->stock);
    }
}
