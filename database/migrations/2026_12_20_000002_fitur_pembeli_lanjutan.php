<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('toko_diikuti', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['user_id', 'store_id']);
        });
        Schema::create('nego_lanjutan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('harga_terakhir')->default(0);
            $t->string('status')->default('pending');
            $t->timestamp('decided_at')->nullable();
            $t->timestamps();
            $t->index(['store_id', 'status']);
            $t->index(['user_id', 'status']);
        });
        Schema::create('poin_penukaran', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->foreignId('kupon_id')->nullable()->constrained('kupons')->nullOnDelete();
            $t->unsignedInteger('poin');
            $t->string('kupon_kode');
            $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('poin_penukaran');
        Schema::dropIfExists('nego_lanjutan');
        Schema::dropIfExists('toko_diikuti');
    }
};
