<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('orders', function (Blueprint $table) {
            // Catatan internal penjual, tidak pernah ditampilkan ke pembeli.
            $table->text('seller_note')->nullable();
            // Snapshot alamat saat checkout, supaya label kirim tidak berubah
            // mengikuti profil pembeli sesudahnya.
            $table->string('shipping_address', 300)->nullable();
            // Waktu status terakhir berubah, untuk peringatan pesanan macet.
            // Terpisah dari updated_at agar edit catatan tidak mereset umur macet.
            $table->timestamp('status_diubah_pada')->nullable();
            $table->index(['store_id', 'status', 'created_at']);
        });
        DB::table('orders')->whereNull('status_diubah_pada')
            ->update(['status_diubah_pada' => DB::raw('updated_at')]);
    }

    public function down(): void {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['store_id', 'status', 'created_at']);
            $table->dropColumn(['seller_note', 'shipping_address', 'status_diubah_pada']);
        });
    }
};
