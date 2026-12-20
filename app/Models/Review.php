<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Review extends Model {
    protected $fillable = ['product_id','user_id','order_id','buyer_name','rating','body','foto','balasan_toko','dibalas_pada'];
    protected $casts = ['rating' => 'integer', 'dibalas_pada' => 'datetime'];
    public function product() { return $this->belongsTo(Product::class); }
    public function order() { return $this->belongsTo(Order::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function helpfuls() { return $this->hasMany(ReviewHelpful::class); }
    public function fotoUrl(): ?string {
        if (! $this->foto) return null;
        return str_starts_with($this->foto, '/') || str_starts_with($this->foto, 'http')
            ? $this->foto : '/storage/' . ltrim($this->foto, '/');
    }
}
