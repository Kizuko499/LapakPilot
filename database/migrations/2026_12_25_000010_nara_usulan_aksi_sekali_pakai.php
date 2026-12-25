<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Usulan aksi Nara sekali pakai. Token mentah hanya dikirim sekali ke klien
 * saat usulan dibuat; server menyimpan hash token dan payload usulan, jadi
 * payload tidak bisa diubah atau diulang dari klien.
 */
return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('nara_usulan_aksi')) return;
        Schema::create('nara_usulan_aksi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('jenis', 40)->index();
            $t->json('payload');
            $t->char('payload_hash', 64);
            $t->char('token_hash', 64)->unique();
            $t->timestamp('kedaluwarsa_at')->index();
            $t->timestamp('dipakai_at')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('nara_usulan_aksi');
    }
};
