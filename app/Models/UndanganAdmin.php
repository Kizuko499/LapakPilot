<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class UndanganAdmin extends Model {
    protected $table = 'undangan_admin';
    protected $guarded = [];
    protected $casts = ['izin' => 'array', 'demo_baca' => 'boolean', 'berlaku_sampai' => 'datetime', 'akses_sampai' => 'datetime',
        'dipakai_pada' => 'datetime', 'dicabut_pada' => 'datetime'];
    public static function siap(): bool {
        try { return Schema::hasTable('undangan_admin'); } catch (\Throwable) { return false; }
    }
    public function pembuat() { return $this->belongsTo(User::class, 'dibuat_oleh'); }
    public function pengguna() { return $this->belongsTo(User::class, 'user_id'); }
    public function masihBerlaku(): bool {
        return ! $this->dipakai_pada && ! $this->dicabut_pada && $this->berlaku_sampai?->isFuture();
    }
    public function statusLabel(): string {
        if ($this->dicabut_pada) return 'Dicabut';
        if ($this->dipakai_pada) return 'Sudah dipakai';
        if ($this->berlaku_sampai?->isPast()) return 'Kedaluwarsa';
        return 'Menunggu dipakai';
    }
    public function caraLabel(): string {
        return ['tautan' => 'Undangan email tautan', 'kode' => 'Kode manual'][$this->cara] ?? ucfirst((string) $this->cara);
    }
}
