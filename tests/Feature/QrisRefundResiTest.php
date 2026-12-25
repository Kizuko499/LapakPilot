<?php
namespace Tests\Feature;

use App\Models\Order;
use App\Models\PengajuanRefund;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QrisRefundResiTest extends TestCase
{
    use RefreshDatabase;

    private User $penjual;
    private User $pembeli;
    private Store $toko;
    private Product $produk;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->penjual = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->toko = Store::findOrFail($this->penjual->store_id);
        $this->produk = Product::where('store_id', $this->toko->id)->where('stock', '>', 2)->firstOrFail();
    }

    private function aktifkanQris(): void
    {
        $this->actingAs($this->penjual)->post('/profil-toko/qris', [
            'qris_receiver_name' => 'Toko Uji QRIS',
            'qris_enabled' => 1,
            'gambar' => UploadedFile::fake()->image('qris.png', 400, 400),
        ])->assertRedirect()->assertSessionHas('sukses');
        $this->toko->refresh();
        $this->assertTrue((bool) $this->toko->qris_enabled);
        Storage::disk('local')->assertExists($this->toko->qris_image_path);
    }

    private function checkoutQris(): Order
    {
        $this->actingAs($this->pembeli)
            ->withSession(['cart' => [$this->produk->id => 1], 'cart_pilih' => [$this->produk->id]])
            ->post('/toko/checkout', [
                'buyer_name' => $this->pembeli->name,
                'alamat' => 'Jalan Uji 1, Semarang',
                'metode' => 'qris_manual',
            ])->assertRedirect();
        return Order::where('user_id', $this->pembeli->id)->latest('id')->firstOrFail();
    }

    public function test_qris_manual_alur_penuh_sampai_resi_dan_label(): void
    {
        // Checkout QRIS ditolak sebelum toko mengaktifkan QRIS.
        $this->actingAs($this->pembeli)
            ->withSession(['cart' => [$this->produk->id => 1], 'cart_pilih' => [$this->produk->id]])
            ->post('/toko/checkout', ['buyer_name' => 'Uji', 'alamat' => 'Jalan Uji 1', 'metode' => 'qris_manual'])
            ->assertSessionHas('gagal');

        $this->aktifkanQris();
        $order = $this->checkoutQris();
        $this->assertSame('created', $order->status);
        $this->assertSame('menunggu_bayar', $order->payment_status);
        $this->assertNotNull($order->payment_unique_code);
        $this->assertSame(
            (int) $order->final_price + (int) $order->shipping_fee + (int) $order->payment_unique_code,
            (int) $order->payment_total
        );

        // Detail pembeli menampilkan QR, nama penerima, nominal persis.
        $this->actingAs($this->pembeli)->get('/toko/pesanan/' . $order->id)
            ->assertOk()->assertSee('Bayar QRIS manual')->assertSee('Toko Uji QRIS')
            ->assertSee('Menunggu pembayaran QRIS');
        $this->get('/toko/pesanan/' . $order->id . '/qris')->assertOk();

        // Pembeli lain tidak bisa melihat QR atau bukti pesanan ini (IDOR).
        $asing = User::create(['name' => 'Asing', 'email' => 'asing@contoh.id',
            'password' => bcrypt('rahasia-uji'), 'role' => 'buyer']);
        $this->actingAs($asing)->get('/toko/pesanan/' . $order->id . '/qris')->assertForbidden();
        $this->actingAs($asing)->post('/toko/pesanan/' . $order->id . '/bukti-bayar', [
            'bukti' => UploadedFile::fake()->image('bukti.jpg', 400, 400),
        ])->assertForbidden();

        // Berkas bukan gambar ditolak.
        $this->actingAs($this->pembeli)->post('/toko/pesanan/' . $order->id . '/bukti-bayar', [
            'bukti' => UploadedFile::fake()->create('jahat.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors('bukti');

        // Unggah bukti: status menunggu verifikasi, belum Dibayar.
        $this->post('/toko/pesanan/' . $order->id . '/bukti-bayar', [
            'bukti' => UploadedFile::fake()->image('bukti.jpg', 400, 400),
        ])->assertRedirect()->assertSessionHas('sukses');
        $order->refresh();
        $this->assertSame('menunggu_verifikasi', $order->payment_status);
        $this->assertSame('created', $order->status);
        Storage::disk('local')->assertExists($order->payment_proof_path);

        // Tombol status biasa tidak bisa melompati verifikasi bukti.
        $this->actingAs($this->penjual)->post('/pesanan/' . $order->id . '/status', ['status' => 'paid']);
        $this->assertSame('created', $order->fresh()->status);

        // Tolak tanpa alasan gagal, dengan alasan tercatat dan bisa unggah ulang.
        $this->post('/pesanan/' . $order->id . '/bukti-bayar/putuskan', ['keputusan' => 'tolak'])
            ->assertSessionHas('gagal');
        $this->post('/pesanan/' . $order->id . '/bukti-bayar/putuskan', [
            'keputusan' => 'tolak', 'alasan' => 'Nominal kurang dari kode unik.',
        ])->assertSessionHas('sukses');
        $order->refresh();
        $this->assertSame('ditolak', $order->payment_status);

        $this->actingAs($this->pembeli)->post('/toko/pesanan/' . $order->id . '/bukti-bayar', [
            'bukti' => UploadedFile::fake()->image('bukti2.jpg', 400, 400),
        ])->assertSessionHas('sukses');
        $this->actingAs($this->penjual)->post('/pesanan/' . $order->id . '/bukti-bayar/putuskan', [
            'keputusan' => 'terima',
        ])->assertSessionHas('sukses');
        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame('terverifikasi', $order->payment_status);

        // Resi dan linimasa manual, label PDF.
        $this->post('/pesanan/' . $order->id . '/status', ['status' => 'packed']);
        $this->post('/pesanan/' . $order->id . '/resi', [
            'courier' => 'JNE', 'tracking_number' => 'JNEUJI123',
        ])->assertSessionHas('sukses');
        $order->refresh();
        $this->assertSame('shipped', $order->status);
        $this->assertSame('JNEUJI123', $order->tracking_number);
        $this->post('/pesanan/' . $order->id . '/linimasa-kirim', [
            'judul' => 'Paket tiba di kota tujuan', 'keterangan' => 'Menunggu kurir antar.',
        ])->assertSessionHas('sukses');
        $this->get('/pesanan/' . $order->id . '/label')->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($this->pembeli)->get('/toko/pesanan/' . $order->id)
            ->assertOk()->assertSee('JNEUJI123')->assertSee('Paket tiba di kota tujuan')
            ->assertSee('Diisi manual penjual')->assertSee('Cek resi di situs JNE');
    }

    public function test_refund_dan_retur_manual_nominal_server_dan_idor(): void
    {
        $this->aktifkanQris();
        $order = $this->checkoutQris();
        $this->actingAs($this->pembeli)->post('/toko/pesanan/' . $order->id . '/bukti-bayar', [
            'bukti' => UploadedFile::fake()->image('bukti.jpg', 400, 400),
        ]);
        $this->actingAs($this->penjual)->post('/pesanan/' . $order->id . '/bukti-bayar/putuskan', ['keputusan' => 'terima']);
        $order->refresh();
        $total = (int) $order->payment_total;

        // Nominal melebihi yang dibayar ditolak server.
        $this->actingAs($this->pembeli)->post('/toko/pesanan/' . $order->id . '/refund', [
            'jenis' => 'retur', 'alasan' => 'Barang rusak saat tiba di rumah.',
            'nominal' => $total + 50000,
        ])->assertSessionHas('gagal');
        $this->assertSame(0, PengajuanRefund::count());

        $this->post('/toko/pesanan/' . $order->id . '/refund', [
            'jenis' => 'retur', 'alasan' => 'Barang rusak saat tiba di rumah.',
            'bukti' => UploadedFile::fake()->image('rusak.jpg', 400, 400),
        ])->assertSessionHas('sukses');
        $pengajuan = PengajuanRefund::firstOrFail();
        $this->assertSame($total, (int) $pengajuan->nominal);
        $this->assertSame('diajukan', $pengajuan->status);

        // Pengajuan kedua saat yang pertama berjalan ditolak.
        $this->post('/toko/pesanan/' . $order->id . '/refund', [
            'jenis' => 'refund', 'alasan' => 'Minta dana kembali saja sekarang.',
        ])->assertSessionHas('gagal');

        // Penjual toko lain tidak bisa memutuskan (IDOR).
        $tokoLain = Store::where('id', '!=', $this->toko->id)->first();
        if ($tokoLain) {
            $penjualLain = User::create(['name' => 'Penjual Lain', 'email' => 'lain@contoh.id',
                'password' => bcrypt('rahasia-uji'), 'role' => 'seller', 'store_id' => $tokoLain->id]);
            $this->actingAs($penjualLain)->post('/refund/' . $pengajuan->id . '/putuskan', [
                'keputusan' => 'setujui',
            ])->assertNotFound();
        }

        $this->actingAs($this->penjual)->post('/refund/' . $pengajuan->id . '/putuskan', [
            'keputusan' => 'setujui', 'catatan' => 'Kirim balik barangnya ya.',
        ])->assertSessionHas('sukses');

        // Dana belum bisa dicatat selesai sebelum barang retur diterima.
        $this->post('/refund/' . $pengajuan->id . '/selesai-manual')->assertSessionHas('gagal');

        $this->actingAs($this->pembeli)->post('/toko/refund/' . $pengajuan->id . '/retur-resi', [
            'retur_kurir' => 'SiCepat', 'retur_resi' => 'RETUR123',
        ])->assertSessionHas('sukses');
        $this->actingAs($this->penjual)->post('/refund/' . $pengajuan->id . '/retur-diterima')
            ->assertSessionHas('sukses');
        $this->post('/refund/' . $pengajuan->id . '/selesai-manual')->assertSessionHas('sukses');
        $pengajuan->refresh();
        $this->assertSame('selesai_manual', $pengajuan->status);
        $this->assertNotNull($pengajuan->refund_selesai_pada);

        // Audit label manusia tercatat tanpa data sensitif.
        $this->assertDatabaseHas('agent_logs', ['action' => 'refund:selesai_manual', 'store_id' => $this->toko->id]);
    }
}
