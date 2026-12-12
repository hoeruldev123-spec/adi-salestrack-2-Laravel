<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Shared hosting (Hostinger) tidak punya supervisor/Redis. Cron hPanel menjalankan
| `php artisan schedule:run` tiap menit; perintah ini memproses antrean simulasi
| Monte Carlo lalu berhenti saat antrean kosong.
*/
if (config('queue.default') !== 'sync') {
    Schedule::command('queue:work --stop-when-empty --tries=1 --timeout=600 --max-time=50')
        ->everyMinute()
        ->withoutOverlapping(15)
        ->name('queue-worker');
}
