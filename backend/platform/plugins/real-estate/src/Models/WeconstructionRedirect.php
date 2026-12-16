<?php

namespace Botble\RealEstate\Models;

use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;

class WeconstructionRedirect extends BaseModel
{
    protected $table = 'weconstruction_redirects';

    protected $guarded = ['id'];

    protected $casts = [
        'status_code' => 'integer',
        'is_active' => 'boolean',
    ];

    public const STATUS_CODES = [301, 302, 307, 308];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Normalize a local source path: trim, ensure a single leading slash,
     * collapse duplicate slashes and drop a trailing slash (except root).
     * Returns null when the value cannot be a local path.
     */
    public static function normalizeSourcePath(?string $path): ?string
    {
        $path = trim((string) $path);

        if ($path === '' || str_contains($path, '?') || str_contains($path, '#') || str_contains($path, '\\')) {
            return null;
        }

        // Reject absolute/protocol-relative URLs and anything with a scheme.
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $path) || str_starts_with($path, '//')) {
            return null;
        }

        if (! str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        $path = preg_replace('#/+#', '/', $path) ?: '/';

        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return $path === '' ? null : $path;
    }

    /**
     * Normalize a redirect target: a local path or an https URL.
     * Returns null when invalid.
     */
    public static function normalizeTargetUrl(?string $target): ?string
    {
        $target = trim((string) $target);

        if ($target === '' || str_contains($target, '\\') || preg_match('/\s/', $target)) {
            return null;
        }

        if (str_starts_with($target, '/') && ! str_starts_with($target, '//')) {
            // Local target: keep query/hash (e.g. /lien-he#consultation-form)
            // but normalize the path part like a source path.
            $parts = parse_url($target);
            $path = self::normalizeSourcePath($parts['path'] ?? '/');

            if ($path === null) {
                return null;
            }

            $normalized = $path;

            if (! empty($parts['query'])) {
                $normalized .= '?' . $parts['query'];
            }

            if (! empty($parts['fragment'])) {
                $normalized .= '#' . $parts['fragment'];
            }

            return $normalized;
        }

        if (str_starts_with($target, 'https://') && filter_var($target, FILTER_VALIDATE_URL)) {
            return $target;
        }

        return null;
    }

    /**
     * Validate redirect attributes. Returns a list of error keys
     * (empty when valid) so controllers/tests can map them to messages.
     *
     * @return string[]
     */
    public static function validationErrors(?string $sourcePath, ?string $targetUrl, mixed $statusCode): array
    {
        $errors = [];

        $source = self::normalizeSourcePath($sourcePath);
        $target = self::normalizeTargetUrl($targetUrl);

        if ($source === null) {
            $errors[] = 'source_path';
        }

        if ($target === null) {
            $errors[] = 'target_url';
        }

        if (! in_array((int) $statusCode, self::STATUS_CODES, true)) {
            $errors[] = 'status_code';
        }

        // Prevent redirect loops: source must differ from a local target path.
        if ($source !== null && $target !== null && str_starts_with($target, '/')) {
            $targetPath = self::normalizeSourcePath(parse_url($target, PHP_URL_PATH) ?: '/');

            if ($targetPath === $source) {
                $errors[] = 'loop';
            }
        }

        return $errors;
    }

    public static function isValid(?string $sourcePath, ?string $targetUrl, mixed $statusCode): bool
    {
        return self::validationErrors($sourcePath, $targetUrl, $statusCode) === [];
    }
}
