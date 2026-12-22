<?php
namespace Tests\Feature;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\ReviewAudit;
use App\Models\ReviewTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UlasanPenjualTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function pemilik(): User { return User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail(); }
    private function runner(): Product { return Product::where('name', 'Sepatu Runner X')->firstOrFail(); }
    private function buat(array $isi = []): Review {
        return Review::create(array_merge(['product_id' => $this->runner()->id, 'buyer_name' => 'Uji Pembeli',
            'rating' => 5, 'body' => 'Kualitas bagus, pengiriman cepat sampai.'], $isi));
    }

    public function test_ringkasan_distribusi_tren_analisis_dan_peringatan(): void {
        $this->buat(['rating' => 1, 'buyer_name' => 'Kecewa', 'body' => 'Pengiriman lama sekali, belum sampai. Ukuran sempit.']);
        $this->buat(['rating' => 3, 'buyer_name' => 'Biasa', 'body' => 'Harga mahal menurut saya.']);
        $this->actingAs($this->pemilik())->get('/ulasan')->assertOk()
            ->assertSee('Ringkasan rating')->assertSee('Tren 6 bulan')
            ->assertSee('Analisis tema dan sentimen')->assertSee('Pengiriman')
            ->assertSee('Peringatan bintang rendah')->assertSee('Ekspor Excel (XLSX)')->assertSee('CSV cadangan')
            ->assertSee('Template balasan')->assertSee('Target respons');
    }

    public function test_saring_cari_rating_status_produk_dan_urut(): void {
        $this->buat(['buyer_name' => 'Sari Unik', 'rating' => 2, 'body' => 'Dus penyok parah.']);
        $this->actingAs($this->pemilik())->get('/ulasan?q=Sari+Unik')->assertOk()
            ->assertSee('Dus penyok parah')->assertDontSee('Solnya empuk');
        $this->actingAs($this->pemilik())->get('/ulasan?rating=2')->assertOk()->assertSee('Sari Unik');
        $this->actingAs($this->pemilik())->get('/ulasan?status=rendah')->assertOk()->assertSee('Sari Unik');
        $this->actingAs($this->pemilik())->get('/ulasan?produk=' . $this->runner()->id . '&urut=rating-rendah')
            ->assertOk()->assertSee('Sepatu Runner X');
    }

    public function test_template_simpan_pakai_bulk_dan_hapus_idor(): void {
        $a = $this->buat(); $b = $this->buat(['buyer_name' => 'Lain']);
        $this->actingAs($this->pemilik())->post('/ulasan/template',
            ['judul' => 'Terima kasih', 'isi' => 'Terima kasih sudah belanja di toko kami.'])
            ->assertRedirect();
        $tpl = ReviewTemplate::firstOrFail();
        $this->actingAs($this->pemilik())->get('/ulasan')->assertOk()->assertSee('Pakai template');
        $this->actingAs($this->pemilik())->post('/ulasan/bulk',
            ['ids' => [$a->id, $b->id], 'template_id' => $tpl->id, 'aksi' => 'balas'])->assertRedirect();
        $this->assertSame('Terima kasih sudah belanja di toko kami.', $a->fresh()->balasan_toko);
        $this->assertSame('Terima kasih sudah belanja di toko kami.', $b->fresh()->balasan_toko);
        $lain = ReviewTemplate::create(['store_id' => Product::where('store_id', '!=', $this->pemilik()->store_id)->firstOrFail()->store_id,
            'judul' => 'Milik lain', 'isi' => 'Jangan dipakai']);
        $this->actingAs($this->pemilik())->delete('/ulasan/template/' . $lain->id)->assertForbidden();
        $this->actingAs($this->pemilik())->post('/ulasan/bulk',
            ['ids' => [$a->id], 'template_id' => $lain->id, 'aksi' => 'balas'])->assertForbidden();
    }

    public function test_usulan_agen_wajib_persetujuan_dan_bisa_diedit_atau_ditolak(): void {
        $u = $this->buat(['rating' => 1, 'body' => 'Pengiriman lama, kecewa.']);
        $this->actingAs($this->pemilik())->post('/ulasan/' . $u->id . '/usulan')->assertRedirect();
        $u->refresh();
        $this->assertNotNull($u->usulan_balasan);
        $this->assertNull($u->balasan_toko, 'Usulan agen tidak boleh terkirim sendiri');
        $this->get('/toko/produk/' . $this->runner()->id . '/ulasan')->assertOk()
            ->assertDontSee($u->usulan_balasan);
        $this->actingAs($this->pemilik())->post('/ulasan/' . $u->id . '/usulan/setujui',
            ['balasan' => 'Mohon maaf, kami periksa pengirimannya sekarang.'])->assertRedirect();
        $this->assertSame('Mohon maaf, kami periksa pengirimannya sekarang.', $u->fresh()->balasan_toko);
        $v = $this->buat(['buyer_name' => 'Tolak']);
        $this->actingAs($this->pemilik())->post('/ulasan/' . $v->id . '/usulan');
        $this->actingAs($this->pemilik())->post('/ulasan/' . $v->id . '/usulan/tolak')->assertRedirect();
        $this->assertNull($v->fresh()->usulan_balasan);
        $this->assertNull($v->fresh()->balasan_toko);
    }

    public function test_bulk_usulan_tidak_mengirim(): void {
        $a = $this->buat(); $b = $this->buat(['buyer_name' => 'Dua']);
        $this->actingAs($this->pemilik())->post('/ulasan/bulk',
            ['ids' => [$a->id, $b->id], 'aksi' => 'usulan'])->assertRedirect();
        $this->assertNotNull($a->fresh()->usulan_balasan);
        $this->assertNull($a->fresh()->balasan_toko);
        $this->assertNull($b->fresh()->balasan_toko);
    }

    public function test_sembunyi_tidak_menghapus_dan_alasan_internal_tidak_ke_pembeli(): void {
        $u = $this->buat(['body' => 'Isi ulasan yang disembunyikan xyz.']);
        $this->actingAs($this->pemilik())->post('/ulasan/' . $u->id . '/sembunyi',
            ['alasan' => 'Alasan internal rahasia penjual'])->assertRedirect();
        $this->assertDatabaseHas('reviews', ['id' => $u->id]);
        $this->assertNotNull($u->fresh()->disembunyikan_pada);
        $this->get('/toko/produk/' . $this->runner()->id . '/ulasan')->assertOk()
            ->assertDontSee('Isi ulasan yang disembunyikan xyz')
            ->assertDontSee('Alasan internal rahasia penjual');
        $this->get('/toko/produk/' . $this->runner()->id)->assertOk()
            ->assertDontSee('Isi ulasan yang disembunyikan xyz');
        $this->actingAs($this->pemilik())->get('/ulasan?status=tersembunyi')->assertOk()
            ->assertSee('Isi ulasan yang disembunyikan xyz')
            ->assertSee('Alasan internal rahasia penjual');
        $this->actingAs($this->pemilik())->post('/ulasan/' . $u->id . '/tampil-lagi')->assertRedirect();
        $this->assertNull($u->fresh()->disembunyikan_pada);
        $this->get('/toko/produk/' . $this->runner()->id . '/ulasan')->assertOk()
            ->assertSee('Isi ulasan yang disembunyikan xyz');
    }

    public function test_laporan_tinjau_sembunyi_dan_tetap_dengan_jejak(): void {
        $u = $this->buat(['body' => 'Kata kasar contoh laporan.']);
        $this->actingAs($this->pemilik())->post('/ulasan/' . $u->id . '/lapor',
            ['alasan' => 'Mengandung kata kasar'])->assertRedirect();
        $this->actingAs($this->pemilik())->get('/ulasan?status=dilaporkan')->assertOk()
            ->assertSee('menunggu tinjau')->assertSee('Mengandung kata kasar');
        $this->actingAs($this->pemilik())->post('/ulasan/' . $u->id . '/tinjau', ['hasil' => 'sembunyi'])
            ->assertRedirect();
        $this->assertNotNull($u->fresh()->disembunyikan_pada);
        $this->assertSame('sembunyi', $u->fresh()->hasil_tinjau);
        $this->assertTrue(ReviewAudit::where('review_id', $u->id)
            ->where('aksi', 'like', 'tinjau selesai%')->exists());
        $v = $this->buat(['buyer_name' => 'Tetap', 'body' => 'Kritik wajar soal harga mahal.']);
        $this->actingAs($this->pemilik())->post('/ulasan/' . $v->id . '/lapor', ['alasan' => 'Dicurigai spam']);
        $this->actingAs($this->pemilik())->post('/ulasan/' . $v->id . '/tinjau', ['hasil' => 'tetap']);
        $this->assertNull($v->fresh()->disembunyikan_pada);
        $this->assertSame('tetap tampil', $v->fresh()->hasil_tinjau);
    }

    public function test_konteks_pesanan_chat_ambil_alih_dan_foto_terbaik(): void {
        $p = $this->runner();
        $conv = Conversation::create(['store_id' => $p->store_id, 'product_id' => $p->id,
            'buyer_name' => 'Foto Pembeli', 'status' => 'agent']);
        $order = Order::create(['store_id' => $p->store_id, 'conversation_id' => $conv->id,
            'product_id' => $p->id, 'buyer_name' => 'Foto Pembeli', 'qty' => 1,
            'final_price' => 250000, 'source' => 'agent', 'status' => 'done']);
        $u = $this->buat(['buyer_name' => 'Foto Pembeli', 'order_id' => $order->id,
            'foto' => '/images/logo.png', 'body' => 'Foto asli dari pembeli.']);
        $this->actingAs($this->pemilik())->get('/ulasan')->assertOk()
            ->assertSee('Foto ulasan terbaik')->assertSee('Lihat foto besar')
            ->assertSee('Konteks pesanan')->assertSee('Pesanan #' . $order->id)
            ->assertSee('/pesanan/' . $order->id . '/detail', false)
            ->assertSee('/kotak-masuk/' . $conv->id, false)
            ->assertSee('Ambil alih chat');
        $this->actingAs($this->pemilik())->post('/kotak-masuk/' . $conv->id . '/ambil-alih')->assertRedirect();
    }

    public function test_target_respons_pengingat_dan_ekspor_csv(): void {
        $lama = $this->buat(['buyer_name' => 'Lama Sekali']);
        $lama->forceFill(['created_at' => now()->subDays(3)])->save();
        $this->actingAs($this->pemilik())->post('/ulasan/target', ['target_jam' => 24])->assertRedirect();
        $this->actingAs($this->pemilik())->get('/ulasan')->assertOk()
            ->assertSee('Pengingat target respons')->assertSee('Lewat target 24 jam');
        $this->actingAs($this->pemilik())->get('/ulasan?status=lewat')->assertOk()->assertSee('Lama Sekali');
        $respons = $this->actingAs($this->pemilik())->get('/ulasan/ekspor.csv');
        $respons->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Lama Sekali', $respons->getContent());
        $this->assertStringContainsString('Rating', $respons->getContent());
    }

    public function test_idor_ulasan_toko_lain_ditolak_semua_aksi(): void {
        $lain = Product::where('store_id', '!=', $this->pemilik()->store_id)->firstOrFail();
        $u = Review::create(['product_id' => $lain->id, 'buyer_name' => 'Toko Lain',
            'rating' => 1, 'body' => 'Ulasan toko lain jangan disentuh.']);
        foreach (['balas' => ['balasan' => 'Halo'], 'usulan' => [], 'sembunyi' => ['alasan' => 'x'],
                  'lapor' => ['alasan' => 'x'], 'tampil-lagi' => []] as $aksi => $data) {
            $this->actingAs($this->pemilik())->post('/ulasan/' . $u->id . '/' . $aksi, $data)->assertForbidden();
        }
        $this->actingAs($this->pemilik())->get('/ulasan')->assertOk()
            ->assertDontSee('Ulasan toko lain jangan disentuh');
        $csv = $this->actingAs($this->pemilik())->get('/ulasan/ekspor.csv')->getContent();
        $this->assertStringNotContainsString('Ulasan toko lain jangan disentuh', $csv);
        $this->actingAs($this->pemilik())->post('/ulasan/bulk',
            ['ids' => [$u->id], 'balasan' => 'Halo', 'aksi' => 'balas'])->assertRedirect();
        $this->assertNull($u->fresh()->balasan_toko, 'Bulk tidak boleh menyentuh ulasan toko lain');
    }

    public function test_analisis_hanya_dari_ulasan_asli(): void {
        Review::query()->delete();
        $this->buat(['body' => 'Biasa saja menurut saya.', 'rating' => 3]);
        $this->actingAs($this->pemilik())->get('/ulasan')->assertOk()
            ->assertSee('Belum ada tema yang terdeteksi dari ulasan tampil');
    }
}
