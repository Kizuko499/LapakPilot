<?php
namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopKomponenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_menu_utama_muncul_di_etalase(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Keranjang')->assertSee('Notifikasi')->assertSee('Akun')->assertSee('Pesanan');
    }

    public function test_bar_bawah_beranimasi_pill_bergeser(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('id="bar-bawah"', false)
            ->assertSee('id="pill-bar-bawah"', false)
            ->assertSee('data-indeks-aktif="0"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('titik-bar-bawah', false)
            ->assertSee('prefers-reduced-motion', false);
        $this->actingAs(\App\Models\User::where('email', 'pembeli@contoh.id')->firstOrFail());
        $this->get('/toko/pesanan')->assertOk()
            ->assertSee('data-indeks-aktif="2"', false)
            ->assertSee('translateX(200%)', false);
        // Bar bawah hanya HP: breakpoint md ke atas disembunyikan tegas di CSS,
        // karena display grid .bar-bawah mengalahkan md:hidden Tailwind.
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('@media (min-width: 768px)', $css);
        $this->assertStringContainsString('.bar-bawah { display: none !important; }', $css);
        $this->assertStringContainsString('html { scroll-padding-bottom: 24px; }', $css);
    }

    public function test_bar_bawah_penjual_tiga_item_rata_dan_pembeli_lima_item(): void
    {
        $penjual = \App\Models\User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->actingAs($penjual)->get('/cara-pakai')->assertOk()
            ->assertSee('data-jumlah-item="3"', false)
            ->assertSee('--jumlah-bar-bawah: 3', false)
            ->assertSee('data-label-bar="Beranda"', false)
            ->assertSee('data-label-bar="Semua Toko"', false)
            ->assertSee('data-label-bar="Konsol"', false)
            ->assertSee('data-indeks-aktif="0"', false)
            ->assertSee('viewport-fit=cover', false);
        $this->actingAs($penjual)->get('/semua-toko')->assertOk()
            ->assertSee('data-indeks-aktif="1"', false)
            ->assertSee('translateX(100%)', false);

        $pembeli = \App\Models\User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->actingAs($pembeli)->get('/toko/akun')->assertOk()
            ->assertSee('data-jumlah-item="5"', false)
            ->assertSee('--jumlah-bar-bawah: 5', false)
            ->assertSee('data-indeks-aktif="4"', false);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('grid-template-columns: repeat(var(--jumlah-bar-bawah, 5), minmax(0, 1fr));', $css);
        $this->assertStringContainsString('width: calc((100% - 14px) / var(--jumlah-bar-bawah, 5));', $css);
        $this->assertStringContainsString('.kaki-ruang-bar-bawah { padding-bottom: calc(128px + env(safe-area-inset-bottom)); }', $css);
        $blade = file_get_contents(resource_path('views/layouts/shop.blade.php'));
        $this->assertStringContainsString("'Semua Toko' => '<path d=\"M4 10v10h16V10\"/>", $blade);
        $this->assertStringContainsString("'Konsol' => '<rect x=\"3.5\"", $blade);
    }

    public function test_avatar_anonim_pilihan_dan_cadangan_tanpa_huruf(): void
    {
        $pembeli = \App\Models\User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->actingAs($pembeli);
        $this->get('/toko/pengaturan/profil')->assertOk()
            ->assertSee('Pilih avatar anonim')
            ->assertSee('Pakai avatar Anonim Robot')
            ->assertSee('data-avatar-anonim', false);
        $this->post('/toko/akun/avatar', ['preset' => 'anonim-robot'])->assertRedirect();
        $this->assertSame('preset:anonim-robot', $pembeli->fresh()->avatar);
        $produk = Product::whereHas('reviews')->firstOrFail();
        $this->get('/toko/produk/' . $produk->id)->assertOk()
            ->assertSee('data-avatar-anonim', false);
    }

    public function test_banner_hp_potret_picture_responsif(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('data-banner-hp="nego-agen"', false)
            ->assertSee('data-banner-hp="asisten-belanja"', false)
            ->assertSee('media="(max-width: 1023px)"', false);
        $this->assertCount(5, \App\Support\BannerGambarHp::semua());
    }

    public function test_hapus_satu_notifikasi_milik_sendiri_dan_idor_ditolak(): void
    {
        $pembeli = \App\Models\User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $pesananSendiri = Order::where('user_id', $pembeli->id)->firstOrFail();
        $pesananOrang = Order::where('user_id', '!=', $pembeli->id)->whereNotNull('user_id')->first()
            ?? Order::whereNull('user_id')->firstOrFail();
        $this->actingAs($pembeli);
        $this->get('/toko/notifikasi')->assertOk()->assertSee('data-geser-hapus', false)->assertSee('>Hapus</button>', false);
        // IDOR: kunci pesanan akun lain ditolak dan tidak ikut terarsip.
        $this->post('/toko/notifikasi/tandai', ['aksi' => 'hapus',
            'kunci' => 'pesanan-' . $pesananOrang->id . '-' . $pesananOrang->status])->assertForbidden();
        $this->assertNotContains('pesanan-' . $pesananOrang->id . '-' . $pesananOrang->status,
            session('notif_diarsip', []));
        // Milik sendiri terhapus satu, kabar terhapus tampil.
        $kunci = 'pesanan-' . $pesananSendiri->id . '-' . $pesananSendiri->status;
        $this->post('/toko/notifikasi/tandai', ['aksi' => 'hapus', 'kunci' => $kunci])
            ->assertRedirect()->assertSessionHas('sukses', '1 notifikasi terhapus.');
        $this->assertContains($kunci, session('notif_diarsip', []));
        // Tandai semua dan bersihkan dibaca tetap jalan.
        $this->post('/toko/notifikasi/tandai', ['aksi' => 'semua'])->assertRedirect();
        $this->post('/toko/notifikasi/tandai', ['aksi' => 'bersihkan', 'kunci' => [$kunci]])->assertRedirect();
    }

    public function test_toolbar_saringan_ringkas_hanya_saat_scroll(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('id="bar-saringan"', false)
            ->assertSee('id="ruang-saringan"', false)
            ->assertSee('.bar-saringan.ringkas .toolbar-kanan{display:flex}', false)
            ->assertDontSee('.bar-saringan{top:68px;margin-left:-2rem', false);
    }

    public function test_mode_gelap_berlaku_di_etalase_dan_konsol_penjual(): void
    {
        session(['preferensi.mode_tampilan' => 'gelap']);
        $this->get('/')->assertOk()->assertSee('class="gelap"', false)->assertSee('ikon-lingkaran', false);
        $this->actingAs(\App\Models\User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail());
        $this->get('/konsol')->assertOk()->assertSee('class="gelap"', false);
    }

    public function test_latar_peringkat_level_pembeli_terpasang(): void
    {
        $this->actingAs(\App\Models\User::where('email', 'pembeli@contoh.id')->firstOrFail());
        $this->get('/toko/pengaturan/level')->assertOk()
            ->assertSee('/images/latar-peringkat-pemula.svg', false)
            ->assertSee('/images/latar-peringkat-pembeli-aktif.svg', false)
            ->assertSee('/images/latar-peringkat-pembeli-setia.svg', false)
            ->assertSee('/images/latar-peringkat-pembeli-andal.svg', false)
            ->assertSee('/images/latar-peringkat-master-nego.svg', false);
        foreach (['pemula', 'pembeli-aktif', 'pembeli-setia', 'pembeli-andal', 'master-nego'] as $slug) {
            $this->assertFileExists(public_path("images/latar-peringkat-{$slug}.svg"));
        }
    }

    public function test_keranjang_dan_checkout_membuat_pesanan_dan_mengurangi_stok(): void
    {
        $this->actingAs(\App\Models\User::where('email', 'pembeli@contoh.id')->firstOrFail());
        $sepatu = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $this->post('/toko/keranjang/' . $sepatu->id);
        $this->post('/toko/keranjang/' . $sepatu->id);
        $this->get('/toko/keranjang')->assertOk()->assertSee('Sepatu Runner X')->assertSee('Rp500.000')
            ->assertSee('href="/toko/produk/' . $sepatu->id . '"', false)
            ->assertSee('aria-label="Lihat produk Sepatu Runner X"', false);
        $this->post('/toko/checkout', [
            'buyer_name' => 'Rani', 'alamat' => 'Jl. Merdeka 1, Semarang', 'tujuan' => 'semarang', 'metode' => 'cod',
        ])->assertRedirect();
        $this->assertDatabaseHas('orders', ['buyer_name' => 'Rani', 'product_id' => $sepatu->id, 'qty' => 2, 'final_price' => 500000, 'source' => 'human']);
        $this->assertSame(12, $sepatu->fresh()->stock);
        $this->assertSame([], session('cart', []));
        $this->assertSame(67, Order::where('store_id', $sepatu->store_id)->count());
    }

    public function test_checkout_ditolak_bila_stok_kurang(): void
    {
        $this->actingAs(\App\Models\User::where('email', 'pembeli@contoh.id')->firstOrFail());
        $tas = Product::where('name', 'Sepatu Kanvas Kyo')->firstOrFail(); // stok 3
        session(['cart' => [$tas->id => 5]]);
        $this->post('/toko/checkout', [
            'buyer_name' => 'Rani', 'alamat' => 'Jl. X', 'tujuan' => 'luar', 'metode' => 'ewallet_dana',
        ]);
        $this->assertSame(66, Order::where('store_id', $tas->store_id)->count());
    }

    public function test_akun_dan_notifikasi_memakai_nama_sesi(): void
    {
        $this->post('/toko/akun', ['buyer_name' => 'Rani']);
        $this->get('/toko/akun')->assertOk()->assertSee('Rani');
        $this->get('/toko/notifikasi')->assertOk()->assertSee('Notifikasi');
    }

    public function test_panel_kategori_hp_bisa_digeser_turun_untuk_menutup(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('data-kategori-panel', false)
            ->assertSee('data-kategori-geser', false)
            ->assertSee('data-kategori-tutup', false)
            ->assertSee('Geser turun untuk menutup panel kategori')
            ->assertSee('data-kategori-portal', false)
            ->assertSee('place-items-center', false)
            ->assertSee('style="display:flex;width:36px;height:36px;align-items:center;justify-content:center;padding:0;line-height:0"', false)
            ->assertSee('style="display:block;width:16px;height:16px;flex:none"', false)
            ->assertSee("prefers-reduced-motion: reduce", false);
    }

    public function test_dropdown_kategori_pas_layar_dan_bisa_ditutup(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('data-kategori-menu', false)
            ->assertSee('lp-kategori-panel-sheet', false)
            ->assertSee('lp-kategori-panel-dropdown', false)
            ->assertSee('lp-kategori-grid', false)
            ->assertSee("details.contains(e.target)", false)
            ->assertSee("e.key === 'Escape'", false);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('width:min(340px,calc(100vw - 24px))', $css);
        $this->assertStringContainsString('max-height:min(78dvh,640px)', $css);
        $this->assertStringContainsString('grid-template-columns:repeat(2,minmax(0,1fr))', $css);
        $this->assertStringContainsString('html.gelap .lp-kategori-panel', $css);
    }
}
