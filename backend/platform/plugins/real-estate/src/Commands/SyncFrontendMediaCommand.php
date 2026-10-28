<?php

namespace Botble\RealEstate\Commands;

use Botble\Media\Models\MediaFile;
use Botble\Media\Models\MediaFolder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand('cms:real-estate:sync-media', 'Index frontend images into Botble Media Gallery')]
class SyncFrontendMediaCommand extends Command
{
    public function handle(): int
    {
        $this->components->info('Scanning storage for frontend media...');

        $folderMapping = [
            'logo' => 'Logo & Favicon',
            'banners' => 'Banners & Hero',
            'about' => 'Giới thiệu (About)',
            'services' => 'Dịch vụ (Services)',
            'mau-nha' => 'Mẫu nhà (House Models)',
            'icons' => 'Icons & Đồ họa',
            'general' => 'Chung (General)',
        ];

        $storageDisk = Storage::disk('public');
        $totalSynced = 0;

        foreach ($folderMapping as $folderSlug => $folderTitle) {
            $folder = MediaFolder::query()->firstOrCreate(
                ['slug' => $folderSlug],
                [
                    'name' => $folderTitle,
                    'parent_id' => 0,
                    'user_id' => 0,
                ]
            );

            if (! $storageDisk->exists($folderSlug)) {
                $storageDisk->makeDirectory($folderSlug);
            }

            $files = $storageDisk->files($folderSlug);
            foreach ($files as $filePath) {
                $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                if (! in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'svg', 'gif', 'ico'])) {
                    continue;
                }

                $fileName = pathinfo($filePath, PATHINFO_FILENAME);
                $mimeType = File::mimeType($storageDisk->path($filePath)) ?: "image/{$ext}";
                $fileSize = $storageDisk->size($filePath);

                MediaFile::query()->firstOrCreate(
                    ['url' => $filePath],
                    [
                        'name' => $fileName,
                        'folder_id' => $folder->id,
                        'mime_type' => $mimeType,
                        'size' => $fileSize,
                        'user_id' => 0,
                    ]
                );

                $totalSynced++;
            }
        }

        // Also check root images in storage
        $rootFiles = $storageDisk->files('');
        foreach ($rootFiles as $filePath) {
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            if (! in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'svg', 'gif', 'ico'])) {
                continue;
            }

            $fileName = pathinfo($filePath, PATHINFO_FILENAME);
            $mimeType = File::mimeType($storageDisk->path($filePath)) ?: "image/{$ext}";
            $fileSize = $storageDisk->size($filePath);

            MediaFile::query()->firstOrCreate(
                ['url' => $filePath],
                [
                    'name' => $fileName,
                    'folder_id' => 0,
                    'mime_type' => $mimeType,
                    'size' => $fileSize,
                    'user_id' => 0,
                ]
            );

            $totalSynced++;
        }

        $this->components->info("Media sync completed. Synced {$totalSynced} media files into Media Gallery.");

        return self::SUCCESS;
    }
}
