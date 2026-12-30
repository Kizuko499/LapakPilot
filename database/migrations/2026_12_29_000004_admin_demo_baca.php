<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Demo administrator sementara untuk panitia: Admin biasa semua tab,
 * hanya baca. Penanda demo_baca ditegakkan middleware server, bukan
 * sekadar tombol disembunyikan. Demo tidak pernah Pengelola Utama.
 */
return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'admin_demo_baca')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('admin_demo_baca')->default(false);
            });
        }
        if (Schema::hasTable('undangan_admin') && ! Schema::hasColumn('undangan_admin', 'demo_baca')) {
            Schema::table('undangan_admin', function (Blueprint $table) {
                $table->boolean('demo_baca')->default(false);
            });
        }
    }
    public function down(): void {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'admin_demo_baca')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('admin_demo_baca'));
        }
        if (Schema::hasTable('undangan_admin') && Schema::hasColumn('undangan_admin', 'demo_baca')) {
            Schema::table('undangan_admin', fn (Blueprint $table) => $table->dropColumn('demo_baca'));
        }
    }
};
