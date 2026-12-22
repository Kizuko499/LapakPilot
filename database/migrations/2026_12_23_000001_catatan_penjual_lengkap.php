<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('catatan_folders', function (Blueprint $t) {
            $t->id(); $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('nama', 80); $t->unsignedInteger('urutan')->default(0); $t->timestamps();
        });
        Schema::create('catatan_labels', function (Blueprint $t) {
            $t->id(); $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('nama', 60); $t->string('warna', 20)->default('#1D4ED8'); $t->timestamps();
            $t->unique(['store_id', 'nama']);
        });
        Schema::create('catatans', function (Blueprint $t) {
            $t->id(); $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->foreignId('folder_id')->nullable()->constrained('catatan_folders')->nullOnDelete();
            $t->string('judul', 200)->default('Tanpa judul');
            $t->longText('isi_html')->nullable(); $t->longText('isi_teks')->nullable();
            $t->boolean('pin')->default(false); $t->boolean('is_template')->default(false);
            $t->unsignedInteger('urutan')->default(0);
            $t->timestamp('pengingat_at')->nullable(); $t->json('tugas')->nullable();
            $t->softDeletes(); $t->timestamps();
            $t->index(['store_id', 'pin']); $t->index(['store_id', 'folder_id']);
        });
        Schema::create('catatan_catatan_label', function (Blueprint $t) {
            $t->foreignId('catatan_id')->constrained('catatans')->cascadeOnDelete();
            $t->foreignId('catatan_label_id')->constrained('catatan_labels')->cascadeOnDelete();
            $t->primary(['catatan_id', 'catatan_label_id']);
        });
        Schema::create('catatan_lampirans', function (Blueprint $t) {
            $t->id(); $t->foreignId('catatan_id')->constrained('catatans')->cascadeOnDelete();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('path'); $t->string('nama', 200); $t->string('mime', 100);
            $t->unsignedInteger('ukuran')->default(0); $t->string('jenis', 10)->default('file');
            $t->string('keterangan', 300)->nullable();
            $t->unsignedTinyInteger('lebar_persen')->default(100);
            $t->unsignedInteger('urutan')->default(0); $t->timestamps();
        });
        Schema::create('catatan_versis', function (Blueprint $t) {
            $t->id(); $t->foreignId('catatan_id')->constrained('catatans')->cascadeOnDelete();
            $t->string('judul', 200); $t->longText('isi_html')->nullable(); $t->timestamps();
        });
        Schema::create('catatan_shares', function (Blueprint $t) {
            $t->id(); $t->foreignId('catatan_id')->constrained('catatans')->cascadeOnDelete();
            $t->string('token_hash', 64)->unique(); $t->string('password_hash')->nullable();
            $t->timestamp('expires_at')->nullable(); $t->timestamp('revoked_at')->nullable();
            $t->unsignedInteger('dibuka')->default(0); $t->timestamps();
        });
    }
    public function down(): void {
        foreach (['catatan_shares','catatan_versis','catatan_lampirans','catatan_catatan_label','catatans','catatan_labels','catatan_folders'] as $n) Schema::dropIfExists($n);
    }
};
