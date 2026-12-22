<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('nego_lanjutan_auto_rules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            // setujui atau counter_tengah. Keduanya tetap melewati pagar
            // server: lantai efektif, margin, stok, dan batas Rp500.000.
            $t->string('action', 20)->default('setujui');
            $t->unsignedBigInteger('max_amount')->default(500000);
            $t->unsignedTinyInteger('min_margin_percent')->default(15);
            $t->boolean('active')->default(true);
            $t->unsignedInteger('run_count')->default(0);
            $t->timestamp('last_run_at')->nullable();
            $t->timestamps();
            $t->index(['store_id', 'active']);
        });
        Schema::table('nego_lanjutan', function (Blueprint $t) {
            // Konteks pengajuan dari chat asli, dicatat server saat diajukan.
            $t->unsignedBigInteger('tawaran_pembeli')->nullable();
            $t->unsignedInteger('qty')->default(1);
            $t->unsignedInteger('ronde_saat_pengajuan')->default(0);
            // Batas yang ditegakkan agen sesudah penjual membuka nego lagi.
            $t->unsignedTinyInteger('maks_ronde')->default(3);
            $t->timestamp('batas_keputusan_at')->nullable();
            $t->timestamp('berlaku_sampai_at')->nullable();
            $t->unsignedBigInteger('keputusan_message_id')->nullable();
            // Counter sekali klik penjual. Harga lantai tidak pernah ditulis
            // ke pesan pembeli, hanya harga counter yang memang ditawarkan.
            $t->unsignedBigInteger('counter_harga')->nullable();
            $t->string('counter_jenis', 20)->nullable();
            $t->foreignId('counter_kupon_id')->nullable()->constrained('kupons')->nullOnDelete();
            $t->unsignedBigInteger('counter_diskon_kupon')->default(0);
            // manual atau otomatis. Sensitif selalu manual.
            $t->string('keputusan_via', 20)->default('manual');
            $t->foreignId('auto_rule_id')->nullable()->constrained('nego_lanjutan_auto_rules')->nullOnDelete();
            $t->string('alasan_keputusan', 300)->nullable();
            $t->text('catatan_internal')->nullable();
            // Rekomendasi agen dari data toko sendiri, bukan angka karangan.
            $t->string('rekomendasi', 20)->nullable();
            $t->text('rekomendasi_alasan')->nullable();
            // Hasil nyata: pesanan pertama sesudah keputusan yang tidak batal.
            $t->foreignId('pesanan_diselamatkan_id')->nullable()->constrained('orders')->nullOnDelete();
            $t->unsignedBigInteger('omzet_diselamatkan')->default(0);
            // Pengingat dan eskalasi pengajuan yang menua.
            $t->timestamp('reminded_at')->nullable();
            $t->unsignedInteger('reminder_count')->default(0);
            $t->timestamp('escalated_at')->nullable();
            $t->index(['store_id', 'status', 'created_at']);
            $t->index(['conversation_id', 'status']);
        });
        Schema::table('guardrails', function (Blueprint $t) {
            $t->unsignedTinyInteger('nego_maks_ronde')->default(3);
            $t->unsignedTinyInteger('nego_batas_keputusan_jam')->default(24);
            $t->unsignedTinyInteger('nego_berlaku_jam')->default(24);
            $t->unsignedTinyInteger('nego_reminder_hours')->default(4);
            $t->unsignedTinyInteger('nego_escalation_hours')->default(12);
            $t->boolean('nego_reminders_active')->default(true);
        });
    }
    public function down(): void {
        Schema::table('guardrails', function (Blueprint $t) {
            $t->dropColumn(['nego_maks_ronde', 'nego_batas_keputusan_jam', 'nego_berlaku_jam',
                'nego_reminder_hours', 'nego_escalation_hours', 'nego_reminders_active']);
        });
        Schema::table('nego_lanjutan', function (Blueprint $t) {
            $t->dropIndex(['store_id', 'status', 'created_at']);
            $t->dropIndex(['conversation_id', 'status']);
            $t->dropConstrainedForeignId('counter_kupon_id');
            $t->dropConstrainedForeignId('auto_rule_id');
            $t->dropConstrainedForeignId('pesanan_diselamatkan_id');
            $t->dropColumn(['tawaran_pembeli', 'qty', 'ronde_saat_pengajuan', 'maks_ronde',
                'batas_keputusan_at', 'berlaku_sampai_at', 'keputusan_message_id', 'counter_harga',
                'counter_jenis', 'counter_diskon_kupon', 'keputusan_via', 'alasan_keputusan',
                'catatan_internal', 'rekomendasi', 'rekomendasi_alasan', 'omzet_diselamatkan',
                'reminded_at', 'reminder_count', 'escalated_at']);
        });
        Schema::dropIfExists('nego_lanjutan_auto_rules');
    }
};
