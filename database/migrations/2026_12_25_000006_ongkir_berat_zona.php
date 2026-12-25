<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ongkir berat dan zona, opt-in per toko.
 * Mode lama flat tetap default, jadi toko yang belum mengatur apa pun
 * tidak berubah perilakunya sama sekali.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'weight_gram')) {
            Schema::table('products', function (Blueprint $table) {
                // Null berarti penjual belum menimbang. Server menghitung
                // perkiraan 1.000 gram dan menandainya jujur di rincian.
                $table->unsignedInteger('weight_gram')->nullable();
            });
        }
        Schema::table('stores', function (Blueprint $table) {
            if (! Schema::hasColumn('stores', 'shipping_mode')) {
                $table->string('shipping_mode', 20)->default('flat');
            }
            if (! Schema::hasColumn('stores', 'province')) {
                $table->string('province', 80)->nullable();
            }
            if (! Schema::hasColumn('stores', 'shipping_free_threshold')) {
                $table->unsignedBigInteger('shipping_free_threshold')->nullable();
            }
            if (! Schema::hasColumn('stores', 'shipping_couriers')) {
                // Daftar kurir pilihan toko: [{"nama":"Reguler","biaya_dasar":0}]
                $table->json('shipping_couriers')->nullable();
            }
        });
        if (! Schema::hasTable('shipping_zones')) {
            Schema::create('shipping_zones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('store_id')->constrained()->cascadeOnDelete();
                $table->string('nama', 80);
                // dalam_kota, sepulau, luar_pulau, khusus (daftar kota/provinsi)
                $table->string('jenis', 20)->default('khusus');
                $table->text('kota_list')->nullable();
                $table->text('provinsi_list')->nullable();
                $table->unsignedBigInteger('tarif_kg_pertama')->default(0);
                $table->unsignedBigInteger('tarif_kg_berikutnya')->default(0);
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->boolean('aktif')->default(true);
                $table->timestamps();
                $table->index(['store_id', 'aktif', 'urutan']);
            });
        }
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'shipping_weight_gram')) {
                $table->unsignedInteger('shipping_weight_gram')->nullable();
            }
            if (! Schema::hasColumn('orders', 'shipping_zone')) {
                $table->string('shipping_zone', 80)->nullable();
            }
            if (! Schema::hasColumn('orders', 'shipping_detail')) {
                // Snapshot rincian ongkir saat checkout: tarif sesudahnya
                // berubah tidak mengubah pesanan lama.
                $table->json('shipping_detail')->nullable();
            }
        });
        if (Schema::hasTable('alamats') && ! Schema::hasColumn('alamats', 'provinsi')) {
            Schema::table('alamats', function (Blueprint $table) {
                $table->string('provinsi', 80)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_zones');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(array_filter(
                ['shipping_weight_gram', 'shipping_zone', 'shipping_detail'],
                fn ($c) => Schema::hasColumn('orders', $c)
            ));
        });
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(array_filter(
                ['shipping_mode', 'province', 'shipping_free_threshold', 'shipping_couriers'],
                fn ($c) => Schema::hasColumn('stores', $c)
            ));
        });
        if (Schema::hasColumn('products', 'weight_gram')) {
            Schema::table('products', fn (Blueprint $table) => $table->dropColumn('weight_gram'));
        }
        if (Schema::hasTable('alamats') && Schema::hasColumn('alamats', 'provinsi')) {
            Schema::table('alamats', fn (Blueprint $table) => $table->dropColumn('provinsi'));
        }
    }
};
