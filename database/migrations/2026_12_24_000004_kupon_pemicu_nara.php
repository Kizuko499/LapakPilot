<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('guardrails', function (Blueprint $t) {
            $t->json('kupon_otomatis_pemicu')->nullable();
        });
    }
    public function down(): void {
        Schema::table('guardrails', function (Blueprint $t) {
            $t->dropColumn('kupon_otomatis_pemicu');
        });
    }
};
