<?php

namespace Botble\RealEstate\Http\Controllers\Settings;

use Botble\Base\Supports\Breadcrumb;
use Botble\RealEstate\Services\FrontendCacheService;
use Botble\Setting\Http\Controllers\SettingController;

abstract class BaseSettingController extends SettingController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/real-estate::real-estate.name'));
    }

    /**
     * Xóa cache API proxy phía frontend sau khi lưu settings.
     *
     * Proxy Nuxt (frontend/server/routes/api-proxy) cache GET 5 phút, nên
     * settings vừa lưu (vd cta_note của báo giá) sẽ chậm hiện trên web nếu
     * không purge. Tôn trọng công tắc "Tự động xóa cache & làm ấm Frontend"
     * (weconstruction_auto_cache_refresh, mặc định bật) như
     * FrontendSettingController và AutoPurgeAndWarmFrontendCacheListener.
     * Purge lỗi không được làm hỏng việc lưu settings.
     */
    protected function purgeFrontendCacheAfterSettingsSave(): void
    {
        if (! (bool) setting('weconstruction_auto_cache_refresh', 1)) {
            return;
        }

        try {
            FrontendCacheService::purgeAndWarmCoreDeferred();
        } catch (\Throwable) {
        }
    }
}
