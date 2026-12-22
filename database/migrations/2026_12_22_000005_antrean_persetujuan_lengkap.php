<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('approvals', function (Blueprint $t) {
            // Batas waktu keputusan. Kosong berarti dihitung server dari umur
            // dan jenisnya, bukan dikarang di tampilan.
            $t->timestamp('deadline_at')->nullable();
            // Keputusan penjual: syarat yang disampaikan ke pembeli, catatan
            // internal yang tidak pernah dikirim, dan counter bila ada.
            $t->text('conditions')->nullable();
            $t->text('decision_note')->nullable();
            $t->unsignedBigInteger('counter_price')->nullable();
            // Edit sebelum setujui disimpan apa adanya agar riwayat jujur.
            $t->json('edited_payload')->nullable();
            // Alasan tolak cepat atau pola tersimpan.
            $t->string('reject_reason', 300)->nullable();
            // Hasil nyata sesudah keputusan dieksekusi server.
            $t->text('outcome')->nullable();
            $t->timestamp('outcome_at')->nullable();
            // manual, bulk, otomatis. Aturan otomatis tidak pernah menyentuh
            // jenis sensitif, ditegakkan di service, bukan hanya tampilan.
            $t->string('decided_via', 20)->default('manual');
            // Pengingat dan eskalasi umur antrean.
            $t->timestamp('reminded_at')->nullable();
            $t->unsignedInteger('reminder_count')->default(0);
            $t->timestamp('escalated_at')->nullable();
            $t->index(['store_id', 'status', 'created_at']);
        });
        Schema::create('approval_auto_rules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            // Hanya jenis tidak sensitif yang boleh disimpan. Validasi server
            // menolak refund, komplain, bawah lantai, dan pesanan besar.
            $t->string('type', 30);
            $t->string('action', 10)->default('approve');
            $t->unsignedBigInteger('max_amount')->default(500000);
            $t->unsignedTinyInteger('min_margin_percent')->default(0);
            $t->boolean('active')->default(true);
            $t->unsignedInteger('run_count')->default(0);
            $t->timestamp('last_run_at')->nullable();
            $t->timestamps();
            $t->index(['store_id', 'active', 'type']);
        });
        Schema::create('approval_reject_patterns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('label', 80);
            $t->string('template', 300);
            $t->unsignedInteger('use_count')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->index(['store_id', 'active']);
        });
        Schema::table('guardrails', function (Blueprint $t) {
            $t->unsignedTinyInteger('approval_reminder_hours')->default(4);
            $t->unsignedTinyInteger('approval_escalation_hours')->default(12);
            $t->boolean('approval_reminders_active')->default(true);
        });
    }
    public function down(): void {
        Schema::table('guardrails', function (Blueprint $t) {
            $t->dropColumn(['approval_reminder_hours', 'approval_escalation_hours', 'approval_reminders_active']);
        });
        Schema::dropIfExists('approval_reject_patterns');
        Schema::dropIfExists('approval_auto_rules');
        Schema::table('approvals', function (Blueprint $t) {
            $t->dropIndex(['store_id', 'status', 'created_at']);
            $t->dropColumn(['deadline_at', 'conditions', 'decision_note', 'counter_price',
                'edited_payload', 'reject_reason', 'outcome', 'outcome_at', 'decided_via',
                'reminded_at', 'reminder_count', 'escalated_at']);
        });
    }
};
