<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('conversations', function (Blueprint $t) {
            // Penanda baca penjual berbasis id pesan agar pesan yang masuk
            // pada detik yang sama tidak salah terbaca.
            $t->timestamp('seller_read_at')->nullable();
            $t->unsignedBigInteger('seller_last_read_message_id')->nullable();
            // Tandai, arsip, spam, pengingat. Semuanya penanda lunak,
            // tidak pernah menghapus percakapan atau pesannya.
            $t->timestamp('flagged_at')->nullable();
            $t->timestamp('archived_at')->nullable();
            $t->timestamp('spam_at')->nullable();
            $t->timestamp('reminder_at')->nullable();
            $t->string('reminder_note', 200)->nullable();
            // Mode uji pagar berlabel simulasi dan tidak membuat pesanan
            // atau kiriman nyata.
            $t->boolean('is_simulation')->default(false);
            $t->index(['store_id', 'archived_at', 'spam_at']);
            $t->index(['store_id', 'reminder_at']);
        });

        Schema::create('balasan_cepat_kotak', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('label', 60);
            $t->text('body');
            $t->unsignedInteger('use_count')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->index(['store_id', 'active']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('balasan_cepat_kotak');
        Schema::table('conversations', function (Blueprint $t) {
            $t->dropIndex(['store_id', 'archived_at', 'spam_at']);
            $t->dropIndex(['store_id', 'reminder_at']);
            $t->dropColumn(['seller_read_at', 'seller_last_read_message_id', 'flagged_at',
                'archived_at', 'spam_at', 'reminder_at', 'reminder_note', 'is_simulation']);
        });
    }
};
