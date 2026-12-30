<?php
namespace Tests\Feature;
use App\Models\{Approval,Product,Store};
use App\Services\Api\ApiTokoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ApiMcpTokoTest extends TestCase {
 use RefreshDatabase;
 public function test_api_key_izin_sempit_tanpa_harga_lantai_dan_usul_konfirmasi(): void {
  $toko=Store::create(['name'=>'Toko Uji','slug'=>'toko-uji','city'=>'Rembang','category'=>'Umum','is_active'=>true]);
  Product::create(['store_id'=>$toko->id,'name'=>'Produk','price'=>100000,'floor_price'=>70000,'cost_price'=>50000,'stock'=>3,'is_active'=>true]);
  [$key,$rahasia]=app(ApiTokoService::class)->buatKey($toko,'Agen',['katalog:baca','usul:buat']);
  $this->withHeader('Authorization','Bearer '.$rahasia)->getJson('/api/v1/toko-saya/katalog')
   ->assertOk()->assertJsonMissing(['floor_price'=>70000])->assertJsonMissing(['cost_price'=>50000]);
  $this->withHeader('Authorization','Bearer '.$rahasia)->getJson('/api/v1/toko-saya/pesanan')->assertForbidden();
  $this->withHeader('Authorization','Bearer '.$rahasia)->postJson('/api/v1/toko-saya/usul',
   ['jenis'=>'restock','judul'=>'Tambah stok','alasan'=>'Menipis'])->assertCreated();
  $this->assertSame('pending',Approval::first()->status);
  $this->postJson('/api/mcp',['jsonrpc'=>'2.0','id'=>1,'method'=>'tools/list'])->assertOk()
   ->assertJsonPath('result.tools.0.name','katalog_baca');
  $key->update(['dicabut_pada'=>now()]);
  $this->withHeader('Authorization','Bearer '.$rahasia)->getJson('/api/v1/toko-saya/katalog')->assertUnauthorized();
 }
}
