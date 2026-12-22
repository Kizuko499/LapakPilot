<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('agen_berkas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('judul', 200);
            $t->string('nama', 200);
            $t->string('format', 10);
            $t->string('path');
            $t->unsignedInteger('ukuran')->default(0);
            $t->string('sumber', 30)->default('panel');
            // Token unduh hanya disimpan sebagai hash, tautan kedaluwarsa 7 hari.
            $t->string('token_hash', 64)->unique();
            $t->timestamp('expires_at');
            $t->timestamps();
            $t->index(['store_id', 'created_at']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('agen_berkas');
    }
};
