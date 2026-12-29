<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Perbaikan 500 halaman Operasional 29 Des 2026.
 * Tabel laporan_moderasi yang dibuat segar oleh migrasi 26 Des tidak
 * memuat kolom ditugaskan_ke, karena kolom itu hanya ditambahkan bila
 * tabelnya sudah ada sebelum migrasi berjalan.
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('laporan_moderasi') && ! Schema::hasColumn('laporan_moderasi', 'ditugaskan_ke')) {
            Schema::table('laporan_moderasi', function (Blueprint $table) {
                $table->foreignId('ditugaskan_ke')->nullable()->constrained('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('laporan_moderasi') && Schema::hasColumn('laporan_moderasi', 'ditugaskan_ke')) {
            Schema::table('laporan_moderasi', function (Blueprint $table) {
                $table->dropConstrainedForeignId('ditugaskan_ke');
            });
        }
    }
};
