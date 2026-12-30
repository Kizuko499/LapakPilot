<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  if (!Schema::hasTable('api_keys_toko')) Schema::create('api_keys_toko', function (Blueprint $t) {
   $t->id(); $t->foreignId('store_id')->constrained()->cascadeOnDelete();
   $t->string('nama',80); $t->string('prefix',24)->index(); $t->string('hash',64);
   $t->json('izin'); $t->timestamp('terakhir_dipakai_pada')->nullable();
   $t->timestamp('kedaluwarsa_pada')->nullable(); $t->timestamp('dicabut_pada')->nullable(); $t->timestamps();
  });
 }
 public function down(): void { Schema::dropIfExists('api_keys_toko'); }
};
