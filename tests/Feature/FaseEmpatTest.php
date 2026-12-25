<?php
namespace Tests\Feature;
use App\Models\Approval;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class FaseEmpatTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->sebagaiPenjualDemo();
    }
    public function test_etalase_pembeli_tampil(): void {
        $this->get('/')->assertOk()
            ->assertSee('Sepatu Runner X')->assertSee('Bisa Nego')->assertSee('Harga Pas')->assertSee('Agen AI di setiap toko');
        $sepatu = Product::where('name', 'Sepatu Runner X')->first();
        $this->get('/toko/produk/' . $sepatu->id)->assertOk()->assertSee('Mode pratinjau penjual')->assertDontSee('Chat Nara');
    }
    public function test_alur_pembeli_sampai_pesanan_tercatat(): void {
        $penjual = auth()->user();
        $this->actingAs(User::where('email', 'pembeli@contoh.id')->firstOrFail());
        $sepatu = Product::where('name', 'Sepatu Runner X')->first();
        $this->post('/toko/chat', ['buyer_name' => 'Rani', 'product_id' => $sepatu->id])->assertRedirect();
        $conv = Conversation::where('buyer_name', 'Rani')->firstOrFail();
        $this->post('/toko/chat/' . $conv->id . '/pesan', ['body' => '180rb bisa?']);
        $this->post('/toko/chat/' . $conv->id . '/pesan', ['body' => '190rb ya']); $this->post('/toko/chat/' . $conv->id . '/pesan', ['body' => '195rb deh']); $this->post('/toko/chat/' . $conv->id . '/pesan', ['body' => '198rb ya, terakhir nih']);
        $this->assertSame('waiting_human', $conv->fresh()->status);
        $a = Approval::where('type', 'below_floor')->firstOrFail();
        $this->actingAs($penjual)->post('/persetujuan/' . $a->id . '/setujui');
        $this->actingAs(User::where('email', 'pembeli@contoh.id')->firstOrFail());
        $this->get('/toko/chat/' . $conv->id)->assertOk()->assertSee('menyetujui harga spesial');
        $this->get('/toko/pesanan?nama=Rani')->assertOk()->assertSee('Sepatu Runner X')->assertSee('Rp200.000');
    }
    public function test_refund_selalu_eskalasi_ke_pemilik(): void {
        $store = Store::first();
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $penjual = auth()->user();
        $conv = Conversation::create(['store_id' => $store->id, 'user_id' => $pembeli->id, 'buyer_name' => 'Bima', 'status' => 'agent']);
        $this->actingAs($pembeli);
        $this->post('/toko/chat/' . $conv->id . '/pesan', ['body' => 'Barangnya rusak, saya mau refund uang kembali']);
        $this->assertDatabaseHas('approvals', ['type' => 'refund', 'status' => 'pending']);
        $this->assertSame('waiting_human', $conv->fresh()->status);
        $a = Approval::where('type', 'refund')->firstOrFail();
        $this->actingAs($penjual)->post('/persetujuan/' . $a->id . '/setujui');
        $this->actingAs($pembeli)->get('/toko/chat/' . $conv->id)->assertSee('pengembalian dana');
    }
    public function test_komplain_eskalasi(): void {
        $store = Store::first();
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $penjual = auth()->user();
        $conv = Conversation::create(['store_id' => $store->id, 'user_id' => $pembeli->id, 'buyer_name' => 'Sari', 'status' => 'agent']);
        $this->actingAs($pembeli);
        $this->post('/toko/chat/' . $conv->id . '/pesan', ['body' => 'Saya mau komplain, barangnya cacat']);
        $this->assertDatabaseHas('approvals', ['type' => 'complaint', 'status' => 'pending']);
    }
    public function test_halaman_cara_pakai_dan_demo(): void {
        $this->get('/cara-pakai')->assertOk()->assertSee('Skenario demo terpandu');
    }
}
