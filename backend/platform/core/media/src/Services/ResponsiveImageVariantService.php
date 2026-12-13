<?php

namespace Botble\Media\Services;

use Botble\Media\Facades\RvMedia;
use Botble\Media\Supports\ImageMemoryGuard;
use Illuminate\Support\Facades\File;
use Intervention\Image\Encoders\WebpEncoder;
use Throwable;

/**
 * Generates the responsive WebP ladder the Nuxt frontend serves via `srcset`.
 *
 * The uploaded master (which may be 4K) is never modified and never sent to
 * ordinary visitors: for every master we pre-render width variants named
 * `{name}-{width}xauto.webp` next to it, and the browser picks the smallest
 * variant that covers its layout slot x device-pixel-ratio. The master is
 * only used for lightbox/zoom.
 *
 * Variants wider than the master are capped at the master's own width
 * (never upscaled) but the file is still written, so every URL the frontend
 * can put in a srcset is guaranteed to exist after generation/backfill.
 */
class ResponsiveImageVariantService
{
    /**
     * Width ladder shared with frontend/app/utils/imageHelper.ts.
     * Keep both lists in sync.
     */
    public const DEFAULT_WIDTHS = [320, 480, 768, 1024, 1366, 1600, 1920, 2560];

    public const SUPPORTED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public function widths(): array
    {
        $widths = RvMedia::getConfig('responsive.widths', self::DEFAULT_WIDTHS);

        $widths = array_values(array_unique(array_filter(array_map('intval', (array) $widths), fn ($w) => $w > 0)));
        sort($widths);

        return $widths ?: self::DEFAULT_WIDTHS;
    }

    public function isEnabled(): bool
    {
        return (bool) RvMedia::getConfig('responsive.enabled', true);
    }

    /**
     * WebP quality per rung: small variants are viewed at 1x-2x on phones
     * where artefacts hide, hero rungs get a little more headroom.
     */
    public static function qualityForWidth(int $width): int
    {
        return match (true) {
            $width <= 768 => 78,
            $width <= 1366 => 80,
            default => 82,
        };
    }

    public static function variantPath(string $url, int $width): string
    {
        $dir = File::dirname($url);
        $name = File::name($url) . '-' . $width . 'xauto.webp';

        return ($dir === '.' || ! $dir) ? $name : $dir . '/' . $name;
    }

    /**
     * True for any generated derivative (responsive variant or classic
     * Botble thumbnail), so backfill scans never treat them as masters.
     */
    public static function isDerivativeFilename(string $filename): bool
    {
        // Also matches re-uploaded derivatives Botble renamed with a numeric
        // suffix (e.g. "18-150x150-1.webp", "19-1024xauto-1.webp").
        return (bool) preg_match('/(-\d+x\d+|-autox\d+|-\d+xauto)(-\d+)?(-cropped)?\.[a-z0-9]+$/i', $filename);
    }

    public static function isSupportedMaster(string $url): bool
    {
        $extension = strtolower(File::extension($url));

        return in_array($extension, self::SUPPORTED_EXTENSIONS, true)
            && ! static::isDerivativeFilename(File::basename($url));
    }

    /**
     * Generate every ladder variant for one master, given its storage-relative
     * URL (e.g. "projects-1/villa/hero.jpg"). Local disk only: on cloud disks
     * the CDN is expected to resize, and we must not guess at its URL scheme.
     *
     * @return array{generated: string[], skipped: string[], error: string|null}
     */
    public function generate(string $url, bool $overrideExisting = false): array
    {
        $result = ['generated' => [], 'skipped' => [], 'error' => null];

        if (! $this->isEnabled() || ! static::isSupportedMaster($url)) {
            $result['skipped'][] = $url;

            return $result;
        }

        if (RvMedia::isUsingCloud()) {
            $result['skipped'][] = $url;

            return $result;
        }

        $realPath = RvMedia::getRealPath($url);

        if (! $realPath || ! File::exists($realPath)) {
            $result['error'] = "Master image not found: {$url}";

            return $result;
        }

        $guard = ImageMemoryGuard::make($realPath);
        $dimensions = $guard->getDimensions();

        if (! $dimensions || ! $guard->canProcess()) {
            $result['error'] = "Image too large to process safely: {$url}";

            return $result;
        }

        [$originalWidth] = $dimensions;
        $widths = $this->widths();

        $pending = [];
        foreach ($widths as $width) {
            $variantUrl = static::variantPath($url, $width);
            $variantPath = RvMedia::getRealPath($variantUrl);

            if (! $overrideExisting && $variantPath && File::exists($variantPath)) {
                $result['skipped'][] = $variantUrl;
                continue;
            }

            $pending[$width] = [$variantUrl, $variantPath];
        }

        if (! $pending) {
            return $result;
        }

        try {
            $image = RvMedia::imageManager()->read($realPath);

            if (method_exists($image, 'orient')) {
                $image->orient();
            }

            // Walk the ladder top-down, scaling the decoded bitmap in place:
            // one decode of the 4K master serves every rung.
            $cappedBytes = null;
            foreach (array_reverse($widths) as $width) {
                if (! isset($pending[$width])) {
                    if ($width < $originalWidth) {
                        $image->scaleDown($width);
                    }
                    continue;
                }

                [$variantUrl, $variantPath] = $pending[$width];

                if ($width >= $originalWidth) {
                    // Capped rung: same pixels as the master, encoded once
                    // and reused for every wider rung.
                    $cappedBytes ??= (string) $image->encode(new WebpEncoder(quality: static::qualityForWidth($width)));
                    $bytes = $cappedBytes;
                } else {
                    $image->scaleDown($width);
                    $bytes = (string) $image->encode(new WebpEncoder(quality: static::qualityForWidth($width)));
                }

                $this->writeAtomically($variantPath, $bytes);
                $result['generated'][] = $variantUrl;
            }
        } catch (Throwable $exception) {
            $result['error'] = $exception->getMessage();
            logger()->warning('Failed to generate responsive image variants.', [
                'file' => $url,
                'error' => $exception->getMessage(),
            ]);
        } finally {
            // Release the decoded master before the next image: a backfill
            // over thousands of photos must not accumulate bitmaps.
            unset($image);
            gc_collect_cycles();
        }

        return $result;
    }

    /**
     * Storage-relative paths of every variant of a master (for deletion).
     *
     * @return string[]
     */
    public function variantPaths(string $url): array
    {
        return array_map(fn ($width) => static::variantPath($url, $width), $this->widths());
    }

    protected function writeAtomically(string $path, string $bytes): void
    {
        File::ensureDirectoryExists(File::dirname($path));

        $temporary = $path . '.tmp-' . bin2hex(random_bytes(4));
        File::put($temporary, $bytes);
        File::move($temporary, $path);
    }
}
