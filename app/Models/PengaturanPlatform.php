<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PengaturanPlatform extends Model {
    protected $table = 'pengaturan_platform';
    protected $guarded = [];
    protected $casts = ['nilai' => 'array'];

    public static function siap(): bool {
        try { return Schema::hasTable('pengaturan_platform'); } catch (\Throwable) { return false; }
    }
    public static function ambil(string $kunci, array $bawaan): array {
        if (! static::siap()) return $bawaan;
        try {
            $nilai = static::where('kunci', $kunci)->value('nilai');
            return is_array($nilai) ? array_merge($bawaan, $nilai) : $bawaan;
        } catch (\Throwable) { return $bawaan; }
    }
    public static function simpan(string $kunci, array $nilai): void {
        static::updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
    }
    /** Daftar kata terlarang untuk saringan laporan dan produk, diatur admin. */
    public static function kataTerlarang(): array {
        $nilai = static::ambil('kata_terlarang', ['daftar' => []]);
        return array_values(array_filter(array_map(fn ($k) => mb_strtolower(trim((string) $k)), (array) ($nilai['daftar'] ?? []))));
    }
    /** Kata terlarang yang ditemukan di teks, tanpa mengubah teks asli. */
    public static function kataTerlarangDi(string $teks): array {
        $rendah = mb_strtolower($teks);
        return array_values(array_filter(static::kataTerlarang(), fn ($k) => $k !== '' && str_contains($rendah, $k)));
    }
    public static function duaAdmin(): bool {
        return (bool) (static::ambil('dua_admin', ['aktif' => false])['aktif'] ?? false);
    }
    public static function templateModerasi(): array {
        $nilai = static::ambil('template_moderasi', ['daftar' => [
            'Konten melanggar aturan platform, bukti laporan cukup.',
            'Produk tidak sesuai deskripsi, penjual wajib perbaiki.',
            'Dugaan penipuan, tindakan pencegahan sementara.',
        ]]);
        return array_values(array_filter((array) ($nilai['daftar'] ?? [])));
    }
    /** Pengaturan Raka, AI admin platform. */
    public static function raka(): array {
        return static::ambil('raka', [
            'aktif' => true,
            'sertakan_laporan' => true,
            'sertakan_sengketa' => true,
            'sertakan_pantau' => true,
            'gaya' => 'singkat',
        ]);
    }
}
