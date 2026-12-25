<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Alamat extends Model {
    protected $fillable = ['user_id','label','kota','provinsi','alamat','utama'];
    protected $casts=['utama'=>'boolean'];
    public function user(){return $this->belongsTo(User::class);}
}
