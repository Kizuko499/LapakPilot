<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Staf RBAC nyata: baris izin_staf_toko kini bisa menjadi undangan sekali
 * pakai (hanya hash token yang disimpan, kedaluwarsa 7 hari) dan sesudah
 * diterima terikat ke akun staf sendiri lewat user_id. Baris lama tanpa
 * user_id dan tanpa token tetap tidak memberi akses sampai diundang ulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('izin_staf_toko')) {
            Schema::create('izin_staf_toko', function (Blueprint $table) {
                $table->id();
                $table->foreignId('store_id')->constrained()->cascadeOnDelete();
                $table->string('email', 160);
                $table->string('peran', 20)->default('kasir');
                $table->json('izin')->nullable();
                $table->boolean('aktif')->default(true);
                $table->timestamps();
                $table->unique(['store_id', 'email']);
                $table->index(['store_id', 'aktif']);
            });
        }
        Schema::table('izin_staf_toko', function (Blueprint $table) {
            if (! Schema::hasColumn('izin_staf_toko', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('store_id')->constrained()->nullOnDelete();
            }
            if (! Schema::hasColumn('izin_staf_toko', 'token_hash')) {
                $table->string('token_hash', 64)->nullable()->after('aktif');
            }
            if (! Schema::hasColumn('izin_staf_toko', 'token_kedaluwarsa_at')) {
                $table->timestamp('token_kedaluwarsa_at')->nullable()->after('token_hash');
            }
            if (! Schema::hasColumn('izin_staf_toko', 'diundang_oleh')) {
                $table->foreignId('diundang_oleh')->nullable()->after('token_kedaluwarsa_at')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('izin_staf_toko', 'diterima_pada')) {
                $table->timestamp('diterima_pada')->nullable()->after('diundang_oleh');
            }
            if (! Schema::hasColumn('izin_staf_toko', 'dicabut_pada')) {
                $table->timestamp('dicabut_pada')->nullable()->after('diterima_pada');
            }
        });
    }

    public function down(): void
    {
        Schema::table('izin_staf_toko', function (Blueprint $table) {
            foreach (['user_id', 'diundang_oleh'] as $kolom) {
                if (Schema::hasColumn('izin_staf_toko', $kolom)) {
                    $table->dropConstrainedForeignId($kolom);
                }
            }
            foreach (['token_hash', 'token_kedaluwarsa_at', 'diterima_pada', 'dicabut_pada'] as $kolom) {
                if (Schema::hasColumn('izin_staf_toko', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
