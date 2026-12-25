<?php
namespace Tests\Feature;
use App\Models\Approval;
use App\Models\DailyRecap;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;
class FaseTigaTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->sebagaiPenjualDemo();
    }
    public function test_halaman_rekap_angkanya_cocok_database(): void {
        $omzet = (int) Order::whereDate('created_at', today())->sum('final_price');
        $this->get('/rekap-optimasi?tab=ringkasan')->assertOk()->assertSee('Rp' . number_format($omzet, 0, ',', '.'));
    }
    public function test_perintah_rekap_harian_menyimpan_rekap_dan_usul_restock(): void {
        Artisan::call('lapakpilot:rekap-harian');
        $recap = DailyRecap::whereDate('date', today())->first();
        $this->assertNotNull($recap);
        $this->assertSame((int) Order::whereDate('created_at', today())->sum('final_price'), $recap->revenue);
        $tas = Product::where('name', 'Sepatu Kanvas Kyo')->first();
        $this->assertSame(3, $tas->stock);
        $usul = Approval::where('type', 'restock')->where('status', 'pending')->first();
        $this->assertNotNull($usul);
        $this->assertSame($tas->id, $usul->payload['product_id']);
        $this->assertGreaterThanOrEqual(10, $usul->payload['suggested_qty']);
        // jalan dua kali tidak menggandakan usul
        Artisan::call('lapakpilot:rekap-harian');
        $this->assertSame(1, Approval::where('type', 'restock')->where('status', 'pending')->count());
    }
    public function test_setujui_restock_tidak_butuh_percakapan(): void {
        Artisan::call('lapakpilot:rekap-harian');
        $usul = Approval::where('type', 'restock')->firstOrFail();
        $this->post('/persetujuan/' . $usul->id . '/setujui')->assertRedirect();
        $this->assertDatabaseHas('approvals', ['id' => $usul->id, 'status' => 'approved']);
    }
    public function test_mode_rencana_naikkan_harga_dan_cek_stok(): void {
        $this->post('/rencana', ['perintah' => 'Naikkan harga Sepatu Court Putih 5000 lalu cek stok kritis']);
        $kaos = Product::where('name', 'Sepatu Court Putih')->first();
        $this->assertSame(90000, $kaos->price);
        $this->assertDatabaseHas('agent_logs', ['action' => 'rencana:langkah']);
        $this->assertDatabaseHas('approvals', ['type' => 'restock', 'status' => 'pending']);
    }
    public function test_mode_rencana_turunkan_harga_persen_dan_lantai_ikut(): void {
        $this->post('/rencana', ['perintah' => 'Turunkan harga Sepatu Kanvas Kyo 10%']);
        $tas = Product::where('name', 'Sepatu Kanvas Kyo')->first();
        $this->assertSame(158000, (int) round($tas->price, -3));
        $this->assertLessThanOrEqual($tas->price, $tas->floor_price);
    }
}
