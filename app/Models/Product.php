<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Product extends Model {
    protected $fillable = ['store_id','name','description','image','price','cost_price','floor_price','stock','negotiable','sold_count','is_active','panduan','info_penting'];
    protected $casts = ['negotiable' => 'boolean', 'is_active' => 'boolean'];
    public function reviews() { return $this->hasMany(Review::class); }
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    public function orders(): HasMany { return $this->hasMany(Order::class); }
}
