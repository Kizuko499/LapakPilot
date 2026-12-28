<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;
Schedule::command('lapakpilot:rekap-harian')->dailyAt('21:00');
// Finalisasi sesudah tengah malam: pesanan 21.00 sampai 24.00 masuk ke
// rekap kemarin secara penuh, tanpa notifikasi kedua.
Schedule::command('lapakpilot:rekap-harian --finalisasi-kemarin')->dailyAt('00:05');
Schedule::command('digest:mingguan')->weeklyOn(1, '06:00');
Schedule::command('lapakpilot:db-audit --backup --repair --optimize')->weeklyOn(0, '02:30');
// Web Push dari peristiwa notifikasi yang ada, anti dobel per kunci peristiwa.
Schedule::command('push:kirim')->everyMinute()->withoutOverlapping();
Schedule::command('lapakpilot:jadwal-sambungan')->everyMinute()->withoutOverlapping();

// Worker WhatsApp tertaut dijaga dari queue permanen hosting.
Schedule::job(new \App\Jobs\MulaiWhatsappTautWorker)->everyMinute()->withoutOverlapping();
Schedule::command('lapakpilot:ekspor-audit-terjadwal')->everyMinute()->withoutOverlapping();
Schedule::command('lapakpilot:pantau-harga')->everyFiveMinutes()->withoutOverlapping();
