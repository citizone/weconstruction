<?php

namespace Botble\RealEstate\Services;

use Botble\Base\Facades\BaseHelper;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Redis;

class FrontendCacheService
{
    /**
     * Lấy URL gốc của Frontend (hỗ trợ cả Docker internal, localhost và domain chính)
     */
    public static function getFrontendBaseUrl(): string
    {
        $configured = env('FRONTEND_URL') ?: env('NUXT_PUBLIC_SITE_URL');
        if ($configured) {
            return rtrim((string) $configured, '/');
        }

        // Ưu tiên kết nối mạng nội bộ Docker giữa backend và frontend container
        $candidates = [
            'http://frontend:3000',
            'http://127.0.0.1:3000',
            'https://wecons.vn',
            'http://localhost:3000',
        ];

        foreach ($candidates as $url) {
            $ch = curl_init($url . '/api-proxy/settings');
            curl_setopt_array($ch, [
                CURLOPT_NOBODY => true,
                CURLOPT_TIMEOUT => 1,
                CURLOPT_CONNECTTIMEOUT => 1,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            $res = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code > 0 && $code < 500) {
                return $url;
            }
        }

        return 'http://frontend:3000';
    }

    /**
     * 1. Xóa sạch cache phía Backend (Laravel optimize, cache, config, route, view, redis)
     */
    public static function purgeBackendCache(): void
    {
        try {
            Artisan::call('optimize:clear');
            Artisan::call('cache:clear');
            Artisan::call('config:clear');
            Artisan::call('route:clear');
            Artisan::call('view:clear');

            try {
                if (class_exists(Redis::class)) {
                    Redis::connection()->flushdb();
                }
            } catch (\Throwable) {
            }
        } catch (\Throwable $e) {
            BaseHelper::logError($e);
        }
    }

    /**
     * 2. Xóa sạch cache phía Frontend Nitro / Server API Proxy
     */
    public static function purgeFrontendCache(): bool
    {
        $urls = [
            'http://frontend:3000/api-proxy/purge-cache',
            'http://127.0.0.1:3000/api-proxy/purge-cache',
            'https://wecons.vn/api-proxy/purge-cache',
        ];

        $configured = env('FRONTEND_URL') ?: env('NUXT_PUBLIC_SITE_URL');
        if ($configured) {
            array_unshift($urls, rtrim((string) $configured, '/') . '/api-proxy/purge-cache');
        }

        $success = false;
        foreach (array_unique($urls) as $purgeUrl) {
            try {
                $ch = curl_init($purgeUrl);
                curl_setopt_array($ch, [
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => '{}',
                    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
                    CURLOPT_TIMEOUT => 2,
                    CURLOPT_CONNECTTIMEOUT => 2,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_SSL_VERIFYPEER => false,
                ]);
                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($httpCode >= 200 && $httpCode < 400) {
                    $success = true;
                    break;
                }
            } catch (\Throwable) {
            }
        }

        return $success;
    }

    /**
     * 3. Làm ấm trước bộ nhớ đệm Frontend (Cache Warm-Up)
     */
    public static function warmupFrontendCache(array $customRoutes = []): array
    {
        $baseUrl = self::getFrontendBaseUrl();
        $defaultRoutes = [
            '/',
            '/gioi-thieu',
            '/du-an',
            '/dich-vu',
            '/tin-tuc',
            '/bao-gia',
            '/lien-he',
            '/process',
            '/danh-muc-san-pham',
            '/api-proxy/settings',
            '/api-proxy/menus?slug=main-menu',
            '/api-proxy/sliders',
            '/api-proxy/testimonials',
            '/api-proxy/properties?per_page=12',
            '/blog-api/posts?per_page=6',
        ];

        $routes = ! empty($customRoutes) ? $customRoutes : $defaultRoutes;
        $results = [];

        foreach ($routes as $route) {
            $target = $baseUrl . $route;
            try {
                $ch = curl_init($target);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 3,
                    CURLOPT_CONNECTTIMEOUT => 2,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTPHEADER => ['Accept: text/html,application/json'],
                ]);
                $start = microtime(true);
                curl_exec($ch);
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $duration = round((microtime(true) - $start) * 1000);
                curl_close($ch);

                $results[$route] = [
                    'code' => $code,
                    'time_ms' => $duration,
                ];
            } catch (\Throwable) {
                $results[$route] = ['code' => 0, 'time_ms' => 0];
            }
        }

        return $results;
    }

    /**
     * Quy trình kết hợp: Xóa sạch cache hệ thống -> Warm-up lại toàn bộ
     */
    public static function purgeAndWarmup(): array
    {
        self::purgeBackendCache();
        self::purgeFrontendCache();

        return self::warmupFrontendCache();
    }

    /**
     * 4. Đồng bộ hình ảnh 2 chiều Backend (Storage Admin) ⇄ Frontend
     */
    public static function syncImagesBidirectional(): array
    {
        $frontendImgDir = base_path('../frontend/public/images');
        $frontendStorageDir = base_path('../frontend/public/storage');
        $backendStoragePath = storage_path('app/public');

        $stats = [
            'converted_webp' => 0,
            'synced_to_frontend' => 0,
            'synced_to_backend' => 0,
            'git_pushed' => false,
        ];

        // Đảm bảo các thư mục tồn tại và có quyền ghi
        $subDirs = [
            '',
            '/logo',
            '/banners',
            '/about',
            '/services',
            '/mau-nha',
            '/icons',
            '/qr-zl',
            '/projects',
            '/properties',
            '/baiviet',
            '/news',
            '/testimonials',
            '/users',
        ];

        foreach ([$backendStoragePath, $frontendImgDir, $frontendStorageDir] as $baseDir) {
            foreach ($subDirs as $sd) {
                $full = $baseDir . $sd;
                if (! File::isDirectory($full)) {
                    File::ensureDirectoryExists($full, 0777);
                }
                @chmod($full, 0777);
            }
        }

        $safeCopy = function (string $src, string $dst) {
            try {
                $dir = dirname($dst);
                if (! File::isDirectory($dir)) {
                    File::ensureDirectoryExists($dir, 0777);
                }
                if (File::exists($dst) && ! is_writable($dst)) {
                    @chmod($dst, 0666);
                }
                if (! File::exists($dst) || File::lastModified($src) > File::lastModified($dst)) {
                    @copy($src, $dst);
                    @chmod($dst, 0666);
                    return true;
                }
            } catch (\Throwable) {
            }
            return false;
        };

        // BƯỚC 1: Quét Backend Storage -> Sao chép sang Frontend
        if (File::isDirectory($backendStoragePath)) {
            $backendFiles = File::allFiles($backendStoragePath);
            foreach ($backendFiles as $file) {
                $fn = $file->getFilename();
                // Bỏ qua thumbnail rác
                if (preg_match('/(-\d+x\d+|-autox\d+|-\d+xauto)/i', $fn)) {
                    if (preg_match('/(-\d+x\d+){2,}/i', $fn)) {
                        @File::delete($file->getRealPath());
                    }
                    continue;
                }

                $realPath = $file->getRealPath();
                $relPath = str_replace('\\', '/', substr($realPath, strlen(realpath($backendStoragePath)) + 1));
                $ext = strtolower($file->getExtension());

                // Chuyển đổi WebP nếu là PNG/JPG
                if (in_array($ext, ['png', 'jpg', 'jpeg'])) {
                    $webpTarget = $file->getPath() . '/' . pathinfo($fn, PATHINFO_FILENAME) . '.webp';
                    if (! File::exists($webpTarget) || $file->getMTime() > File::lastModified($webpTarget)) {
                        if (self::convertToWebp($realPath, $webpTarget, $ext)) {
                            $stats['converted_webp']++;
                        }
                    }
                }

                // Sao chép sang Frontend /images và /storage
                if ($safeCopy($realPath, $frontendImgDir . '/' . $relPath)) {
                    $stats['synced_to_frontend']++;
                }
                $safeCopy($realPath, $frontendStorageDir . '/' . $relPath);

                // Đồng bộ cả file root vào đúng thư mục frontend nếu phù hợp
                if (str_starts_with($fn, 'logo.') || str_starts_with($fn, 'favicon.')) {
                    $safeCopy($realPath, $frontendImgDir . '/logo/' . $fn);
                } elseif (str_starts_with($fn, 'bg-3.') || str_starts_with($fn, 'pg') || str_starts_with($fn, 'image-slider-1.')) {
                    $safeCopy($realPath, $frontendImgDir . '/banners/' . $fn);
                } elseif (str_starts_with($fn, 'imae-home-1.') || str_starts_with($fn, 'image-1.') || str_starts_with($fn, 'image-2.')) {
                    $safeCopy($realPath, $frontendImgDir . '/about/' . $fn);
                }
            }
        }

        // BƯỚC 2: Quét Frontend Images -> Sao chép ngược về Backend Storage
        if (File::isDirectory($frontendImgDir)) {
            $frontendFiles = File::allFiles($frontendImgDir);
            foreach ($frontendFiles as $file) {
                $fn = $file->getFilename();
                if (preg_match('/(-\d+x\d+|-autox\d+|-\d+xauto)/i', $fn)) {
                    continue;
                }

                $realPath = $file->getRealPath();
                $relPath = str_replace('\\', '/', substr($realPath, strlen(realpath($frontendImgDir)) + 1));
                $ext = strtolower($file->getExtension());

                if (in_array($ext, ['png', 'jpg', 'jpeg'])) {
                    $webpTarget = $file->getPath() . '/' . pathinfo($fn, PATHINFO_FILENAME) . '.webp';
                    if (! File::exists($webpTarget) || $file->getMTime() > File::lastModified($webpTarget)) {
                        if (self::convertToWebp($realPath, $webpTarget, $ext)) {
                            $stats['converted_webp']++;
                        }
                    }
                }

                if ($safeCopy($realPath, $backendStoragePath . '/' . $relPath)) {
                    $stats['synced_to_backend']++;
                }
                $safeCopy($realPath, $backendStoragePath . '/' . $fn);
            }
        }

        // BƯỚC 3: Đăng ký toàn bộ ảnh vào Botble Media Gallery & Storage Link
        try {
            Artisan::call('storage:link');
            Artisan::call('cms:real-estate:sync-media');
            self::purgeBackendCache();
            self::purgeFrontendCache();
        } catch (\Throwable $e) {
            BaseHelper::logError($e);
        }

        // BƯỚC 4: Git commit & push lên develop nếu là Git repository
        try {
            $repoDir = base_path('..');
            if (File::isDirectory($repoDir . '/.git')) {
                shell_exec("cd {$repoDir} && git rm --cached -r backend/storage/app/public/*-*x*.* 2>/dev/null || true");
                $status = shell_exec("cd {$repoDir} && git status -s frontend/public/images backend/storage/app/public 2>&1");
                if ($status && trim((string) $status) !== '') {
                    shell_exec("cd {$repoDir} && git add frontend/public/images backend/storage/app/public 2>&1");
                    shell_exec("cd {$repoDir} && git commit -m \"chore(media): 2-way sync images between backend and frontend with webp optimization\" 2>&1");
                    shell_exec("cd {$repoDir} && git push origin develop 2>&1");
                    $stats['git_pushed'] = true;
                }
            }
        } catch (\Throwable) {
        }

        return $stats;
    }

    /**
     * Tự động sao chép 1 file media vừa upload trong Admin sang Frontend
     */
    public static function syncUploadedMediaFile(string $mediaPath): void
    {
        try {
            $storageRoot = storage_path('app/public');
            $fullSource = $storageRoot . '/' . ltrim($mediaPath, '/');
            if (! File::exists($fullSource)) {
                return;
            }

            $frontendImgDir = base_path('../frontend/public/images');
            $frontendStorageDir = base_path('../frontend/public/storage');

            $fn = basename($fullSource);
            $ext = strtolower(pathinfo($fn, PATHINFO_EXTENSION));

            // Copy sang frontend
            $dest1 = $frontendImgDir . '/' . ltrim($mediaPath, '/');
            $dest2 = $frontendStorageDir . '/' . ltrim($mediaPath, '/');

            foreach ([$dest1, $dest2] as $dst) {
                File::ensureDirectoryExists(dirname($dst), 0777);
                @copy($fullSource, $dst);
                @chmod($dst, 0666);
            }

            // Tạo WebP nếu là PNG/JPG
            if (in_array($ext, ['png', 'jpg', 'jpeg'])) {
                $webpDest = dirname($fullSource) . '/' . pathinfo($fn, PATHINFO_FILENAME) . '.webp';
                self::convertToWebp($fullSource, $webpDest, $ext);
                if (File::exists($webpDest)) {
                    @copy($webpDest, dirname($dest1) . '/' . pathinfo($fn, PATHINFO_FILENAME) . '.webp');
                    @copy($webpDest, dirname($dest2) . '/' . pathinfo($fn, PATHINFO_FILENAME) . '.webp');
                }
            }

            // Xóa cache Frontend để nhận ảnh mới
            self::purgeFrontendCache();
        } catch (\Throwable $e) {
            BaseHelper::logError($e);
        }
    }

    /**
     * Helper chuyển đổi ảnh sang WebP
     */
    public static function convertToWebp(string $source, string $destination, string $ext): bool
    {
        try {
            // Thử bằng cwebp CLI trước
            if (function_exists('shell_exec')) {
                $cmd = sprintf('cwebp -q 82 %s -o %s >/dev/null 2>&1', escapeshellarg($source), escapeshellarg($destination));
                @shell_exec($cmd);
                if (File::exists($destination) && File::size($destination) > 0) {
                    return true;
                }
            }

            // Fallback thư viện GD
            if (function_exists('imagewebp')) {
                $img = $ext === 'png' ? @imagecreatefrompng($source) : @imagecreatefromjpeg($source);
                if ($img) {
                    imagepalettetotruecolor($img);
                    imagealphablending($img, true);
                    imagesavealpha($img, true);
                    $result = imagewebp($img, $destination, 82);
                    imagedestroy($img);
                    return $result;
                }
            }
        } catch (\Throwable) {
        }

        return false;
    }
}
