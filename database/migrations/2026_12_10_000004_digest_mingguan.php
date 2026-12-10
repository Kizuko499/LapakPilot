<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_digests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->date('week_start');
            $table->unsignedInteger('orders_count')->default(0);
            $table->unsignedBigInteger('revenue')->default(0);
            $table->unsignedInteger('agent_orders')->default(0);
            $table->unsignedInteger('escalations')->default(0);
            $table->unsignedInteger('pending_approvals')->default(0);
            $table->string('top_product')->nullable();
            $table->text('summary');
            $table->timestamps();
            $table->unique(['store_id', 'week_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_digests');
    }
};
