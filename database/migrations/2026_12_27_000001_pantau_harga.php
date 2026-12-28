<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Pantau Harga: target publik, masa berlaku, dan catatan notifikasi sekali. */
return new class extends Migration {
    public function up(): void {
        if (! Schema::hasTable('peringatan_produk')) return;
        Schema::table('peringatan_produk', function (Blueprint $table) {
            if (! Schema::hasColumn('peringatan_produk', 'harga_target')) $table->unsignedInteger('harga_target')->nullable();
            if (! Schema::hasColumn('peringatan_produk', 'persen_target')) $table->unsignedTinyInteger('persen_target')->nullable();
            if (! Schema::hasColumn('peringatan_produk', 'berlaku_sampai')) $table->timestamp('berlaku_sampai')->nullable();
            if (! Schema::hasColumn('peringatan_produk', 'terakhir_dicek_pada')) $table->timestamp('terakhir_dicek_pada')->nullable();
            if (! Schema::hasColumn('peringatan_produk', 'harga_terakhir_dicek')) $table->unsignedInteger('harga_terakhir_dicek')->nullable();
            if (! Schema::hasColumn('peringatan_produk', 'sumber_terakhir')) $table->string('sumber_terakhir', 120)->nullable();
            if (! Schema::hasColumn('peringatan_produk', 'kupon_id')) $table->unsignedBigInteger('kupon_id')->nullable();
            if (! Schema::hasColumn('peringatan_produk', 'deal_order_id')) $table->unsignedBigInteger('deal_order_id')->nullable();
            if (! Schema::hasColumn('peringatan_produk', 'notifikasi_pada')) $table->timestamp('notifikasi_pada')->nullable();
            if (! Schema::hasColumn('peringatan_produk', 'email_pada')) $table->timestamp('email_pada')->nullable();
            if (! Schema::hasColumn('peringatan_produk', 'kabari_aplikasi')) $table->boolean('kabari_aplikasi')->default(true);
            if (! Schema::hasColumn('peringatan_produk', 'kabari_email')) $table->boolean('kabari_email')->default(false);
            if (! Schema::hasColumn('peringatan_produk', 'sekali_saja')) $table->boolean('sekali_saja')->default(true);
        });
        // Pantauan lama jenis harga berarti turun berapa pun dari harga awal.
        DB::table('peringatan_produk')->where('jenis', 'harga')->whereNull('harga_target')
            ->where('harga_awal', '>', 1)->update(['harga_target' => DB::raw('harga_awal - 1')]);
        DB::table('peringatan_produk')->whereNull('berlaku_sampai')
            ->update(['berlaku_sampai' => now()->addDays(30)]);
        try {
            Schema::table('peringatan_produk', function (Blueprint $table) {
                $table->index(['aktif', 'jenis', 'berlaku_sampai'], 'peringatan_pantau_aktif_idx');
                $table->index(['user_id', 'aktif', 'jenis'], 'peringatan_pantau_user_idx');
            });
        } catch (Throwable) {
            // Indeks mungkin sudah ada pada pemasangan ulang.
        }
    }

    public function down(): void {
        if (! Schema::hasTable('peringatan_produk')) return;
        $kolom = array_values(array_filter([
            'harga_target', 'persen_target', 'berlaku_sampai', 'terakhir_dicek_pada',
            'harga_terakhir_dicek', 'sumber_terakhir', 'kupon_id', 'deal_order_id',
            'notifikasi_pada', 'email_pada', 'kabari_aplikasi', 'kabari_email', 'sekali_saja',
        ], fn ($k) => Schema::hasColumn('peringatan_produk', $k)));
        if ($kolom) Schema::table('peringatan_produk', fn (Blueprint $table) => $table->dropColumn($kolom));
    }
};
