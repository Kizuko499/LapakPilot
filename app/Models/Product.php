<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Product extends Model {
    protected $fillable = ['store_id','name','description','image','price','cost_price','floor_price','stock','negotiable','sold_count','is_active','panduan','info_penting','category','archived_at','statistik_mulai_at','weight_gram','disembunyikan_admin_pada','alasan_sembunyi_admin'];
    protected $casts = ['negotiable' => 'boolean', 'is_active' => 'boolean', 'archived_at' => 'datetime', 'disembunyikan_admin_pada' => 'datetime', 'statistik_mulai_at' => 'datetime', 'weight_gram' => 'integer'];
    /** Relasi publik: ulasan yang disembunyikan penjual tidak tampil dan tidak ikut rating pembeli. */
    public function reviews() { return $this->hasMany(Review::class)->whereNull('disembunyikan_pada'); }
    /** Produk yang boleh tampil ke pembeli: aktif, belum diarsipkan, tokonya aktif. */
    public function scopePublik($q) {
        return $q->where('products.is_active', true)->whereNull('products.archived_at')
            ->whereNull('products.disembunyikan_admin_pada')
            ->whereHas('store', fn ($t) => $t->where('is_active', true)->whereNull('dibekukan_pada'));
    }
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
