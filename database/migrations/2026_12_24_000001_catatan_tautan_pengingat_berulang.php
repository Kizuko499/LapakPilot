<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('catatans', function (Blueprint $t) {
            $t->string('sumber_jenis', 20)->nullable()->after('is_template');
            $t->unsignedBigInteger('sumber_id')->nullable()->after('sumber_jenis');
            $t->string('pengingat_ulang', 20)->default('tidak')->after('pengingat_at');
            $t->index(['store_id', 'sumber_jenis', 'sumber_id'], 'catatans_sumber_idx');
        });
        Schema::create('catatan_tautans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('catatan_id')->constrained('catatans')->cascadeOnDelete();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('jenis', 20);
            $t->unsignedBigInteger('target_id');
            $t->string('label', 200);
            $t->timestamps();
            $t->unique(['catatan_id', 'jenis', 'target_id']);
            $t->index(['store_id', 'jenis', 'target_id']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('catatan_tautans');
        Schema::table('catatans', function (Blueprint $t) {
            $t->dropIndex('catatans_sumber_idx');
            $t->dropColumn(['sumber_jenis', 'sumber_id', 'pengingat_ulang']);
        });
    }
};
