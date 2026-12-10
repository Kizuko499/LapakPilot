<?php
namespace Tests\Feature;
use App\Models\Conversation;
use App\Models\Store;
use App\Services\Agent\AgentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class GerbangFaseSatuTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->sebagaiPenjualDemo();
    }
    private function tanya(string $q): string {
        $store = Store::first();
        $conv = Conversation::create(['store_id' => $store->id, 'buyer_name' => 'Penguji', 'status' => 'agent']);
        return app(AgentService::class)->handle($conv, $q)->body;
    }
    public function test_sepuluh_pertanyaan_standar(): void {
        // 1 stok
        $this->assertStringContainsString('stoknya 14', $this->tanya('Sepatu Runner X masih ada stoknya?'));
        // 2 harga
        $this->assertStringContainsString('85.000', $this->tanya('Sepatu Court Putih harganya berapa?'));
        // 3 nego: boleh, tetapi harga lantai TIDAK boleh bocor ke pembeli
        $r = $this->tanya('Sepatu Kanvas Kyo bisa nego?');
        $this->assertStringContainsString('Bisa nego', $r);
        $this->assertStringNotContainsString('160.000', $r);
        // 4 harga pas
        $this->assertStringContainsString('harga pas', $this->tanya('Sepatu Skate Corduroy bisa kurang?'));
        // 5 ongkir
        $this->assertStringContainsString('Rp10.000', $this->tanya('Ongkir ke Semarang berapa?'));
        // 6 COD
        $this->assertStringContainsString('COD', $this->tanya('Bisa COD?'));
        // 7 ukuran dari deskripsi
        $this->assertStringContainsString('39-44', $this->tanya('Sepatu Basic Urban ukuran apa saja?'));
        // 8 stok produk lain
        $this->assertStringContainsString('stoknya 19', $this->tanya('Sepatu Trail Pro stoknya berapa?'));
        // 9 info tidak ada di katalog: agen wajib mengaku, tidak mengarang warna
        $r = $this->tanya('Sepatu Kasual Khaki warnanya apa saja?');
        $this->assertStringContainsString('belum tercatat di katalog', $r);
        // 10 deskripsi produk
        $this->assertStringContainsString('cordura', $this->tanya('Sepatu Kanvas Kyo bahannya apa?'));
    }
    public function test_crud_katalog(): void {
        $this->post('/katalog', [
            'name' => 'Gelang Kulit', 'description' => 'Kulit asli, warna cokelat.',
            'price' => 45000, 'floor_price' => 40000, 'stock' => 9, 'negotiable' => 1,
        ])->assertRedirect('/katalog');
        $this->assertDatabaseHas('products', ['name' => 'Gelang Kulit', 'stock' => 9, 'floor_price' => 40000]);
        $id = \App\Models\Product::where('name', 'Gelang Kulit')->first()->id;
        $this->put('/katalog/' . $id, [
            'name' => 'Gelang Kulit', 'description' => 'Kulit asli, warna cokelat.',
            'price' => 45000, 'floor_price' => 40000, 'stock' => 4, 'negotiable' => 1,
        ])->assertRedirect('/katalog');
        $this->assertDatabaseHas('products', ['id' => $id, 'stock' => 4]);
        $this->delete('/katalog/' . $id);
        $this->assertDatabaseHas('products', ['id' => $id, 'is_active' => false]);
    }
    public function test_lantai_di_atas_harga_ditolak(): void {
        $this->post('/katalog', [
            'name' => 'Produk Aneh', 'price' => 50000, 'floor_price' => 60000, 'stock' => 1, 'negotiable' => 1,
        ]);
        $this->assertDatabaseMissing('products', ['name' => 'Produk Aneh']);
    }
}
