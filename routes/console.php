<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pencadangan Otomatis Database SQLite ke Google Drive sesuai jam yang diatur di Pengaturan
Schedule::call(function () {
    \App\Support\GoogleDriveService::runScheduledBackupIfDue();
})->everyMinute()->name('jpos:backup-cloud-terjadwal')->withoutOverlapping();

