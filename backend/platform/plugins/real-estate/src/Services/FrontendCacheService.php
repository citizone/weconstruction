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

        // Ưu tiên lớp Nginx Docker (kèm Host thật ở warmup): warm qua Nginx
        // mới nạp được full-page HTML cache mà khách thật sẽ nhận. Gọi thẳng
        // frontend:3000 chỉ ấm Nitro, lớp Nginx vẫn lạnh.
        $candidates = [
            'http://nginx',
            'https://wecons.vn',
            'http://frontend:3000',
            'http://127.0.0.1:3000',
            'http://localhost:3000',
        ];

        foreach ($candidates as $url) {
            $ch = curl_init($url . '/api-proxy/settings');
            if ($ch === false) {
                continue;
            }
            curl_setopt_array($ch, [
                CURLOPT_NOBODY => true,
                CURLOPT_TIMEOUT => 2,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_HTTPHEADER => self::warmHeaders(),
            ]);
            $res = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code > 0 && $code < 500) {
                return $url;
            }
        }

        return 'http://nginx';
    }

    /**
     * Header để warm đúng cache key Nginx (Host thật) và ghi đè entry cũ:
     * X-WE-Cache-Refresh khiến Nginx bỏ qua bản cũ khi đọc nhưng lưu bản mới.
     */
    protected static function warmHeaders(): array
    {
        $host = parse_url((string) (env('NUXT_PUBLIC_SITE_URL') ?: 'https://wecons.vn'), PHP_URL_HOST) ?: 'wecons.vn';

        return [
            'Host: ' . $host,
            'X-Forwarded-Proto: https',
            'X-WE-Cache-Refresh: 1',
            'Accept: text/html,application/json',
        ];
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
    /**
     * Đổi version full-page cache Nginx (shared volume): mọi HTML cũ bị bỏ
     * khỏi cache key, kể cả trang vừa xoá hoặc URL vừa thêm redirect 301.
     * Container Nginx theo dõi file này và tự reload trong ~5 giây.
     */
    public static function bumpNginxCacheVersion(): void
    {
        try {
            $dir = env('WE_CACHE_VERSION_DIR') ?: '/var/cache/we-cache-version';
            if (! is_dir($dir) || ! is_writable($dir)) {
                return;
            }
            $version = time() . '-' . bin2hex(random_bytes(4));
            $tmp = $dir . '/version.conf.tmp.' . getmypid() . '.' . bin2hex(random_bytes(3));
            if (file_put_contents($tmp, 'set $we_cache_version "' . $version . '";' . PHP_EOL) !== false) {
                if (! rename($tmp, $dir . '/version.conf')) {
                    @unlink($tmp);
                }
            }
        } catch (\Throwable) {
        }
    }

    public static function purgeFrontendCache(): bool
    {
        self::bumpNginxCacheVersion();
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
                if ($ch === false) {
                    continue;
                }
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
            '/mau-nha-dep',
            '/dich-vu/xay-nha-tron-goi',
            '/dich-vu/thiet-ke-kien-truc',
            '/dich-vu/thiet-ke-noi-that',
            '/dich-vu/cai-tao-nha',
            '/api-proxy/settings',
            '/api-proxy/menus?slug=main-menu',
            '/api-proxy/sliders',
            '/api-proxy/testimonials',
            '/api-proxy/properties?per_page=12',
            '/blog-api/posts?per_page=6',
        ];

        $routes = ! empty($customRoutes) ? $customRoutes : $defaultRoutes;
        $results = [];

        // Warm song song tối đa 4 request: đủ nhanh mà không dồn backend SSR.
        foreach (array_chunk($routes, 4) as $batch) {
            $multi = curl_multi_init();
            if ($multi === false) {
                foreach ($batch as $route) {
                    $results[$route] = ['code' => 0, 'time_ms' => 0];
                }
                continue;
            }
            $handles = [];
            foreach ($batch as $route) {
                $ch = curl_init($baseUrl . $route);
                if ($ch === false) {
                    $results[$route] = ['code' => 0, 'time_ms' => 0];
                    continue;
                }
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    // SSR lạnh đo thực tế 1.5-3.5s; timeout 3s cũ khiến warmup
                    // bỏ cuộc giữa chừng và trang vẫn lạnh cho khách đầu tiên.
                    CURLOPT_TIMEOUT => 15,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTPHEADER => self::warmHeaders(),
                ]);
                curl_multi_add_handle($multi, $ch);
                $handles[$route] = $ch;
            }
            $start = microtime(true);
            do {
                $status = curl_multi_exec($multi, $running);
                if ($running) {
                    curl_multi_select($multi, 1.0);
                }
            } while ($running && $status === CURLM_OK);
            $duration = round((microtime(true) - $start) * 1000);
            foreach ($handles as $route => $ch) {
                $results[$route] = [
                    'code' => curl_getinfo($ch, CURLINFO_HTTP_CODE),
                    'time_ms' => $duration,
                ];
                curl_multi_remove_handle($multi, $ch);
                curl_close($ch);
            }
            curl_multi_close($multi);
        }

        return $results;
    }

    /**
     * Purge + nạp lại các trang cốt lõi (dùng sau khi sửa trang/cài đặt/
     * redirect trong CMS để khách đầu tiên không phải chờ SSR).
     */
    public static function purgeAndWarmCore(): array
    {
        self::purgeFrontendCache();
        // Chờ Nginx nhận version mới (vòng lặp kiểm tra mỗi 5 giây) rồi mới
        // warm, tránh nạp vào cache key cũ sắp bị bỏ.
        sleep(6);

        return self::warmupFrontendCache([
            '/',
            '/dich-vu',
            '/dich-vu/xay-nha-tron-goi',
            '/mau-nha-dep',
            '/du-an',
            '/tin-tuc',
            '/gioi-thieu',
            '/bao-gia',
            '/lien-he',
        ]);
    }

    /**
     * Purge + warm SAU khi response admin đã gửi (terminating callback).
     *
     * purgeAndWarmCore() đồng bộ tốn tối thiểu sleep(6) + warm 9 trang
     * (timeout 15s/batch, probe/purge thêm vài giây) — đặt trong request
     * lưu settings/trang/bài viết dễ vượt proxy timeout của gateway
     * (aaPanel mặc định ~60s) và admin nhận 500/504 dù dữ liệu đã lưu,
     * đồng thời giữ worker PHP-FPM khiến các menu khác chậm/500 theo.
     * Deferred: admin nhận response ngay, purge+warm chạy ở nền của
     * chính request đó sau khi response đã flush. Nhiều lần gọi trong
     * một request chỉ đăng ký một lần; routes gộp dần.
     */
    private static bool $deferredWarmRegistered = false;

    /** @var string[] */
    private static array $deferredWarmRoutes = [];

    private static bool $deferredPurgeBackend = false;

    public static function purgeAndWarmCoreDeferred(array $routes = [], bool $purgeBackend = false): void
    {
        self::$deferredWarmRoutes = array_values(array_unique(array_merge(
            self::$deferredWarmRoutes,
            $routes ?: ['/', '/dich-vu', '/dich-vu/xay-nha-tron-goi', '/mau-nha-dep', '/du-an', '/tin-tuc', '/gioi-thieu', '/bao-gia', '/lien-he']
        )));
        self::$deferredPurgeBackend = self::$deferredPurgeBackend || $purgeBackend;

        if (self::$deferredWarmRegistered) {
            return;
        }
        self::$deferredWarmRegistered = true;

        try {
            app()->terminating(function (): void {
                try {
                    if (self::$deferredPurgeBackend) {
                        self::purgeBackendCache();
                    }
                    self::purgeFrontendCache();
                    sleep(6);
                    self::warmupFrontendCache(self::$deferredWarmRoutes);
                } catch (\Throwable) {
                    // Warm nền lỗi không được ảnh hưởng response đã gửi.
                }
            });
        } catch (\Throwable) {
            // Không đăng ký được terminating (vd console/test): bỏ qua warm
            // thay vì chặn request; cache vẫn tự làm mới qua SWR/background.
        }
    }

    /**
     * Quy trình kết hợp: Xóa sạch cache hệ thống -> Warm-up lại toàn bộ
     */
    public static function purgeAndWarmup(): array
    {
        self::purgeBackendCache();
        self::purgeFrontendCache();
        sleep(6);

        return self::warmupFrontendCache();
    }

    /**
     * Helper tìm đường dẫn thư mục frontend linh hoạt và an toàn (Docker & Host)
     */
    protected static function resolveFrontendDir(string $sub = 'images'): ?string
    {
        $candidates = [
            '/var/www/frontend/public/' . $sub,
            base_path('../frontend/public/' . $sub),
            '/var/www/html/../frontend/public/' . $sub,
        ];

        foreach ($candidates as $dir) {
            if (File::isDirectory($dir)) {
                return realpath($dir) ?: $dir;
            }
        }

        $parentCandidates = [
            '/var/www/frontend/public',
            base_path('../frontend/public'),
            '/var/www/frontend',
        ];

        foreach ($parentCandidates as $p) {
            if (File::isDirectory($p)) {
                $target = rtrim($p, '/') . '/' . ltrim($sub, '/');
                try {
                    @File::ensureDirectoryExists($target, 0777);
                } catch (\Throwable) {
                    try {
                        @mkdir($target, 0777, true);
                    } catch (\Throwable) {
                    }
                }
                if (File::isDirectory($target)) {
                    return realpath($target) ?: $target;
                }
            }
        }

        return base_path('../frontend/public/' . $sub);
    }

    /**
     * Quy trình trọn gói Master All-in-One: Đồng bộ ảnh 2 chiều + Xóa sạch Cache + Warm-Up
     */
    public static function syncAndRefreshAll(): array
    {
        $syncStats = self::syncImagesBidirectional();
        self::purgeBackendCache();
        $frontendPurged = self::purgeFrontendCache();
        $warmupResults = self::warmupFrontendCache();

        $warmedCount = count(array_filter($warmupResults, fn ($r) => ($r['code'] ?? 0) >= 200 && ($r['code'] ?? 0) < 400));

        return [
            'sync' => $syncStats,
            'frontend_purged' => $frontendPurged,
            'warmed_count' => $warmedCount,
            'warmup_results' => $warmupResults,
        ];
    }

    /**
     * 4. Đồng bộ hình ảnh 2 chiều Backend (Storage Admin) ⇄ Frontend
     */
    public static function syncImagesBidirectional(): array
    {
        $frontendImgDir = self::resolveFrontendDir('images');
        $frontendStorageDir = self::resolveFrontendDir('storage');
        $backendStoragePath = storage_path('app/public');

        $stats = [
            'converted_webp' => 0,
            'synced_to_frontend' => 0,
            'synced_to_backend' => 0,
            'git_pushed' => false,
        ];

        // Đảm bảo các thư mục tồn tại và có quyền ghi (không bao giờ văng lỗi Permission denied)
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

        $targetDirs = array_filter([$backendStoragePath, $frontendImgDir, $frontendStorageDir]);

        foreach ($targetDirs as $baseDir) {
            foreach ($subDirs as $sd) {
                $full = $baseDir . $sd;
                if (! File::isDirectory($full)) {
                    try {
                        @File::ensureDirectoryExists($full, 0777);
                    } catch (\Throwable) {
                        try {
                            @mkdir($full, 0777, true);
                        } catch (\Throwable) {
                        }
                    }
                }
                @chmod($full, 0777);
            }
        }

        $safeCopy = function (string $src, string $dst) {
            try {
                if (! File::exists($src)) {
                    return false;
                }
                $dir = dirname($dst);
                if (! File::isDirectory($dir)) {
                    try {
                        @File::ensureDirectoryExists($dir, 0777);
                    } catch (\Throwable) {
                        try {
                            @mkdir($dir, 0777, true);
                        } catch (\Throwable) {
                        }
                    }
                }
                if (File::exists($dst) && ! is_writable($dst)) {
                    @chmod($dst, 0666);
                }
                if (! File::exists($dst) || File::lastModified($src) > File::lastModified($dst)) {
                    if (@copy($src, $dst)) {
                        @chmod($dst, 0666);
                        return true;
                    }
                }
            } catch (\Throwable) {
            }
            return false;
        };

        // BƯỚC 1: Quét Backend Storage -> Sao chép sang Frontend
        if (File::isDirectory($backendStoragePath) && $frontendImgDir) {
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

            $frontendImgDir = self::resolveFrontendDir('images');
            $frontendStorageDir = self::resolveFrontendDir('storage');

            if (! $frontendImgDir) {
                return;
            }

            $fn = basename($fullSource);
            $ext = strtolower(pathinfo($fn, PATHINFO_EXTENSION));

            // Copy sang frontend
            $dest1 = $frontendImgDir . '/' . ltrim($mediaPath, '/');
            $dest2 = $frontendStorageDir ? ($frontendStorageDir . '/' . ltrim($mediaPath, '/')) : null;

            $dests = array_filter([$dest1, $dest2]);
            foreach ($dests as $dst) {
                try {
                    @File::ensureDirectoryExists(dirname($dst), 0777);
                } catch (\Throwable) {
                    try {
                        @mkdir(dirname($dst), 0777, true);
                    } catch (\Throwable) {
                    }
                }
                @copy($fullSource, $dst);
                @chmod($dst, 0666);
            }

            // Tạo WebP nếu là PNG/JPG
            if (in_array($ext, ['png', 'jpg', 'jpeg'])) {
                $webpDest = dirname($fullSource) . '/' . pathinfo($fn, PATHINFO_FILENAME) . '.webp';
                self::convertToWebp($fullSource, $webpDest, $ext);
                if (File::exists($webpDest)) {
                    @copy($webpDest, dirname($dest1) . '/' . pathinfo($fn, PATHINFO_FILENAME) . '.webp');
                    if ($dest2) {
                        @copy($webpDest, dirname($dest2) . '/' . pathinfo($fn, PATHINFO_FILENAME) . '.webp');
                    }
                }
            }

            // Xóa cache Frontend để nhận ảnh mới + nạp lại trang cốt lõi
            // (deferred: upload media không phải chờ sleep+warm đồng bộ)
            self::purgeAndWarmCoreDeferred();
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
