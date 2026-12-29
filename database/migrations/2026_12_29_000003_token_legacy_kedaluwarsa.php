<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Token API admin lama tanpa tanggal kedaluwarsa dihanguskan. */
return new class extends Migration {
    public function up(): void {
        if (Schema::hasColumn('users', 'admin_api_token_hash')
            && Schema::hasColumn('users', 'admin_api_token_kedaluwarsa_pada')) {
            DB::table('users')->whereNotNull('admin_api_token_hash')
                ->whereNull('admin_api_token_kedaluwarsa_pada')
                ->update(['admin_api_token_hash' => null]);
        }
    }
    public function down(): void {}
};
