<?php
namespace App\Console\Commands;

use App\Support\PantauHarga;
use Illuminate\Console\Command;

class CekPantauHarga extends Command
{
    protected $signature = 'lapakpilot:pantau-harga {--batas=500}';
    protected $description = 'Cek Pantau Harga pembeli dari harga publik, kupon layak, dan deal sendiri';

    public function handle(): int
    {
        $hasil = PantauHarga::cekSemua((int) $this->option('batas'));
        $this->info('Pantau Harga dicek ' . $hasil['dicek'] . ', tercapai ' . $hasil['tercapai']
            . ', kedaluwarsa ' . $hasil['kedaluwarsa'] . '.');
        return self::SUCCESS;
    }
}
