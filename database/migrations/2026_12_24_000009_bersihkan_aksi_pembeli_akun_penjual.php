<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $penjual = DB::table('users')->where('role', 'seller')->pluck('id');
        if ($penjual->isEmpty()) {
            return;
        }
        foreach (['toko_diikuti', 'wishlists', 'peringatan_produk'] as $tabel) {
            if (Schema::hasTable($tabel)) {
                DB::table($tabel)->whereIn('user_id', $penjual)->delete();
            }
        }
    }

    public function down(): void
    {
        // Relasi pembeli akun penjual sengaja tidak dipulihkan.
    }
};
