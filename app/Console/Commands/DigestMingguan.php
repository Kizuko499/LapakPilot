<?php

namespace App\Console\Commands;

use App\Models\Store;
use App\Services\DigestService;
use Illuminate\Console\Command;

class DigestMingguan extends Command
{
    protected $signature = 'digest:mingguan';
    protected $description = 'Buat digest mingguan untuk semua toko';

    public function handle(DigestService $digest): int
    {
        foreach (Store::all() as $store) {
            $hasil = $digest->buat($store);
            app(\App\Services\Sambungan\SambunganService::class)
                ->notifikasiJenis($store, 'rekap', 'Rekap mingguan ' . $store->name . '. ' . $hasil->summary . ' Lihat di ' . url('/rekap-optimasi?tab=ringkasan'));
            $this->info('Digest dibuat: ' . $store->name);
        }
        return self::SUCCESS;
    }
}
