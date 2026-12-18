<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->timestamp('password_changed_at')->nullable();
        });
        Schema::create('aktivitas_keamanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('jenis', 60);
            $table->string('ip_address', 45)->nullable();
            $table->string('perangkat', 160)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('aktivitas_keamanan');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['two_factor_secret','two_factor_recovery_codes','two_factor_confirmed_at','password_changed_at']);
        });
    }
};
