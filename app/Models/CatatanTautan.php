<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CatatanTautan extends Model {
    protected $fillable = ['catatan_id','store_id','jenis','target_id','label'];
    public function catatan() { return $this->belongsTo(Catatan::class); }
    public function url(): string {
        return match ($this->jenis) {
            'produk' => '/katalog/' . $this->target_id . '/ubah',
            'pesanan' => '/pesanan?cari=' . $this->target_id,
            'kupon' => '/kupon?ubah=' . $this->target_id,
            default => '/catatan',
        };
    }
    public function namaJenis(): string {
        return ['produk' => 'Produk', 'pesanan' => 'Pesanan', 'kupon' => 'Kupon'][$this->jenis] ?? 'Tautan';
    }
}
