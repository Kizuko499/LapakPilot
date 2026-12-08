<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('daily_recaps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedBigInteger('revenue')->default(0);
            $table->unsignedInteger('orders_count')->default(0);
            $table->unsignedInteger('avg_response_seconds')->default(0);
            $table->unsignedTinyInteger('agent_handled_percent')->default(0);
            $table->unsignedInteger('escalations_count')->default(0);
            $table->text('suggestion')->nullable();
            $table->timestamps();
            $table->unique(['store_id','date']);
        });
    }
    public function down(): void { Schema::dropIfExists('daily_recaps'); }
};
