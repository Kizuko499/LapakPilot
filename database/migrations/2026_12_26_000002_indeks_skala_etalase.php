<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private array $indeks = [
        'products' => [
            [['is_active', 'negotiable', 'sold_count'], 'products_aktif_nego_laris_idx'],
            [['is_active', 'price'], 'products_aktif_harga_idx'],
            [['store_id', 'is_active', 'sold_count'], 'products_toko_aktif_laris_idx'],
            [['is_active', 'stock', 'sold_count'], 'products_aktif_stok_laris_idx'],
        ],
        'stores' => [
            [['is_active', 'category', 'city'], 'stores_aktif_kategori_kota_idx'],
            // Tetangga toko sebelum/sesudah dan saran toko urut nama.
            [['is_active', 'name'], 'stores_aktif_nama_idx'],
        ],
        'reviews' => [
            [['product_id', 'disembunyikan_pada', 'rating'], 'reviews_produk_rating_idx'],
        ],
        'toko_diikuti' => [
            [['store_id', 'user_id'], 'toko_diikuti_toko_pengguna_idx'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indeks as $tabel => $daftar) {
            if (! Schema::hasTable($tabel)) continue;
            foreach ($daftar as [$kolom, $nama]) {
                if (collect($kolom)->every(fn ($k) => Schema::hasColumn($tabel, $k)) && ! Schema::hasIndex($tabel, $nama)) {
                    Schema::table($tabel, fn (Blueprint $t) => $t->index($kolom, $nama));
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indeks as $tabel => $daftar) {
            if (! Schema::hasTable($tabel)) continue;
            foreach ($daftar as [$kolom, $nama]) {
                if (Schema::hasIndex($tabel, $nama)) {
                    Schema::table($tabel, fn (Blueprint $t) => $t->dropIndex($nama));
                }
            }
        }
    }
};
