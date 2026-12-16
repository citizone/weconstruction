<?php

namespace Botble\RealEstate\Supports;

/**
 * Maps Botble models to their public Nuxt frontend paths.
 *
 * The CMS (admin.wecons.vn) and the public site (wecons.vn) are separate
 * applications: Botble slug prefixes (e.g. blog posts stored with the
 * "news" prefix) do not match the frontend routes (/tin-tuc/...).
 * This helper only affects how permalink/preview/model URLs are
 * *displayed*; slug keys and stored prefixes are never changed, so
 * slug storage, backend routing and slug-based API lookups keep working.
 */
class FrontendPermalink
{
    /**
     * Model class => frontend path prefix (without leading/trailing slash).
     */
    public const PREFIXES = [
        'Botble\Blog\Models\Post' => 'tin-tuc',
        'Botble\Blog\Models\Category' => 'tin-tuc/danh-muc',
        'Botble\RealEstate\Models\Project' => 'du-an',
        'Botble\RealEstate\Models\Property' => 'mau-nha-dep',
    ];

    public static function baseUrl(): string
    {
        $configured = env('FRONTEND_PUBLIC_URL') ?: env('NUXT_PUBLIC_SITE_URL');

        if (is_string($configured) && $configured !== '') {
            $host = parse_url($configured, PHP_URL_HOST);

            // Never surface the admin or docker-internal hosts as the
            // public permalink base.
            if ($host && ! in_array($host, ['admin.wecons.vn', 'frontend', 'localhost', '127.0.0.1'], true)) {
                return rtrim($configured, '/');
            }
        }

        return 'https://wecons.vn';
    }

    public static function prefixFor(?string $modelClass): ?string
    {
        if (! $modelClass) {
            return null;
        }

        return self::PREFIXES[ltrim($modelClass, '\\')] ?? null;
    }

    public static function isMapped(?string $modelClass): bool
    {
        return self::prefixFor($modelClass) !== null;
    }

    /**
     * Public frontend URL for a mapped model + slug key, or null when the
     * model has no frontend route mapping.
     */
    public static function urlFor(?string $modelClass, ?string $slugKey): ?string
    {
        $prefix = self::prefixFor($modelClass);

        if ($prefix === null || ! $slugKey) {
            return null;
        }

        return self::baseUrl() . '/' . $prefix . '/' . ltrim($slugKey, '/');
    }

    /**
     * Rewrite a Botble-generated model URL (admin domain + stored slug
     * prefix) to the public frontend URL for mapped models. Unmapped
     * models keep their original URL untouched.
     */
    public static function rewrite(string $url, mixed $model): string
    {
        $modelClass = is_object($model) ? $model::class : (is_string($model) ? $model : null);
        $prefix = self::prefixFor($modelClass);

        if ($prefix === null) {
            return $url;
        }

        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');

        if ($path === '') {
            return $url;
        }

        $segments = explode('/', $path);
        $slugKey = (string) end($segments);

        if ($slugKey === '') {
            return $url;
        }

        $rewritten = self::baseUrl() . '/' . $prefix . '/' . $slugKey;

        $query = parse_url($url, PHP_URL_QUERY);

        return $query ? $rewritten . '?' . $query : $rewritten;
    }
}
