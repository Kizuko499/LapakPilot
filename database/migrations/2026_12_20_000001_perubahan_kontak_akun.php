<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permintaan tambah atau ganti email dan nomor yang menunggu persetujuan
 * lewat tautan email. Token hanya disimpan sebagai hash sha256, tautan
 * aslinya hanya dikirim ke email yang sah dan tidak ditampilkan di halaman.
 */
return new class extends Migration {
    public function up(): void {
        Schema::create('perubahan_kontak', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('jenis', 30); // email, nomor, verifikasi_email
            $t->string('nilai_baru', 120);
            $t->string('email_tujuan', 120);
            $t->string('token_hash', 64)->unique();
            $t->string('status_kirim', 30)->default('menunggu'); // terkirim, menunggu_smtp, gagal
            $t->timestamp('kedaluwarsa_at');
            $t->timestamp('disetujui_at')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('perubahan_kontak');
    }
};
