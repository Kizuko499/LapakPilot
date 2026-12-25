<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Web Push nyata (VAPID + RFC 8291).
 * Kunci VAPID dibuat server per instalasi; private key hanya tersimpan
 * terenkripsi (APP_KEY) di tabel web_push_kunci dan tidak pernah tampil
 * di UI, log, atau repo. Langganan privat per pengguna, endpoint unik.
 * Tabel terkirim adalah pagar anti dobel per peristiwa notifikasi.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('web_push_kunci')) {
            Schema::create('web_push_kunci', function (Blueprint $table) {
                $table->id();
                // Public key VAPID base64url titik EC P-256 tak terkompresi.
                $table->string('public_key', 120);
                // Private key PEM terenkripsi Crypt (APP_KEY server).
                $table->text('private_key_terenkripsi');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('web_push_langganan')) {
            Schema::create('web_push_langganan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                // Hash endpoint untuk pencarian unik tanpa indeks teks panjang.
                $table->char('endpoint_hash', 64)->unique();
                $table->text('endpoint');
                $table->string('p256dh', 120);
                $table->string('auth', 64);
                $table->string('peran', 16)->default('pembeli'); // penjual atau pembeli
                $table->string('perangkat', 160)->nullable(); // ringkasan user agent
                $table->unsignedSmallInteger('gagal_beruntun')->default(0);
                $table->timestamp('terakhir_berhasil_pada')->nullable();
                $table->timestamp('terakhir_gagal_pada')->nullable();
                $table->timestamps();
                $table->index('user_id');
            });
        }

        if (! Schema::hasTable('web_push_terkirim')) {
            Schema::create('web_push_terkirim', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                // Kunci stabil peristiwa, sama dengan kunci notifikasi panel.
                $table->string('kunci', 160);
                $table->string('jenis', 32);
                // terkirim atau dilewati (dasar saat baru aktif, saklar mati,
                // atau peristiwa lama) agar tidak pernah dobel.
                $table->string('status', 16)->default('terkirim');
                $table->timestamp('created_at')->nullable();
                $table->unique(['user_id', 'kunci']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('web_push_terkirim');
        Schema::dropIfExists('web_push_langganan');
        Schema::dropIfExists('web_push_kunci');
    }
};
