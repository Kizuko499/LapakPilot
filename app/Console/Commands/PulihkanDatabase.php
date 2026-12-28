<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pemulihan darurat saat database aplikasi kosong atau baru dibuat ulang.
 * Hanya berjalan bila tabel users belum ada atau masih kosong, lalu memakai
 * backup privat terbaru di server. Database berisi data tidak pernah ditimpa.
 */
class PulihkanDatabase extends Command
{
    protected $signature = 'lapakpilot:db-pulihkan-jika-kosong';
    protected $description = 'Pulihkan database kosong dari backup privat terbaru di server';

    public function handle(): int
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->info('PULIH_DILEWATI driver bukan mysql');
            return self::SUCCESS;
        }
        try {
            if (Schema::hasTable('users') && DB::table('users')->count() > 0) {
                $this->info('PULIH_DILEWATI database sudah berisi data');
                return self::SUCCESS;
            }
        } catch (\Throwable) {
            // Tabel belum ada, lanjut cari backup.
        }
        $dir = storage_path('app/private/db-backups');
        $files = collect(glob($dir . DIRECTORY_SEPARATOR . 'lapakpilot-*.sql.gz') ?: [])
            ->filter(fn ($f) => is_file($f) && filesize($f) > 1024)
            ->sortByDesc(fn ($f) => filemtime($f))->values();
        if ($files->isEmpty()) {
            $this->warn('PULIH_TIDAK_ADA_BACKUP database kosong dan backup privat tidak ditemukan');
            return self::SUCCESS;
        }
        $path = $files->first();
        $sql = gzdecode((string) file_get_contents($path));
        if ($sql === false || ! str_contains($sql, 'CREATE TABLE')) {
            $this->error('PULIH_GAGAL backup terbaru tidak terbaca');
            return self::FAILURE;
        }
        DB::unprepared($sql);
        $users = Schema::hasTable('users') ? DB::table('users')->count() : 0;
        $stores = Schema::hasTable('stores') ? DB::table('stores')->count() : 0;
        $this->info('PULIH_OK file=' . basename($path) . ' users=' . $users . ' stores=' . $stores);
        return $users > 0 ? self::SUCCESS : self::FAILURE;
    }
}
