<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (! Schema::hasColumn('stores', 'avatar')) {
            Schema::table('stores', function (Blueprint $table) {
                $table->string('avatar')->nullable();
            });
        }

        $ids = [
            'penjual-hijab-apron', 'penjual-kacamata-paket', 'penjual-kasir',
            'penjual-topi', 'penjual-headset', 'penjual-polo-paket',
            'penjual-hijab-toko', 'penjual-chat',
        ];

        foreach (DB::table('stores')->select('id', 'avatar')->get() as $store) {
            $avatar = is_string($store->avatar) ? $store->avatar : '';
            $id = str_starts_with($avatar, 'preset:') ? substr($avatar, 7) : $avatar;
            if (! in_array($id, $ids, true)) {
                $avatar = 'preset:' . $ids[random_int(0, count($ids) - 1)];
                DB::table('stores')->where('id', $store->id)->update(['avatar' => $avatar]);
            }

            if (Schema::hasColumn('users', 'avatar')) {
                DB::table('users')
                    ->where('store_id', $store->id)
                    ->where('role', 'seller')
                    ->where(function ($query) {
                        $query->whereNull('avatar')->orWhere('avatar', '');
                    })
                    ->update(['avatar' => $avatar]);
            }
        }
    }

    public function down(): void {
        if (Schema::hasColumn('stores', 'avatar')) {
            Schema::table('stores', function (Blueprint $table) {
                $table->dropColumn('avatar');
            });
        }
    }
};
