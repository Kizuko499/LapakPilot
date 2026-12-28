<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
class BandingModerasi extends Model {
    protected $table = 'banding_moderasi';
    protected $guarded = [];
    protected $casts = ['ditinjau_pada' => 'datetime'];
    public static function siap(): bool { try { return Schema::hasTable('banding_moderasi'); } catch (\Throwable) { return false; } }
    public function pengguna() { return $this->belongsTo(User::class, 'user_id'); }
    public function peninjau() { return $this->belongsTo(User::class, 'ditinjau_oleh'); }
    public function namaTarget(): string {
        return match ($this->jenis) {
            'produk' => Product::whereKey($this->target_id)->value('name') ?: 'Produk sudah tidak ada',
            'toko' => Store::whereKey($this->target_id)->value('name') ?: 'Toko sudah tidak ada',
            'pengguna' => User::whereKey($this->target_id)->value('name') ?: 'Pengguna sudah tidak ada',
            default => ucfirst((string) $this->jenis),
        };
    }
}
