<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('category', 60)->nullable()->after('name');
            // Arsip bukan hapus permanen: produk disembunyikan dari pembeli dan agen,
            // data pesanan, ulasan, dan media tetap utuh dan bisa dipulihkan.
            $table->timestamp('archived_at')->nullable();
            // Pencatatan dilihat, keranjang, dan chat dimulai dari sini.
            // Angka sebelum tanggal ini jujur dilabeli belum tercatat, tidak dikarang.
            $table->timestamp('statistik_mulai_at')->nullable();
        });
        DB::table('products')->whereNull('statistik_mulai_at')->update(['statistik_mulai_at' => now()]);

        Schema::create('product_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // view, cart, atau chat
            $table->string('type', 10);
            $table->unsignedSmallInteger('qty')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->index(['product_id', 'type', 'created_at']);
        });

        Schema::create('product_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // price, floor_price, stock, is_active, negotiable, category, archived_at
            $table->string('field', 30);
            $table->string('old_value')->nullable();
            $table->string('new_value')->nullable();
            // form, inline, saklar, bulk, impor, duplikat
            $table->string('source', 20)->default('form');
            $table->timestamp('created_at')->nullable();
            $table->index(['product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_history');
        Schema::dropIfExists('product_events');
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['category', 'archived_at', 'statistik_mulai_at']);
        });
    }
};
