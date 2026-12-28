<?php
namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Kupon;
use App\Models\Order;
use App\Models\PeringatanProduk;
use App\Models\Product;
use App\Models\User;
use App\Services\Asisten\AsistenToko;
use App\Support\PantauHarga;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PantauHargaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['services.gemini.key' => '']);
    }

    private function pembeli(): User { return User::where('email', 'pembeli@contoh.id')->firstOrFail(); }
    private function pemilik(): User { return User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail(); }
    private function runner(): Product { return Product::where('name', 'Sepatu Runner X')->firstOrFail(); }

    public function test_target_persen_custom_ubah_berhenti_dan_tampilan(): void
    {
        $p = $this->runner();
        $this->actingAs($this->pembeli())->get('/toko/produk/' . $p->id)->assertOk()
            ->assertSee('Pantau Harga')->assertSee('Tunggu Diskon')->assertSee('Turun 10%')
            ->assertSee('Rp225.000')->assertDontSee('harga lantai Rp');

        $this->actingAs($this->pembeli())->post('/toko/produk/' . $p->id . '/pantau-harga', [
            'persen_target' => 10, 'kabari_aplikasi' => 1, 'sekali_saja' => 1,
        ])->assertRedirect()->assertSessionHas('sukses');
        $this->assertDatabaseHas('peringatan_produk', [
            'user_id' => $this->pembeli()->id, 'product_id' => $p->id, 'jenis' => 'harga',
            'harga_target' => 225000, 'persen_target' => 10, 'aktif' => 1,
        ]);

        $this->actingAs($this->pembeli())->post('/toko/produk/' . $p->id . '/pantau-harga', [
            'harga_target' => 219000, 'kabari_aplikasi' => 1, 'kabari_email' => 1, 'sekali_saja' => 1,
        ])->assertRedirect();
        $pantau = PeringatanProduk::firstOrFail();
        $this->assertSame(219000, $pantau->harga_target);
        $this->assertNull($pantau->persen_target);
        $this->assertTrue($pantau->kabari_email);
        $this->assertTrue($pantau->berlaku_sampai->isFuture());

        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertOk()
            ->assertSee('Pantauan Harga aktif')->assertSee('Berhenti Memantau');
        $this->actingAs($this->pembeli())->post('/toko/pantau-harga/' . $pantau->id . '/berhenti')
            ->assertRedirect();
        $this->assertFalse($pantau->fresh()->aktif);
    }

    public function test_harga_katalog_mencapai_target_notifikasi_sekali(): void
    {
        $p = $this->runner();
        PantauHarga::simpan($this->pembeli(), $p, 225000, 10);
        $p->update(['price' => 219000]);
        $hasil = PantauHarga::cekSemua();
        $this->assertSame(1, $hasil['tercapai']);
        $pantau = PeringatanProduk::firstOrFail();
        $this->assertFalse($pantau->aktif);
        $this->assertNotNull($pantau->notifikasi_pada);
        $this->assertSame(0, PantauHarga::cekSemua()['tercapai']);
        $this->actingAs($this->pembeli())->get('/toko/notifikasi')->assertOk()
            ->assertSee('Harga turun melewati targetmu: Sepatu Runner X')
            ->assertSee('Rp219.000')->assertSee('Lihat Produk');
    }

    public function test_kupon_layak_dan_deal_sendiri_memicu_tanpa_bocor_lantai(): void
    {
        $p = $this->runner();
        Kupon::create(['store_id' => $p->store_id, 'kode' => 'PANTAU15', 'jenis' => 'persen',
            'persen' => 15, 'aktif' => true, 'status' => 'aktif', 'target' => 'semua']);
        [$pantau] = PantauHarga::simpan($this->pembeli(), $p, 220000, null);
        $this->assertSame('Kupon PANTAU15', $pantau->sumber_terakhir);
        $this->assertSame(212500, $pantau->harga_terakhir_dicek);
        $this->assertNotNull($pantau->notifikasi_pada);

        $court = Product::where('name', 'Sepatu Court Putih')->firstOrFail();
        $deal = Order::create(['store_id' => $court->store_id, 'user_id' => $this->pembeli()->id,
            'product_id' => $court->id, 'buyer_name' => 'Rani', 'qty' => 1,
            'final_price' => (int) ($court->price * 0.8), 'source' => 'agent', 'status' => 'created',
            'deal_expires_at' => now()->addDay()]);
        [$pantauDeal] = PantauHarga::simpan($this->pembeli(), $court,
            PantauHarga::targetPersen((int) $court->price, 15), 15);
        $this->assertSame($deal->id, $pantauDeal->deal_order_id);
        $this->assertSame('Deal nego kamu', $pantauDeal->sumber_terakhir);
    }

    public function test_penjual_dan_target_tidak_sah_ditolak(): void
    {
        $p = $this->runner();
        $this->actingAs($this->pemilik())->post('/toko/produk/' . $p->id . '/pantau-harga', [
            'persen_target' => 10, 'kabari_aplikasi' => 1,
        ])->assertForbidden();
        $this->actingAs($this->pembeli())->post('/toko/produk/' . $p->id . '/pantau-harga', [
            'harga_target' => $p->price, 'kabari_aplikasi' => 1,
        ])->assertRedirect()->assertSessionHas('gagal');
        $this->assertSame(0, PeringatanProduk::count());
    }

    public function test_chip_chat_dan_perintah_asisten(): void
    {
        $p = $this->runner();
        $conv = Conversation::create(['store_id' => $p->store_id, 'user_id' => $this->pembeli()->id,
            'product_id' => $p->id, 'buyer_name' => 'Rani', 'channel' => 'agent', 'status' => 'agent']);
        $this->actingAs($this->pembeli())->get('/toko/chat/' . $conv->id)->assertOk()
            ->assertSee('Pantau Harga')->assertSee('Tunggu Diskon')->assertSee('Atur sendiri');

        $asisten = new AsistenToko();
        $asisten->izinDisetujui = true;
        $hasil = $asisten->jawabPembeli('pantau harga Sepatu Runner X target 225 ribu');
        $this->assertStringContainsString('Pantau Harga Sepatu Runner X aktif', $hasil['teks']);
        $this->assertDatabaseHas('peringatan_produk', ['product_id' => $p->id, 'harga_target' => 225000]);
        $berhenti = $asisten->jawabPembeli('berhenti pantau harga Sepatu Runner X');
        $this->assertStringContainsString('sudah dihentikan', $berhenti['teks']);
        $this->assertFalse(PeringatanProduk::firstOrFail()->aktif);
    }

    public function test_email_hanya_bila_mailer_nyata_dan_kedaluwarsa(): void
    {
        Mail::fake();
        config(['mail.default' => 'smtp']);
        $p = $this->runner();
        PantauHarga::simpan($this->pembeli(), $p, 225000, 10, true, true, true);
        $p->update(['price' => 220000]);
        PantauHarga::cekSemua();
        $this->assertNotNull(PeringatanProduk::firstOrFail()->email_pada);

        $court = Product::where('name', 'Sepatu Court Putih')->firstOrFail();
        [$pantau] = PantauHarga::simpan($this->pembeli(), $court,
            PantauHarga::targetPersen((int) $court->price, 5), 5);
        $pantau->update(['berlaku_sampai' => now()->subMinute()]);
        $hasil = PantauHarga::cekSemua();
        $this->assertSame(1, $hasil['kedaluwarsa']);
        $this->assertFalse($pantau->fresh()->aktif);
    }
}
