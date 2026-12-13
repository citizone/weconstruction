<?php

namespace Botble\Media\Commands;

use Botble\Media\Facades\RvMedia;
use Botble\Media\Services\ResponsiveImageVariantService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputOption;
use Throwable;

/**
 * Backfill the responsive WebP ladder for images that already exist.
 *
 * Scans the upload directory on disk instead of the media_files table, so
 * images synced onto the server outside the admin (the bulk of the public
 * site's photos) are covered too. Safe to re-run: existing variants are
 * skipped unless --override is given.
 */
#[AsCommand('cms:media:responsive:generate', 'Generate responsive WebP variants (srcset ladder) for existing images')]
class GenerateResponsiveVariantsCommand extends Command
{
    protected function configure(): void
    {
        $this->addOption('override', null, InputOption::VALUE_NONE, 'Regenerate variants that already exist')
            ->addOption('path', null, InputOption::VALUE_REQUIRED, 'Only scan this sub-directory of the upload folder')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Stop after this many master images')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'List what would be generated without writing files');
    }

    public function handle(ResponsiveImageVariantService $variants): int
    {
        // A full backfill is thousands of masters x 8 WebP encodes and
        // legitimately runs far past the default 300s CLI limit; the
        // command is idempotent, but it should finish in one run.
        set_time_limit(0);

        // Backfill is a one-off CLI job: allow decoding very large
        // masters that the web upload guard (512M cap) refuses, so their
        // variants exist instead of visitors downloading the master.
        @ini_set('memory_limit', '1024M');
        config(['core.media.media.max_memory_limit' => '1024M']);

        if (RvMedia::isUsingCloud()) {
            $this->components->warn('Responsive variants are generated on local disk only; cloud storage is expected to resize via its CDN.');

            return self::SUCCESS;
        }

        $uploadPath = RvMedia::getUploadPath();
        $scanPath = $this->option('path')
            ? $uploadPath . '/' . trim((string) $this->option('path'), '/')
            : $uploadPath;

        if (! File::isDirectory($scanPath)) {
            $this->components->error("Directory not found: {$scanPath}");

            return self::FAILURE;
        }

        $masters = $this->collectMasters($scanPath, $uploadPath);
        $limit = (int) $this->option('limit');
        if ($limit > 0) {
            $masters = array_slice($masters, 0, $limit);
        }

        $this->components->info(sprintf(
            'Found %s master image(s) under %s. Ladder: %s (WebP).%s',
            number_format(count($masters)),
            $scanPath,
            implode(', ', $variants->widths()),
            $this->option('dry-run') ? ' Dry run: nothing will be written.' : ''
        ));

        $generated = 0;
        $skipped = 0;
        $errors = [];

        $total = count($masters);
        foreach ($masters as $index => $url) {
            if ($this->output->isVerbose()) {
                $this->line(sprintf('[%d/%d] %s', $index + 1, $total, $url));
            } elseif (($index + 1) % 100 === 0) {
                $this->components->info(sprintf('Progress: %d/%d masters, %s variants generated so far.', $index + 1, $total, number_format($generated)));
            }
            if ($this->option('dry-run')) {
                foreach ($variants->variantPaths($url) as $variant) {
                    $exists = File::exists(RvMedia::getRealPath($variant) ?: '');
                    $exists && ! $this->option('override') ? $skipped++ : $generated++;
                }
                continue;
            }

            try {
                $result = $variants->generate($url, (bool) $this->option('override'));

                // A corrupt/truncated master (seen in production: a PNG
                // cut short) must not block the ladder when a healthy
                // twin in another format sits next to it.
                if ($result['error'] && ! $result['generated']) {
                    foreach (['webp', 'jpg', 'jpeg', 'png'] as $extension) {
                        $twin = preg_replace('/\.[a-z0-9]+$/i', '.' . $extension, $url);
                        if ($twin === $url || ! File::exists(RvMedia::getRealPath($twin) ?: '')) {
                            continue;
                        }
                        $retry = $variants->generate($twin, (bool) $this->option('override'));
                        if (! $retry['error'] || $retry['generated']) {
                            $result = $retry;
                            break;
                        }
                    }
                }

                $generated += count($result['generated']);
                $skipped += count($result['skipped']);

                if ($result['error']) {
                    $errors[] = $url . ' — ' . $result['error'];
                }
            } catch (Throwable $exception) {
                $errors[] = $url . ' — ' . $exception->getMessage();
            }
        }

        $this->components->info(sprintf(
            '%s %s variant(s), skipped %s existing.',
            $this->option('dry-run') ? 'Would generate' : 'Generated',
            number_format($generated),
            number_format($skipped)
        ));

        if ($errors) {
            $this->components->warn(sprintf('%s image(s) could not be processed:', count($errors)));
            foreach (array_slice($errors, 0, 20) as $error) {
                $this->line('  - ' . $error);
            }

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Storage-relative URLs of master images, de-duplicated by base name:
     * when the same photo exists as both .jpg and .webp (the sync script
     * keeps a WebP twin), variants are rendered once from the non-WebP
     * master so the ladder is not generated twice into the same files.
     *
     * @return string[]
     */
    protected function collectMasters(string $scanPath, string $uploadPath): array
    {
        $byBase = [];

        foreach (File::allFiles($scanPath) as $file) {
            $relative = ltrim(str_replace($uploadPath, '', $file->getPathname()), '/');

            if (! ResponsiveImageVariantService::isSupportedMaster($relative)) {
                continue;
            }

            $base = preg_replace('/\.[a-z0-9]+$/i', '', $relative);
            $extension = strtolower($file->getExtension());

            if (! isset($byBase[$base]) || ($extension !== 'webp' && str_ends_with(strtolower($byBase[$base]), '.webp'))) {
                $byBase[$base] = $relative;
            }
        }

        $masters = array_values($byBase);
        sort($masters);

        return $masters;
    }
}
