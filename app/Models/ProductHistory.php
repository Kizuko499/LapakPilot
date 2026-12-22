<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ProductHistory extends Model {
    protected $table = 'product_history';
    public $timestamps = false;
    protected $fillable = ['product_id', 'store_id', 'user_id', 'field', 'old_value', 'new_value', 'source', 'created_at'];
    protected $casts = ['created_at' => 'datetime'];

    public function product() { return $this->belongsTo(Product::class); }

    public function labelField(): string {
        return [
            'price' => 'Harga jual', 'floor_price' => 'Harga lantai', 'stock' => 'Stok',
            'is_active' => 'Status aktif', 'negotiable' => 'Bisa nego',
            'category' => 'Kategori', 'archived_at' => 'Arsip',
        ][$this->field] ?? $this->field;
    }

    public function labelNilai(?string $nilai): string {
        if ($nilai === null || $nilai === '') return 'kosong';
        if (in_array($this->field, ['price', 'floor_price'], true)) {
            return 'Rp' . number_format((int) $nilai, 0, ',', '.');
        }
        if (in_array($this->field, ['is_active', 'negotiable'], true)) {
            return $nilai === '1' ? 'Ya' : 'Tidak';
        }
        if ($this->field === 'archived_at') return 'Diarsipkan';
        return $nilai;
    }
}
