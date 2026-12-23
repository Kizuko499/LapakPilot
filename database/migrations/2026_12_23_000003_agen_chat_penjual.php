<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('agen_chats', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('judul', 120)->default('Obrolan baru');
            $t->string('konteks', 120)->nullable();
            $t->unsignedBigInteger('catatan_id')->nullable()->index();
            $t->boolean('pin')->default(false);
            $t->boolean('arsip')->default(false);
            $t->timestamps();
            $t->index(['store_id', 'pin', 'updated_at']);
        });
        Schema::create('agen_chat_pesan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('agen_chat_id')->constrained('agen_chats')->cascadeOnDelete();
            $t->string('peran', 20);
            $t->text('teks');
            $t->string('konteks', 120)->nullable();
            $t->string('mesin', 60)->nullable();
            $t->foreignId('agen_berkas_id')->nullable()->constrained('agen_berkas')->nullOnDelete();
            $t->unsignedBigInteger('catatan_id')->nullable();
            $t->json('meta')->nullable();
            $t->timestamps();
            $t->index(['agen_chat_id', 'id']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('agen_chat_pesan');
        Schema::dropIfExists('agen_chats');
    }
};
