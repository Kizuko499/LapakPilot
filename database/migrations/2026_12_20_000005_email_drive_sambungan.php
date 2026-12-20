<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('sambungan_toko', function (Blueprint $table) {
            $table->json('pengaturan')->nullable();
            $table->text('token_encrypted')->nullable();
            $table->string('lingkup', 24)->nullable();
            $table->string('folder_id')->nullable();
            $table->string('folder_nama')->nullable();
        });
    }
    public function down(): void {
        Schema::table('sambungan_toko', function (Blueprint $table) {
            $table->dropColumn(['pengaturan', 'token_encrypted', 'lingkup', 'folder_id', 'folder_nama']);
        });
    }
};
