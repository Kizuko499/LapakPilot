<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (! Schema::hasTable('whatsapp_taut_sesi')) {
            Schema::create('whatsapp_taut_sesi', function (Blueprint $table) {
                $table->id();
                $table->foreignId('store_id')->unique()->constrained('stores')->cascadeOnDelete();
                $table->string('status', 40)->default('belum')->index();
                $table->boolean('diinginkan')->default(false)->index();
                $table->longText('auth_state_encrypted')->nullable();
                $table->unsignedBigInteger('auth_version')->default(0);
                $table->unsignedBigInteger('pairing_version')->default(0);
                $table->longText('qr_encrypted')->nullable();
                $table->timestamp('qr_kedaluwarsa_at')->nullable();
                $table->text('jid_tumbal_encrypted')->nullable();
                $table->text('jid_pemilik_encrypted')->nullable();
                $table->string('nomor_tumbal_tersamar', 40)->nullable();
                $table->string('nomor_pemilik_tersamar', 40)->nullable();
                $table->string('kode_pemilik_hash', 64)->nullable();
                $table->timestamp('kode_kedaluwarsa_at')->nullable();
                $table->timestamp('worker_terakhir_pada')->nullable();
                $table->timestamp('terhubung_pada')->nullable();
                $table->string('terakhir_error', 500)->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('whatsapp_taut_pesan')) {
            Schema::create('whatsapp_taut_pesan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sesi_id')->constrained('whatsapp_taut_sesi')->cascadeOnDelete();
                $table->string('arah', 10)->default('keluar')->index();
                $table->string('kunci', 64)->nullable()->unique();
                $table->text('tujuan_encrypted')->nullable();
                $table->longText('teks_encrypted')->nullable();
                $table->string('berkas_nama')->nullable();
                $table->string('berkas_mime', 120)->nullable();
                $table->longText('berkas_isi_encrypted')->nullable();
                $table->string('status', 30)->default('antre')->index();
                $table->unsignedTinyInteger('percobaan')->default(0);
                $table->string('terakhir_error', 500)->nullable();
                $table->timestamp('dikirim_pada')->nullable();
                $table->timestamps();
                $table->index(['sesi_id', 'status', 'id']);
            });
        }
    }

    public function down(): void {
        Schema::dropIfExists('whatsapp_taut_pesan');
        Schema::dropIfExists('whatsapp_taut_sesi');
    }
};
