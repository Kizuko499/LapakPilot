<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductMedia extends Model {
    protected $table = 'product_media';
    protected $fillable = ['product_id', 'store_id', 'type', 'path', 'is_legacy', 'mime', 'size', 'sort_order', 'is_primary'];
    protected $casts = ['is_legacy' => 'boolean', 'is_primary' => 'boolean', 'size' => 'integer', 'sort_order' => 'integer'];

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }

    /** URL tampil: berkas lama tetap path publiknya, unggahan dilayani rute media agar tidak bergantung symlink storage. */
    public function getUrlAttribute(): string {
        return $this->is_legacy ? $this->path : '/media-produk/' . $this->id;
    }
}
