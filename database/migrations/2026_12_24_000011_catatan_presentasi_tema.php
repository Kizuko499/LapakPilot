<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (! Schema::hasColumn('catatans', 'presentasi_tema')) {
            Schema::table('catatans', function (Blueprint $t) {
                $t->string('presentasi_tema', 20)->default('terang')->after('isi_teks');
            });
        }
    }
    public function down(): void {
        if (Schema::hasColumn('catatans', 'presentasi_tema')) {
            Schema::table('catatans', function (Blueprint $t) { $t->dropColumn('presentasi_tema'); });
        }
    }
};
