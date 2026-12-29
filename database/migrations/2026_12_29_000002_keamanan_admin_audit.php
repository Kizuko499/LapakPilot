<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perbaikan audit admin 29 Des 2026.
 * Admin lama yang tingkatnya kosong diisi eksplisit: yang paling awal
 * menjadi Pengelola Utama, sisanya admin biasa. Sesudah itu tingkat
 * kosong tidak lagi dianggap Pengelola Utama.
 * Kolom baru: penanda kode TOTP terakhir terpakai (anti pakai ulang)
 * dan masa berlaku serta riwayat pakai token API admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'admin_tingkat')) {
            $kosong = DB::table('users')->where('role', 'admin_platform')
                ->whereNull('admin_tingkat')->orderBy('id')->pluck('id');
            if ($kosong->isNotEmpty()) {
                $adaHead = DB::table('users')->where('role', 'admin_platform')
                    ->where('admin_tingkat', 'head')->exists();
                foreach ($kosong as $i => $id) {
                    DB::table('users')->where('id', $id)->update([
                        'admin_tingkat' => (! $adaHead && $i === 0) ? 'head' : 'admin',
                    ]);
                }
            }
        }
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'admin_totp_counter_terakhir')) {
                    $table->bigInteger('admin_totp_counter_terakhir')->nullable();
                }
                if (! Schema::hasColumn('users', 'admin_api_token_dibuat_pada')) {
                    $table->timestamp('admin_api_token_dibuat_pada')->nullable();
                }
                if (! Schema::hasColumn('users', 'admin_api_token_kedaluwarsa_pada')) {
                    $table->timestamp('admin_api_token_kedaluwarsa_pada')->nullable();
                }
                if (! Schema::hasColumn('users', 'admin_api_token_terakhir_dipakai_pada')) {
                    $table->timestamp('admin_api_token_terakhir_dipakai_pada')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                foreach (['admin_totp_counter_terakhir', 'admin_api_token_dibuat_pada',
                    'admin_api_token_kedaluwarsa_pada', 'admin_api_token_terakhir_dipakai_pada'] as $kolom) {
                    if (Schema::hasColumn('users', $kolom)) {
                        $table->dropColumn($kolom);
                    }
                }
            });
        }
    }
};
