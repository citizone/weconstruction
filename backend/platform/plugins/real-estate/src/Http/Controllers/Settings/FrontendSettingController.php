<?php

namespace Botble\RealEstate\Http\Controllers\Settings;

use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Base\Supports\Breadcrumb;
use Botble\Media\Facades\RvMedia;
use Botble\RealEstate\Forms\Settings\FrontendSettingForm;
use Botble\RealEstate\Http\Requests\Settings\FrontendSettingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

class FrontendSettingController extends BaseSettingController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/real-estate::real-estate.frontend_settings'));
    }

    public function edit()
    {
        $this->pageTitle(trans('plugins/real-estate::real-estate.frontend_settings'));

        return FrontendSettingForm::create()->renderForm();
    }

    public function update(FrontendSettingRequest $request)
    {
        $data = $request->validated();

        if ($request->filled('weconstruction_hero_video_media_path')) {
            $data['weconstruction_hero_video_url'] = RvMedia::url($request->input('weconstruction_hero_video_media_path'));
        }

        if ($request->has('metrics') && is_array($request->input('metrics'))) {
            $metrics = [];
            foreach ($request->input('metrics') as $item) {
                $val = trim((string) ($item['value'] ?? ''));
                $lbl = trim((string) ($item['label'] ?? ''));
                if ($val !== '' || $lbl !== '') {
                    $metrics[] = [
                        'value' => $val,
                        'label' => $lbl,
                    ];
                }
            }
            $data['weconstruction_metrics_json'] = json_encode(
                $metrics,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        }

        unset($data['metrics']);

        return $this->performUpdate($data);
    }

    public function syncMedia(Request $request): BaseHttpResponse
    {
        try {
            $frontendImgDir = base_path('../frontend/public/images');
            $storagePath = storage_path('app/public');

            // 1. Quét đệ quy và chuyển đổi tất cả hình ảnh PNG/JPG mới sang WebP
            if (File::isDirectory($frontendImgDir)) {
                $allFiles = File::allFiles($frontendImgDir);
                foreach ($allFiles as $file) {
                    $fn = $file->getFilename();
                    if (preg_match('/(-\d+x\d+|-autox\d+|-\d+xauto)/i', $fn)) {
                        continue;
                    }
                    $ext = strtolower($file->getExtension());
                    if (! in_array($ext, ['png', 'jpg', 'jpeg'])) {
                        continue;
                    }
                    $webpPath = $file->getPath() . '/' . pathinfo($fn, PATHINFO_FILENAME) . '.webp';
                    if (! File::exists($webpPath) || $file->getMTime() > File::lastModified($webpPath)) {
                        $this->convertToWebp($file->getRealPath(), $webpPath, $ext);
                    }
                }

                // 2. Phân loại & đồng bộ vào backend storage
                $targetDirs = [
                    $storagePath,
                    $storagePath . '/logo',
                    $storagePath . '/banners',
                    $storagePath . '/about',
                    $storagePath . '/services',
                    $storagePath . '/mau-nha',
                    $storagePath . '/icons',
                    $storagePath . '/qr-zl',
                    $storagePath . '/projects',
                    $storagePath . '/properties',
                ];
                foreach ($targetDirs as $td) {
                    File::ensureDirectoryExists($td, 0777);
                    @chmod($td, 0777);
                }

                $safeCopy = function (string $src, string $dst): void {
                    try {
                        if (File::exists($dst) && ! is_writable($dst)) {
                            @chmod($dst, 0666);
                        }
                        @copy($src, $dst);
                        @chmod($dst, 0666);
                    } catch (\Throwable) {
                    }
                };

                foreach ($allFiles as $file) {
                    $fn = $file->getFilename();
                    if (preg_match('/(-\d+x\d+|-autox\d+|-\d+xauto)/i', $fn)) {
                        continue;
                    }

                    $realPath = $file->getRealPath();
                    $relPath = str_replace('\\', '/', substr($realPath, strlen(realpath($frontendImgDir)) + 1));

                    // Lưu vào storage root
                    $safeCopy($realPath, $storagePath . '/' . $fn);

                    // Phân loại vào subfolder tương ứng
                    if (str_starts_with($relPath, 'mau-nha-detail/')) {
                        $safeCopy($realPath, $storagePath . '/mau-nha/' . $fn);
                    } elseif (str_starts_with($relPath, 'icons/')) {
                        $safeCopy($realPath, $storagePath . '/icons/' . $fn);
                    } elseif (str_starts_with($relPath, 'qr-zl/')) {
                        $safeCopy($realPath, $storagePath . '/qr-zl/' . $fn);
                    }

                    if (str_starts_with($fn, 'logo.') || str_starts_with($fn, 'favicon.')) {
                        $safeCopy($realPath, $storagePath . '/logo/' . $fn);
                    }
                    if (str_starts_with($fn, 'bg-3.') || str_starts_with($fn, 'pg') || str_starts_with($fn, 'image-slider-1.')) {
                        $safeCopy($realPath, $storagePath . '/banners/' . $fn);
                    }
                    if (str_starts_with($fn, 'imae-home-1.') || str_starts_with($fn, 'image-1.') || str_starts_with($fn, 'image-2.')) {
                        $safeCopy($realPath, $storagePath . '/about/' . $fn);
                    }
                    if (preg_match('/^image-[3-7]\./', $fn)) {
                        $safeCopy($realPath, $storagePath . '/services/' . $fn);
                    }
                }
            }

            // Dọn dẹp file thumbnail rác đa tầng trên đĩa nếu có
            if (File::isDirectory($storagePath)) {
                foreach (File::allFiles($storagePath) as $storageFile) {
                    if (preg_match('/(-\d+x\d+){2,}/i', $storageFile->getFilename())) {
                        @File::delete($storageFile->getRealPath());
                    }
                }
            }

            // 3. Chạy lệnh Artisan đồng bộ media và cập nhật CSDL settings
            Artisan::call('cms:real-estate:sync-media');
            Artisan::call('optimize:clear');

            // 4. Tự động commit và đẩy lên Git develop nếu có repo
            $gitPushed = false;
            try {
                $repoDir = base_path('..');
                if (File::isDirectory($repoDir . '/.git')) {
                    // Loại bỏ bất kỳ file thumbnail nào khỏi git cache
                    shell_exec("cd {$repoDir} && git rm --cached -r backend/storage/app/public/*-*x*.* 2>/dev/null || true");
                    $status = shell_exec("cd {$repoDir} && git status -s 2>&1");
                    if ($status && trim((string) $status) !== '') {
                        shell_exec("cd {$repoDir} && git add .gitignore frontend/public/images backend/storage/app/public backend/platform/plugins/real-estate frontend/app 2>&1");
                        shell_exec("cd {$repoDir} && git commit -m \"chore(media): auto convert webp and sync media to backend\" 2>&1");
                        shell_exec("cd {$repoDir} && git push origin develop 2>&1");
                        $gitPushed = true;
                    }
                }
            } catch (\Throwable) {
            }

            $msg = trans('plugins/real-estate::real-estate.sync_media.success');
            if ($gitPushed) {
                $msg .= trans('plugins/real-estate::real-estate.sync_media.git_pushed');
            }

            return $this
                ->httpResponse()
                ->setMessage($msg);
        } catch (\Throwable $e) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/real-estate::real-estate.sync_media.error_prefix') . $e->getMessage());
        }
    }

    protected function convertToWebp(string $source, string $destination, string $ext): bool
    {
        if (function_exists('imagewebp')) {
            $im = $ext === 'png' ? @imagecreatefrompng($source) : @imagecreatefromjpeg($source);
            if ($im) {
                imagepalettetotruecolor($im);
                imagealphablending($im, true);
                imagesavealpha($im, true);
                imagewebp($im, $destination, 82);
                imagedestroy($im);

                return true;
            }
        }

        $escapedSrc = escapeshellarg($source);
        $escapedDst = escapeshellarg($destination);
        exec("cwebp -q 82 {$escapedSrc} -o {$escapedDst} 2>&1", $out, $ret);

        return $ret === 0;
    }
}
