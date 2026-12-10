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
            $digest->buat($store);
            $this->info('Digest dibuat: ' . $store->name);
        }
        return self::SUCCESS;
    }
}
