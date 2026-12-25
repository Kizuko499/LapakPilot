<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Kredensial integrasi per toko (WhatsApp Business, client OAuth
        // Google Drive) tersimpan terenkripsi, terpisah dari token OAuth
        // Drive di token_encrypted agar refresh token tidak menimpanya.
        if (! Schema::hasColumn('sambungan_toko', 'kredensial_encrypted')) {
            Schema::table('sambungan_toko', function (Blueprint $table) {
                $table->text('kredensial_encrypted')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sambungan_toko', 'kredensial_encrypted')) {
            Schema::table('sambungan_toko', function (Blueprint $table) {
                $table->dropColumn('kredensial_encrypted');
            });
        }
    }
};
