<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('nara_memori', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('isi', 500);
            $t->timestamps();
            $t->index(['store_id', 'id']);
        });
    }
    public function down(): void { Schema::dropIfExists('nara_memori'); }
};
