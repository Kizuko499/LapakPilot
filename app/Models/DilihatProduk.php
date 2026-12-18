<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DilihatProduk extends Model {
    protected $table = 'dilihat_produk';
    protected $fillable = ['user_id','product_id','dilihat_pada'];
    protected $casts=['dilihat_pada'=>'datetime'];
    public function product(){return $this->belongsTo(Product::class);}
}
