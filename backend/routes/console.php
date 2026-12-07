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

// One-off data fix (run manually, not scheduled): link every item of the
// home page's completed-projects section to the RealEstate project whose
// name matches the item title exactly, by filling in the item's
// "project_id". Run with --dry-run first to preview the matches; a real
// run saves the updated section content back.
Artisan::command('wecons:backfill-completed-project-ids {--dry-run}', function () {
    $dryRun = (bool) $this->option('dry-run');

    $pageModel = \Botble\RealEstate\Models\FrontendPage::class;
    $projectModel = \Botble\RealEstate\Models\Project::class;

    if (! class_exists($pageModel) || ! class_exists($projectModel)) {
        $this->error('RealEstate plugin models are not available.');
        return 1;
    }

    $page = $pageModel::query()->where('slug', 'home')->with('sections')->first();
    if (! $page) {
        $this->error('Frontend page "home" not found.');
        return 1;
    }

    $section = $page->sections->first(
        fn ($candidate) => $candidate->section_type === 'completed-project-section'
            || $candidate->section_key === 'completed-project-section'
    );
    if (! $section) {
        $this->error('Section "completed-project-section" not found on the home page.');
        return 1;
    }

    $content = $section->content ?? [];
    $items = $content['items'] ?? null;
    if (! is_array($items)) {
        $this->error('The completed-projects section has no "items" list to backfill.');
        return 1;
    }

    $projectIdsByName = [];
    foreach ($projectModel::query()->get(['id', 'name']) as $project) {
        $name = trim((string) $project->name);
        if ($name !== '' && ! isset($projectIdsByName[$name])) {
            $projectIdsByName[$name] = (int) $project->id;
        }
    }

    $matched = 0;
    $alreadyLinked = 0;
    $unmatched = [];

    foreach ($items as $index => $item) {
        if (! is_array($item)) {
            continue;
        }

        if (! empty($item['project_id'])) {
            $alreadyLinked++;
            continue;
        }

        $title = trim((string) ($item['title'] ?? ''));

        if ($title !== '' && isset($projectIdsByName[$title])) {
            $items[$index]['project_id'] = $projectIdsByName[$title];
            $matched++;
            $this->line(sprintf('  [OK] "%s" -> project #%d', $title, $projectIdsByName[$title]));
        } else {
            $unmatched[] = $title !== '' ? $title : '(item without a title)';
        }
    }

    foreach ($unmatched as $title) {
        $this->warn(sprintf('  [SKIP] No project matches exactly: "%s"', $title));
    }

    $this->info(sprintf(
        'Summary: %d item(s) matched, %d already linked, %d unmatched.',
        $matched,
        $alreadyLinked,
        count($unmatched)
    ));

    if ($dryRun) {
        $this->info('Dry-run: nothing was saved.');
        return 0;
    }

    if ($matched === 0) {
        $this->info('Nothing to update.');
        return 0;
    }

    $content['items'] = $items;
    $section->content = $content;
    $section->save();

    try {
        \Botble\RealEstate\Services\FrontendCacheService::purgeBackendCache();
        \Botble\RealEstate\Services\FrontendCacheService::purgeFrontendCache();
    } catch (\Throwable) {
    }

    $this->info('Section content saved.');
    return 0;
})->purpose('Backfill project_id on the home completed-projects section items by exact title match');
