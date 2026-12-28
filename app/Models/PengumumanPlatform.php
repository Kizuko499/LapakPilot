<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PengumumanPlatform extends Model {
    protected $table = 'pengumuman_platform';
    protected $guarded = [];
    protected $casts = ['aktif' => 'boolean', 'mulai_pada' => 'datetime', 'selesai_pada' => 'datetime'];

    public static function siap(): bool {
        try { return Schema::hasTable('pengumuman_platform'); } catch (\Throwable) { return false; }
    }
    /** Pengumuman yang sedang tayang untuk sasaran tertentu. */
    public static function tayang(string $sasaran) {
        if (! static::siap()) return collect();
        return static::where('aktif', true)
            ->whereIn('sasaran', ['semua', $sasaran])
            ->where(fn ($q) => $q->whereNull('mulai_pada')->orWhere('mulai_pada', '<=', now()))
            ->where(fn ($q) => $q->whereNull('selesai_pada')->orWhere('selesai_pada', '>=', now()))
            ->latest()->limit(3)->get();
    }
    public function pembuat() { return $this->belongsTo(User::class, 'dibuat_oleh'); }
    public function sasaranLabel(): string {
        return ['semua' => 'Semua', 'pembeli' => 'Pembeli', 'penjual' => 'Penjual'][$this->sasaran] ?? (string) $this->sasaran;
    }
}
