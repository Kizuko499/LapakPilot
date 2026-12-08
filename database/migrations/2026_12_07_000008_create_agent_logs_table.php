<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('agent_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->text('context')->nullable();
            $table->text('reason')->nullable();
            $table->string('result')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('agent_logs'); }
};
