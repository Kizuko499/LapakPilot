<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (! Schema::hasColumn('guardrails', 'nara_limits')) {
            Schema::table('guardrails', fn (Blueprint $t) => $t->json('nara_limits')->nullable());
        }
    }
    public function down(): void {
        if (Schema::hasColumn('guardrails', 'nara_limits')) {
            Schema::table('guardrails', fn (Blueprint $t) => $t->dropColumn('nara_limits'));
        }
    }
};
