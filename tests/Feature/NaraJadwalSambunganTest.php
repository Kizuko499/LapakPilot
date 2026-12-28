<?php
namespace Tests\Feature;
use App\Models\Product;
use App\Models\SambunganToko;
use App\Models\User;
use App\Services\Sambungan\SambunganService;
use App\Support\NaraFitur;
use App\Support\UsulanAksiNara;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class NaraJadwalSambunganTest extends TestCase {
    use RefreshDatabase;
    public function test_jadwal_per_sambungan_tersimpan_dan_kirim_sekali(): void {
        $this->seed(DatabaseSeeder::class);
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        Http::fake(['discord.com/*' => Http::response(['webhook_id'=>'123456','channel_id'=>'654321'], 200)]);
        $this->actingAs($pemilik)->post('/sambungan/discord', ['webhook_url' => 'https://discord.com/api/webhooks/123456/token-rahasia-9999'])->assertRedirect();
        $this->post('/sambungan/discord/pengaturan', ['notifikasi_aktif'=>'1','jenis'=>['rekap'=>'1'],
            'jadwal_aktif'=>'1','jadwal_jenis'=>'stok_kritis','jadwal_jam'=>'00:00','jadwal_hari'=>1])->assertSessionHas('sukses');
        $s = SambunganToko::where('channel','discord')->firstOrFail();
        $this->assertTrue(app(SambunganService::class)->jadwal($s)['aktif']);
        $this->get('/sambungan')->assertOk()->assertSee('Jadwal otomatis Discord')->assertSee('Peringatan stok kritis');
        $this->assertSame(1, app(SambunganService::class)->jalankanJadwal(now('Asia/Jakarta')->setTime(12,0)));
        $this->assertSame(0, app(SambunganService::class)->jalankanJadwal(now('Asia/Jakarta')->setTime(12,1)));
    }
    public function test_usulan_pesanan_manual_token_server(): void {
        $this->seed(DatabaseSeeder::class);
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $toko = $pemilik->store;
        $produk = Product::where('store_id',$toko->id)->where('is_active',true)->where('stock','>=',2)->firstOrFail();
        $hasil = NaraFitur::jawab($toko, 'buatkan pesanan manual ' . $produk->name . ' 2 pcs');
        $this->assertSame('pesanan', $hasil['meta']['aksi'][0]['jenis']);
        $token = UsulanAksiNara::terbitkan($toko, $pemilik->id, $hasil['meta']['aksi'][0]);
        $stok = $produk->stock;
        $this->actingAs($pemilik)->postJson('/nara/aksi', ['token_usulan'=>$token,'qty'=>99])
            ->assertOk()->assertJsonPath('pesan', fn ($p) => str_contains($p, 'Pesanan manual'));
        $this->assertSame($stok - 2, $produk->fresh()->stock);
        $this->assertDatabaseHas('orders', ['store_id'=>$toko->id,'product_id'=>$produk->id,'qty'=>2,'source'=>'nara_manual']);
    }
}
