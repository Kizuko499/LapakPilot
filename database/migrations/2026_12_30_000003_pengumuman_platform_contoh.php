<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pengumuman platform contoh, tampil sebagai banner lembut di beranda
 * pembeli dan konsol penjual sesuai sasaran, juga masuk notifikasi
 * masing masing. Idempoten lewat judul, tidak menimpa pengumuman asli.
 */
return new class extends Migration {
    public function up(): void {
        if (! Schema::hasTable('pengumuman_platform')) return;
        $baris = [
            ['semua', 'Selamat datang di LapakPilot', 'Belanja dan jualan dibantu agen AI, harga dan stok tetap dari server toko. Nego berjalan dalam batas yang diatur pemilik toko.'],
            ['pembeli', 'Pantau harga favoritmu', 'Tekan Pantau Harga di halaman produk. Bila harga turun melewati targetmu, kabarnya masuk ke notifikasi.'],
            ['penjual', 'Nara siap membantu tokomu', 'Atur batas nego, jam aktif, dan sambungan toko di Pengaturan Nara. Keputusan sensitif tetap menunggu persetujuanmu.'],
        ];
        foreach ($baris as [$sasaran, $judul, $isi]) {
            if (DB::table('pengumuman_platform')->where('judul', $judul)->exists()) continue;
            DB::table('pengumuman_platform')->insert([
                'judul' => $judul,
                'isi' => $isi,
                'sasaran' => $sasaran,
                'aktif' => true,
                'mulai_pada' => now()->subDay(),
                'selesai_pada' => now()->addDays(60),
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ]);
        }
    }
    public function down(): void {
        // Dibiarkan, sama seperti data contoh lain.
    }
};
