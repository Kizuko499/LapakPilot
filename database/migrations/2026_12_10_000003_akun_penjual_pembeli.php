<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Profil pembeli lengkap + nilai role mengikuti istilah prompt: seller / buyer.
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('role');
            $table->string('city', 60)->nullable()->after('phone');
            $table->text('address')->nullable()->after('city');
        });
        DB::table('users')->where('role', 'pengusaha')->update(['role' => 'seller']);
        DB::table('users')->where('role', 'pembeli')->update(['role' => 'buyer']);
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('buyer')->change();
        });
        // Riwayat terikat akun, bukan hanya nama teks.
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('store_id')->constrained()->nullOnDelete();
        });
        Schema::table('conversations', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('store_id')->constrained()->nullOnDelete();
        });
        // Identitas toko di marketplace.
        Schema::table('stores', function (Blueprint $table) {
            $table->string('category', 40)->nullable()->after('city');
            $table->text('description')->nullable()->after('category');
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['category', 'description']);
        });
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'city', 'address']);
        });
    }
};
