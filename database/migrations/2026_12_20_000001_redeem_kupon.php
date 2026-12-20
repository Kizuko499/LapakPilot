<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('kupons', function (Blueprint $t) {
            $t->unsignedBigInteger('min_belanja')->default(0)->after('persen');
            $t->timestamp('berlaku_sampai')->nullable()->after('min_belanja');
        });
    }
    public function down(): void {
        Schema::table('kupons', function (Blueprint $t) { $t->dropColumn(['min_belanja', 'berlaku_sampai']); });
    }
};
