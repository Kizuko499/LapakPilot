<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private array $indeks = [
        'products' => [
            [['store_id', 'is_active', 'archived_at', 'category'], 'products_toko_aktif_kategori_idx'],
            [['is_active', 'sold_count'], 'products_aktif_terlaris_idx'],
            [['store_id', 'is_active', 'stock'], 'products_toko_stok_idx'],
        ],
        'orders' => [
            [['user_id', 'status', 'created_at'], 'orders_pembeli_status_idx'],
            [['product_id', 'status'], 'orders_produk_status_idx'],
            [['store_id', 'created_at'], 'orders_toko_tanggal_idx'],
        ],
        'conversations' => [
            [['store_id', 'status', 'updated_at'], 'conversations_toko_status_idx'],
            [['user_id', 'updated_at'], 'conversations_pembeli_idx'],
        ],
        'messages' => [
            [['conversation_id', 'id'], 'messages_chat_urut_idx'],
        ],
        'kupons' => [
            [['store_id', 'aktif', 'status', 'mulai_pada', 'berlaku_sampai'], 'kupons_toko_berlaku_idx'],
        ],
        'agent_logs' => [
            [['store_id', 'created_at'], 'agent_logs_toko_tanggal_idx'],
        ],
        'reviews' => [
            [['product_id', 'created_at'], 'reviews_produk_tanggal_idx'],
        ],
        'users' => [
            [['store_id', 'role'], 'users_toko_peran_idx'],
        ],
        'catatans' => [
            [['store_id', 'deleted_at', 'updated_at'], 'catatans_toko_terbaru_idx'],
            [['store_id', 'pengingat_at'], 'catatans_toko_pengingat_idx'],
        ],
        'agen_chats' => [
            [['store_id', 'user_id', 'arsip', 'updated_at'], 'agen_chats_toko_pengguna_idx'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indeks as $tabel => $daftar) {
            if (! Schema::hasTable($tabel)) {
                continue;
            }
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
            if (! Schema::hasTable($tabel)) {
                continue;
            }
            foreach ($daftar as [$kolom, $nama]) {
                if (Schema::hasIndex($tabel, $nama)) {
                    Schema::table($tabel, fn (Blueprint $t) => $t->dropIndex($nama));
                }
            }
        }
    }
};
