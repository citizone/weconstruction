<?php

namespace Botble\RealEstate\Commands;

use Botble\Media\Models\MediaFile;
use Botble\Media\Models\MediaFolder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand('cms:media:import-frontend-images', 'Import frontend static images into the Media Library')]
class ImportFrontendImagesCommand extends Command
{
    public function handle(): int
    {
        $sourceDirectory = realpath(base_path('../frontend/public/images'));

        if (! $sourceDirectory || ! File::isDirectory($sourceDirectory)) {
            $this->components->error('Frontend image directory was not found: ' . base_path('../frontend/public/images'));

            return self::FAILURE;
        }

        $rootFolder = MediaFolder::query()->firstOrCreate(
            ['slug' => 'frontend-images', 'parent_id' => 0],
            ['name' => 'Frontend Images', 'user_id' => 0]
        );

        $disk = Storage::disk();
        $folderIds = ['' => $rootFolder->getKey()];
        $supportedExtensions = ['avif', 'bmp', 'gif', 'ico', 'jpeg', 'jpg', 'png', 'svg', 'webp'];
        $copied = 0;
        $registered = 0;
        $alreadyRegistered = 0;

        foreach (File::allFiles($sourceDirectory) as $sourceFile) {
            $extension = strtolower($sourceFile->getExtension());
            if (! in_array($extension, $supportedExtensions, true)) {
                continue;
            }

            $relativePath = str_replace(
                DIRECTORY_SEPARATOR,
                '/',
                substr($sourceFile->getRealPath(), strlen($sourceDirectory) + 1)
            );
            $relativeDirectory = dirname($relativePath);
            $parentId = $rootFolder->getKey();
            $folderPath = '';

            if ($relativeDirectory !== '.') {
                foreach (explode('/', $relativeDirectory) as $folderName) {
                    $folderPath = ltrim($folderPath . '/' . $folderName, '/');

                    if (! isset($folderIds[$folderPath])) {
                        $folder = MediaFolder::query()->firstOrCreate(
                            ['name' => $folderName, 'parent_id' => $parentId],
                            [
                                'slug' => MediaFolder::createSlug($folderName, $parentId),
                                'user_id' => 0,
                            ]
                        );

                        $folderIds[$folderPath] = $folder->getKey();
                    }

                    $parentId = $folderIds[$folderPath];
                }
            }

            $mediaFolderPath = MediaFolder::getFullPath($parentId);
            $storagePath = trim($mediaFolderPath, '/') . '/' . basename($relativePath);

            if (! $disk->exists($storagePath)) {
                $stream = fopen($sourceFile->getRealPath(), 'rb');
                if ($stream === false) {
                    $this->components->error('Unable to read source image: ' . $relativePath);

                    return self::FAILURE;
                }

                try {
                    $stored = $disk->put($storagePath, $stream);
                } finally {
                    fclose($stream);
                }

                if (! $stored) {
                    $this->components->error('Unable to store image: ' . $storagePath);

                    return self::FAILURE;
                }

                $copied++;
            }

            $mediaFile = MediaFile::withTrashed()->where('url', $storagePath)->first();
            if ($mediaFile) {
                if ($mediaFile->trashed()) {
                    $mediaFile->restore();
                }

                $alreadyRegistered++;

                continue;
            }

            $mediaFile = new MediaFile();
            $mediaFile->name = pathinfo($relativePath, PATHINFO_FILENAME);
            $mediaFile->alt = $mediaFile->name;
            $mediaFile->url = $storagePath;
            $mediaFile->mime_type = File::mimeType($sourceFile->getRealPath()) ?: 'application/octet-stream';
            $mediaFile->size = $disk->size($storagePath);
            $mediaFile->folder_id = $parentId;
            $mediaFile->user_id = 0;
            $mediaFile->visibility = 'public';
            $mediaFile->save();
            $registered++;
        }

        $this->components->info(
            "Frontend image import complete: {$copied} copied, {$registered} registered, {$alreadyRegistered} already registered."
        );

        return self::SUCCESS;
    }
}
