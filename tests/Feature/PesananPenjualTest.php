<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\JurnalSambungan;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\SambunganToko;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PesananPenjualTest extends TestCase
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

    private function produk(): Product
    {
        return Product::where('store_id', $this->pemilik()->store_id)->orderBy('id')->firstOrFail();
    }

    private function buatOrder(array $ubah = []): Order
    {
        $p = $this->produk();
        return Order::create(array_merge([
            'store_id' => $p->store_id, 'user_id' => $this->pembeli()->id,
            'product_id' => $p->id, 'buyer_name' => 'Pembeli Uji', 'qty' => 1,
            'final_price' => 150000, 'source' => 'human', 'status' => 'paid',
            'payment_method' => 'ewallet_dana', 'shipping_address' => 'Jl. Snapshot 9, Semarang',
        ], $ubah));
    }

    public function test_saring_cari_sumber_tanggal_nilai_dan_status(): void
    {
        $cocok = $this->buatOrder(['buyer_name' => 'Zahra Unik', 'source' => 'agent', 'final_price' => 175000]);
        $this->buatOrder(['buyer_name' => 'Orang Lain', 'source' => 'human', 'final_price' => 90000]);

        $this->actingAs($this->pemilik())->get('/pesanan?q=Zahra')->assertOk()
            ->assertSee('Zahra Unik')->assertDontSee('Orang Lain');
        $this->actingAs($this->pemilik())->get('/pesanan?q=%23' . $cocok->id)->assertOk()->assertSee('Zahra Unik');
        $this->actingAs($this->pemilik())->get('/pesanan?q=' . urlencode($this->produk()->name))->assertOk()->assertSee('Zahra Unik');
        $this->actingAs($this->pemilik())->get('/pesanan?sumber=agent&min=100000&max=200000&status=paid'
            . '&dari=' . today()->format('Y-m-d') . '&sampai=' . today()->format('Y-m-d'))
            ->assertOk()->assertSee('Zahra Unik')->assertDontSee('Orang Lain');
        $this->actingAs($this->pemilik())->get('/pesanan?dari=2020-01-01&sampai=2020-01-31')
            ->assertOk()->assertDontSee('Zahra Unik');
        $this->actingAs($this->pemilik())->get('/pesanan')->assertOk()
            ->assertSee('filter-pesanan-grid', false)->assertSee('Rentang tanggal')
            ->assertSee('Rentang nilai (Rp)')->assertSee('filter-pesanan-aksi', false)
            ->assertSee('Atur ulang')->assertSee('Saring');
    }

    public function test_aksi_cepat_per_status_dan_transisi_tidak_sah_ditolak(): void
    {
        foreach (['created', 'paid', 'packed', 'shipped'] as $status) {
            $this->buatOrder(['status' => $status, 'buyer_name' => 'Status ' . $status]);
        }
        $this->actingAs($this->pemilik())->get('/pesanan')->assertOk()
            ->assertSee('Tandai Dibayar')->assertSee('Mulai Kemas')
            ->assertSee('Tandai Dikirim')->assertSee('Tandai Selesai')
            ->assertSee('Ekspor Excel (XLSX) saringan ini')->assertSee('CSV cadangan')->assertSee('Omzet 7 hari');

        $order = $this->buatOrder(['status' => 'created']);
        $this->actingAs($this->pemilik())->post('/pesanan/' . $order->id . '/status', ['status' => 'shipped'])
            ->assertSessionHas('sukses');
        $this->assertSame('created', $order->fresh()->status);
        $this->actingAs($this->pemilik())->post('/pesanan/' . $order->id . '/status', ['status' => 'paid']);
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->status_diubah_pada);
    }

    public function test_detail_laci_alamat_nego_pembayaran_catatan_chat_dan_idor(): void
    {
        $p = $this->produk();
        $conv = Conversation::create(['store_id' => $p->store_id, 'user_id' => $this->pembeli()->id,
            'product_id' => $p->id, 'buyer_name' => 'Pembeli Uji', 'status' => 'agent']);
        Message::create(['conversation_id' => $conv->id, 'sender' => 'buyer', 'body' => '150 ribu bisa kak?']);
        Message::create(['conversation_id' => $conv->id, 'sender' => 'agent', 'body' => 'Deal di harga itu ya kak.']);
        $order = $this->buatOrder(['conversation_id' => $conv->id, 'source' => 'agent',
            'seller_note' => 'Bungkus kado rahasia penjual']);

        $this->actingAs($this->pemilik())->get('/pesanan/' . $order->id . '/detail')->assertOk()
            ->assertSee('Jl. Snapshot 9, Semarang')->assertSee('Snapshot alamat saat checkout')
            ->assertSee('150 ribu bisa kak?')->assertSee('Riwayat nego dan chat')
            ->assertSee('E-Wallet DANA')->assertSee('Catatan internal penjual')
            ->assertSee('Ambil alih chat dari Agen AI')->assertSee('Linimasa status pesanan');
        $this->actingAs($this->pemilik())->get('/pesanan?detail=' . $order->id)->assertOk()
            ->assertSee('laci-detail-pesanan', false);

        // Catatan internal tidak pernah tampil ke pembeli.
        $this->actingAs($this->pembeli())->get('/toko/pesanan/' . $order->id)->assertOk()
            ->assertDontSee('Bungkus kado rahasia penjual');

        // IDOR: pesanan toko lain ditolak di detail, status, catatan, dan cetak.
        $tokoLain = Store::where('id', '!=', $p->store_id)->firstOrFail();
        $asing = Order::where('store_id', $tokoLain->id)->firstOrFail();
        $this->actingAs($this->pemilik())->get('/pesanan/' . $asing->id . '/detail')->assertNotFound();
        $this->actingAs($this->pemilik())->post('/pesanan/' . $asing->id . '/status', ['status' => 'packed'])->assertNotFound();
        $this->actingAs($this->pemilik())->post('/pesanan/' . $asing->id . '/catatan', ['seller_note' => 'x'])->assertNotFound();
        $this->actingAs($this->pemilik())->post('/pesanan/cetak', ['ids' => [$asing->id], 'jenis' => 'label'])->assertNotFound();
    }

    public function test_cetak_label_invoice_massal_pdf_dan_ekspor_csv_saringan(): void
    {
        $a = $this->buatOrder(['buyer_name' => 'Cetak Satu']);
        $b = $this->buatOrder(['buyer_name' => 'Cetak Dua', 'payment_method' => 'cod', 'status' => 'created']);

        foreach (['label', 'invoice'] as $jenis) {
            $res = $this->actingAs($this->pemilik())->post('/pesanan/cetak', ['ids' => [$a->id, $b->id], 'jenis' => $jenis]);
            $res->assertOk();
            $this->assertStringStartsWith('%PDF', $res->getContent());
            $this->assertStringContainsString('application/pdf', $res->headers->get('Content-Type'));
        }

        $csv = $this->actingAs($this->pemilik())->get('/pesanan/ekspor.csv?q=Cetak%20Satu');
        $csv->assertOk();
        $isi = $csv->getContent();
        $this->assertStringContainsString('Cetak Satu', $isi);
        $this->assertStringNotContainsString('Cetak Dua', $isi);
        $this->assertStringContainsString('Catatan Internal', $isi);
    }

    public function test_peringatan_macet_deal_stok_dan_ringkasan_atas(): void
    {
        $p = $this->produk();
        $p->update(['stock' => 2]);
        $this->buatOrder(['status' => 'paid', 'status_diubah_pada' => now()->subDays(2),
            'created_at' => now()->subDays(2), 'final_price' => 200000]);
        $this->buatOrder(['status' => 'created', 'source' => 'agent', 'payment_method' => null,
            'deal_expires_at' => now()->addHours(2), 'buyer_name' => 'Deal Dekat']);

        $this->actingAs($this->pemilik())->get('/pesanan')->assertOk()
            ->assertSee('peringatan perlu perhatian')
            ->assertSee('Macet di status ini')
            ->assertSee('Deal kedaluwarsa')
            ->assertSee('Stok produk tinggal 2 pcs')
            ->assertSee('Omzet hari ini')->assertSee('Perlu diproses')
            ->assertSee('Rata-rata nilai')->assertSee('Pembeli hemat');
    }

    public function test_catatan_internal_tersimpan_tanpa_mereset_umur_macet(): void
    {
        $order = $this->buatOrder(['status' => 'paid', 'status_diubah_pada' => now()->subDays(3)]);
        $sebelum = $order->fresh()->status_diubah_pada;
        $this->actingAs($this->pemilik())->post('/pesanan/' . $order->id . '/catatan',
            ['seller_note' => 'Cek gudang dulu'])->assertSessionHas('sukses');
        $this->assertSame('Cek gudang dulu', $order->fresh()->seller_note);
        $this->assertTrue($sebelum->equalTo($order->fresh()->status_diubah_pada));
    }

    public function test_bulk_status_konfirmasi_lewati_tidak_sah_dan_batal_stok_persis_sekali(): void
    {
        $a = $this->buatOrder(['status' => 'paid']);
        $b = $this->buatOrder(['status' => 'paid']);
        $c = $this->buatOrder(['status' => 'created']);

        // Tanpa konfirmasi ditolak.
        $this->actingAs($this->pemilik())->post('/pesanan/bulk-status',
            ['ids' => [$a->id], 'status' => 'packed'])->assertSessionHasErrors('konfirmasi');
        $this->assertSame('paid', $a->fresh()->status);

        $this->actingAs($this->pemilik())->post('/pesanan/bulk-status',
            ['ids' => [$a->id, $b->id, $c->id], 'status' => 'packed', 'konfirmasi' => '1'])
            ->assertSessionHas('sukses');
        $this->assertSame('packed', $a->fresh()->status);
        $this->assertSame('packed', $b->fresh()->status);
        $this->assertSame('created', $c->fresh()->status, 'transisi melompat dilewati');

        $p = $this->produk();
        $stokAwal = $p->fresh()->stock;
        $terjualAwal = $p->fresh()->sold_count;
        $this->actingAs($this->pemilik())->post('/pesanan/bulk-status',
            ['ids' => [$a->id], 'status' => 'cancelled', 'konfirmasi' => '1']);
        $this->assertSame($stokAwal + 1, $p->fresh()->stock);
        $this->assertSame(max(0, $terjualAwal - 1), $p->fresh()->sold_count);
        // Bulk batal ulang tidak mengembalikan stok dua kali.
        $this->actingAs($this->pemilik())->post('/pesanan/bulk-status',
            ['ids' => [$a->id], 'status' => 'cancelled', 'konfirmasi' => '1']);
        $this->assertSame($stokAwal + 1, $p->fresh()->stock);
    }

    public function test_notifikasi_sambungan_saklar_dan_fondasi_jujur(): void
    {
        config(['mail.default' => 'log']);
        $storeId = $this->pemilik()->store_id;
        SambunganToko::create(['store_id' => $storeId, 'channel' => 'email', 'status' => 'persiapan',
            'external_id' => 'toko@contoh.id', 'notifikasi_aktif' => true,
            'pengaturan' => ['jenis_pesanan' => true]]);
        SambunganToko::create(['store_id' => $storeId, 'channel' => 'telegram', 'status' => 'belum',
            'notifikasi_aktif' => true, 'pengaturan' => ['jenis_pesanan' => true]]);
        SambunganToko::create(['store_id' => $storeId, 'channel' => 'discord', 'status' => 'terhubung',
            'webhook_url_encrypted' => Crypt::encryptString('https://discord.com/api/webhooks/123/abc'),
            'notifikasi_aktif' => true, 'pengaturan' => ['jenis_pesanan' => true]]);
        Http::fake(['discord.com/*' => Http::response('', 204)]);

        $order = $this->buatOrder(['status' => 'paid']);
        $res = $this->actingAs($this->pemilik())->post('/pesanan/' . $order->id . '/status', ['status' => 'packed']);
        $pesan = session('sukses');
        $this->assertStringContainsString('Kabar terkirim ke Discord', $pesan);
        $this->assertStringContainsString('pengirim email belum aktif', $pesan);
        $this->assertStringContainsString('belum terkirim', $pesan);
        $this->assertStringNotContainsString('terkirim ke Email', $pesan);
        $this->assertDatabaseHas('jurnal_sambungan', ['channel' => 'email', 'status' => 'persiapan']);
        $this->assertDatabaseHas('jurnal_sambungan', ['channel' => 'discord', 'status' => 'ok']);
        $this->assertDatabaseHas('jurnal_sambungan', ['channel' => 'telegram', 'status' => 'ditahan']);

        // Saklar mati: tidak ada jurnal notifikasi baru.
        SambunganToko::where('store_id', $storeId)->update(['notifikasi_aktif' => false]);
        $jumlah = JurnalSambungan::where('aksi', 'notifikasi')->count();
        $this->actingAs($this->pemilik())->post('/pesanan/' . $order->id . '/status', ['status' => 'shipped']);
        $this->assertSame($jumlah, JurnalSambungan::where('aksi', 'notifikasi')->count());

        $this->actingAs($this->pemilik())->get('/pesanan')->assertOk()
            ->assertSee('Fondasi persiapan, pengirim email belum aktif');
    }

    public function test_checkout_menyimpan_snapshot_alamat(): void
    {
        $p = $this->produk();
        $this->actingAs($this->pembeli())->post('/toko/keranjang/' . $p->id);
        $this->actingAs($this->pembeli())->post('/toko/checkout', [
            'buyer_name' => 'Rani', 'alamat' => 'Jl. Snapshot Checkout 1, Semarang', 'metode' => 'cod',
        ])->assertRedirect();
        $order = Order::latest('id')->firstOrFail();
        $this->assertSame('Jl. Snapshot Checkout 1, Semarang', $order->shipping_address);
    }
}
