<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('toko_diikuti') || ! Schema::hasTable('users')) {
            return;
        }

        $ids = DB::table('toko_diikuti')
            ->join('users', 'users.id', '=', 'toko_diikuti.user_id')
            ->where('users.role', 'seller')
            ->whereColumn('users.store_id', 'toko_diikuti.store_id')
            ->pluck('toko_diikuti.id');

        if ($ids->isNotEmpty()) {
            DB::table('toko_diikuti')->whereIn('id', $ids)->delete();
        }
    }

    public function down(): void
    {
        // Relasi follow diri sendiri tidak dipulihkan.
    }
};
