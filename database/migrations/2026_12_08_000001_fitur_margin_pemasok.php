<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Tipe persetujuan bertambah (margin, catalog): longgarkan enum menjadi string.
        Schema::table('approvals', function (Blueprint $table) {
            $table->string('type', 30)->change();
        });
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('cost_price')->default(0)->after('price');
        });
        Schema::table('guardrails', function (Blueprint $table) {
            $table->unsignedTinyInteger('platform_fee_percent')->default(6);
            $table->unsignedTinyInteger('min_margin_percent')->default(15);
        });
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedInteger('moq')->default(1);
            $table->unsignedInteger('lead_days')->default(3);
            $table->timestamps();
        });
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('total');
            $table->string('status')->default('dibuat');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::table('approvals', function (Blueprint $table) {
            $table->enum('type', ['below_floor', 'refund', 'complaint', 'restock', 'over_limit'])->change();
        });
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('suppliers');
        Schema::table('guardrails', function (Blueprint $table) {
            $table->dropColumn(['platform_fee_percent', 'min_margin_percent']);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('cost_price');
        });
    }
};
