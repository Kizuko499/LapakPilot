<?php
namespace App\Http\Controllers;
use App\Models\ApiKeyToko;
use App\Services\Api\ApiTokoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
class DevelopersController extends Controller {
 public function index(){
  $user=auth()->user(); $pemilik=$user && $user->role==='seller' && $user->store_id;
  $keys=($pemilik && Schema::hasTable('api_keys_toko'))
   ? ApiKeyToko::where('store_id',$user->store_id)->latest('id')->get() : collect();
  return view('developers',['title'=>'API Publik untuk Pengembang','pemilik'=>(bool)$pemilik,
   'apiKeys'=>$keys,'izinApi'=>ApiTokoService::IZIN]);
 }
 public function buatKey(Request $r,ApiTokoService $s){
  abort_unless(auth()->user()?->role==='seller' && auth()->user()?->store_id,403);
  if($redirect=\App\Support\VerifikasiSegar::wajib($r,'buat API key toko')) return $redirect;
  $d=$r->validate(['nama'=>['required','string','max:80'],'izin'=>['required','array'],
   'izin.*'=>['in:'.implode(',',ApiTokoService::IZIN)]]);
  [$key,$rahasia]=$s->buatKey($this->tokoAktif(),$d['nama'],$d['izin']);
  return redirect('/developers')->with('api_key_baru',$rahasia)
   ->with('sukses','API key dibuat. Salin sekarang, hanya tampil sekali.');
 }
 public function cabutKey(Request $r,ApiKeyToko $key,ApiTokoService $s){
  abort_unless(auth()->user()?->role==='seller' && $key->store_id===auth()->user()?->store_id,403);
  if($redirect=\App\Support\VerifikasiSegar::wajib($r,'cabut API key toko')) return $redirect;
  $key->forceFill(['dicabut_pada'=>now()])->save();
  $s->audit($key->store,'api_key_dicabut','ok','API key dicabut: '.$key->nama);
  return redirect('/developers')->with('sukses','API key dicabut.');
 }
}
