<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('guardrails', function (Blueprint $t) {
            if (! Schema::hasColumn('guardrails', 'approval_modes')) $t->json('approval_modes')->nullable();
            if (! Schema::hasColumn('guardrails', 'approval_limits')) $t->json('approval_limits')->nullable();
        });
    }
    public function down(): void {
        Schema::table('guardrails', function (Blueprint $t) {
            $kolom = array_values(array_filter(['approval_modes','approval_limits'], fn ($c) => Schema::hasColumn('guardrails', $c)));
            if ($kolom) $t->dropColumn($kolom);
        });
    }
};
