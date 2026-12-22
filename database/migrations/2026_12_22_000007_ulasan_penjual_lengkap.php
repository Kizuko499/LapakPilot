<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Ulasan penjual lengkap: sembunyi (bukan hapus), laporan dan tinjau, usulan agen, template, jejak, target respons. */
return new class extends Migration {
    public function up(): void {
        Schema::table('reviews', function (Blueprint $t) {
            // Sembunyi: ulasan hilang dari pembeli tetapi baris tetap ada dan bisa ditampilkan lagi.
            // Alasan sembunyi dan alasan laporan bersifat internal, tidak pernah dikirim ke pembeli.
            $t->timestamp('disembunyikan_pada')->nullable();
            $t->string('alasan_sembunyi')->nullable();
            $t->timestamp('dilaporkan_pada')->nullable();
            $t->string('alasan_laporan')->nullable();
            $t->timestamp('ditinjau_pada')->nullable();
            $t->string('hasil_tinjau')->nullable();
            // Usulan balasan agen menunggu persetujuan atau edit penjual, tidak pernah terkirim sendiri.
            $t->text('usulan_balasan')->nullable();
            $t->timestamp('usulan_pada')->nullable();
        });
        Schema::create('review_templates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('judul');
            $t->text('isi');
            $t->timestamps();
        });
        Schema::create('review_audits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('review_id')->constrained()->cascadeOnDelete();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('aksi');
            $t->string('catatan')->nullable();
            $t->string('aktor')->nullable();
            $t->timestamps();
        });
        Schema::table('stores', function (Blueprint $t) {
            $t->unsignedSmallInteger('ulasan_target_jam')->default(24);
        });
    }
    public function down(): void {
        Schema::table('stores', function (Blueprint $t) { $t->dropColumn('ulasan_target_jam'); });
        Schema::dropIfExists('review_audits');
        Schema::dropIfExists('review_templates');
        Schema::table('reviews', function (Blueprint $t) {
            $t->dropColumn(['disembunyikan_pada', 'alasan_sembunyi', 'dilaporkan_pada', 'alasan_laporan',
                'ditinjau_pada', 'hasil_tinjau', 'usulan_balasan', 'usulan_pada']);
        });
    }
};
