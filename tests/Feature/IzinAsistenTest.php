<?php
namespace Tests\Feature;
use App\Models\Kupon;
use App\Models\Order;
use App\Models\PeringatanProduk;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IzinAsistenTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function pembeli(): User { return User::where('email', 'pembeli@contoh.id')->firstOrFail(); }
    private function aturIzin(array $izin): void {
        $u = $this->pembeli();
        $u->update(['preferences' => array_merge($u->preferences ?? [], $izin)]);
    }

    public function test_halaman_izin_ai_dan_saklar_tersimpan_di_akun(): void {
        $this->actingAs($this->pembeli())->get('/toko/pengaturan/izin-ai')->assertOk()
            ->assertSee('Izin Asisten AI')->assertSee('Asisten Bila')->assertSee('Minta izin untuk aksi tertentu')
            ->assertSee('Selalu minta izin')->assertSee('Memasukkan ke keranjang')
            ->assertSee('Memakai alamat tersimpan untuk ongkir');
        $this->actingAs($this->pembeli())->post('/toko/pengaturan/saklar', ['ai_keranjang' => 0, 'ai_mode_izin' => 'selalu']);
        $pref = $this->pembeli()->fresh()->preferences;
        $this->assertFalse($pref['ai_keranjang']);
        $this->assertSame('selalu', $pref['ai_mode_izin']);
        $this->get('/toko/pengaturan')->assertSee('Izin Asisten AI');
    }

    public function test_saklar_mati_menolak_keranjang_dan_riwayat(): void {
        $this->aturIzin(['ai_keranjang' => false, 'ai_riwayat_pesanan' => false]);
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'masukkan Sepatu Runner X ke keranjang']);
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('sedang mati di Pengaturan, Izin Asisten AI');
        $this->assertSame([], session('cart', []));
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'riwayat pembelianku']);
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('Melihat riwayat dan status pesanan');
    }

    public function test_mode_tertentu_minta_persetujuan_sebelum_keranjang_dan_peringatan(): void {
        $runner = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'masukkan Sepatu Runner X ke keranjang']);
        $this->assertSame([], session('cart', []));
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('Asisten meminta izinmu')->assertSee('Setuju, jalankan');
        $this->actingAs($this->pembeli())->post('/toko/asisten/izin', ['keputusan' => 'setuju']);
        $this->assertSame(1, session('cart')[$runner->id] ?? 0);

        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'kabari kalau Sepatu Runner X turun harga']);
        $this->assertDatabaseMissing('peringatan_produk', ['product_id' => $runner->id, 'jenis' => 'harga']);
        $this->actingAs($this->pembeli())->post('/toko/asisten/izin', ['keputusan' => 'batal']);
        $this->assertDatabaseMissing('peringatan_produk', ['product_id' => $runner->id, 'jenis' => 'harga']);
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('tidak saya jalankan');
    }

    public function test_mode_selalu_minta_persetujuan_sebelum_mencari(): void {
        $this->aturIzin(['ai_mode_izin' => 'selalu']);
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'Cari sepatu lari sekitar 200 ribu']);
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('Asisten meminta izinmu')
            ->assertDontSee('Sudah saya carikan');
        $this->actingAs($this->pembeli())->post('/toko/asisten/izin', ['keputusan' => 'setuju']);
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('Sepatu Runner X');
    }

    public function test_saklar_baru_tampil_dan_yang_membaca_ditolak_saat_mati(): void {
        $this->actingAs($this->pembeli())->get('/toko/pengaturan/izin-ai')->assertOk()
            ->assertSee('Membandingkan produk')->assertSee('Menyusun paket hemat anggaran')
            ->assertSee('Membaca ulasan produk')->assertSee('Mengingatkan ulasan yang belum ditulis')
            ->assertSee('Menyiapkan ringkasan checkout')->assertSee('Mengelola wishlist')
            ->assertSee('Memakai kupon promo saat checkout')->assertSee('Membatalkan pesanan belum dibayar');
        $this->aturIzin(['ai_bandingkan_produk' => false, 'ai_paket_hemat' => false,
            'ai_baca_ulasan' => false, 'ai_ingatkan_ulasan' => false, 'ai_ringkasan_checkout' => false]);
        foreach (['bandingkan Sepatu Runner X dan Sepatu Trail Pro', 'buatkan paket di bawah 300 ribu',
                  'kata pembeli soal Sepatu Runner X gimana', 'pesanan apa yang belum diulas',
                  'siapkan ringkasan checkout'] as $pesan) {
            $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => $pesan]);
            $this->actingAs($this->pembeli())->get('/toko/asisten')
                ->assertSee('sedang mati di Pengaturan, Izin Asisten AI');
        }
    }

    public function test_wishlist_minta_izin_lalu_setuju_dan_saklar_mati_menolak(): void {
        $runner = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'tambah Sepatu Runner X ke wishlist']);
        $this->assertDatabaseMissing('wishlists', ['user_id' => $this->pembeli()->id, 'product_id' => $runner->id]);
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('Asisten meminta izinmu')->assertSee('Mengelola wishlist');
        $this->actingAs($this->pembeli())->post('/toko/asisten/izin', ['keputusan' => 'setuju']);
        $this->assertDatabaseHas('wishlists', ['user_id' => $this->pembeli()->id, 'product_id' => $runner->id]);
        $this->aturIzin(['ai_wishlist' => false]);
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'hapus Sepatu Runner X dari wishlist']);
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('sedang mati di Pengaturan, Izin Asisten AI');
        $this->assertDatabaseHas('wishlists', ['user_id' => $this->pembeli()->id, 'product_id' => $runner->id]);
    }

    public function test_kupon_minta_izin_lalu_terpasang_dan_terisi_di_checkout(): void {
        $runner = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        Kupon::create(['store_id' => $runner->store_id, 'kode' => 'HEMAT10', 'persen' => 10, 'aktif' => true]);
        $this->withSession(['cart' => [$runner->id => 1]]);
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'pakai kupon promo terbaik untuk checkout']);
        $this->assertNull(session('kupon_pilihan'));
        $this->actingAs($this->pembeli())->post('/toko/asisten/izin', ['keputusan' => 'setuju']);
        $this->assertSame('HEMAT10', session('kupon_pilihan'));
        $this->actingAs($this->pembeli())->get('/toko/checkout')->assertOk()
            ->assertSee('value="HEMAT10"', false)->assertSee('dipilihkan Asisten Belanja');
        $this->aturIzin(['ai_kupon_promo' => false]);
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'pakai kupon promo untuk checkout']);
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('Memakai kupon promo saat checkout');
    }

    public function test_batal_pesanan_minta_izin_stok_kembali_dan_yang_dibayar_ditolak(): void {
        $runner = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $stokAwal = $runner->stock;
        $order = Order::create(['store_id' => $runner->store_id, 'user_id' => $this->pembeli()->id,
            'product_id' => $runner->id, 'buyer_name' => 'Rani', 'qty' => 2,
            'final_price' => $runner->price * 2, 'source' => 'human', 'status' => 'created']);
        $runner->decrement('stock', 2);
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'batalkan pesanan #' . $order->id]);
        $this->assertSame('created', $order->fresh()->status);
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('Asisten meminta izinmu')
            ->assertSee('Membatalkan pesanan belum dibayar');
        $this->actingAs($this->pembeli())->post('/toko/asisten/izin', ['keputusan' => 'setuju']);
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame($stokAwal, $runner->fresh()->stock);

        $dibayar = Order::create(['store_id' => $runner->store_id, 'user_id' => $this->pembeli()->id,
            'product_id' => $runner->id, 'buyer_name' => 'Rani', 'qty' => 1,
            'final_price' => $runner->price, 'source' => 'human', 'status' => 'paid']);
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'batalkan pesanan #' . $dibayar->id]);
        $this->actingAs($this->pembeli())->post('/toko/asisten/izin', ['keputusan' => 'setuju']);
        $this->assertSame('paid', $dibayar->fresh()->status);
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('tidak bisa saya batalkan');

        $this->aturIzin(['ai_batal_pesanan' => false]);
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'batalkan pesanan saya']);
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('sedang mati di Pengaturan, Izin Asisten AI');
    }

    public function test_alamat_ongkir_mati_tidak_memakai_kota_akun(): void {
        $this->aturIzin(['ai_alamat_ongkir' => false]);
        $this->actingAs($this->pembeli())->post('/toko/asisten', ['pesan' => 'ongkir Sepatu Runner X berapa']);
        $this->actingAs($this->pembeli())->get('/toko/asisten')->assertSee('belum tahu kota tujuanmu');
    }

    public function test_satu_halaman_satu_simpan_bila_dan_18_izin_pembeli(): void
    {
        $payload = [
            'preset' => 'custom', 'aktif' => 1,
            'kemampuan' => ['mic' => 0, 'bacakan' => 1, 'notifikasi' => 0],
            'mode_jam' => 'batas', 'jam_mulai' => '08:00', 'jam_selesai' => '20:00',
            'batas_nominal_persetujuan' => 250000, 'paham_dampak' => 1,
            'ai_mode_izin' => 'selalu', 'ai_keranjang' => 0, 'ai_cari_produk' => 1,
        ];
        foreach (array_keys(\App\Support\IzinAsisten::KEMAMPUAN) as $kunci) {
            $payload[$kunci] ??= 1;
        }
        $this->actingAs($this->pembeli())->post('/toko/pengaturan/izin-ai/simpan', $payload)
            ->assertRedirect()->assertSessionHas('sukses');
        $pref = $this->pembeli()->fresh()->preferences;
        $this->assertFalse($pref['nara_mic']);
        $this->assertFalse($pref['nara_notifikasi']);
        $this->assertSame('08:00', $pref['nara_jam_mulai']);
        $this->assertSame(250000, $pref['nara_batas_nominal']);
        $this->assertFalse($pref['ai_keranjang']);
        $this->assertTrue($pref['ai_cari_produk']);
        $this->assertSame('selalu', $pref['ai_mode_izin']);
    }

    public function test_penjual_melihat_asisten_nara_tanpa_izin_pembeli(): void
    {
        $penjual = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->actingAs($penjual)->get('/toko/pengaturan')->assertOk()
            ->assertSee('Asisten Nara')->assertSee('Semua izin Asisten Nara');
        $this->actingAs($penjual)->get('/toko/pengaturan/izin-ai')->assertOk()
            ->assertSee('Izin Asisten AI')->assertSee('Asisten Nara')
            ->assertSee('Preset cepat')->assertSee('Akses halaman dan aktivitas Nara')
            ->assertSee('Simpan Asisten Nara')
            ->assertDontSee('Cara Bila meminta izin')
            ->assertDontSee('Memasukkan ke keranjang');
    }
}
