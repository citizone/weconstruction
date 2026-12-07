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

// One-off seed (run manually, not scheduled): create the three global
// RealEstate custom field definitions that the project detail page's
// spec grid reads by exact name — "Quy mô" (text), "Năm thực hiện"
// (text) and "Gói thi công" (dropdown with three package options) — so
// they appear in the Custom Fields metabox of the project form and
// admins only have to fill in the values per project. Idempotent:
// fields and options that already exist (matched by name/label) are
// skipped and never overwritten. Run with --dry-run first to preview.
Artisan::command('wecons:seed-project-spec-fields {--dry-run}', function () {
    $dryRun = (bool) $this->option('dry-run');

    $customFieldModel = \Botble\RealEstate\Models\CustomField::class;

    if (! class_exists($customFieldModel)) {
        $this->error('RealEstate plugin models are not available.');
        return 1;
    }

    $definitions = [
        [
            'name' => 'Quy mô',
            'type' => \Botble\RealEstate\Enums\CustomFieldEnum::TEXT,
            'options' => [],
        ],
        [
            'name' => 'Năm thực hiện',
            'type' => \Botble\RealEstate\Enums\CustomFieldEnum::TEXT,
            'options' => [],
        ],
        [
            'name' => 'Gói thi công',
            'type' => \Botble\RealEstate\Enums\CustomFieldEnum::DROPDOWN,
            'options' => [
                'Gói thi công thô',
                'Gói trọn gói tiêu chuẩn',
                'Gói trọn gói cao cấp',
            ],
        ],
    ];

    $createdFields = 0;
    $skippedFields = 0;
    $createdOptions = 0;
    $skippedOptions = 0;

    foreach ($definitions as $definition) {
        $field = $customFieldModel::query()->where('name', $definition['name'])->first();

        if (! $field) {
            $createdFields++;

            if ($dryRun) {
                $this->line(sprintf('  [OK] Would create field "%s" (%s, global)', $definition['name'], $definition['type']));
            } else {
                // Mirror the admin UI (CustomFieldController@store): fields
                // created there are always global (hidden is_global=1 input
                // in the form) and get the table-default order of 999.
                $field = new $customFieldModel();
                $field->fill([
                    'name' => $definition['name'],
                    'type' => $definition['type'],
                    'order' => 999,
                    'is_global' => true,
                ]);
                $field->save();

                $this->line(sprintf('  [OK] Created field "%s" (%s, global)', $definition['name'], $definition['type']));
            }
        } else {
            $skippedFields++;
            $this->line(sprintf('  [SKIP] Field "%s" already exists (#%d)', $definition['name'], $field->id));
        }

        if (! $definition['options']) {
            continue;
        }

        if ($field && (string) $field->getRawOriginal('type') !== $definition['type']) {
            $this->warn(sprintf('  [SKIP] Field "%s" exists but is not a dropdown; its options were not checked.', $definition['name']));
            continue;
        }

        foreach ($definition['options'] as $order => $label) {
            $exists = $field && $field->options()->where('label', $label)->exists();

            if ($exists) {
                $skippedOptions++;
                $this->line(sprintf('  [SKIP] Option "%s" already exists on field "%s"', $label, $definition['name']));
                continue;
            }

            $createdOptions++;

            if ($dryRun) {
                $this->line(sprintf('  [OK] Would create option "%s" on field "%s"', $label, $definition['name']));
            } else {
                $field->options()->create([
                    'label' => $label,
                    'value' => $label,
                    'order' => $order,
                ]);

                $this->line(sprintf('  [OK] Created option "%s" on field "%s"', $label, $definition['name']));
            }
        }
    }

    $this->info(sprintf(
        'Summary: %d field(s) created, %d field(s) skipped; %d option(s) created, %d option(s) skipped.',
        $createdFields,
        $skippedFields,
        $createdOptions,
        $skippedOptions
    ));

    if ($dryRun) {
        $this->info('Dry-run: nothing was saved.');
    }

    return 0;
})->purpose('Seed the "Quy mô", "Năm thực hiện" and "Gói thi công" custom field definitions for projects');
