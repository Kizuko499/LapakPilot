<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('kupons', function (Blueprint $t) {
            // Jenis potongan: persen (lama), nominal, gratis_ongkir, bogo, paket.
            $t->string('jenis', 20)->default('persen')->after('kode');
            $t->unsignedBigInteger('nominal')->default(0)->after('persen');
            $t->unsignedBigInteger('maks_potongan')->nullable()->after('nominal');
            // Kuota: total pemakaian dan per pembeli, null berarti tanpa batas.
            $t->unsignedInteger('kuota_total')->nullable();
            $t->unsignedInteger('kuota_per_pembeli')->nullable();
            $t->unsignedInteger('terpakai_count')->default(0);
            // Jadwal dan status: draft, terjadwal, aktif, nonaktif.
            $t->string('status', 20)->default('aktif');
            $t->timestamp('mulai_pada')->nullable();
            // Syarat: produk tertentu, kategori, min dan maks belanja, min qty.
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('kategori', 60)->nullable();
            $t->unsignedBigInteger('maks_belanja')->nullable();
            $t->unsignedInteger('min_qty')->default(0);
            // Target pembeli: semua, baru, pernah_beli, langganan.
            $t->string('target', 20)->default('semua');
            // BOGO dan paket.
            $t->unsignedInteger('beli_qty')->default(1);
            $t->unsignedInteger('gratis_qty')->default(1);
            $t->unsignedInteger('paket_qty')->default(0);
            $t->unsignedBigInteger('paket_harga')->default(0);
            // Asal kupon: manual, template, agen. Kupon agen hanya lahir
            // sesudah pemilik menyetujui pagar kupon otomatis.
            $t->string('sumber', 20)->default('manual');
            $t->text('catatan_pagar')->nullable();
            $t->timestamp('statistik_mulai_at')->nullable();
        });
        // Statistik dicatat sebagai event mulai fitur ini hidup. Masa lalu
        // tidak dikarang: kupon lama diberi penanda mulai pencatatan sekarang.
        \Illuminate\Support\Facades\DB::table('kupons')->update(['statistik_mulai_at' => now()]);
        Schema::create('kupon_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kupon_id')->constrained('kupons')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            // dilihat, klaim (redeem atau pilih), pakai (checkout berhasil).
            $t->string('jenis_event', 20);
            $t->unsignedBigInteger('potongan')->default(0);
            $t->unsignedBigInteger('omzet')->default(0);
            $t->timestamps();
            $t->index(['kupon_id', 'jenis_event']);
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->foreignId('kupon_id')->nullable()->constrained('kupons')->nullOnDelete();
        });
        Schema::table('guardrails', function (Blueprint $t) {
            // Pagar kupon otomatis agen, disetujui pemilik toko sendiri.
            $t->boolean('kupon_otomatis')->default(false);
            $t->unsignedTinyInteger('kupon_otomatis_maks_persen')->default(10);
            $t->unsignedBigInteger('kupon_otomatis_min_belanja')->default(0);
            $t->unsignedInteger('kupon_otomatis_kuota')->default(20);
            $t->unsignedInteger('kupon_otomatis_hari')->default(7);
        });
    }
    public function down(): void {
        Schema::table('guardrails', function (Blueprint $t) {
            $t->dropColumn(['kupon_otomatis', 'kupon_otomatis_maks_persen', 'kupon_otomatis_min_belanja', 'kupon_otomatis_kuota', 'kupon_otomatis_hari']);
        });
        Schema::table('orders', function (Blueprint $t) { $t->dropConstrainedForeignId('kupon_id'); });
        Schema::dropIfExists('kupon_events');
        Schema::table('kupons', function (Blueprint $t) {
            $t->dropConstrainedForeignId('product_id');
            $t->dropColumn(['jenis', 'nominal', 'maks_potongan', 'kuota_total', 'kuota_per_pembeli',
                'terpakai_count', 'status', 'mulai_pada', 'kategori', 'maks_belanja', 'min_qty',
                'target', 'beli_qty', 'gratis_qty', 'paket_qty', 'paket_harga', 'sumber',
                'catatan_pagar', 'statistik_mulai_at']);
        });
    }
};
