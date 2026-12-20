<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('reviews', function (Blueprint $t) {
            $t->string('foto')->nullable();
        });
        Schema::create('review_helpfuls', function (Blueprint $t) {
            $t->id();
            $t->foreignId('review_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['review_id', 'user_id']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('review_helpfuls');
        Schema::table('reviews', function (Blueprint $t) { $t->dropColumn('foto'); });
    }
};
