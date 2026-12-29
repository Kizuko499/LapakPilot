<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin platform terpisah dari penjual dan pembeli.
 * Moderasi hanya menyembunyikan produk, membekukan toko, dan membatasi
 * akun. Harga, stok, dan pesanan tetap milik penjual.
 */
return new class extends Migration {
    public function up(): void {
        if (! Schema::hasColumn('users', 'dibatasi_pada')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('dibatasi_pada')->nullable();
                $table->string('alasan_dibatasi', 300)->nullable();
            });
        }
        if (! Schema::hasColumn('stores', 'dibekukan_pada')) {
            Schema::table('stores', function (Blueprint $table) {
                $table->timestamp('dibekukan_pada')->nullable();
                $table->string('alasan_beku', 300)->nullable();
            });
        }
        if (! Schema::hasColumn('products', 'disembunyikan_admin_pada')) {
            Schema::table('products', function (Blueprint $table) {
                $table->timestamp('disembunyikan_admin_pada')->nullable();
                $table->string('alasan_sembunyi_admin', 300)->nullable();
            });
        }
        if (! Schema::hasColumn('stores', 'terverifikasi_pada')) {
            Schema::table('stores', function (Blueprint $table) {
                $table->timestamp('terverifikasi_pada')->nullable();
                $table->string('catatan_verifikasi', 300)->nullable();
            });
        }
        if (Schema::hasTable('refund_requests') && ! Schema::hasColumn('refund_requests', 'sengketa_pada')) {
            Schema::table('refund_requests', function (Blueprint $table) {
                $table->timestamp('sengketa_pada')->nullable();
                $table->text('catatan_sengketa')->nullable();
                $table->string('keputusan_admin', 300)->nullable();
                $table->timestamp('diputuskan_admin_pada')->nullable();
            });
        }
        if (! Schema::hasTable('pengumuman_platform')) {
            Schema::create('pengumuman_platform', function (Blueprint $table) {
                $table->id();
                $table->string('judul', 140);
                $table->text('isi');
                $table->string('sasaran', 20)->default('semua');
                $table->boolean('aktif')->default(true);
                $table->timestamp('mulai_pada')->nullable();
                $table->timestamp('selesai_pada')->nullable();
                $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['aktif', 'sasaran']);
            });
        }
        if (! Schema::hasColumn('users', 'admin_tingkat')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('admin_tingkat', 20)->nullable();
                $table->json('admin_izin')->nullable();
                $table->timestamp('admin_akses_sampai')->nullable();
                $table->string('admin_api_token_hash', 64)->nullable();
            });
        }
        if (! Schema::hasTable('undangan_admin')) {
            Schema::create('undangan_admin', function (Blueprint $table) {
                $table->id();
                $table->string('cara', 20);
                $table->string('email')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('kode_hash', 64)->unique();
                $table->string('tingkat', 20)->default('admin');
                $table->json('izin')->nullable();
                $table->string('preset', 30)->nullable();
                $table->timestamp('berlaku_sampai');
                $table->timestamp('akses_sampai')->nullable();
                $table->timestamp('dipakai_pada')->nullable();
                $table->timestamp('dicabut_pada')->nullable();
                $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['cara', 'dipakai_pada']);
            });
        }

        if (Schema::hasTable('kupons')) {
            try { Schema::table('kupons', fn (Blueprint $table) => $table->foreignId('store_id')->nullable()->change()); } catch (\Throwable) {}
        }
        if (Schema::hasTable('laporan_moderasi') && ! Schema::hasColumn('laporan_moderasi', 'ditugaskan_ke')) {
            Schema::table('laporan_moderasi', function (Blueprint $table) {
                $table->foreignId('ditugaskan_ke')->nullable()->constrained('users')->nullOnDelete();
            });
        }
        foreach ([
            'banding_moderasi' => function (Blueprint $table) {
                $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('jenis', 20); $table->unsignedBigInteger('target_id');
                $table->text('alasan'); $table->string('status', 20)->default('menunggu');
                $table->text('keputusan')->nullable();
                $table->foreignId('ditinjau_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('ditinjau_pada')->nullable(); $table->timestamps();
                $table->index(['status', 'jenis']);
            },
            'persetujuan_dua_admin' => function (Blueprint $table) {
                $table->id(); $table->string('aksi', 40); $table->string('label', 160);
                $table->unsignedBigInteger('target_id')->nullable(); $table->text('alasan');
                $table->string('status', 20)->default('menunggu');
                $table->foreignId('diminta_oleh')->constrained('users')->cascadeOnDelete();
                $table->foreignId('diputuskan_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('diputuskan_pada')->nullable(); $table->timestamps();
            },
            'pantau_admin' => function (Blueprint $table) {
                $table->id(); $table->string('jenis', 20); $table->unsignedBigInteger('target_id');
                $table->string('catatan', 300);
                $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps(); $table->unique(['jenis', 'target_id']);
            },
            'catatan_internal_admin' => function (Blueprint $table) {
                $table->id(); $table->string('jenis', 20); $table->unsignedBigInteger('target_id');
                $table->text('isi');
                $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps(); $table->index(['jenis', 'target_id']);
            },
        ] as $nama => $buat) {
            if (! Schema::hasTable($nama)) Schema::create($nama, $buat);
        }
        if (! Schema::hasTable('pengaturan_platform')) {
            Schema::create('pengaturan_platform', function (Blueprint $table) {
                $table->id();
                $table->string('kunci', 80)->unique();
                $table->json('nilai')->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('raka_chat')) {
            Schema::create('raka_chat', function (Blueprint $table) {
                $table->id();
                $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
                $table->string('judul', 140)->default('Chat baru');
                $table->timestamps();
                $table->index(['admin_id', 'updated_at']);
            });
        }
        if (! Schema::hasTable('raka_chat_pesan')) {
            Schema::create('raka_chat_pesan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('raka_chat_id')->constrained('raka_chat')->cascadeOnDelete();
                $table->string('peran', 10);
                $table->text('isi');
                $table->unsignedBigInteger('balas_id')->nullable();
                $table->text('kutipan')->nullable();
                $table->string('lampiran_path')->nullable();
                $table->string('lampiran_nama')->nullable();
                $table->json('meta')->nullable();
                $table->timestamps();
                $table->index(['raka_chat_id', 'id']);
            });
        }
        if (! Schema::hasTable('laporan_moderasi')) {
            Schema::create('laporan_moderasi', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pelapor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('jenis', 20);
                $table->unsignedBigInteger('target_id');
                $table->string('alasan', 120);
                $table->text('keterangan')->nullable();
                $table->string('status', 20)->default('menunggu');
                $table->foreignId('ditinjau_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('ditinjau_pada')->nullable();
                $table->foreignId('ditugaskan_ke')->nullable()->constrained('users')->nullOnDelete();
                $table->string('hasil', 300)->nullable();
                $table->timestamps();
                $table->index(['status', 'created_at']);
                $table->index(['jenis', 'target_id', 'status']);
            });
        }
        if (! Schema::hasTable('audit_admin_platform')) {
            Schema::create('audit_admin_platform', function (Blueprint $table) {
                $table->id();
                $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('aksi', 160);
                $table->string('target_jenis', 20)->nullable();
                $table->unsignedBigInteger('target_id')->nullable();
                $table->string('alasan', 300)->nullable();
                $table->json('meta')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->index(['created_at']);
            });
        }
    }

    public function down(): void {
        Schema::dropIfExists('raka_chat_pesan');
        Schema::dropIfExists('raka_chat');
        if (Schema::hasColumn('users', 'admin_tingkat')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn(['admin_tingkat', 'admin_izin', 'admin_akses_sampai', 'admin_api_token_hash']);
            });
        }
        Schema::dropIfExists('catatan_internal_admin');
        Schema::dropIfExists('pantau_admin');
        Schema::dropIfExists('persetujuan_dua_admin');
        Schema::dropIfExists('banding_moderasi');
        Schema::dropIfExists('undangan_admin');
        Schema::dropIfExists('pengaturan_platform');
        Schema::dropIfExists('pengumuman_platform');
        if (Schema::hasTable('refund_requests') && Schema::hasColumn('refund_requests', 'sengketa_pada')) {
            Schema::table('refund_requests', function (Blueprint $table) {
                $table->dropColumn(['sengketa_pada', 'catatan_sengketa', 'keputusan_admin', 'diputuskan_admin_pada']);
            });
        }
        if (Schema::hasColumn('stores', 'terverifikasi_pada')) {
            Schema::table('stores', function (Blueprint $table) {
                $table->dropColumn(['terverifikasi_pada', 'catatan_verifikasi']);
            });
        }
        Schema::dropIfExists('audit_admin_platform');
        Schema::dropIfExists('laporan_moderasi');
        if (Schema::hasColumn('products', 'disembunyikan_admin_pada')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn(['disembunyikan_admin_pada', 'alasan_sembunyi_admin']);
            });
        }
        if (Schema::hasColumn('stores', 'dibekukan_pada')) {
            Schema::table('stores', function (Blueprint $table) {
                $table->dropColumn(['dibekukan_pada', 'alasan_beku']);
            });
        }
        if (Schema::hasColumn('users', 'dibatasi_pada')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn(['dibatasi_pada', 'alasan_dibatasi']);
            });
        }
    }
};
