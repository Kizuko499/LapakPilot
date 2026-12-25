<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiwayatNegoChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function buatRiwayat(int $jumlah = 45): array
    {
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $produk = Product::where('store_id', $pemilik->store_id)->orderBy('id')->firstOrFail();
        $conv = Conversation::create([
            'store_id' => $produk->store_id, 'user_id' => $pembeli->id,
            'product_id' => $produk->id, 'buyer_name' => 'Pembeli Riwayat', 'status' => 'waiting_human',
        ]);
        for ($i = 1; $i <= $jumlah; $i++) {
            Message::create([
                'conversation_id' => $conv->id,
                'sender' => $i % 3 === 0 ? 'agent' : 'buyer',
                'body' => $i === 45 ? 'Deal sepakat di pesan penanda' : 'Pesan riwayat nomor ' . $i,
            ]);
        }
        $order = Order::create([
            'store_id' => $produk->store_id, 'user_id' => $pembeli->id,
            'product_id' => $produk->id, 'conversation_id' => $conv->id,
            'buyer_name' => 'Pembeli Riwayat', 'qty' => 1, 'final_price' => 150000,
            'source' => 'agent', 'status' => 'waiting_approval', 'payment_method' => 'ewallet_dana',
        ]);

        return [$pemilik, $order, $conv];
    }

    public function test_bar_pagination_server_cari_status_urut_dan_jumlah(): void
    {
        [$pemilik, $order] = $this->buatRiwayat();

        $detail = $this->actingAs($pemilik)->get('/pesanan/' . $order->id . '/detail')->assertOk();
        $detail->assertSee('Bar riwayat nego dan chat')
            ->assertSee('Cari isi chat atau pengirim')
            ->assertSee('Semua status')->assertSee('Terbaru dulu')
            ->assertSee('45 hasil, tampil 20')
            ->assertSee('Deal sepakat di pesan penanda')
            ->assertSee('Muat lagi')
            ->assertDontSee('Pesan riwayat nomor 1<', false);

        $halamanDua = $this->actingAs($pemilik)
            ->get('/pesanan/' . $order->id . '/riwayat-chat?halaman_nego=2')->assertOk();
        $halamanDua->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('data-total="45"', false)
            ->assertSee('data-ada-lagi="1"', false)
            ->assertSee('Pesan riwayat nomor 25')
            ->assertDontSee('Deal sepakat di pesan penanda');

        $this->actingAs($pemilik)
            ->get('/pesanan/' . $order->id . '/riwayat-chat?q_nego=penanda&status_nego=deal')
            ->assertOk()->assertSee('data-total="1"', false)
            ->assertSee('Deal sepakat di pesan penanda');

        $this->actingAs($pemilik)
            ->get('/pesanan/' . $order->id . '/riwayat-chat?status_nego=tawaran&urut_nego=terlama')
            ->assertOk()->assertSee('data-total="30"', false)
            ->assertSee('Pesan riwayat nomor 1')
            ->assertDontSee('Deal sepakat di pesan penanda');

        $this->actingAs($pemilik)
            ->get('/pesanan/' . $order->id . '/riwayat-chat?status_nego=menunggu')
            ->assertOk()->assertSee('data-total="45"', false);

        $this->actingAs($pemilik)
            ->get('/pesanan/' . $order->id . '/riwayat-chat?q_nego=tidak-ada-kata-ini')
            ->assertOk()->assertSee('Tidak ada hasil untuk saringan ini');
    }

    public function test_riwayat_toko_lain_ditolak_dan_tidak_membuka_harga_lantai(): void
    {
        [$pemilik, $order] = $this->buatRiwayat(3);
        $tokoLain = Store::where('id', '!=', $order->store_id)->firstOrFail();
        $asing = Order::where('store_id', $tokoLain->id)->firstOrFail();

        $this->actingAs($pemilik)->get('/pesanan/' . $asing->id . '/riwayat-chat')->assertNotFound();
        $this->actingAs($pemilik)->get('/pesanan/' . $order->id . '/detail')->assertOk()
            ->assertDontSee('harga lantai')->assertDontSee('floor_price');
    }
}
