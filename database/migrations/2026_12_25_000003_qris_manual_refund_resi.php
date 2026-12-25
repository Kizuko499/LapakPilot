<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * QRIS manual (gambar QR toko + bukti bayar diverifikasi manusia),
 * refund/retur manual, dan resi + linimasa kurir manual.
 * Tanpa payment gateway: tidak ada uang yang bergerak otomatis di sistem.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            if (! Schema::hasColumn('stores', 'qris_image_path')) {
                // Gambar QRIS di disk privat, hanya disajikan lewat rute berizin.
                $table->string('qris_image_path')->nullable();
            }
            if (! Schema::hasColumn('stores', 'qris_receiver_name')) {
                $table->string('qris_receiver_name', 120)->nullable();
            }
            if (! Schema::hasColumn('stores', 'qris_enabled')) {
                $table->boolean('qris_enabled')->default(false);
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            // Snapshot ongkir saat checkout, sebelumnya ongkir tidak tercatat
            // di pesanan sehingga nominal QRIS tidak bisa persis.
            if (! Schema::hasColumn('orders', 'shipping_fee')) {
                $table->unsignedBigInteger('shipping_fee')->default(0);
            }
            if (! Schema::hasColumn('orders', 'payment_unique_code')) {
                $table->unsignedSmallInteger('payment_unique_code')->nullable();
            }
            if (! Schema::hasColumn('orders', 'payment_total')) {
                // Nominal persis yang harus dibayar pembeli, dihitung server.
                $table->unsignedBigInteger('payment_total')->nullable();
            }
            if (! Schema::hasColumn('orders', 'payment_status')) {
                // menunggu_bayar, menunggu_verifikasi, terverifikasi, ditolak, bayar_di_tempat
                $table->string('payment_status', 32)->nullable();
            }
            if (! Schema::hasColumn('orders', 'payment_proof_path')) {
                $table->string('payment_proof_path')->nullable();
            }
            if (! Schema::hasColumn('orders', 'payment_proof_uploaded_at')) {
                $table->timestamp('payment_proof_uploaded_at')->nullable();
            }
            if (! Schema::hasColumn('orders', 'payment_verified_at')) {
                $table->timestamp('payment_verified_at')->nullable();
            }
            if (! Schema::hasColumn('orders', 'payment_rejection_reason')) {
                $table->text('payment_rejection_reason')->nullable();
            }
            if (! Schema::hasColumn('orders', 'courier')) {
                $table->string('courier', 40)->nullable();
            }
            if (! Schema::hasColumn('orders', 'tracking_number')) {
                $table->string('tracking_number', 60)->nullable();
            }
            if (! Schema::hasColumn('orders', 'shipped_at')) {
                $table->timestamp('shipped_at')->nullable();
            }
        });

        if (! Schema::hasTable('refund_requests')) {
            Schema::create('refund_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained()->cascadeOnDelete();
                $table->foreignId('store_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('jenis', 16); // refund atau retur
                $table->text('alasan');
                $table->string('bukti_path')->nullable();
                // Nominal dari server, tidak pernah melebihi yang sudah dibayar.
                $table->unsignedBigInteger('nominal');
                // diajukan, disetujui, ditolak, selesai_manual
                $table->string('status', 24)->default('diajukan');
                $table->text('catatan_penjual')->nullable();
                $table->timestamp('diputuskan_pada')->nullable();
                $table->string('retur_kurir', 40)->nullable();
                $table->string('retur_resi', 60)->nullable();
                $table->timestamp('retur_diterima_pada')->nullable();
                $table->timestamp('refund_selesai_pada')->nullable();
                $table->timestamps();
                $table->index(['store_id', 'status']);
                $table->index(['order_id', 'status']);
            });
        }

        if (! Schema::hasTable('shipment_events')) {
            Schema::create('shipment_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained()->cascadeOnDelete();
                $table->foreignId('store_id')->constrained()->cascadeOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('judul', 120);
                $table->text('keterangan')->nullable();
                $table->timestamps();
                $table->index(['order_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_events');
        Schema::dropIfExists('refund_requests');
        Schema::table('orders', function (Blueprint $table) {
            $kolom = array_values(array_filter(
                ['shipping_fee', 'payment_unique_code', 'payment_total', 'payment_status',
                    'payment_proof_path', 'payment_proof_uploaded_at', 'payment_verified_at',
                    'payment_rejection_reason', 'courier', 'tracking_number', 'shipped_at'],
                fn ($nama) => Schema::hasColumn('orders', $nama)
            ));
            if ($kolom) $table->dropColumn($kolom);
        });
        Schema::table('stores', function (Blueprint $table) {
            $kolom = array_values(array_filter(
                ['qris_image_path', 'qris_receiver_name', 'qris_enabled'],
                fn ($nama) => Schema::hasColumn('stores', $nama)
            ));
            if ($kolom) $table->dropColumn($kolom);
        });
    }
};
