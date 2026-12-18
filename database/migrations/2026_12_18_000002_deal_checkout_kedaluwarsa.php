<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('orders', function (Blueprint $t) {
            $t->dateTime('deal_expires_at')->nullable();
            $t->dateTime('deal_checkout_at')->nullable();
        });
    }
    public function down(): void {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['deal_expires_at', 'deal_checkout_at']));
    }
};
