<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fondasi izin staf per toko. Baris di tabel ini adalah daftar izin yang
 * disiapkan pemilik untuk email staf. Tabel ini TIDAK memberi akses masuk
 * konsol dengan sendirinya: akses konsol tetap hanya akun penjual pemilik
 * toko sampai alur undangan staf dibangun dan diuji tersendiri.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('izin_staf_toko')) {
            return;
        }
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

    public function down(): void
    {
        Schema::dropIfExists('izin_staf_toko');
    }
};
