<?php

use App\Services\DatabaseBackupService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Daily database backup at 00:00 (Asia/Ho_Chi_Minh): writes one dated .sql
// file into storage/app/backups and removes the previous day's file, so a
// single backup file always remains. Triggered by the existing Docker cron
// container, which already runs `php artisan schedule:run` every minute.
Artisan::command('wecons:backup-database', function () {
    $this->info('Backing up database...');
    try {
        $result = app(DatabaseBackupService::class)->run();
        Log::info('Daily database backup completed.', $result);
        $this->info(sprintf(
            'Backup completed: %s (%s bytes, %d tables). Removed old files: %s',
            $result['path'],
            number_format($result['bytes']),
            $result['tables'],
            $result['removed'] ? implode(', ', $result['removed']) : 'none'
        ));
        return 0;
    } catch (\Throwable $e) {
        Log::error('Daily database backup failed: ' . $e->getMessage());
        $this->error('Backup failed: ' . $e->getMessage());
        return 1;
    }
})->purpose('Back up the whole database to one dated .sql file and delete the previous backup');

Schedule::command('wecons:backup-database')
    ->dailyAt('00:00')
    ->timezone('Asia/Ho_Chi_Minh')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/backup-database.log'));
