<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;
Schedule::command('lapakpilot:rekap-harian')->dailyAt('21:00');
Schedule::command('digest:mingguan')->weeklyOn(1, '06:00');
