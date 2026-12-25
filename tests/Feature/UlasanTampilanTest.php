<?php
namespace Tests\Feature;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\ReviewHelpful;
use App\Models\User;
use App\Support\RingkasanUlasan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class UlasanTampilanTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function pembeli(): User { return User::where('email', 'pembeli@contoh.id')->firstOrFail(); }
    private function runner(): Product { return Product::where('name', 'Sepatu Runner X')->firstOrFail(); }
    private function tambahUlasan(Product $p, array $rows): void {
        foreach ($rows as [$nama, $bintang, $isi, $foto]) {
            Review::create(['product_id' => $p->id, 'buyer_name' => $nama, 'rating' => $bintang,
                'body' => $isi, 'foto' => $foto]);
        }
    }

    public function test_ringkasan_dan_chip_dari_teks_asli(): void {
        $p = $this->runner();
        $ulasan = $p->reviews()->get();
        $chip = collect(RingkasanUlasan::kataKunci($ulasan))->keyBy('label');
        $this->assertSame(1, $chip['sesuai foto']['jumlah']);
        $this->assertSame(2, $chip['nyaman dipakai']['jumlah']);
        $ringkasan = RingkasanUlasan::ringkasan($ulasan);
        $this->assertStringContainsString('dari 3 pembeli memberi 4 bintang ke atas', $ringkasan);
        $this->get('/toko/produk/' . $p->id)->assertOk()
            ->assertSee('Ulasan pembeli (3)')->assertSee('Kata pembeli')
            ->assertSee('Ringkasan otomatis dari ulasan pembeli')
            ->assertSee('sesuai foto (1)')->assertSee('Lihat semua');
    }

    public function test_filter_bintang_kata_kunci_foto_dan_urutan(): void {
        $p = $this->runner();
        $this->tambahUlasan($p, [
            ['Andi', 2, 'Kualitas bagus tapi pengiriman lambat, agak kecewa.', null],
            ['Rina', 5, 'Kualitas bagus, pengiriman cepat, sesuai foto.', '/img/contoh.jpg'],
            ['Joko', 4, 'Pengiriman cepat dan packing aman.', null],
        ]);
        $dasar = '/toko/produk/' . $p->id . '/ulasan';
        $this->get($dasar)->assertOk()->assertSee('Ulasan (6)')
            ->assertSee('Dengan foto (1)')->assertSee('kualitas bagus')
            ->assertSee('Paling membantu')->assertSee('Rating tertinggi');
        $this->get($dasar . '?rating=2')->assertOk()->assertSee('Andi')->assertDontSee('Rina');
        $this->get($dasar . '?kata=' . urlencode('pengiriman cepat'))->assertOk()
            ->assertSee('Rina')->assertSee('Joko')->assertDontSee('Andi');
        $this->get($dasar . '?foto=1')->assertOk()->assertSee('Rina')->assertDontSee('Joko');
        $this->get($dasar . '?rating=1&kata=' . urlencode('sesuai foto'))->assertOk()
            ->assertSee('Tidak ada ulasan yang cocok');
        // Urutan rating tertinggi: bintang 5 tampil sebelum bintang 2.
        $html = $this->get($dasar . '?urut=rating')->assertOk()->getContent();
        $this->assertLessThan(strpos($html, 'Andi'), strpos($html, 'Rina'));
    }

    public function test_tombol_membantu_satu_akun_satu_suara_dan_urutan(): void {
        $p = $this->runner();
        $this->tambahUlasan($p, [
            ['Andi', 5, 'Ulasan lama yang membantu.', null],
            ['Rina', 5, 'Ulasan baru biasa saja.', null],
        ]);
        $lama = Review::where('buyer_name', 'Andi')->firstOrFail();
        $this->post('/toko/ulasan/' . $lama->id . '/membantu')->assertRedirect('/toko/masuk');
        $this->actingAs($this->pembeli())->post('/toko/ulasan/' . $lama->id . '/membantu')->assertRedirect();
        $this->assertSame(1, ReviewHelpful::count());
        $html = $this->actingAs($this->pembeli())->get('/toko/produk/' . $p->id . '/ulasan?urut=membantu')
            ->assertOk()->assertSee('Membantu')->getContent();
        $this->assertLessThan(strpos($html, 'Rina'), strpos($html, 'Andi'));
        // Klik lagi membatalkan, tidak menggandakan suara.
        $this->actingAs($this->pembeli())->post('/toko/ulasan/' . $lama->id . '/membantu')->assertRedirect();
        $this->assertSame(0, ReviewHelpful::count());
    }

    public function test_foto_ulasan_dan_balasan_penjual_tampil(): void {
        Storage::fake('public');
        $p = $this->runner();
        $order = Order::create(['store_id' => $p->store_id, 'product_id' => $p->id,
            'user_id' => $this->pembeli()->id, 'buyer_name' => 'Rani', 'status' => 'done',
            'initial_price' => $p->price, 'final_price' => $p->price, 'quantity' => 1]);
        $this->actingAs($this->pembeli())->post('/toko/pesanan/' . $order->id . '/ulasan', [
            'rating' => 5, 'body' => 'Kualitas bagus, sesuai foto, pengiriman cepat.',
            'foto' => UploadedFile::fake()->image('ulasan.jpg', 400, 400),
        ])->assertRedirect();
        $review = Review::where('order_id', $order->id)->firstOrFail();
        $this->assertNotNull($review->foto);
        Storage::disk('public')->assertExists($review->foto);
        $review->update(['balasan_toko' => 'Terima kasih sudah belanja di toko kami.', 'dibalas_pada' => now()]);
        $this->get('/toko/produk/' . $p->id . '/ulasan?foto=1')->assertOk()
            ->assertSee('Foto ulasan dari Rani')->assertSee('Dari penjual:')
            ->assertSee('Terima kasih sudah belanja di toko kami.')
            ->assertSee('Pembelian terverifikasi');
    }
}
