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

            // Purge duplicate .webp records if original image (jpg/jpeg/png) is also registered
            $webpFiles = MediaFile::query()->where('url', 'LIKE', '%.webp')->get();
            foreach ($webpFiles as $webpFile) {
                $base = substr($webpFile->url, 0, -5);
                $hasOriginal = MediaFile::query()
                    ->where('id', '!=', $webpFile->id)
                    ->where(function ($q) use ($base) {
                        $q->where('url', $base . '.jpg')
                            ->orWhere('url', $base . '.jpeg')
                            ->orWhere('url', $base . '.png');
                    })
                    ->exists();
                if ($hasOriginal) {
                    $webpFile->delete();
                }
            }
        } catch (\Throwable) {
        }

        $folderMapping = [
            'logo' => trans('plugins/real-estate::real-estate.media_folders.logo'),
            'banners' => trans('plugins/real-estate::real-estate.media_folders.banners'),
            'about' => trans('plugins/real-estate::real-estate.media_folders.about'),
            'services' => trans('plugins/real-estate::real-estate.media_folders.services'),
            'mau-nha' => trans('plugins/real-estate::real-estate.media_folders.models'),
            'icons' => trans('plugins/real-estate::real-estate.media_folders.icons'),
            'qr-zl' => trans('plugins/real-estate::real-estate.media_folders.qr_zl'),
            'general' => trans('plugins/real-estate::real-estate.media_folders.general'),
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
                try {
                    @$storageDisk->makeDirectory($folderSlug);
                } catch (\Throwable) {
                }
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

                // Nếu là file webp và đã có file ảnh gốc (jpg/jpeg/png) thì bỏ qua, tránh tạo duplicate trong Media Gallery
                if ($ext === 'webp') {
                    $baseWithoutExt = substr($filePath, 0, -5);
                    if ($storageDisk->exists($baseWithoutExt . '.jpg') ||
                        $storageDisk->exists($baseWithoutExt . '.jpeg') ||
                        $storageDisk->exists($baseWithoutExt . '.png')) {
                        continue;
                    }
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

            // Nếu là file webp và đã có file ảnh gốc (jpg/jpeg/png) thì bỏ qua
            if ($ext === 'webp') {
                $baseWithoutExt = substr($filePath, 0, -5);
                if ($storageDisk->exists($baseWithoutExt . '.jpg') ||
                    $storageDisk->exists($baseWithoutExt . '.jpeg') ||
                    $storageDisk->exists($baseWithoutExt . '.png')) {
                    continue;
                }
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
            'weconstruction_logo' => 'logo/logo.webp',
            'weconstruction_logo_dark' => 'logo/logo.webp',
            'weconstruction_favicon' => 'logo/favicon.ico',
            'weconstruction_default_page_banner' => 'banners/pg.webp',
            'weconstruction_default_page_banner_mobile' => 'banners/pg-mobile.webp',
            'weconstruction_about_overview_image' => 'banners/bg-3.webp',
            'weconstruction_about_vision_image' => 'about/imae-home-1.webp',
            'weconstruction_about_mission_image' => 'about/image-1.webp',
            'weconstruction_about_portfolio_image' => 'about/image-2.webp',
            'weconstruction_about_banner' => 'banners/bg-3.webp',
            'weconstruction_about_history_image' => 'about/image-2.webp',
            'weconstruction_trust_intro_image' => 'banners/bg-3.webp',
            'weconstruction_hero_banner_image' => 'banners/bg-3.webp',
            'weconstruction_projects_banner' => 'banners/pg.webp',
            'weconstruction_services_banner' => 'banners/pg.webp',
            'weconstruction_pricing_banner' => 'banners/pg.webp',
            'weconstruction_news_banner' => 'banners/pg.webp',
            'weconstruction_contact_banner' => 'banners/pg.webp',
            'weconstruction_contact_sidebar_image' => 'services/image-3.webp',
            'weconstruction_models_banner' => 'banners/pg.webp',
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

        // Real high-quality architectural images pool for projects and properties
        $realImagesPool = [
            'banners/pg.webp',
            'about/image-1.webp',
            'about/image-2.webp',
            'services/image-3.webp',
            'services/image-4.webp',
            'services/image-5.webp',
            'services/image-6.webp',
            'services/image-7.webp',
            'about/imae-home-1.webp',
            'banners/bg-3.webp',
            'banners/image-slider-1.webp',
            'mau-nha/1.webp',
            'mau-nha/2.webp',
            'mau-nha/3.webp',
            'mau-nha/4.webp',
            'mau-nha/5.webp',
            'mau-nha/6.webp',
            'mau-nha/7.webp',
            'mau-nha/8.webp',
        ];

        // Replace any 600x600 dummy placeholder files in projects & properties on disk
        $projectsDir = $storageDisk->path('projects');
        $propertiesDir = $storageDisk->path('properties');
        try {
            @File::ensureDirectoryExists($projectsDir, 0777);
            @chmod($projectsDir, 0777);
        } catch (\Throwable) {
        }
        try {
            @File::ensureDirectoryExists($propertiesDir, 0777);
            @chmod($propertiesDir, 0777);
        } catch (\Throwable) {
        }

        for ($i = 1; $i <= 20; $i++) {
            $poolImg = $realImagesPool[($i - 1) % count($realImagesPool)];
            if ($storageDisk->exists($poolImg)) {
                try {
                    $poolContent = $storageDisk->get($poolImg);
                    $targetWebp = $projectsDir . DIRECTORY_SEPARATOR . "{$i}.webp";
                    if (File::exists($targetWebp) && ! is_writable($targetWebp)) {
                        @chmod($targetWebp, 0666);
                    }
                    @File::put($targetWebp, $poolContent);

                    // Also overwrite legacy .jpg so direct URLs or caches never serve 600x600 dummy
                    $targetJpg = $projectsDir . DIRECTORY_SEPARATOR . "{$i}.jpg";
                    if (File::exists($targetJpg) && File::size($targetJpg) <= 7000) {
                        if (! is_writable($targetJpg)) {
                            @chmod($targetJpg, 0666);
                        }
                        @File::put($targetJpg, $poolContent);
                    }
                } catch (\Throwable) {
                }
            }
        }

        for ($i = 1; $i <= 27; $i++) {
            $poolImg = $realImagesPool[($i + 2) % count($realImagesPool)];
            if ($storageDisk->exists($poolImg)) {
                try {
                    $poolContent = $storageDisk->get($poolImg);
                    $targetWebp = $propertiesDir . DIRECTORY_SEPARATOR . "p-{$i}.webp";
                    if (File::exists($targetWebp) && ! is_writable($targetWebp)) {
                        @chmod($targetWebp, 0666);
                    }
                    @File::put($targetWebp, $poolContent);

                    $targetJpg = $propertiesDir . DIRECTORY_SEPARATOR . "p-{$i}.jpg";
                    if (File::exists($targetJpg) && File::size($targetJpg) <= 7000) {
                        if (! is_writable($targetJpg)) {
                            @chmod($targetJpg, 0666);
                        }
                        @File::put($targetJpg, $poolContent);
                    }
                } catch (\Throwable) {
                }
            }
        }

        // Normalize all blog post images to valid real media assets (.webp preferred)
        if (class_exists(\Botble\Blog\Models\Post::class)) {
            try {
                $posts = \Botble\Blog\Models\Post::query()->get();
                foreach ($posts as $idx => $post) {
                    $img = trim((string) $post->image);
                    if (empty($img) || str_contains($img, 'news/1.jpg') || str_contains($img, '600x600')) {
                        $assigned = $realImagesPool[$idx % count($realImagesPool)];
                        $post->update(['image' => $assigned]);
                    }
                }
            } catch (\Throwable) {
            }
        }

        // Normalize Property and Project images to real WebP images
        if (class_exists(\Botble\RealEstate\Models\Project::class)) {
            try {
                $projects = \Botble\RealEstate\Models\Project::query()->get();
                foreach ($projects as $idx => $project) {
                    $images = $project->images;
                    $needUpdate = empty($images)
                        || ! is_array($images)
                        || count($images) === 0
                        || str_contains(json_encode($images), '600x600')
                        || preg_match('/projects\/\d+\.jpg/i', json_encode($images));

                    if ($needUpdate) {
                        $assigned = [
                            $realImagesPool[$idx % count($realImagesPool)],
                            $realImagesPool[($idx + 1) % count($realImagesPool)],
                            $realImagesPool[($idx + 2) % count($realImagesPool)],
                        ];
                        $project->update([
                            'image' => $assigned[0],
                            'images' => $assigned,
                        ]);
                    }
                }
            } catch (\Throwable) {
            }
        }

        if (class_exists(\Botble\RealEstate\Models\Property::class)) {
            try {
                $properties = \Botble\RealEstate\Models\Property::query()->get();
                foreach ($properties as $idx => $property) {
                    $images = $property->images;
                    $needUpdate = empty($images)
                        || ! is_array($images)
                        || count($images) === 0
                        || str_contains(json_encode($images), '600x600')
                        || preg_match('/properties\/p-\d+\.jpg/i', json_encode($images));

                    if ($needUpdate) {
                        $assigned = [
                            $realImagesPool[($idx + 3) % count($realImagesPool)],
                            $realImagesPool[($idx + 4) % count($realImagesPool)],
                            $realImagesPool[($idx + 5) % count($realImagesPool)],
                        ];
                        $property->update([
                            'image' => $assigned[0],
                            'images' => $assigned,
                        ]);
                    }
                }
            } catch (\Throwable) {
            }
        }

        $this->components->info("Media sync completed. Synced {$totalSynced} media files and normalized settings.");

        return self::SUCCESS;
    }
}
