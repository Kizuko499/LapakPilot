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
Artisan::command('lapakpilot:deal-kedaluwarsa', function () {
    $n = \App\Support\DealKedaluwarsa::cek();
    $this->comment('Deal dan QRIS kedaluwarsa dibersihkan: ' . $n);
})->purpose('Batalkan deal lewat 24 jam dan QRIS belum dibayar lewat 24 jam, stok dan kuota kembali');
Schedule::command('lapakpilot:deal-kedaluwarsa')->everyFiveMinutes()->withoutOverlapping();

Schedule::command('lapakpilot:raka-briefing-pagi')->dailyAt('07:00')->withoutOverlapping();
Schedule::command('lapakpilot:raka-retensi')->dailyAt('03:15')->withoutOverlapping();

Schedule::command('lapakpilot:db-audit --backup')->dailyAt('02:30')->withoutOverlapping();
Artisan::command('lapakpilot:pemeliharaan-terjadwal', function () {
    $jadwal = \App\Models\PengaturanPlatform::ambil('jadwal_pemeliharaan', ['mulai' => null, 'selesai' => null]);
    if (! empty($jadwal['mulai']) && now()->gte($jadwal['mulai']) && ! app()->isDownForMaintenance()) {
        Artisan::call('down', ['--render' => 'errors::503']);
    }
    if (! empty($jadwal['selesai']) && now()->gte($jadwal['selesai']) && app()->isDownForMaintenance()) {
        Artisan::call('up');
        \App\Models\PengaturanPlatform::simpan('jadwal_pemeliharaan', ['mulai' => null, 'selesai' => null]);
    }
})->purpose('Nyalakan dan matikan pemeliharaan sesuai jadwal admin');
Schedule::command('lapakpilot:pemeliharaan-terjadwal')->everyMinute()->withoutOverlapping();
