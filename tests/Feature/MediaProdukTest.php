<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaProdukTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
    }

    private function pemilik(): User
    {
        return User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }

    private function produk(): Product
    {
        return Product::where('store_id', $this->pemilik()->store_id)->orderBy('id')->firstOrFail();
    }

    private function isian(Product $p, array $ubah = []): array
    {
        return array_merge([
            'name' => $p->name, 'description' => $p->description,
            'price' => $p->price, 'cost_price' => $p->cost_price,
            'floor_price' => $p->floor_price, 'stock' => $p->stock,
            'negotiable' => $p->negotiable ? 1 : 0,
        ], $ubah);
    }

    public function test_foto_lama_menjadi_foto_utama_dan_carousel_tampil(): void
    {
        $p = $this->produk();
        $media = ProductMedia::where('product_id', $p->id)->get();
        $this->assertCount(1, $media);
        $this->assertTrue($media[0]->is_primary);
        $this->assertTrue($media[0]->is_legacy);
        $this->assertSame($p->image, $media[0]->url);

        $this->get('/toko/produk/' . $p->id)->assertOk()
            ->assertSee('data-carousel', false)
            ->assertSee($p->image, false);
        $this->actingAs($this->pemilik())->get('/katalog/' . $p->id . '/ubah')->assertOk()
            ->assertSee('Maksimal')->assertSee('9 foto')->assertSee('1 video')->assertSee('Utama');
    }

    public function test_unggah_foto_video_urutan_dan_foto_utama(): void
    {
        $p = $this->produk();
        $lama = ProductMedia::where('product_id', $p->id)->firstOrFail();
        $this->actingAs($this->pemilik())->put('/katalog/' . $p->id, $this->isian($p, [
            'foto' => [
                UploadedFile::fake()->image('depan.jpg', 800, 800),
                UploadedFile::fake()->image('samping.png', 800, 800),
            ],
            'video' => UploadedFile::fake()->create('putar.mp4', 2048, 'video/mp4'),
            // Foto baru kedua ditaruh paling depan dan jadi utama.
            'urutan_media' => 'baru-1,' . $lama->id . ',baru-0',
            'utama_media' => 'baru-1',
        ]))->assertRedirect('/katalog')->assertSessionHasNoErrors();

        $foto = ProductMedia::where('product_id', $p->id)->where('type', 'foto')
            ->orderBy('sort_order')->get();
        $this->assertCount(3, $foto);
        $this->assertTrue($foto[0]->is_primary);
        $this->assertStringEndsWith('.png', $foto[0]->path);
        $this->assertSame($lama->id, $foto[1]->id);
        Storage::disk('public')->assertExists($foto[0]->path);
        Storage::disk('public')->assertExists($foto[2]->path);
        // Kolom image mengikuti foto utama unggahan.
        $this->assertSame('/media-produk/' . $foto[0]->id, $p->fresh()->image);

        $video = ProductMedia::where('product_id', $p->id)->where('type', 'video')->firstOrFail();
        Storage::disk('public')->assertExists($video->path);
        $this->get('/media-produk/' . $foto[0]->id)->assertOk();
        $this->get('/toko/produk/' . $p->id)->assertOk()
            ->assertSee('data-carousel-video', false)
            ->assertSee('1/4')
            ->assertDontSee((string) $p->floor_price);
    }

    public function test_hapus_foto_dan_video_menggeser_foto_utama(): void
    {
        $p = $this->produk();
        $this->actingAs($this->pemilik())->put('/katalog/' . $p->id, $this->isian($p, [
            'foto' => [UploadedFile::fake()->image('baru.jpg', 600, 600)],
            'video' => UploadedFile::fake()->create('v.webm', 1024, 'video/webm'),
            'urutan_media' => 'baru-0',
            'utama_media' => 'baru-0',
        ]))->assertSessionHasNoErrors();
        $utama = ProductMedia::where('product_id', $p->id)->where('is_primary', true)->firstOrFail();
        $pathUtama = $utama->path;

        $this->actingAs($this->pemilik())->put('/katalog/' . $p->id, $this->isian($p->fresh(), [
            'hapus_media' => [$utama->id],
            'hapus_video' => 1,
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('product_media', ['id' => $utama->id]);
        Storage::disk('public')->assertMissing($pathUtama);
        $this->assertSame(0, ProductMedia::where('product_id', $p->id)->where('type', 'video')->count());
        // Foto lama kembali jadi utama.
        $sisa = ProductMedia::where('product_id', $p->id)->where('type', 'foto')->firstOrFail();
        $this->assertTrue($sisa->is_primary);
        $this->assertSame($sisa->url, $p->fresh()->image);
    }

    public function test_batas_sembilan_foto_dan_validasi_tipe_ukuran_server(): void
    {
        $p = $this->produk();
        $sembilan = [];
        for ($i = 0; $i < 9; $i++) $sembilan[] = UploadedFile::fake()->image("f$i.jpg", 100, 100);
        // Sudah ada 1 foto lama, tambah 9 berarti 10 dan harus ditolak server.
        $this->actingAs($this->pemilik())->put('/katalog/' . $p->id, $this->isian($p, [
            'foto' => $sembilan,
        ]))->assertSessionHasErrors('foto');
        $this->assertSame(1, ProductMedia::where('product_id', $p->id)->where('type', 'foto')->count());

        $this->actingAs($this->pemilik())->put('/katalog/' . $p->id, $this->isian($p, [
            'foto' => [UploadedFile::fake()->create('jahat.php', 10, 'application/x-php')],
        ]))->assertSessionHasErrors('foto.0');

        $this->actingAs($this->pemilik())->put('/katalog/' . $p->id, $this->isian($p, [
            'foto' => [UploadedFile::fake()->image('raksasa.jpg', 100, 100)->size(6000)],
        ]))->assertSessionHasErrors('foto.0');

        $this->actingAs($this->pemilik())->put('/katalog/' . $p->id, $this->isian($p, [
            'video' => UploadedFile::fake()->create('film.mkv', 1024, 'video/x-matroska'),
        ]))->assertSessionHasErrors('video');

        $this->actingAs($this->pemilik())->put('/katalog/' . $p->id, $this->isian($p, [
            'video' => UploadedFile::fake()->create('film.mp4', 31000, 'video/mp4'),
        ]))->assertSessionHasErrors('video');
    }

    public function test_video_kedua_mengganti_yang_lama(): void
    {
        $p = $this->produk();
        $this->actingAs($this->pemilik())->put('/katalog/' . $p->id, $this->isian($p, [
            'video' => UploadedFile::fake()->create('satu.mp4', 1024, 'video/mp4'),
        ]))->assertSessionHasNoErrors();
        $pertama = ProductMedia::where('product_id', $p->id)->where('type', 'video')->firstOrFail();

        $this->actingAs($this->pemilik())->put('/katalog/' . $p->id, $this->isian($p->fresh(), [
            'video' => UploadedFile::fake()->create('dua.webm', 1024, 'video/webm'),
        ]))->assertSessionHasNoErrors();

        $this->assertSame(1, ProductMedia::where('product_id', $p->id)->where('type', 'video')->count());
        Storage::disk('public')->assertMissing($pertama->path);
    }

    public function test_media_produk_toko_lain_tidak_bisa_diubah_atau_dibuka_saat_nonaktif(): void
    {
        $tokoLain = Store::where('id', '!=', $this->pemilik()->store_id)->firstOrFail();
        $produkLain = Product::where('store_id', $tokoLain->id)->firstOrFail();
        $mediaLain = ProductMedia::create([
            'product_id' => $produkLain->id, 'store_id' => $tokoLain->id, 'type' => 'foto',
            'path' => 'produk/' . $tokoLain->id . '/rahasia.jpg', 'sort_order' => 0, 'is_primary' => true,
        ]);
        Storage::disk('public')->put($mediaLain->path, 'isi');

        // Menghapus media toko lain lewat form produk sendiri tidak berpengaruh.
        $p = $this->produk();
        $this->actingAs($this->pemilik())->put('/katalog/' . $p->id, $this->isian($p, [
            'hapus_media' => [$mediaLain->id],
        ]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('product_media', ['id' => $mediaLain->id]);

        // Produk nonaktif toko lain: media tertutup untuk penjual toko ini dan tamu.
        $produkLain->update(['is_active' => false]);
        $this->actingAs($this->pemilik())->get('/media-produk/' . $mediaLain->id)->assertNotFound();
        auth()->logout();
        $this->get('/media-produk/' . $mediaLain->id)->assertNotFound();
    }

    public function test_produk_baru_dengan_foto_langsung_punya_foto_utama(): void
    {
        $this->actingAs($this->pemilik())->post('/katalog', [
            'name' => 'Sepatu Uji Media', 'description' => 'Produk uji unggah foto.',
            'price' => 120000, 'floor_price' => 100000, 'stock' => 5, 'negotiable' => 1,
            'foto' => [UploadedFile::fake()->image('a.jpg', 500, 500), UploadedFile::fake()->image('b.jpg', 500, 500)],
            'urutan_media' => 'baru-1,baru-0', 'utama_media' => 'baru-1',
        ])->assertRedirect('/katalog')->assertSessionHasNoErrors();
        $p = Product::where('name', 'Sepatu Uji Media')->firstOrFail();
        $this->assertSame(2, $p->media()->where('type', 'foto')->count());
        $this->assertNotNull($p->image);
        $this->get('/toko/produk/' . $p->id)->assertOk()->assertSee('1/2');
    }

    public function test_media_di_atas_field_formulir_tambah_dan_edit(): void
    {
        $pemilik = $this->pemilik();
        foreach (['/katalog/baru', '/katalog/' . $this->produk()->id . '/ubah'] as $url) {
            $html = $this->actingAs($pemilik)->get($url)->assertOk()->getContent();
            $posisiMedia = strpos($html, 'Foto dan video produk');
            $posisiNama = strpos($html, 'name="name"');
            $this->assertNotFalse($posisiMedia);
            $this->assertNotFalse($posisiNama);
            $this->assertLessThan($posisiNama, $posisiMedia);
            $this->assertSame(1, substr_count($html, 'Foto dan video produk'));
        }
    }
}
