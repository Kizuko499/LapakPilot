<?php
namespace App\Http\Controllers;
use App\Services\Api\ApiTokoService;
use Illuminate\Http\Request;
class ApiTokoController extends Controller {
 private function kunci(Request $r,ApiTokoService $s,string $izin) {
  $k=$s->autentikasi($r);
  if(!$k) return [null,response()->json(['error'=>'API key tidak sah atau sudah dicabut.'],401)];
  if(!$s->boleh($k,$izin)) return [null,response()->json(['error'=>'Izin API key tidak mencakup '.$izin],403)];
  return [$k,null];
 }
 public function katalog(Request $r,ApiTokoService $s){ [$k,$e]=$this->kunci($r,$s,'katalog:baca'); if($e)return $e;
  $s->audit($k->store,'api_katalog','ok','Katalog dibaca lewat API.'); return ['data'=>$s->katalog($k->store)]; }
 public function stok(Request $r,ApiTokoService $s){ [$k,$e]=$this->kunci($r,$s,'stok:baca'); if($e)return $e;
  $s->audit($k->store,'api_stok','ok','Stok dibaca lewat API.'); return ['data'=>$s->stok($k->store)]; }
 public function pesanan(Request $r,ApiTokoService $s){ [$k,$e]=$this->kunci($r,$s,'pesanan:baca'); if($e)return $e;
  $s->audit($k->store,'api_pesanan','ok','Pesanan dibaca lewat API tanpa alamat dan data pribadi.'); return ['data'=>$s->pesanan($k->store)]; }
 public function ringkasan(Request $r,ApiTokoService $s){ [$k,$e]=$this->kunci($r,$s,'ringkasan:baca'); if($e)return $e;
  return ['data'=>$s->ringkasan($k->store)]; }
 public function usul(Request $r,ApiTokoService $s){ [$k,$e]=$this->kunci($r,$s,'usul:buat'); if($e)return $e;
  $d=$r->validate(['jenis'=>['required','string','max:40'],'judul'=>['required','string','max:200'],
   'alasan'=>['required','string','max:1000'],'payload'=>['nullable','array']]);
  $a=$s->usul($k->store,$d['jenis'],$d['judul'],$d['alasan'],$d['payload']??[]);
  return response()->json(['data'=>['id'=>$a->id,'status'=>'menunggu_konfirmasi_manusia']],201); }
 public function mcp(Request $r,ApiTokoService $s){
  $id=$r->input('id'); $method=(string)$r->input('method');
  $balas=fn($hasil)=>response()->json(['jsonrpc'=>'2.0','id'=>$id,'result'=>$hasil]);
  $galat=fn($kode,$pesan)=>response()->json(['jsonrpc'=>'2.0','id'=>$id,'error'=>['code'=>$kode,'message'=>$pesan]]);
  if($method==='initialize') return $balas(['protocolVersion'=>'2025-06-18','capabilities'=>['tools'=>new \stdClass],
   'serverInfo'=>['name'=>'lapakpilot','version'=>'1.0.0']]);
  if($method==='notifications/initialized') return response('',202);
  if($method==='ping') return $balas(new \stdClass);
  $tools=[
   ['name'=>'katalog_baca','description'=>'Baca katalog toko, harga publik saja','inputSchema'=>['type'=>'object','properties'=>new \stdClass]],
   ['name'=>'stok_baca','description'=>'Baca stok toko','inputSchema'=>['type'=>'object','properties'=>new \stdClass]],
   ['name'=>'pesanan_baca','description'=>'Baca pesanan tanpa data pribadi','inputSchema'=>['type'=>'object','properties'=>new \stdClass]],
   ['name'=>'ringkasan_toko','description'=>'Ringkasan toko','inputSchema'=>['type'=>'object','properties'=>new \stdClass]],
   ['name'=>'usul_aksi','description'=>'Usul aksi, wajib konfirmasi manusia, tidak dieksekusi langsung',
    'inputSchema'=>['type'=>'object','required'=>['jenis','judul','alasan'],'properties'=>[
     'jenis'=>['type'=>'string'],'judul'=>['type'=>'string'],'alasan'=>['type'=>'string']]]],
  ];
  if($method==='tools/list') return $balas(['tools'=>$tools]);
  if($method!=='tools/call') return $galat(-32601,'Method tidak dikenal.');
  $nama=(string)$r->input('params.name'); $arg=(array)$r->input('params.arguments',[]);
  $izin=['katalog_baca'=>'katalog:baca','stok_baca'=>'stok:baca','pesanan_baca'=>'pesanan:baca',
   'ringkasan_toko'=>'ringkasan:baca','usul_aksi'=>'usul:buat'][$nama]??null;
  if(!$izin) return $galat(-32602,'Tool tidak dikenal.');
  [$k,$e]=$this->kunci($r,$s,$izin); if($e) return $galat(-32001,'API key tidak sah atau izin kurang.');
  $data=match($nama){'katalog_baca'=>$s->katalog($k->store),'stok_baca'=>$s->stok($k->store),
   'pesanan_baca'=>$s->pesanan($k->store),'ringkasan_toko'=>$s->ringkasan($k->store),
   'usul_aksi'=>['id'=>$s->usul($k->store,(string)($arg['jenis']??'aksi'),(string)($arg['judul']??'Usul agen'),
     (string)($arg['alasan']??''))->id,'status'=>'menunggu_konfirmasi_manusia']};
  $s->audit($k->store,'mcp_'.$nama,'ok','Tool MCP dipakai: '.$nama);
  return $balas(['content'=>[['type'=>'text','text'=>json_encode($data,JSON_UNESCAPED_UNICODE)]],
   'structuredContent'=>['data'=>$data]]);
 }
}
