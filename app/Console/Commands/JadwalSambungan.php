<?php
namespace App\Console\Commands;
use App\Services\Sambungan\SambunganService;
use Illuminate\Console\Command;
class JadwalSambungan extends Command {
    protected $signature = 'lapakpilot:jadwal-sambungan';
    protected $description = 'Kirim jadwal rekap tugas dan stok per sambungan yang jatuh tempo';
    public function handle(SambunganService $svc): int {
        $n = $svc->jalankanJadwal();
        $this->info('Jadwal sambungan terkirim: ' . $n);
        return self::SUCCESS;
    }
}
