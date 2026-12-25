<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Store;
use App\Models\TokoDiikuti;
use App\Models\User;
use App\Services\Asisten\AsistenToko;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PemilikTokoSendiriTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function pemilik(): User
    {
        return User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }

    private function pembeli(): User
    {
        return User::where('email', 'pembeli@contoh.id')->firstOrFail();
    }

    private function produkSendiri(): Product
    {
        return Product::where('name', 'Sepatu Runner X')->firstOrFail();
    }

    public function test_pemilik_melihat_panel_toko_kamu_dan_jumlah_pengikut_benar(): void
    {
        $pemilik = $this->pemilik();
        $produk = $this->produkSendiri();
        $store = $produk->store;
        TokoDiikuti::create(['user_id' => $pemilik->id, 'store_id' => $store->id]);
        TokoDiikuti::create(['user_id' => $this->pembeli()->id, 'store_id' => $store->id]);

        $this->actingAs($pemilik)->get('/toko/' . $store->slug)->assertOk()
            ->assertSee('Toko kamu')
            ->assertSee('1 pengikut')
            ->assertDontSee('Ikuti toko')
            ->assertDontSee('/toko/toko/' . $store->id . '/ikuti', false);

        $this->actingAs($pemilik)->get('/semua-toko')->assertOk()
            ->assertSee('Toko kamu')
            ->assertDontSee('/toko/toko/' . $store->id . '/ikuti', false);

        $this->actingAs($pemilik)->get('/')->assertOk()
            ->assertSee('Edit produk')
            ->assertSee('Lihat detail')
            ->assertDontSee('action="/toko/keranjang/' . $produk->id . '"', false);
    }

    public function test_detail_produk_pemilik_hanya_panel_pemilik_dan_bagikan(): void
    {
        $produk = $this->produkSendiri();

        $this->actingAs($this->pemilik())->get('/toko/produk/' . $produk->id)->assertOk()
            ->assertSee('Panel pemilik produk', false)
            ->assertSee('Edit produk')
            ->assertSee('Lihat di katalog')
            ->assertSee('Pratinjau pembeli')
            ->assertSee('Bagikan')
            ->assertSee('Toko kamu')
            ->assertDontSee('Kabari saya saat')
            ->assertDontSee('Chat Penjual')
            ->assertDontSee('+ Keranjang')
            ->assertDontSee('Beli Langsung')
            ->assertDontSee('Tawar ke Agen')
            ->assertDontSee('TAWAR CEPAT')
            ->assertDontSee('Ikuti toko')
            ->assertDontSee('panel-varian', false)
            ->assertDontSee('/toko/produk/' . $produk->id . '/wishlist', false)
            ->assertDontSee('/toko/produk/' . $produk->id . '/kabari', false)
            ->assertDontSee('/toko/produk/' . $produk->id . '/chat-penjual', false)
            ->assertDontSee('/toko/keranjang/' . $produk->id, false)
            ->assertDontSee('action="/toko/beli/' . $produk->id . '"', false);

        $this->actingAs($this->pembeli())->get('/toko/produk/' . $produk->id)->assertOk()
            ->assertSee('Wishlist')
            ->assertSee('Kabari saya saat')
            ->assertSee('Chat Penjual')
            ->assertSee('+ Keranjang')
            ->assertSee('Beli Langsung')
            ->assertSee('Tawar ke Agen AI')
            ->assertSee('Ikuti toko')
            ->assertDontSee('Panel pemilik produk', false);
    }

    public function test_server_menolak_semua_aksi_pembeli_ke_toko_sendiri(): void
    {
        $pemilik = $this->pemilik();
        $pembeli = $this->pembeli();
        $produk = $this->produkSendiri();
        $store = $produk->store;
        TokoDiikuti::create(['user_id' => $pemilik->id, 'store_id' => $store->id]);

        $this->actingAs($pemilik)->post('/toko/toko/' . $store->id . '/ikuti')->assertForbidden();
        $this->assertDatabaseMissing('toko_diikuti', ['user_id' => $pemilik->id, 'store_id' => $store->id]);

        $this->actingAs($pemilik)->post('/toko/produk/' . $produk->id . '/wishlist')->assertForbidden();
        $this->actingAs($pemilik)->post('/toko/produk/' . $produk->id . '/kabari')->assertForbidden();
        $this->actingAs($pemilik)->post('/toko/produk/' . $produk->id . '/chat-penjual')->assertForbidden();
        $this->actingAs($pemilik)->post('/toko/chat', [
            'buyer_name' => $pemilik->name,
            'product_id' => $produk->id,
            'pesan_awal' => '200.000 bisa?',
        ])->assertForbidden();
        $this->actingAs($pemilik)->post('/toko/keranjang/' . $produk->id, ['qty' => 1])->assertForbidden();
        $this->actingAs($pemilik)->post('/toko/beli/' . $produk->id, ['qty' => 1])->assertForbidden();
        $this->actingAs($pemilik)->post('/toko/keranjang-ubah', [
            'product_id' => $produk->id,
            'aksi' => 'tambah',
        ])->assertForbidden();

        $conversation = Conversation::create([
            'store_id' => $store->id,
            'user_id' => $pemilik->id,
            'product_id' => $produk->id,
            'buyer_name' => $pemilik->name,
            'status' => 'agent',
        ]);
        $this->actingAs($pemilik)->post('/toko/chat/' . $conversation->id . '/pesan', [
            'body' => '200.000 bisa?',
        ])->assertForbidden();
        $this->actingAs($pemilik)->post('/toko/nego-lanjutan/' . $conversation->id . '/ajukan')->assertForbidden();

        $order = Order::create([
            'store_id' => $store->id,
            'user_id' => $pemilik->id,
            'product_id' => $produk->id,
            'buyer_name' => $pemilik->name,
            'qty' => 1,
            'final_price' => 200000,
            'source' => 'agent',
            'status' => 'created',
            'deal_expires_at' => now()->addDay(),
        ]);
        $this->actingAs($pemilik)->get('/toko/pesanan/' . $order->id . '/checkout')->assertRedirect('/konsol');
        $this->actingAs($pemilik)->post('/toko/pesanan/' . $order->id . '/checkout', [
            'buyer_name' => $pemilik->name,
            'alamat' => 'Rembang',
            'metode' => 'cod',
        ])->assertForbidden();
        $this->actingAs($pemilik)->post('/toko/pesanan/' . $order->id . '/chat-penjual')->assertForbidden();

        $order->update(['status' => 'done', 'deal_checkout_at' => now()]);
        $this->actingAs($pemilik)->post('/toko/pesanan/' . $order->id . '/ulasan', [
            'rating' => 5,
            'body' => 'Produk sendiri',
        ])->assertForbidden();

        $review = Review::create([
            'product_id' => $produk->id,
            'user_id' => $pembeli->id,
            'buyer_name' => $pembeli->name,
            'rating' => 5,
            'body' => 'Bagus',
        ]);
        $this->actingAs($pemilik)->post('/toko/ulasan/' . $review->id . '/membantu')->assertForbidden();

        session()->forget('cart');
        $jumlahConversation = Conversation::count();
        foreach ([
            'tambah Sepatu Runner X ke wishlist',
            'kabari kalau Sepatu Runner X turun harga',
            'nego pintar Sepatu Runner X anggaran 200 ribu',
            'beli lagi Sepatu Runner X',
        ] as $pesan) {
            $asisten = new AsistenToko();
            $asisten->izinDisetujui = true;
            $hasil = $asisten->jawabPembeli($pesan);
            $this->assertStringContainsString('Akun penjual hanya bisa pratinjau', $hasil['teks'], $pesan);
        }
        $this->assertDatabaseMissing('wishlists', ['user_id' => $pemilik->id, 'product_id' => $produk->id]);
        $this->assertDatabaseMissing('peringatan_produk', ['user_id' => $pemilik->id, 'product_id' => $produk->id]);
        $this->assertSame($jumlahConversation, Conversation::count());
        $this->assertArrayNotHasKey($produk->id, session('cart', []));

        $produkLain = Product::where('store_id', '!=', $store->id)->where('is_active', true)->firstOrFail();
        $jumlahPesanan = Order::count();
        $this->actingAs($pemilik)
            ->withSession(['cart' => [$produk->id => 1, $produkLain->id => 1]])
            ->post('/toko/checkout', [
                'buyer_name' => $pemilik->name,
                'alamat' => 'Rembang',
                'metode' => 'cod',
            ])->assertForbidden();
        $this->assertSame($jumlahPesanan, Order::count());
    }

    public function test_pembeli_normal_dan_penjual_lain_hanya_pratinjau(): void
    {
        $produk = $this->produkSendiri();
        $store = $produk->store;
        $pembeli = $this->pembeli();

        $this->actingAs($pembeli)->post('/toko/toko/' . $store->id . '/ikuti')->assertRedirect();
        $this->assertDatabaseHas('toko_diikuti', ['user_id' => $pembeli->id, 'store_id' => $store->id]);
        $this->actingAs($pembeli)->post('/toko/produk/' . $produk->id . '/wishlist')->assertRedirect();
        $this->actingAs($pembeli)->post('/toko/produk/' . $produk->id . '/kabari')->assertRedirect();
        $this->actingAs($pembeli)->post('/toko/keranjang/' . $produk->id, ['qty' => 1])->assertRedirect();

        $tokoLain = Store::create([
            'name' => 'Toko Penjual Lain',
            'slug' => 'toko-penjual-lain-uji',
            'city' => 'Rembang',
            'category' => 'Elektronik',
            'is_active' => true,
        ]);
        $penjualLain = User::factory()->create([
            'store_id' => $tokoLain->id,
            'role' => 'seller',
        ]);
        // Akun penjual mana pun hanya pratinjau, termasuk di toko lain.
        $this->actingAs($penjualLain)->get('/')->assertOk()
            ->assertSee('Mode pratinjau penjual')
            ->assertSee('Pratinjau')
            ->assertDontSee('/toko/keranjang', false)
            ->assertDontSee('/toko/pesanan', false)
            ->assertDontSee('/toko/asisten', false)
            ->assertDontSee('/toko/wishlist', false)
            ->assertDontSee('action="/toko/chat"', false);
        $this->actingAs($penjualLain)->get('/toko/produk/' . $produk->id)->assertOk()
            ->assertSee('Pratinjau penjual')
            ->assertSee('Bagikan')
            ->assertDontSee('Ikuti toko')
            ->assertDontSee('+ Keranjang')
            ->assertDontSee('Beli Langsung')
            ->assertDontSee('Tawar ke Agen')
            ->assertDontSee('Chat Penjual')
            ->assertDontSee('Kabari saya saat')
            ->assertDontSee('panel-varian', false);
        $this->actingAs($penjualLain)->get('/toko/' . $store->slug)->assertOk()
            ->assertSee('Pratinjau penjual')
            ->assertDontSee('Ikuti toko');
        foreach (['/toko/keranjang', '/toko/checkout', '/toko/pesanan', '/toko/wishlist', '/toko/asisten', '/toko/notifikasi', '/toko/akun', '/toko/kupon', '/toko/bandingkan', '/toko/nego-lanjutan'] as $url) {
            $this->actingAs($penjualLain)->get($url)->assertRedirect('/konsol');
        }
        $this->actingAs($penjualLain)->post('/toko/toko/' . $store->id . '/ikuti')->assertForbidden();
        $this->actingAs($penjualLain)->post('/toko/produk/' . $produk->id . '/wishlist')->assertForbidden();
        $this->actingAs($penjualLain)->post('/toko/produk/' . $produk->id . '/kabari')->assertForbidden();
        $this->actingAs($penjualLain)->post('/toko/produk/' . $produk->id . '/chat-penjual')->assertForbidden();
        $this->actingAs($penjualLain)->post('/toko/chat', ['buyer_name' => $penjualLain->name, 'product_id' => $produk->id, 'pesan_awal' => '200.000 bisa?'])->assertForbidden();
        $this->actingAs($penjualLain)->post('/toko/keranjang/' . $produk->id, ['qty' => 1])->assertForbidden();
        $this->actingAs($penjualLain)->post('/toko/beli/' . $produk->id, ['qty' => 1])->assertForbidden();
        $this->actingAs($penjualLain)->post('/toko/keranjang-ubah', ['product_id' => $produk->id, 'aksi' => 'tambah'])->assertForbidden();
        $this->actingAs($penjualLain)->withSession(['cart' => [$produk->id => 2]])
            ->post('/toko/checkout', ['buyer_name' => $penjualLain->name, 'alamat' => 'Rembang', 'metode' => 'cod'])
            ->assertForbidden();
        $this->actingAs($penjualLain)->get('/katalog/' . $produk->id . '/ubah')->assertNotFound();

        // Keranjang lama penjual dibersihkan di beranda, badge dan menu keranjang hilang, pesan tampil.
        $this->actingAs($penjualLain)
            ->withSession(['cart' => [$produk->id => 3], 'cart_pilih' => [$produk->id]])
            ->get('/')->assertOk()
            ->assertSee('Keranjang lama dibersihkan')
            ->assertSee('Produk toko sendiri tidak bisa dibeli')
            ->assertDontSee('data-badge-keranjang', false);
        $this->assertSame([], session('cart', []));
    }

    public function test_migrasi_membersihkan_follow_diri_tanpa_menghapus_pengikut_sah(): void
    {
        $pemilik = $this->pemilik();
        $pembeli = $this->pembeli();
        $store = $this->produkSendiri()->store;
        TokoDiikuti::create(['user_id' => $pemilik->id, 'store_id' => $store->id]);
        TokoDiikuti::create(['user_id' => $pembeli->id, 'store_id' => $store->id]);

        $migration = require database_path('migrations/2026_12_24_000008_bersihkan_follow_toko_sendiri.php');
        $migration->up();
        $migrationPenjual = require database_path('migrations/2026_12_24_000009_bersihkan_aksi_pembeli_akun_penjual.php');
        $migrationPenjual->up();

        $this->assertDatabaseMissing('toko_diikuti', ['user_id' => $pemilik->id, 'store_id' => $store->id]);
        $this->assertDatabaseHas('toko_diikuti', ['user_id' => $pembeli->id, 'store_id' => $store->id]);
        $this->assertSame(1, TokoDiikuti::pengikutSah()->where('store_id', $store->id)->count());
    }
}
