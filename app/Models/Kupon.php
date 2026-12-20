<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Kupon extends Model {
    protected $fillable = ['store_id','kode','persen','aktif','min_belanja','berlaku_sampai'];
    protected $casts = ['aktif' => 'boolean', 'min_belanja' => 'integer', 'berlaku_sampai' => 'datetime'];
    public function store() { return $this->belongsTo(Store::class); }
    public function kedaluwarsa(): bool { return $this->berlaku_sampai !== null && $this->berlaku_sampai->isPast(); }
    public function berlaku(): bool { return $this->aktif && ! $this->kedaluwarsa(); }
    public function scopeBerlaku($q) {
        return $q->where('aktif', true)->where(fn ($x) => $x->whereNull('berlaku_sampai')->orWhere('berlaku_sampai', '>', now()));
    }
    public function syaratTeks(): string {
        $bagian = [];
        if ($this->min_belanja > 0) $bagian[] = 'min. belanja Rp' . number_format($this->min_belanja, 0, ',', '.') . ' di toko ini';
        if ($this->berlaku_sampai) $bagian[] = 'berlaku s.d. ' . $this->berlaku_sampai->translatedFormat('d M Y H.i') . ' WIB';
        return $bagian ? implode(' · ', $bagian) : 'tanpa min. belanja';
    }
}
