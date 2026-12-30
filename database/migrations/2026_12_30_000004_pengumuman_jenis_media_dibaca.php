<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('pengumuman_platform')) {
            Schema::table('pengumuman_platform', function (Blueprint $table) {
                if (! Schema::hasColumn('pengumuman_platform', 'jenis')) $table->string('jenis', 20)->default('info');
                if (! Schema::hasColumn('pengumuman_platform', 'tautan')) $table->string('tautan', 255)->nullable();
                if (! Schema::hasColumn('pengumuman_platform', 'label_tombol')) $table->string('label_tombol', 60)->nullable();
                if (! Schema::hasColumn('pengumuman_platform', 'media_path')) $table->string('media_path')->nullable();
                if (! Schema::hasColumn('pengumuman_platform', 'media_jenis')) $table->string('media_jenis', 10)->nullable();
            });
        }
        if (! Schema::hasTable('pengumuman_dibaca')) {
            Schema::create('pengumuman_dibaca', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pengumuman_id')->constrained('pengumuman_platform')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['pengumuman_id', 'user_id']);
            });
        }
    }
    public function down(): void {
        Schema::dropIfExists('pengumuman_dibaca');
    }
};
