<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            if (! Schema::hasColumn('stores', 'contact_phone')) {
                $table->string('contact_phone', 30)->nullable();
            }
            if (! Schema::hasColumn('stores', 'address')) {
                $table->string('address', 300)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $kolom = array_values(array_filter(
                ['contact_phone', 'address'],
                fn ($nama) => Schema::hasColumn('stores', $nama)
            ));
            if ($kolom) $table->dropColumn($kolom);
        });
    }
};
