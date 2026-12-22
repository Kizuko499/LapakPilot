<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Review extends Model {
    protected $fillable = ['product_id','user_id','order_id','buyer_name','rating','body','foto','balasan_toko','dibalas_pada',
        'disembunyikan_pada','alasan_sembunyi','dilaporkan_pada','alasan_laporan','ditinjau_pada','hasil_tinjau',
        'usulan_balasan','usulan_pada'];
    protected $casts = ['rating' => 'integer', 'dibalas_pada' => 'datetime', 'disembunyikan_pada' => 'datetime',
        'dilaporkan_pada' => 'datetime', 'ditinjau_pada' => 'datetime', 'usulan_pada' => 'datetime'];
    public function product() { return $this->belongsTo(Product::class); }
    public function order() { return $this->belongsTo(Order::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function helpfuls() { return $this->hasMany(ReviewHelpful::class); }
    public function audits() { return $this->hasMany(ReviewAudit::class)->latest('id'); }
    /** Ulasan yang boleh dilihat pembeli: yang disembunyikan penjual tidak ikut. */
    public function scopePublik($q) { return $q->whereNull('disembunyikan_pada'); }
    public function getDisembunyikanAttribute(): bool { return $this->disembunyikan_pada !== null; }
    public function fotoUrl(): ?string {
        if (! $this->foto) return null;
        return str_starts_with($this->foto, '/') || str_starts_with($this->foto, 'http')
            ? $this->foto : '/storage/' . ltrim($this->foto, '/');
    }
}
