<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Kupon extends Model {
    protected $fillable = ['store_id','kode','persen','aktif'];
    protected $casts=['aktif'=>'boolean'];
    public function store(){return $this->belongsTo(Store::class);}
}
