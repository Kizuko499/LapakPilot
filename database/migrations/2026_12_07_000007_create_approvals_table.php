<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['below_floor','refund','complaint','restock','over_limit']);
            $table->text('proposal');
            $table->text('reason');
            $table->json('payload')->nullable();
            $table->enum('status', ['pending','approved','rejected'])->default('pending');
            $table->string('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('approvals'); }
};
