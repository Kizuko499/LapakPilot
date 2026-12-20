<?php
namespace Tests\Feature;
use App\Models\AktivitasKeamanan;
use App\Models\Alamat;
use App\Models\Conversation;
use App\Models\Kupon;
use App\Models\Message;
use App\Models\Order;
use App\Models\PeringatanProduk;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Models\Wishlist;
use App\Support\LevelPembeli;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProfilPembeliTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function rani(): User { return User::where('email', 'pembeli@contoh.id')->firstOrFail(); }
    private function runner(): Product { return Product::where('name', 'Sepatu Runner X')->firstOrFail(); }
    private function pesananSelesai(User $u, int $final = 200000): Order {
        $p = $this->runner(); // harga katalog 250000
        return Order::create(['store_id' => $p->store_id, 'user_id' => $u->id, 'product_id' => $p->id,
            'buyer_name' => $u->name, 'qty' => 1, 'final_price' => $final, 'source' => 'agent', 'status' => 'done']);
    }

    public function test_level_dari_pesanan_selesai_dan_hemat_nego(): void {
        $this->assertSame('Pemula', LevelPembeli::hitung(0, 0)['nama']);
        $this->assertSame('Pembeli Aktif', LevelPembeli::hitung(1, 0)['nama']);
        $this->assertSame('Pembeli Setia', LevelPembeli::hitung(3, 50000)['nama']);
        $this->assertSame('Pembeli Aktif', LevelPembeli::hitung(3, 49999)['nama']);
        $this->assertSame('Master Nego', LevelPembeli::hitung(10, 500000)['nama']);
        $rani = $this->rani();
        Order::where('user_id', $rani->id)->delete();
        foreach (range(1, 3) as $i) $this->pesananSelesai($rani); // hemat 3 x 50000
        $this->actingAs($rani)->get('/toko/pengaturan/profil')->assertOk()
            ->assertSee('LEVEL PEMBELI')->assertSee('Pembeli Setia')->assertSee('Rp150.000');
        $this->actingAs($rani)->get('/toko/akun')->assertOk()->assertSee('Pembeli Setia')
            ->assertSee('/images/latar-kartu-statistik.svg', false)
            ->assertSee('Hemat 20% dari harga katalog')
            ->assertSee('data-hemat="150000"', false)
            ->assertSee('prefers-reduced-motion', false)
            ->assertSee('Kuponku')->assertDontSee('Kupon Promo')->assertSee('/toko/kupon', false)
            ->assertSee('menu-ikon-label', false)
            ->assertSee('Bantuan')->assertSee('/toko/bantuan', false);
        $this->actingAs($rani)->get('/toko/kupon')->assertOk()->assertSee('Kupon Promo');
        $this->actingAs($rani)->get('/toko/bantuan')->assertOk()->assertSee('Bantuan')->assertSee('Cara Pakai');
    }

    public function test_tab_level_pembeli_semua_peringkat_syarat_dan_benefit_jujur(): void {
        $rani = $this->rani();
        Order::where('user_id', $rani->id)->delete();
        foreach (range(1, 7) as $i) $this->pesananSelesai($rani, 250000 - 17714); // hemat sekitar Rp124.000
        $this->actingAs($rani)->get('/toko/pengaturan/level')->assertOk()
            ->assertSee('Level Pembeli')->assertSee('POSISIMU SEKARANG')
            ->assertSee('Pemula')->assertSee('Pembeli Aktif')->assertSee('Pembeli Setia')
            ->assertSee('Pembeli Andal')->assertSee('Master Nego')
            ->assertSee('Minimal 3 pesanan selesai')->assertSee('Rp50.000')
            ->assertSee('Minimal 10 pesanan selesai')->assertSee('Rp500.000')
            ->assertSee('Posisi kamu')->assertSee('BENEFIT')
            ->assertSee('benefit level adalah pengakuan dan lencana')
            ->assertSee('tidak mengubah harga');
        $this->actingAs($rani)->get('/toko/akun')->assertOk()
            ->assertSee('/toko/pengaturan/level', false)->assertSee('Pembeli Setia');
        $this->actingAs($rani)->get('/toko/pengaturan')->assertOk()->assertSee('Level Pembeli');
        $this->assertCount(5, LevelPembeli::daftar());
    }

    public function test_ikon_transaksi_gemini_di_akun_dengan_label_dan_lencana(): void {
        $rani = $this->rani();
        $this->actingAs($rani)->get('/toko/akun')->assertOk()
            ->assertSee('Menunggu bayar')->assertSee('Ikon Menunggu bayar')
            ->assertSee('Ikon Dibayar')->assertSee('Ikon Dikemas')
            ->assertSee('Ikon Dikirim')->assertSee('Ikon Selesai')
            ->assertSee('data:image/jpeg;base64,', false)
            ->assertDontSee('>Dibuat<', false);
        $this->assertCount(5, \App\Support\IkonTransaksiGambar::semua());
    }

    public function test_uang_besar_ringkas_tidak_keluar_kotak_statistik(): void {
        $this->assertSame('Rp124.000', \App\Support\Uang::ringkas(124000));
        $this->assertSame('Rp1,2 jt', \App\Support\Uang::ringkas(1200000));
        $this->assertSame('Rp1,2 M', \App\Support\Uang::ringkas(1234567890));
        $this->assertSame('text-xl', \App\Support\Uang::kelasUkuran('Rp124.000'));
        $this->assertSame('text-sm', \App\Support\Uang::kelasUkuran('Rp123.456.789.000'));
        $rani = $this->rani();
        Order::where('user_id', $rani->id)->delete();
        $this->runner()->update(['price' => 2000000000]);
        $this->pesananSelesai($rani, 1);
        $this->actingAs($rani)->get('/toko/pengaturan/profil')->assertOk()
            ->assertSee('Rp2 M')->assertSee('Rp1.999.999.999')
            ->assertSee('Hemat nego pesanan selesai');
    }

    public function test_statistik_akun_data_asli_di_profil(): void {
        $rani = $this->rani();
        Order::where('user_id', $rani->id)->delete();
        $order = $this->pesananSelesai($rani);
        $this->pesananSelesai($rani, 250000);
        Review::create(['product_id' => $this->runner()->id, 'user_id' => $rani->id,
            'order_id' => $order->id, 'buyer_name' => 'Rani', 'rating' => 5, 'body' => 'Bagus']);
        Wishlist::create(['user_id' => $rani->id, 'product_id' => $this->runner()->id]);
        $this->actingAs($rani)->get('/toko/pengaturan/profil')->assertOk()
            ->assertSee('Pesanan (2 selesai)')->assertSee('Hemat nego pesanan selesai')
            ->assertSee('Rp50.000')->assertSee('Ulasan yang kamu tulis')
            ->assertSee('Produk di wishlist');
    }

    public function test_alamat_rumah_kos_kantor_dikelola_dari_profil(): void {
        $rani = $this->rani();
        foreach (['Rumah', 'Kos', 'Kantor'] as $label) {
            $this->actingAs($rani)->post('/toko/pengaturan/alamat', [
                'label' => $label, 'kota' => 'Rembang', 'alamat' => 'Jl. ' . $label . ' 1',
            ])->assertRedirect();
        }
        $this->assertSame(3, Alamat::where('user_id', $rani->id)->count());
        $this->actingAs($rani)->get('/toko/pengaturan/profil')->assertOk()
            ->assertSee('Alamat tersimpan')->assertSee('Rumah')->assertSee('Kos')->assertSee('Kantor');
        $kos = Alamat::where('label', 'Kos')->firstOrFail();
        $this->actingAs($rani)->post('/toko/pengaturan/alamat/' . $kos->id . '/ubah', [
            'label' => 'Kos', 'kota' => 'Semarang', 'alamat' => 'Jl. Kos Baru 9',
        ])->assertSessionHas('sukses');
        $this->assertSame('Jl. Kos Baru 9', $kos->fresh()->alamat);
        $this->actingAs($rani)->post('/toko/pengaturan/alamat/' . $kos->id . '/utama')->assertSessionHas('sukses');
        $this->assertTrue($kos->fresh()->utama);
        $this->assertSame('Semarang', $rani->fresh()->city);
        $lain = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->actingAs($lain)->post('/toko/pengaturan/alamat/' . $kos->id . '/ubah', [
            'label' => 'Kos', 'kota' => 'X', 'alamat' => 'Y',
        ])->assertForbidden();
    }

    public function test_saklar_notifikasi_menyaring_jenis_di_halaman_notifikasi(): void {
        $rani = $this->rani();
        $p = $this->runner();
        $order = $this->pesananSelesai($rani);
        $conv = Conversation::create(['store_id' => $p->store_id, 'user_id' => $rani->id,
            'product_id' => $p->id, 'buyer_name' => 'Rani', 'status' => 'agent']);
        Message::create(['conversation_id' => $conv->id, 'sender' => 'agent', 'body' => 'Balasan agen uji']);
        PeringatanProduk::create(['user_id' => $rani->id, 'product_id' => $p->id,
            'jenis' => 'harga', 'harga_awal' => $p->price + 10000, 'aktif' => true]);
        Kupon::create(['store_id' => $p->store_id, 'kode' => 'PROMO10', 'persen' => 10, 'aktif' => true]);
        AktivitasKeamanan::create(['user_id' => $rani->id, 'jenis' => 'Masuk ke akun', 'ip_address' => '127.0.0.9']);

        // Semua menyala termasuk promo: semua jenis tampil.
        $this->actingAs($rani)->post('/toko/pengaturan/saklar', ['notif_promo' => 1]);
        $this->actingAs($rani)->get('/toko/notifikasi')->assertOk()
            ->assertSee('Peringatan masuk baru')->assertSee('Harga turun')
            ->assertSee('PROMO10')->assertSee('Pesanan #' . $order->id)->assertSee('Balasan agen uji');
        // Peringatan harga sekali tampil lalu nonaktif; buat lagi untuk uji saklar mati.
        PeringatanProduk::where('user_id', $rani->id)->update(['aktif' => true]);

        foreach (['notif_pesanan', 'notif_chat', 'notif_promo', 'notif_peringatan_harga', 'notif_keamanan'] as $k) {
            $this->actingAs($rani)->post('/toko/pengaturan/saklar', [$k => 0]);
        }
        $pref = $rani->fresh()->preferences;
        foreach (['notif_pesanan', 'notif_chat', 'notif_promo', 'notif_peringatan_harga', 'notif_keamanan'] as $k) {
            $this->assertFalse($pref[$k], $k);
        }
        $this->actingAs($rani)->get('/toko/notifikasi')->assertOk()
            ->assertDontSee('Peringatan masuk baru')->assertDontSee('Harga turun')
            ->assertDontSee('PROMO10')->assertDontSee('Balasan agen uji');
        // Saklar mati tidak menghabiskan peringatan harga.
        $this->assertTrue(PeringatanProduk::where('user_id', $rani->id)->first()->aktif);
        $this->actingAs($rani)->get('/toko/pengaturan/notifikasi')->assertOk()
            ->assertSee('Status pesanan')->assertSee('Promo')->assertSee('Peringatan harga dan stok')
            ->assertSee('Chat agen')->assertSee('Peringatan masuk baru');
    }

    public function test_unduh_kode_pemulihan_saat_ditampilkan_sekali_hash_tersimpan(): void {
        $rani = $this->rani();
        $this->actingAs($rani)->post('/toko/pengaturan/keamanan/2fa/aktifkan', ['sandi' => 'password']);
        $secret = $rani->fresh()->two_factor_secret;
        $res = $this->actingAs($rani)->post('/toko/pengaturan/keamanan/2fa/konfirmasi',
            ['kode' => Totp::kode($secret)]);
        $polos = session('kode_pemulihan');
        $this->assertCount(8, $polos);
        $tersimpan = $rani->fresh()->two_factor_recovery_codes;
        foreach ($polos as $kode) {
            $this->assertContains(hash('sha256', $kode), $tersimpan);
            $this->assertNotContains($kode, $tersimpan);
        }
        $this->actingAs($rani)->get('/toko/pengaturan/keamanan')->assertOk()
            ->assertSee('Unduh file teks kode pemulihan')
            ->assertSee('lapakpilot-kode-pemulihan.txt', false)
            ->assertSee($polos[0]);
        // Kunjungan berikutnya kode lama tidak ditampilkan ulang.
        $this->actingAs($rani)->get('/toko/pengaturan/keamanan')->assertOk()
            ->assertDontSee('Unduh file teks kode pemulihan')->assertDontSee($polos[0]);
    }

    public function test_akhiri_sesi_per_perangkat_dari_tabel_sessions(): void {
        $rani = $this->rani();
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert([
            ['id' => 'sesi-hp', 'user_id' => $rani->id, 'ip_address' => '127.0.0.2',
             'user_agent' => 'Mozilla/5.0 (Linux; Android 14) Chrome/120.0', 'payload' => 'x', 'last_activity' => time()],
            ['id' => 'sesi-orang-lain', 'user_id' => $rani->id + 999, 'ip_address' => '127.0.0.3',
             'user_agent' => 'uji', 'payload' => 'x', 'last_activity' => time()],
        ]);
        $this->actingAs($rani)->get('/toko/pengaturan/keamanan')->assertOk()
            ->assertSee('Perangkat masuk')->assertSee('Android')->assertSee('Akhiri perangkat ini');
        $this->actingAs($rani)->post('/toko/pengaturan/keamanan/sesi/sesi-hp/akhiri', ['sandi' => 'salah'])
            ->assertSessionHasErrors('sandi');
        $this->assertDatabaseHas('sessions', ['id' => 'sesi-hp']);
        $this->actingAs($rani)->post('/toko/pengaturan/keamanan/sesi/sesi-hp/akhiri', ['sandi' => 'password'])
            ->assertSessionHas('sukses');
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-hp']);
        $this->assertDatabaseHas('aktivitas_keamanan',
            ['user_id' => $rani->id, 'jenis' => 'Sesi satu perangkat diakhiri']);
        // Sesi milik akun lain tidak bisa diakhiri.
        $this->actingAs($rani)->post('/toko/pengaturan/keamanan/sesi/sesi-orang-lain/akhiri', ['sandi' => 'password'])
            ->assertSessionHasErrors('sandi');
        $this->assertDatabaseHas('sessions', ['id' => 'sesi-orang-lain']);
    }

    public function test_daftar_perangkat_jujur_bila_driver_bukan_database(): void {
        $rani = $this->rani();
        config(['session.driver' => 'file']);
        $this->actingAs($rani)->get('/toko/pengaturan/keamanan')->assertOk()
            ->assertSee('bukan database')->assertDontSee('Akhiri perangkat ini');
        $this->actingAs($rani)->post('/toko/pengaturan/keamanan/sesi/apa-pun/akhiri', ['sandi' => 'password'])
            ->assertSessionHasErrors('sandi');
    }
}
