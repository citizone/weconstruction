<?php

namespace Botble\RealEstate\Http\Controllers\Settings;

use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Base\Supports\Breadcrumb;
use Botble\Page\Models\Page;
use Botble\RealEstate\Forms\Settings\FrontendSettingForm;
use Botble\RealEstate\Http\Requests\Settings\FrontendSettingRequest;
use Illuminate\Http\JsonResponse;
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

    public function pages(): JsonResponse
    {
        $pages = Page::where('status', 'published')
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'data' => $pages,
        ]);
    }

    public function update(FrontendSettingRequest $request)
    {
        $data = $request->validated();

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

            // 1. Quét và chuyển đổi các hình ảnh PNG/JPG mới sang WebP
            if (File::isDirectory($frontendImgDir)) {
                $files = File::files($frontendImgDir);
                foreach ($files as $file) {
                    $fn = $file->getFilename();
                    if (preg_match('/(-\d+x\d+|-autox\d+|-\d+xauto)/i', $fn)) {
                        continue;
                    }
                    $ext = strtolower($file->getExtension());
                    if (! in_array($ext, ['png', 'jpg', 'jpeg'])) {
                        continue;
                    }
                    if ($fn === 'logo.png') {
                        continue;
                    }
                    $webpPath = $file->getPath() . '/' . pathinfo($fn, PATHINFO_FILENAME) . '.webp';
                    if (! File::exists($webpPath) || $file->getMTime() > File::lastModified($webpPath)) {
                        $this->convertToWebp($file->getRealPath(), $webpPath, $ext);
                    }
                }

                // 2. Phân loại & đồng bộ vào backend storage
                File::ensureDirectoryExists($storagePath . '/logo');
                File::ensureDirectoryExists($storagePath . '/banners');
                File::ensureDirectoryExists($storagePath . '/about');
                File::ensureDirectoryExists($storagePath . '/services');

                foreach (File::files($frontendImgDir) as $file) {
                    $fn = $file->getFilename();
                    if (preg_match('/(-\d+x\d+|-autox\d+|-\d+xauto)/i', $fn)) {
                        continue;
                    }

                    @copy($file->getRealPath(), $storagePath . '/' . $fn);

                    if (str_starts_with($fn, 'logo.') || str_starts_with($fn, 'favicon.')) {
                        @copy($file->getRealPath(), $storagePath . '/logo/' . $fn);
                    }
                    if (str_starts_with($fn, 'bg-3.') || str_starts_with($fn, 'pg') || str_starts_with($fn, 'image-slider-1.')) {
                        @copy($file->getRealPath(), $storagePath . '/banners/' . $fn);
                    }
                    if (str_starts_with($fn, 'imae-home-1.') || str_starts_with($fn, 'image-1.') || str_starts_with($fn, 'image-2.')) {
                        @copy($file->getRealPath(), $storagePath . '/about/' . $fn);
                    }
                    if (preg_match('/^image-[3-7]\./', $fn)) {
                        @copy($file->getRealPath(), $storagePath . '/services/' . $fn);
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

            $msg = 'Đã quét tối ưu WebP, đồng bộ vào Media Gallery và chuẩn hóa cấu hình Frontend sang WebP thành công!';
            if ($gitPushed) {
                $msg .= ' (Đã tự động commit & push lên Git nhánh develop)';
            }

            return $this
                ->httpResponse()
                ->setMessage($msg);
        } catch (\Throwable $e) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage('Có lỗi khi đồng bộ: ' . $e->getMessage());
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
