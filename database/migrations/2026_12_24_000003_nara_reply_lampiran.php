<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('agen_chat_pesan', function (Blueprint $t) {
            $t->unsignedBigInteger('balas_id')->nullable()->index();
            $t->json('reaksi')->nullable();
        });
        Schema::create('nara_lampiran', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('agen_chat_pesan_id')->nullable()->index();
            $t->string('nama');
            $t->string('path');
            $t->string('mime', 120)->nullable();
            $t->unsignedInteger('ukuran')->default(0);
            $t->timestamp('kedaluwarsa_at')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('nara_lampiran');
        Schema::table('agen_chat_pesan', function (Blueprint $t) {
            $t->dropColumn(['balas_id', 'reaksi']);
        });
    }
};
