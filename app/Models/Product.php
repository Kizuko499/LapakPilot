<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Product extends Model {
    protected $fillable = ['store_id','name','description','image','price','cost_price','floor_price','stock','negotiable','sold_count','is_active','panduan','info_penting','category','archived_at','statistik_mulai_at','weight_gram'];
    protected $casts = ['negotiable' => 'boolean', 'is_active' => 'boolean', 'archived_at' => 'datetime', 'statistik_mulai_at' => 'datetime', 'weight_gram' => 'integer'];
    /** Relasi publik: ulasan yang disembunyikan penjual tidak tampil dan tidak ikut rating pembeli. */
    public function reviews() { return $this->hasMany(Review::class)->whereNull('disembunyikan_pada'); }
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    public function orders(): HasMany { return $this->hasMany(Order::class); }
    public function media(): HasMany { return $this->hasMany(ProductMedia::class)->orderBy('sort_order')->orderBy('id'); }
    public function foto(): HasMany { return $this->hasMany(ProductMedia::class)->where('type', 'foto')->orderBy('sort_order')->orderBy('id'); }
    public function videoMedia() { return $this->hasOne(ProductMedia::class)->where('type', 'video'); }
    public function events(): HasMany { return $this->hasMany(ProductEvent::class); }
    public function history(): HasMany { return $this->hasMany(ProductHistory::class)->latest('id'); }
    public function suppliers(): HasMany { return $this->hasMany(Supplier::class); }
    public function getDiarsipkanAttribute(): bool { return $this->archived_at !== null; }
}
