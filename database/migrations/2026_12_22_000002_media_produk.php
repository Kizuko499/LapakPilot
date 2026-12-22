<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('product_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            // foto atau video. Batas 9 foto dan 1 video ditegakkan server di ProductController.
            $table->string('type', 10)->default('foto');
            // Berkas unggahan: path relatif di storage/app/public (disk public).
            // Berkas lama: path publik yang sudah ada, misalnya /images/produk/runner-x.jpg.
            $table->string('path');
            $table->boolean('is_legacy')->default(false);
            $table->string('mime', 80)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->index(['product_id', 'type', 'sort_order']);
        });

        // Data lama: kolom image tunggal menjadi foto utama, urutan pertama.
        $sekarang = now();
        foreach (DB::table('products')->whereNotNull('image')->where('image', '!=', '')->get(['id', 'store_id', 'image']) as $p) {
            DB::table('product_media')->insert([
                'product_id' => $p->id,
                'store_id' => $p->store_id,
                'type' => 'foto',
                'path' => $p->image,
                'is_legacy' => true,
                'mime' => null,
                'size' => null,
                'sort_order' => 0,
                'is_primary' => true,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_media');
    }
};
