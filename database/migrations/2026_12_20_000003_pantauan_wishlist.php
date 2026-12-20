<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stok awal pantauan wishlist: kabar stok kembali hanya bila stok sempat habis. */
return new class extends Migration {
    public function up(): void {
        Schema::table('peringatan_produk', function (Blueprint $table) {
            if (! Schema::hasColumn('peringatan_produk', 'stok_awal')) {
                $table->integer('stok_awal')->nullable();
            }
        });
    }
    public function down(): void {
        Schema::table('peringatan_produk', function (Blueprint $table) {
            if (Schema::hasColumn('peringatan_produk', 'stok_awal')) {
                $table->dropColumn('stok_awal');
            }
        });
    }
};
