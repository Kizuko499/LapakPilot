<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ZonaOngkir extends Model {
    protected $table = 'shipping_zones';
    protected $fillable = ['store_id','nama','jenis','kota_list','provinsi_list',
        'tarif_kg_pertama','tarif_kg_berikutnya','urutan','aktif'];
    protected $casts = ['aktif' => 'boolean', 'tarif_kg_pertama' => 'integer',
        'tarif_kg_berikutnya' => 'integer', 'urutan' => 'integer'];
    public const JENIS = [
        'dalam_kota' => 'Dalam kota toko',
        'khusus' => 'Daftar kota atau provinsi tertentu',
        'sepulau' => 'Sepulau dengan toko',
        'luar_pulau' => 'Luar pulau (tujuan lain)',
    ];
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    /** Daftar kota/provinsi dari teks koma atau baris baru, dinormalkan. */
    public static function daftar(?string $teks): array {
        if (! $teks) return [];
        return collect(preg_split('/[,\n;]+/', $teks))
            ->map(fn ($x) => trim((string) $x))->filter()->values()->all();
    }
}
