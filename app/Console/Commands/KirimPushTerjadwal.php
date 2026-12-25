<?php

namespace App\Console\Commands;

use App\Services\Push\PushNotifikasi;
use Illuminate\Console\Command;

/**
 * Pemindaian Web Push tiap menit dari peristiwa notifikasi yang ada.
 * Anti dobel dijaga tabel web_push_terkirim, jadi perintah ini aman
 * dijalankan berulang dan bersamaan dengan panel lonceng.
 */
class KirimPushTerjadwal extends Command
{
    protected $signature = 'push:kirim';

    protected $description = 'Kirim Web Push peristiwa notifikasi baru ke perangkat berlangganan';

    public function handle(PushNotifikasi $notifikasi): int
    {
        $hasil = $notifikasi->pindai();
        $this->info(sprintf(
            'Push: %d pengguna, %d terkirim, %d dilewati, %d gagal sementara.',
            $hasil['pengguna'],
            $hasil['terkirim'],
            $hasil['dilewati'],
            $hasil['gagal']
        ));

        return self::SUCCESS;
    }
}
