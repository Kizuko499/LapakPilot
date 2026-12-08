<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('guardrails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('max_discount_percent')->default(20);
            $table->unsignedBigInteger('auto_order_limit')->default(500000);
            $table->boolean('allow_orders')->default(true);
            $table->boolean('allow_restock_proposals')->default(true);
            $table->boolean('allow_refund_approval')->default(false);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('guardrails'); }
};
