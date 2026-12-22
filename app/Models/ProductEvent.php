<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ProductEvent extends Model {
    protected $table = 'product_events';
    public $timestamps = false;
    protected $fillable = ['product_id', 'store_id', 'user_id', 'type', 'qty', 'created_at'];
    protected $casts = ['created_at' => 'datetime'];

    public static function catat(Product $product, string $type, int $qty = 1): void {
        // Pemilik toko yang memeriksa produknya sendiri tidak dihitung sebagai pembeli.
        if (auth()->check() && auth()->user()->store_id !== null
            && (int) auth()->user()->store_id === (int) $product->store_id) return;
        try {
            static::create([
                'product_id' => $product->id,
                'store_id' => $product->store_id,
                'user_id' => auth()->id(),
                'type' => $type,
                'qty' => max(1, $qty),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Statistik tidak boleh menggagalkan belanja pembeli.
        }
    }
}
