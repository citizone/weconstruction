<?php

namespace Botble\RealEstate\Http\Controllers\Settings;

use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Base\Supports\Breadcrumb;
use Botble\Media\Facades\RvMedia;
use Botble\RealEstate\Forms\Settings\FrontendSettingForm;
use Botble\RealEstate\Http\Requests\Settings\FrontendSettingRequest;
use Botble\RealEstate\Services\FrontendCacheService;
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

        $res = $this->performUpdate($data);

        // Tự động xóa cache cũ trên frontend và warm-up render cache mới
        if ((bool) setting('weconstruction_auto_cache_refresh', 1)) {
            try {
                FrontendCacheService::purgeAndWarmup();
            } catch (\Throwable) {
            }
        }

        return $res;
    }

    /**
     * Nút 1: Clear cache Backend tới Frontend
     */
    public function clearCache(Request $request): BaseHttpResponse
    {
        try {
            FrontendCacheService::purgeBackendCache();
            $frontendPurged = FrontendCacheService::purgeFrontendCache();

            $msg = 'Đã xóa sạch toàn bộ Cache Backend và Frontend thành công!';
            if (! $frontendPurged) {
                $msg .= ' (Lưu ý: Không thể kết nối trực tiếp đến Frontend container, cache backend đã được làm sạch).';
            }

            return $this
                ->httpResponse()
                ->setMessage($msg);
        } catch (\Throwable $e) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage('Có lỗi khi xóa cache: ' . $e->getMessage());
        }
    }

    /**
     * Nút 2: Đồng bộ hình ảnh 2 chiều Backend ⇄ Frontend
     */
    public function syncMedia(Request $request): BaseHttpResponse
    {
        try {
            $stats = FrontendCacheService::syncImagesBidirectional();

            $msg = 'Đã đồng bộ hình ảnh 2 chiều Backend ⇄ Frontend và tối ưu WebP thành công!';
            if ($stats['converted_webp'] > 0) {
                $msg .= " (Tối ưu {$stats['converted_webp']} ảnh WebP)";
            }
            if ($stats['git_pushed']) {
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

    /**
     * Nút 3: Xóa cache cũ & Render lại Cache mới (Purge & Warm-Up)
     */
    public function purgeAndWarmup(Request $request): BaseHttpResponse
    {
        try {
            $results = FrontendCacheService::purgeAndWarmup();
            $warmedCount = count(array_filter($results, fn ($r) => ($r['code'] ?? 0) >= 200 && ($r['code'] ?? 0) < 400));

            $msg = "Đã xóa sạch cache và nạp sẵn cache mới (Warm-Up {$warmedCount} trang/API) thành công cho Frontend!";

            return $this
                ->httpResponse()
                ->setMessage($msg);
        } catch (\Throwable $e) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage('Có lỗi khi làm mới cache: ' . $e->getMessage());
        }
    }

    /**
     * Nút 4: Quy trình Trọn Gói All-in-One: Đồng bộ ảnh + Xóa Cache + Warm-Up
     */
    public function refreshAll(Request $request): BaseHttpResponse
    {
        try {
            $res = FrontendCacheService::syncAndRefreshAll();
            $sync = $res['sync'] ?? [];
            $warmed = $res['warmed_count'] ?? 0;
            $webpCount = $sync['converted_webp'] ?? 0;

            $msg = "Quy trình trọn gói hoàn tất thành công! Đã đồng bộ hình ảnh 2 chiều (tối ưu {$webpCount} ảnh WebP), xóa sạch mọi tầng cache và làm ấm sẵn {$warmed} trang/API với độ trễ 0s!";

            return $this
                ->httpResponse()
                ->setMessage($msg);
        } catch (\Throwable $e) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage('Có lỗi khi thực hiện quy trình trọn gói: ' . $e->getMessage());
        }
    }
}
