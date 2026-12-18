<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('peringatan_produk', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('jenis', 10); $t->unsignedInteger('harga_awal')->default(0);
            $t->boolean('aktif')->default(true); $t->timestamps();
            $t->unique(['user_id','product_id','jenis']);
        });
        Schema::create('wishlists', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete(); $t->timestamps();
            $t->unique(['user_id','product_id']);
        });
        Schema::create('dilihat_produk', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->timestamp('dilihat_pada')->nullable(); $t->timestamps();
            $t->unique(['user_id','product_id']);
        });
        Schema::create('kupons', function (Blueprint $t) {
            $t->id(); $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('kode', 30); $t->unsignedTinyInteger('persen');
            $t->boolean('aktif')->default(true); $t->timestamps();
            $t->unique(['store_id','kode']);
        });
        Schema::create('alamats', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('label', 30); $t->string('kota', 60); $t->string('alamat', 300);
            $t->boolean('utama')->default(false); $t->timestamps();
        });
        Schema::table('reviews', function (Blueprint $t) {
            $t->foreignId('order_id')->nullable()->unique()->constrained()->nullOnDelete();
            $t->text('balasan_toko')->nullable();
            $t->timestamp('dibalas_pada')->nullable();
        });
        Schema::table('guardrails', function (Blueprint $t) {
            $t->boolean('deal_approval')->default(false);
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->string('kupon_kode', 30)->nullable();
            $t->unsignedInteger('diskon_kupon')->default(0);
        });
    }
    public function down(): void {
        Schema::table('reviews', function (Blueprint $t) {
            $t->foreignId('order_id')->nullable()->unique()->constrained()->nullOnDelete();
            $t->text('balasan_toko')->nullable();
            $t->timestamp('dibalas_pada')->nullable();
        });
        Schema::table('guardrails', function (Blueprint $t) {
            $t->boolean('deal_approval')->default(false);
        });
        Schema::table('orders', function (Blueprint $t) { $t->dropColumn(['kupon_kode','diskon_kupon']); });
        Schema::table('reviews', function (Blueprint $t) {
            $t->foreignId('order_id')->nullable()->unique()->constrained()->nullOnDelete();
            $t->text('balasan_toko')->nullable();
            $t->timestamp('dibalas_pada')->nullable();
        });
        Schema::table('guardrails', function (Blueprint $t) { $t->dropColumn('deal_approval'); });
        Schema::table('reviews', function (Blueprint $t) { $t->dropColumn(['balasan_toko','dibalas_pada']); $t->dropConstrainedForeignId('order_id'); });
        Schema::dropIfExists('alamats'); Schema::dropIfExists('kupons');
        Schema::dropIfExists('dilihat_produk'); Schema::dropIfExists('wishlists');
        Schema::dropIfExists('peringatan_produk');
    }
};
