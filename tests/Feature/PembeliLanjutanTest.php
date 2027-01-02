<?php
namespace Tests\Feature;
use App\Models\Conversation;
use App\Models\Kupon;
use App\Models\Message;
use App\Models\NegoLanjutan;
use App\Models\Order;
use App\Models\PoinPenukaran;
use App\Models\Product;
use App\Models\Store;
use App\Models\TokoDiikuti;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PembeliLanjutanTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function pembeli(): User { return User::where('email', 'pembeli@contoh.id')->firstOrFail(); }
    private function pemilik(): User { return User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail(); }
    private function runner(): Product { return Product::where('name', 'Sepatu Runner X')->firstOrFail(); }

    public function test_lacak_pengiriman_estimasi_jujur_simulasi(): void {
        $o = Order::create(['store_id' => $this->runner()->store_id, 'user_id' => $this->pembeli()->id,
            'product_id' => $this->runner()->id, 'buyer_name' => 'Rani', 'qty' => 1,
            'final_price' => 200000, 'source' => 'human', 'status' => 'shipped', 'deal_checkout_at' => now()]);
        $this->actingAs($this->pembeli())->get('/toko/pesanan/' . $o->id)->assertOk()
            ->assertSee('Lacak pengiriman')->assertSee('Simulasi demo')
            ->assertSee('bukan pelacakan kurir sungguhan')->assertSee('Estimasi tiba')
            ->assertSee('Diserahkan ke pengiriman');
    }

    public function test_chat_penjual_dan_bandingkan_dan_bagikan_dari_detail_produk(): void {
        $p = $this->runner();
        $this->get('/toko/produk/' . $p->id)->assertOk()
            ->assertSee('Bagikan')->assertSee('data-bagikan', false)->assertSee('navigator.share', false)
            ->assertSee('Tautan tersalin', false)->assertSee('Bagikan ke teman kamu')->assertSee('WhatsApp')->assertSee('Telegram')->assertSee('Instagram')->assertSee('Facebook')->assertSee('Salin link')->assertSee('SMS')->assertSee('Email')->assertSee('Lainnya')->assertSee('og:title', false)
            ->assertSee('Rp' . number_format($p->price, 0, ',', '.'))
            ->assertSee('Bandingkan produk mirip')->assertSee('/toko/bandingkan?ids[]=' . $p->id, false)
            ->assertSee('Masuk untuk chat penjual');
        $this->actingAs($this->pembeli())->post('/toko/produk/' . $p->id . '/chat-penjual')->assertRedirect();
        $conv = Conversation::where('channel', 'penjual')->where('product_id', $p->id)->firstOrFail();
        $this->assertSame('owner', $conv->status);
        $this->get('/')->assertOk()->assertSee('data-bagikan', false)
            ->assertSee('document.body.appendChild(latar)', false)
            ->assertSee('preventScroll: true', false)
            ->assertSee('data-bagikan-versi="3"', false)
            ->assertSee('data-bagikan-seret', false)
            ->assertSee('tutupOtomatis(180)', false)
            ->assertSee('pointerdown', false)
            ->assertSee('lp-bagikan-petunjuk', false)
            ->assertSee("matchMedia('(min-width: 768px)')", false)
            ->assertSee('/sw.js?v=15', false);
        $htmlBeranda = $this->get('/')->getContent();
        $this->assertSame(1, substr_count($htmlBeranda, 'data-bagikan-latar'));
        $this->assertGreaterThan(strpos($htmlBeranda, '</main>'), strpos($htmlBeranda, 'data-bagikan-latar'));
    }

    public function test_ulasan_foto_unggah_validasi_dan_pratinjau(): void {
        Storage::fake('public');
        $o = Order::create(['store_id' => $this->runner()->store_id, 'user_id' => $this->pembeli()->id,
            'product_id' => $this->runner()->id, 'buyer_name' => 'Rani', 'qty' => 1,
            'final_price' => 200000, 'source' => 'human', 'status' => 'done']);
        $this->actingAs($this->pembeli())->get('/toko/pesanan/' . $o->id)->assertOk()
            ->assertSee('data-foto-ulasan', false)->assertSee('data-pratinjau-foto', false)
            ->assertSee('maksimal 2 MB');
        $this->actingAs($this->pembeli())->post('/toko/pesanan/' . $o->id . '/ulasan', [
            'rating' => 5, 'body' => 'Bagus', 'foto' => UploadedFile::fake()->create('jahat.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors('foto');
        $this->actingAs($this->pembeli())->post('/toko/pesanan/' . $o->id . '/ulasan', [
            'rating' => 5, 'body' => 'Bagus', 'foto' => UploadedFile::fake()->image('barang.jpg', 300, 300),
        ])->assertRedirect();
        $this->assertDatabaseHas('reviews', ['order_id' => $o->id]);
        $this->assertNotNull(\App\Models\Review::where('order_id', $o->id)->first()->foto);
    }

    public function test_ikuti_toko_kabar_produk_baru(): void {
        $store = $this->runner()->store;
        $this->actingAs($this->pembeli())->post('/toko/toko/' . $store->id . '/ikuti')->assertRedirect();
        $this->assertDatabaseHas('toko_diikuti', ['user_id' => $this->pembeli()->id, 'store_id' => $store->id]);
        $this->actingAs($this->pembeli())->get('/toko/' . $store->slug)->assertOk()
            ->assertSee('Mengikuti')->assertSee('pengikut')->assertSee('kabar produk baru di Notifikasi')
            ->assertSee('Agen AI aktif')->assertSee('Jam agen')->assertSee('Produk ' . $store->name)
            ->assertDontSee('Mengikuti toko ini ·');
        $this->actingAs($this->pembeli())->get('/semua-toko')->assertOk()
            ->assertSee('Mengikuti')->assertSee('Ikuti toko untuk kabar produk baru di Notifikasi.');
        // Produk baru sesudah mengikuti muncul di notifikasi promo.
        TokoDiikuti::where('user_id', $this->pembeli()->id)->update(['created_at' => now()->subDay()]);
        $this->pembeli()->update(['preferences' => array_merge($this->pembeli()->preferences ?? [], ['notif_promo' => true])]);
        Product::create(['store_id' => $store->id, 'name' => 'Sepatu Baru Diikuti', 'price' => 123000,
            'floor_price' => 100000, 'stock' => 5, 'negotiable' => true, 'is_active' => true]);
        $this->actingAs($this->pembeli()->fresh())->get('/toko/notifikasi')->assertOk()
            ->assertSee('Produk baru di ' . $store->name)->assertSee('Sepatu Baru Diikuti');
    }

    public function test_checkout_satu_halaman_bar_bayar_lengket(): void {
        $this->actingAs($this->pembeli())->post('/toko/keranjang/' . $this->runner()->id);
        $this->actingAs($this->pembeli())->get('/toko/checkout')->assertOk()
            ->assertSee('Checkout satu halaman')->assertSee('</span>Alamat</li>', false)
            ->assertSee('</span>Barang dan kupon</li>', false)->assertSee('</span>Pembayaran</li>', false)->assertSee('bar-aksi-bawah', false)->assertSee('Buat Pesanan');
    }

    public function test_nego_lanjutan_wajib_persetujuan_penjual_menu_sendiri(): void {
        $p = $this->runner();
        $conv = Conversation::create(['store_id' => $p->store_id, 'user_id' => $this->pembeli()->id,
            'product_id' => $p->id, 'buyer_name' => 'Rani', 'status' => 'agent']);
        Message::create(['conversation_id' => $conv->id, 'sender' => 'buyer', 'body' => '180.000 bisa?']);
        Message::create(['conversation_id' => $conv->id, 'sender' => 'agent', 'body' => 'Saya kasih 215.000',
            'meta' => ['decision' => 'counter', 'agent_price' => 215000]]);
        // Meta eskalasi berisi lantai tidak boleh jadi harga terakhir.
        Message::create(['conversation_id' => $conv->id, 'sender' => 'agent', 'body' => 'Eskalasi',
            'meta' => ['decision' => 'escalate', 'agent_price' => $p->floor_price]]);
        Order::create(['store_id' => $p->store_id, 'user_id' => $this->pembeli()->id, 'conversation_id' => $conv->id,
            'product_id' => $p->id, 'buyer_name' => 'Rani', 'qty' => 1, 'final_price' => 215000,
            'source' => 'agent', 'status' => 'cancelled']);
        $this->actingAs($this->pembeli())->get('/toko/nego-lanjutan')->assertOk()
            ->assertSee('Nego Lanjutan')->assertSee('Rp215.000')->assertSee('Ajukan lanjut nego')
            ->assertDontSee('Rp' . number_format($p->floor_price, 0, ',', '.'));
        $this->actingAs($this->pembeli())->post('/toko/nego-lanjutan/' . $conv->id . '/ajukan')
            ->assertRedirect('/toko/nego-lanjutan');
        $n = NegoLanjutan::firstOrFail();
        $this->assertSame('pending', $n->status);
        $this->assertSame(215000, $n->harga_terakhir);
        // Selama pending agen tidak membuka nego.
        $this->actingAs($this->pembeli())->post('/toko/chat/' . $conv->id . '/pesan', ['body' => '200.000 deal'])
            ->assertRedirect();
        $this->assertStringContainsString('menunggu persetujuan penjual',
            Message::where('conversation_id', $conv->id)->latest('id')->first()->body);
        // Penjual toko lain tidak bisa memutuskan, pemilik bisa di menu sendiri.
        $this->actingAs($this->pemilik())->get('/nego-lanjutan')->assertOk()
            ->assertSee('Nego Lanjutan')->assertSee('Setujui, buka nego lagi');
        $this->actingAs($this->pemilik())->post('/nego-lanjutan/' . $n->id . '/putuskan', ['keputusan' => 'setuju'])
            ->assertRedirect();
        $this->assertSame('approved', $n->fresh()->status);
        $this->assertSame('agent', $conv->fresh()->status);
        $this->actingAs($this->pembeli())->get('/toko/nego-lanjutan')->assertOk()->assertSee('Disetujui penjual');
    }

    public function test_nego_lanjutan_ditolak_berkabar(): void {
        $p = $this->runner();
        $conv = Conversation::create(['store_id' => $p->store_id, 'user_id' => $this->pembeli()->id,
            'product_id' => $p->id, 'buyer_name' => 'Rani', 'status' => 'agent']);
        Message::create(['conversation_id' => $conv->id, 'sender' => 'buyer', 'body' => '180.000']);
        $this->actingAs($this->pembeli())->post('/toko/nego-lanjutan/' . $conv->id . '/ajukan');
        $n = NegoLanjutan::firstOrFail();
        $this->actingAs($this->pemilik())->post('/nego-lanjutan/' . $n->id . '/putuskan', ['keputusan' => 'tolak']);
        $this->assertSame('rejected', $n->fresh()->status);
        $this->assertStringContainsString('belum menyetujui lanjut nego',
            Message::where('conversation_id', $conv->id)->latest('id')->first()->body);
    }

    public function test_pencarian_suara_dan_foto_jujur_batasnya(): void {
        $this->get('/')->assertOk()->assertSee('cari-suara', false)->assertSee('cari-foto', false)
            ->assertSee('SpeechRecognition', false)->assertSee('panel-suara', false)
            ->assertSee('transkrip-suara', false)->assertSee('interimResults=true', false)
            ->assertSee('Izin mikrofon ditolak', false)->assertSee('panel-kamera', false)
            ->assertSee('getUserMedia', false)->assertSee('Ambil foto', false)
            ->assertSee('bukan pengenalan gambar AI', false);
    }

    public function test_poin_hemat_hanya_kupon_toko_peserta_tanpa_diskon_karangan(): void {
        $p = $this->runner();
        $kupon = Kupon::create(['store_id' => $p->store_id, 'kode' => 'PESERTA10', 'persen' => 10, 'aktif' => true]);
        // Hemat besar tanpa kupon tidak melahirkan poin.
        Order::create(['store_id' => $p->store_id, 'user_id' => $this->pembeli()->id, 'product_id' => $p->id,
            'buyer_name' => 'Rani', 'qty' => 1, 'final_price' => 100000, 'source' => 'agent', 'status' => 'done']);
        $this->actingAs($this->pembeli())->get('/toko/kupon')->assertOk()
            ->assertSee('Poin Hemat Nego:')->assertSee('0 poin');
        $this->actingAs($this->pembeli())->post('/toko/poin/tukar', ['kupon_id' => $kupon->id])
            ->assertSessionHas('gagal');
        // Pesanan selesai berkupon: hemat 150.000 menjadi 15 poin.
        Order::create(['store_id' => $p->store_id, 'user_id' => $this->pembeli()->id, 'product_id' => $p->id,
            'buyer_name' => 'Rani', 'qty' => 1, 'final_price' => 100000, 'source' => 'human', 'status' => 'done',
            'kupon_kode' => 'PESERTA10', 'diskon_kupon' => 25000]);
        $this->actingAs($this->pembeli())->get('/toko/kupon')->assertOk()->assertSee('15 poin')
            ->assertSee('bukan diskon baru dari sistem');
        $this->actingAs($this->pembeli())->post('/toko/poin/tukar', ['kupon_id' => $kupon->id])
            ->assertRedirect('/toko/kupon');
        $this->assertSame(10, (int) PoinPenukaran::sum('poin'));
        $this->assertSame('PESERTA10', session('kupon_pilihan'));
    }

    public function test_mode_tamu_konsisten_dan_tab_pesanan_geser(): void {
        $p = $this->runner();
        $this->get('/')->assertOk();
        $this->get('/toko/produk/' . $p->id)->assertOk()->assertSee('Masuk untuk chat penjual');
        $this->get('/semua-toko')->assertOk();
        $this->get('/toko/' . $p->store->slug)->assertOk()->assertSee('Masuk untuk mengikuti');
        $this->post('/toko/chat', ['buyer_name' => 'Tamu', 'product_id' => $p->id])->assertRedirect('/toko/masuk');
        $this->post('/toko/keranjang/' . $p->id)->assertRedirect('/toko/masuk');
        $this->get('/toko/checkout')->assertRedirect('/toko/masuk');
        $this->actingAs($this->pembeli())->get('/toko/pesanan?status=done')->assertOk()
            ->assertSee('tab-status-pesanan', false)->assertSee('touch-pan-x', false)
            ->assertSee('scrollIntoView', false)->assertSee('pointermove', false)
            ->assertSee('[scrollbar-width:none]', false);
    }
    public function test_banner_hero_carousel_geser_dan_banner_fitur(): void {
        $this->get('/')->assertOk()
            ->assertSee('banner-carousel', false)->assertSee('data-banner-ke="4"', false)
            ->assertSee('prefers-reduced-motion', false)->assertSee('touchstart', false)
            ->assertSee('pointermove', false)
            ->assertSee('Hemat lagi pakai')->assertSee('/toko/kupon', false)
            ->assertSee('Lanjut nego')->assertSee('/toko/nego-lanjutan', false)
            ->assertSee('Menunggu persetujuan penjual')
            ->assertSee('Ikuti toko favoritmu')->assertSee('/semua-toko', false)
            ->assertSee('Asisten Belanja')->assertSee('/toko/asisten', false)
            ->assertSee('data-banner-gambar="nego-agen"', false)
            ->assertSee('data-banner-gambar="kupon"', false)
            ->assertSee('data-banner-gambar="nego-lanjutan"', false)
            ->assertSee('data-banner-gambar="ikuti-toko"', false)
            ->assertSee('data-banner-gambar="asisten-belanja"', false)
            ->assertSee('/images/banner-', false)
            ->assertSee('banner-utama', false)->assertSee('banner-kartu', false)
            ->assertSee('@media (max-width:767px)', false)
            ->assertSee('@media (max-width:380px)', false)
            ->assertSee('.banner-kartu{margin-top:auto}', false);
    }
}
