<?php
namespace App\Services\Api;
use App\Models\{ApiKeyToko,Approval,JurnalSambungan,Order,Product,Store};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
class ApiTokoService {
 public const IZIN=['katalog:baca','stok:baca','pesanan:baca','ringkasan:baca','usul:buat'];
 public function buatKey(Store $toko,string $nama,array $izin): array {
  $izin=array_values(array_intersect(self::IZIN,$izin)) ?: ['katalog:baca'];
  $rahasia='lpk_'.Str::random(40);
  $key=ApiKeyToko::create(['store_id'=>$toko->id,'nama'=>$nama,'prefix'=>substr($rahasia,0,12),
   'hash'=>hash('sha256',$rahasia),'izin'=>$izin,'kedaluwarsa_pada'=>now()->addYear()]);
  $this->audit($toko,'api_key_dibuat','ok','API key dibuat: '.$nama);
  return [$key,$rahasia];
 }
 public function autentikasi(Request $r): ?ApiKeyToko {
  if(!Schema::hasTable('api_keys_toko')) return null;
  $raw=$r->bearerToken() ?: $r->header('X-Api-Key');
  if(!$raw) return null;
  $key=ApiKeyToko::with('store')->where('prefix',substr($raw,0,12))->get()
   ->first(fn($k)=>hash_equals($k->hash,hash('sha256',$raw)));
  if(!$key || !$key->aktif() || !$key->store?->is_active || $key->store->dibekukan_pada) return null;
  $key->forceFill(['terakhir_dipakai_pada'=>now()])->saveQuietly();
  return $key;
 }
 public function boleh(ApiKeyToko $k,string $izin): bool { return in_array($izin,$k->izin??[],true); }
 public function katalog(Store $t): array {
  return Product::where('store_id',$t->id)->where('is_active',true)->whereNull('archived_at')
   ->whereNull('disembunyikan_admin_pada')->orderBy('id')->limit(100)->get()
   ->map(fn($p)=>['id'=>$p->id,'nama'=>$p->name,'harga'=>(int)$p->price,'kategori'=>$p->category,
    'bisa_nego'=>(bool)$p->negotiable,'status_stok'=>$p->stock<=0?'habis':($p->stock<=5?'menipis':'tersedia')])->all();
 }
 public function stok(Store $t): array {
  return Product::where('store_id',$t->id)->orderBy('id')->limit(100)->get()
   ->map(fn($p)=>['id'=>$p->id,'nama'=>$p->name,'stok'=>(int)$p->stock,'aktif'=>(bool)$p->is_active])->all();
 }
 public function pesanan(Store $t): array {
  return Order::with('product:id,name')->where('store_id',$t->id)->latest('id')->limit(50)->get()
   ->map(fn($o)=>['id'=>$o->id,'produk'=>$o->product?->name,'qty'=>(int)$o->qty,
    'total'=>(int)($o->payment_total ?: $o->final_price),'status'=>$o->status,
    'pembayaran'=>$o->payment_status,'dibuat_pada'=>$o->created_at?->toIso8601String()])->all();
 }
 public function ringkasan(Store $t): array {
  return ['toko'=>['nama'=>$t->name,'slug'=>$t->slug,'kota'=>$t->city],
   'produk_aktif'=>Product::where('store_id',$t->id)->where('is_active',true)->count(),
   'stok_menipis'=>Product::where('store_id',$t->id)->where('stock','<=',5)->count(),
   'pesanan_total'=>Order::where('store_id',$t->id)->count(),
   'pesanan_terbaru'=>$this->pesanan($t)[0]??null];
 }
 public function usul(Store $t,string $jenis,string $judul,string $alasan,array $payload=[]): Approval {
  // Usul agen luar tidak pernah dieksekusi langsung. Pemilik memutuskan di antrean persetujuan.
  unset($payload['floor_price'],$payload['harga_lantai'],$payload['cost_price'],$payload['modal']);
  $a=Approval::create(['store_id'=>$t->id,'type'=>'api_'.Str::limit(Str::slug($jenis,'_'),30,''),
   'proposal'=>Str::limit($judul,500),'reason'=>Str::limit($alasan,1000),
   'payload'=>array_merge($payload,['sumber'=>'api_mcp','wajib_konfirmasi_manusia'=>true]),'status'=>'pending']);
  $this->audit($t,'api_usul_dibuat','ok','Usul agen luar menunggu persetujuan: '.$judul);
  return $a;
 }
 public function audit(Store $t,string $aksi,string $status,string $pesan): void {
  try{ JurnalSambungan::create(['store_id'=>$t->id,'channel'=>'api','aksi'=>$aksi,'status'=>$status,'pesan'=>Str::limit($pesan,500)]); }catch(\Throwable){}
 }
}
