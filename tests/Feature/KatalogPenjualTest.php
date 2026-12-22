<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductEvent;
use App\Models\ProductHistory;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class KatalogPenjualTest extends TestCase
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

    public function test_katalog_thumbnail_cari_saring_urut_dan_kesehatan(): void
    {
        $p = $this->produk();
        $this->actingAs($this->pemilik())->get('/katalog')->assertOk()
            ->assertSee($p->name)->assertSee($p->image, false)
            ->assertSee('Kesehatan')->assertSee('belum tercatat')
            ->assertSee('Peringatan restock')->assertSee('Pabrik Sepatu Bandung Jaya');
        $this->actingAs($this->pemilik())->get('/katalog?q=Runner')->assertOk()
            ->assertSee('Sepatu Runner X')->assertDontSee('Sepatu Court Putih');
        $this->actingAs($this->pemilik())->get('/katalog?kategori=Olahraga&nego=bisa&stok=aman')->assertOk()
            ->assertSee('Sepatu Runner X')->assertDontSee('Sepatu Skate Corduroy');
        $this->actingAs($this->pemilik())->get('/katalog?stok=menipis')->assertOk()
            ->assertSee('Sepatu Kanvas Kyo')->assertDontSee('Sepatu Runner X');
        $this->actingAs($this->pemilik())->get('/katalog?urut=harga-tinggi')->assertOk()
            ->assertSeeInOrder(['Sepatu Runner X', 'Sepatu Kanvas Kyo']);
        $this->actingAs($this->pemilik())->get('/katalog?kesehatan=perlu')->assertOk()
            ->assertSee('Perlu dilengkapi');
        // Produk toko lain tidak bocor ke katalog.
        $lain = Product::where('store_id', '!=', $this->pemilik()->store_id)->firstOrFail();
        $this->actingAs($this->pemilik())->get('/katalog?q=' . urlencode($lain->name))->assertOk()
            ->assertSee('Tidak ada produk yang cocok');
    }

    public function test_edit_inline_validasi_dan_riwayat(): void
    {
        $p = $this->produk();
        $this->actingAs($this->pemilik())->postJson('/katalog/' . $p->id . '/inline',
            ['field' => 'price', 'value' => 240000])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame(240000, $p->fresh()->price);
        $this->actingAs($this->pemilik())->postJson('/katalog/' . $p->id . '/inline',
            ['field' => 'price', 'value' => 100000])->assertStatus(422);
        $this->actingAs($this->pemilik())->postJson('/katalog/' . $p->id . '/inline',
            ['field' => 'floor_price', 'value' => 999999])->assertStatus(422);
        $this->actingAs($this->pemilik())->postJson('/katalog/' . $p->id . '/inline',
            ['field' => 'stock', 'value' => -1])->assertStatus(422);
        $this->actingAs($this->pemilik())->postJson('/katalog/' . $p->id . '/inline',
            ['field' => 'stock', 'value' => 20])->assertOk();
        $this->assertDatabaseHas('product_history', [
            'product_id' => $p->id, 'field' => 'price', 'old_value' => '250000',
            'new_value' => '240000', 'source' => 'inline']);
        $this->assertDatabaseHas('product_history', [
            'product_id' => $p->id, 'field' => 'stock', 'new_value' => '20', 'source' => 'inline']);
        // IDOR inline produk toko lain ditolak.
        $lain = Product::where('store_id', '!=', $this->pemilik()->store_id)->firstOrFail();
        $this->actingAs($this->pemilik())->postJson('/katalog/' . $lain->id . '/inline',
            ['field' => 'stock', 'value' => 1])->assertNotFound();
    }

    public function test_saklar_aktif_nego_dan_lantai_tidak_dibuka_pembeli(): void
    {
        $p = $this->produk();
        $this->actingAs($this->pemilik())->post('/katalog/' . $p->id . '/saklar',
            ['jenis' => 'nego', 'nilai' => 0])->assertRedirect();
        $this->assertFalse($p->fresh()->negotiable);
        $this->assertSame(200000, $p->fresh()->floor_price);
        $this->get('/toko/produk/' . $p->id)->assertOk()
            ->assertSee('Harga Pas')->assertDontSee('200.000')->assertDontSee('200000');
        $this->actingAs($this->pemilik())->post('/katalog/' . $p->id . '/saklar',
            ['jenis' => 'nego', 'nilai' => 1])->assertRedirect();
        $this->assertTrue($p->fresh()->negotiable);

        $pas = Product::where('store_id', $this->pemilik()->store_id)->whereNull('floor_price')->firstOrFail();
        $this->actingAs($this->pemilik())->post('/katalog/' . $pas->id . '/saklar',
            ['jenis' => 'nego', 'nilai' => 1])->assertSessionHas('gagal');
        $this->assertFalse($pas->fresh()->negotiable);

        $this->actingAs($this->pemilik())->post('/katalog/' . $p->id . '/saklar',
            ['jenis' => 'aktif', 'nilai' => 0])->assertRedirect();
        $this->get('/toko/produk/' . $p->id)->assertNotFound();
    }

    public function test_bulk_aktif_kategori_arsip_pulihkan_dan_ekspor(): void
    {
        $produk = Product::where('store_id', $this->pemilik()->store_id)->orderBy('id')->limit(2)->get();
        $ids = $produk->pluck('id')->all();
        $this->actingAs($this->pemilik())->post('/katalog/bulk',
            ['ids' => $ids, 'aksi' => 'kategori', 'kategori' => 'Sepatu Lari'])->assertRedirect();
        $this->assertSame('Sepatu Lari', $produk[0]->fresh()->category);

        $this->actingAs($this->pemilik())->post('/katalog/bulk',
            ['ids' => $ids, 'aksi' => 'nonaktif'])->assertRedirect();
        $this->assertFalse($produk[0]->fresh()->is_active);
        $this->actingAs($this->pemilik())->post('/katalog/bulk',
            ['ids' => $ids, 'aksi' => 'aktif'])->assertRedirect();
        $this->assertTrue($produk[0]->fresh()->is_active);

        $ekspor = $this->actingAs($this->pemilik())->post('/katalog/bulk',
            ['ids' => $ids, 'aksi' => 'ekspor']);
        $ekspor->assertOk();
        $this->assertStringContainsString('katalog-terpilih.xlsx', $ekspor->headers->get('Content-Disposition'));
        $this->assertStringStartsWith("PK\x03\x04", $ekspor->getContent());
        $csv = $this->actingAs($this->pemilik())->post('/katalog/bulk',
            ['ids' => $ids, 'aksi' => 'ekspor-csv']);
        $csv->assertOk();
        $this->assertStringContainsString($produk[0]->name, $csv->getContent());
        $this->assertStringContainsString('harga_lantai', $csv->getContent());

        $this->actingAs($this->pemilik())->post('/katalog/bulk',
            ['ids' => $ids, 'aksi' => 'arsip'])->assertRedirect();
        $this->assertNotNull($produk[0]->fresh()->archived_at);
        $this->get('/toko/produk/' . $produk[0]->id)->assertNotFound();
        $this->actingAs($this->pemilik())->get('/katalog?status=arsip')->assertOk()
            ->assertSee($produk[0]->name)->assertSee('Pulihkan dari arsip');
        $this->actingAs($this->pemilik())->post('/katalog/bulk',
            ['ids' => $ids, 'aksi' => 'pulihkan'])->assertRedirect();
        $this->assertNull($produk[0]->fresh()->archived_at);
        $this->assertTrue($produk[0]->fresh()->is_active);

        // Bulk tidak menyentuh produk toko lain.
        $lain = Product::where('store_id', '!=', $this->pemilik()->store_id)->firstOrFail();
        $this->actingAs($this->pemilik())->post('/katalog/bulk',
            ['ids' => [$lain->id], 'aksi' => 'arsip'])->assertSessionHas('gagal');
        $this->assertNull($lain->fresh()->archived_at);
    }

    public function test_duplikat_dan_arsip_bukan_hapus_permanen(): void
    {
        $p = $this->produk();
        $this->actingAs($this->pemilik())->post('/katalog/' . $p->id . '/duplikat')
            ->assertRedirect();
        $salinan = Product::where('name', $p->name . ' (salinan)')->firstOrFail();
        $this->assertFalse($salinan->is_active);
        $this->assertSame(0, $salinan->sold_count);
        $this->assertSame($p->media()->count(), $salinan->media()->count());
        $this->assertSame($p->image, $salinan->image);

        $this->actingAs($this->pemilik())->delete('/katalog/' . $p->id)->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $p->id]);
        $this->assertNotNull($p->fresh()->archived_at);
        $this->actingAs($this->pemilik())->post('/katalog/' . $p->id . '/pulihkan')->assertRedirect();
        $this->assertNull($p->fresh()->archived_at);
    }

    public function test_statistik_tercatat_mulai_sekarang_dan_konversi_jujur(): void
    {
        $p = $this->produk();
        $this->actingAs($this->pemilik())->get('/katalog/' . $p->id . '/pratinjau')->assertOk()
            ->assertSee('belum tercatat')->assertSee('data-carousel', false)
            ->assertDontSee('Rp200.000');

        auth()->logout();
        $this->get('/toko/produk/' . $p->id)->assertOk();
        $this->actingAs($this->pembeli())->post('/toko/keranjang/' . $p->id, ['qty' => 2]);
        $this->actingAs($this->pembeli())->post('/toko/chat',
            ['buyer_name' => 'Rani', 'product_id' => $p->id]);
        $this->assertSame(1, ProductEvent::where('product_id', $p->id)->where('type', 'view')->count());
        $this->assertSame(1, ProductEvent::where('product_id', $p->id)->where('type', 'cart')->count());
        $this->assertSame(1, ProductEvent::where('product_id', $p->id)->where('type', 'chat')->count());

        // Kunjungan pemilik sendiri tidak dihitung.
        $this->actingAs($this->pemilik())->get('/toko/produk/' . $p->id)->assertOk();
        $this->assertSame(1, ProductEvent::where('product_id', $p->id)->where('type', 'view')->count());

        $this->actingAs($this->pemilik())->get('/katalog?q=Runner')->assertOk()
            ->assertSee('Dilihat')->assertDontSee('Masa sebelumnya belum tercatat, jadi tidak dikarang.</p>');
    }

    public function test_ekspor_template_dan_impor_csv_validasi(): void
    {
        $ekspor = $this->actingAs($this->pemilik())->get('/katalog/ekspor.csv');
        $ekspor->assertOk();
        $this->assertStringContainsString('Sepatu Runner X', $ekspor->getContent());
        $this->assertStringNotContainsString(
            Product::where('store_id', '!=', $this->pemilik()->store_id)->firstOrFail()->name,
            $ekspor->getContent());

        $template = $this->actingAs($this->pemilik())->get('/katalog/template-impor.csv');
        $template->assertOk();
        $this->assertStringContainsString('nama,kategori,deskripsi,harga_jual', $template->getContent());

        $csv = "nama,kategori,deskripsi,harga_jual,harga_lantai,harga_modal,stok,bisa_nego,aktif\n"
            . "Sepatu Impor Uji,Olahraga,Deskripsi impor yang cukup panjang untuk katalog,180000,150000,110000,9,ya,ya\n"
            . "Sepatu Runner X,Olahraga,Nama duplikat harus dilewati,180000,150000,110000,9,ya,ya\n"
            . "Produk Rusak,Fashion,Harga lantai di atas harga jual,50000,90000,10000,3,ya,ya\n"
            . "Produk Pas Impor,Fashion,Harga pas tanpa lantai,75000,,45000,4,tidak,ya\n";
        $berkas = UploadedFile::fake()->createWithContent('impor.csv', $csv);
        $this->actingAs($this->pemilik())->post('/katalog/impor', ['berkas' => $berkas])
            ->assertRedirect()->assertSessionHas('sukses')->assertSessionHas('impor_gagal');
        $impor = Product::where('name', 'Sepatu Impor Uji')->firstOrFail();
        $this->assertSame('Olahraga', $impor->category);
        $this->assertTrue($impor->negotiable);
        $this->assertNotNull($impor->statistik_mulai_at);
        $this->assertDatabaseMissing('products', ['name' => 'Produk Rusak']);
        $this->assertDatabaseHas('products', ['name' => 'Produk Pas Impor', 'negotiable' => false]);

        $this->actingAs($this->pemilik())->post('/katalog/impor', [
            'berkas' => UploadedFile::fake()->createWithContent('salah.csv', "a,b,c\n1,2,3\n"),
        ])->assertSessionHas('gagal');
    }

    public function test_pratinjau_riwayat_dan_idor(): void
    {
        $p = $this->produk();
        $this->actingAs($this->pemilik())->postJson('/katalog/' . $p->id . '/inline',
            ['field' => 'stock', 'value' => 17])->assertOk();
        $this->actingAs($this->pemilik())->get('/katalog/' . $p->id . '/pratinjau')->assertOk()
            ->assertSee('Pratinjau pembeli')->assertSee('Riwayat harga dan stok')
            ->assertSee('Stok')->assertSee('menjadi 17');
        $lain = Product::where('store_id', '!=', $this->pemilik()->store_id)->firstOrFail();
        $this->actingAs($this->pemilik())->get('/katalog/' . $lain->id . '/pratinjau')->assertNotFound();
        $this->actingAs($this->pemilik())->post('/katalog/' . $lain->id . '/duplikat')->assertNotFound();
        $this->actingAs($this->pemilik())->delete('/katalog/' . $lain->id)->assertNotFound();
        $this->assertSame(0, ProductHistory::where('product_id', $lain->id)->count());
    }
}
