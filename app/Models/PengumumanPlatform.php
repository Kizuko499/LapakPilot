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
    public function jenisLabel(): string {
        return ['info' => 'Info', 'pemeliharaan' => 'Pemeliharaan', 'penting' => 'Penting'][$this->jenis ?? 'info'] ?? 'Info';
    }
    /** Warna banner palet biru menurut jenis. */
    public function warna(): array {
        return match ($this->jenis ?? 'info') {
            'penting' => ['latar' => '#dbeafe', 'garis' => '#93c5fd', 'teks' => '#172554', 'aksen' => '#1e40af'],
            'pemeliharaan' => ['latar' => '#e0f2fe', 'garis' => '#7dd3fc', 'teks' => '#172554', 'aksen' => '#0369a1'],
            default => ['latar' => '#e3f2fd', 'garis' => '#bae6fd', 'teks' => '#172554', 'aksen' => '#1d4ed8'],
        };
    }
    public function mediaUrl(): ?string {
        return $this->media_path ? '/pengumuman-media/' . $this->id : null;
    }
    /** Catat pembaca unik untuk statistik agregat, tanpa membuka siapa. */
    public function catatDibaca(?int $userId): void {
        if (! $userId || ! Schema::hasTable('pengumuman_dibaca')) return;
        try {
            \Illuminate\Support\Facades\DB::table('pengumuman_dibaca')->insertOrIgnore([
                'pengumuman_id' => $this->id, 'user_id' => $userId,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (\Throwable) {}
    }
    public function jumlahDibaca(): int {
        if (! Schema::hasTable('pengumuman_dibaca')) return 0;
        return (int) \Illuminate\Support\Facades\DB::table('pengumuman_dibaca')
            ->where('pengumuman_id', $this->id)->count();
    }
    public function sasaranLabel(): string {
        return ['semua' => 'Semua', 'pembeli' => 'Pembeli', 'penjual' => 'Penjual'][$this->sasaran] ?? (string) $this->sasaran;
    }
}
