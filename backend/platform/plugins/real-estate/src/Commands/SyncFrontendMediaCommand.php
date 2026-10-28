<?php

namespace Botble\RealEstate\Commands;

use Botble\Media\Facades\RvMedia;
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

        // Purge any recursive or duplicate thumbnail records from database
        try {
            MediaFile::query()
                ->where(function ($query) {
                    $query->where('url', 'LIKE', '%-150x150%')
                        ->orWhere('url', 'LIKE', '%-1024xauto%')
                        ->orWhere('url', 'LIKE', '%-400xauto%')
                        ->orWhere('url', 'LIKE', '%-640xauto%')
                        ->orWhere('url', 'LIKE', '%-autox%');
                })
                ->delete();
        } catch (\Throwable) {
        }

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
                // Reject all thumbnail files
                if (preg_match('/(-\d+x\d+|-autox\d+|-\d+xauto)/i', $filePath)) {
                    if (preg_match('/(-\d+x\d+){2,}/i', $filePath)) {
                        $storageDisk->delete($filePath);
                    }
                    continue;
                }

                $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                if (! in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'svg', 'gif', 'ico'])) {
                    continue;
                }

                $fileName = pathinfo($filePath, PATHINFO_FILENAME);
                $mimeType = File::mimeType($storageDisk->path($filePath)) ?: "image/{$ext}";
                $fileSize = $storageDisk->size($filePath);

                /** @var MediaFile $mediaFile */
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
            // Reject all thumbnail files
            if (preg_match('/(-\d+x\d+|-autox\d+|-\d+xauto)/i', $filePath)) {
                if (preg_match('/(-\d+x\d+){2,}/i', $filePath)) {
                    $storageDisk->delete($filePath);
                }
                continue;
            }

            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            if (! in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'svg', 'gif', 'ico'])) {
                continue;
            }

            $fileName = pathinfo($filePath, PATHINFO_FILENAME);
            $mimeType = File::mimeType($storageDisk->path($filePath)) ?: "image/{$ext}";
            $fileSize = $storageDisk->size($filePath);

            /** @var MediaFile $mediaFile */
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

        // Normalize legacy image settings to use relative storage media paths (.webp preferred)
        $settingsToNormalize = [
            'weconstruction_logo' => 'logo/logo.png',
            'weconstruction_logo_dark' => 'logo/logo.png',
            'weconstruction_favicon' => 'logo/favicon.ico',
            'weconstruction_default_page_banner' => 'banners/pg.webp',
            'weconstruction_default_page_banner_mobile' => 'banners/pg-mobile.webp',
            'weconstruction_about_overview_image' => 'banners/bg-3.webp',
            'weconstruction_about_vision_image' => 'about/imae-home-1.webp',
            'weconstruction_about_mission_image' => 'about/image-1.webp',
            'weconstruction_about_portfolio_image' => 'about/image-2.webp',
            'weconstruction_about_banner' => 'banners/bg-3.webp',
            'weconstruction_projects_banner' => 'banners/pg.webp',
            'weconstruction_services_banner' => 'banners/pg.webp',
            'weconstruction_pricing_banner' => 'banners/pg.webp',
            'weconstruction_news_banner' => 'banners/pg.webp',
            'weconstruction_contact_banner' => 'banners/pg.webp',
            'weconstruction_contact_sidebar_image' => 'services/image-3.webp',
            'weconstruction_hero_banner_image' => 'banners/bg-3.webp',
        ];

        foreach ($settingsToNormalize as $key => $default) {
            $current = (string) setting($key);
            $target = $storageDisk->exists($default) ? $default : str_replace('.webp', '.png', $default);

            if (! $current || str_starts_with($current, '/images/') || str_starts_with($current, 'images/') || ! $storageDisk->exists($current) || str_ends_with($current, '.png')) {
                $cleaned = ltrim(str_replace(['/images/', 'images/'], '', $current), '/');
                $webpVersion = preg_replace('/\.(png|jpg|jpeg)$/i', '.webp', $cleaned);

                if ($webpVersion && $storageDisk->exists($webpVersion)) {
                    setting()->set($key, $webpVersion);
                } elseif ($cleaned && $storageDisk->exists($cleaned)) {
                    setting()->set($key, $cleaned);
                } elseif ($storageDisk->exists($target)) {
                    setting()->set($key, $target);
                }
            }
        }
        setting()->save();

        // Normalize all blog post images to valid real media assets
        if (class_exists(\Botble\Blog\Models\Post::class)) {
            try {
                $realImages = [
                    'imae-home-1.png',
                    'image-1.png',
                    'image-2.png',
                    'image-3.png',
                    'image-4.png',
                    'image-5.png',
                    'image-6.png',
                    'image-7.png',
                ];
                $posts = \Botble\Blog\Models\Post::query()->get();
                foreach ($posts as $idx => $post) {
                    $img = trim((string) $post->image);
                    if (empty($img) || str_contains($img, 'news/1.jpg') || str_contains($img, '600x600')) {
                        $assigned = $realImages[$idx % count($realImages)];
                        $post->update(['image' => $assigned]);
                    }
                }
            } catch (\Throwable) {
            }
        }

        $this->components->info("Media sync completed. Synced {$totalSynced} media files and normalized settings.");

        return self::SUCCESS;
    }
}
