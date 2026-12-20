<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('sambungan_toko', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 24);
            $table->string('status', 32)->default('belum');
            $table->string('external_id')->nullable();
            $table->string('external_label')->nullable();
            $table->text('webhook_url_encrypted')->nullable();
            $table->boolean('notifikasi_aktif')->default(true);
            $table->time('jam_tenang_mulai')->nullable();
            $table->time('jam_tenang_selesai')->nullable();
            $table->string('kode_hash', 64)->nullable();
            $table->timestamp('kode_kedaluwarsa_at')->nullable();
            $table->timestamp('terhubung_pada')->nullable();
            $table->timestamp('terakhir_uji_pada')->nullable();
            $table->timestamps();
            $table->unique(['store_id', 'channel']);
        });
        Schema::create('jurnal_sambungan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sambungan_id')->nullable()->constrained('sambungan_toko')->nullOnDelete();
            $table->string('channel', 24);
            $table->string('aksi', 64);
            $table->string('status', 32);
            $table->text('pesan')->nullable();
            $table->json('context')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('jurnal_sambungan');
        Schema::dropIfExists('sambungan_toko');
    }
};
