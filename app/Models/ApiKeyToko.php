<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ApiKeyToko extends Model {
 protected $table='api_keys_toko';
 protected $fillable=['store_id','nama','prefix','hash','izin','terakhir_dipakai_pada','kedaluwarsa_pada','dicabut_pada'];
 protected $casts=['izin'=>'array','terakhir_dipakai_pada'=>'datetime','kedaluwarsa_pada'=>'datetime','dicabut_pada'=>'datetime'];
 protected $hidden=['hash'];
 public function store(){ return $this->belongsTo(Store::class); }
 public function aktif(): bool { return !$this->dicabut_pada && (!$this->kedaluwarsa_pada || $this->kedaluwarsa_pada->isFuture()); }
}
