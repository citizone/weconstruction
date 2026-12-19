<?php

namespace Botble\RealEstate\Services;

use Botble\RealEstate\Models\WeconstructionRedirect;
use Illuminate\Support\Facades\Schema;

/**
 * Automatic redirect bookkeeping: whenever a public URL changes, the old
 * URL 301s to the new one, chains are flattened (A->B, B->C becomes
 * A->C), and a URL that becomes live again drops its redirect so links
 * always resolve in one hop without loops. Nothing is hard-coded per
 * page; admins only manage exceptions in the CMS redirects table.
 */
class AutoRedirectService
{
    public static function recordMove(string $oldPath, string $newPath, string $note = 'Auto: URL changed'): void
    {
        if (! Schema::hasTable('weconstruction_redirects')) {
            return;
        }

        $old = WeconstructionRedirect::normalizeSourcePath($oldPath);
        $new = WeconstructionRedirect::normalizeSourcePath($newPath);

        if (! $old || ! $new || $old === $new) {
            return;
        }

        // The new URL is live now: any redirect away from it would loop.
        WeconstructionRedirect::query()->where('source_path', $new)->delete();

        // Flatten chains: everything that pointed at the old URL now
        // points straight at the new one.
        WeconstructionRedirect::query()
            ->where('target_url', $old)
            ->update(['target_url' => $new]);

        WeconstructionRedirect::query()->updateOrCreate(
            ['source_path' => $old],
            ['target_url' => $new, 'status_code' => 301, 'is_active' => true, 'note' => $note]
        );
    }

    /** Public path prefix per slug reference type. */
    public static function prefixFor(?string $referenceType, ?string $slugPrefix = null): ?string
    {
        return match (true) {
            str_ends_with((string) $referenceType, 'Blog\\Models\\Post') => '/tin-tuc',
            str_ends_with((string) $referenceType, 'Blog\\Models\\Category') => '/tin-tuc/danh-muc',
            str_ends_with((string) $referenceType, 'RealEstate\\Models\\Project') => '/du-an',
            str_ends_with((string) $referenceType, 'RealEstate\\Models\\Property') => '/mau-nha-dep',
            $slugPrefix => '/' . trim($slugPrefix, '/'),
            default => null,
        };
    }

    /** FrontendPage slug -> public path (service-* pages live under /dich-vu). */
    public static function frontendPagePath(?string $slug): ?string
    {
        $slug = trim((string) $slug);
        if ($slug === '') {
            return null;
        }
        if (str_starts_with($slug, 'service-')) {
            return '/dich-vu/' . substr($slug, strlen('service-'));
        }

        return '/' . $slug;
    }
}
