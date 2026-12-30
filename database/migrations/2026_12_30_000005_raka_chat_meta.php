<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('raka_chat') && ! Schema::hasColumn('raka_chat', 'meta')) {
            Schema::table('raka_chat', function (Blueprint $table) { $table->json('meta')->nullable(); });
        }
    }
    public function down(): void {}
};
