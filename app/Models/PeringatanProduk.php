<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PeringatanProduk extends Model {
    protected $table = 'peringatan_produk';
    protected $fillable = ['user_id','product_id','jenis','harga_awal','stok_awal','aktif'];
    protected $casts=['aktif'=>'boolean','stok_awal'=>'integer'];
    public function product(){return $this->belongsTo(Product::class);}
    public function user(){return $this->belongsTo(User::class);}
}
