<?php

namespace Botble\RealEstate\Listeners;

use Botble\Base\Events\CreatedContentEvent;
use Botble\Base\Events\DeletedContentEvent;
use Botble\Base\Events\UpdatedContentEvent;
use Botble\Base\Facades\BaseHelper;
use Botble\Media\Events\MediaFileUploaded;
use Botble\RealEstate\Services\FrontendCacheService;
use Exception;

class AutoPurgeAndWarmFrontendCacheListener
{
    /**
     * Xử lý tự động khi có hình ảnh mới hoặc nội dung mới
     */
    public function handle(object $event): void
    {
        try {
            // Kiểm tra cấu hình có bật tự động làm mới cache hay không (mặc định Bật 1)
            $autoRefresh = (bool) setting('weconstruction_auto_cache_refresh', 1);
            if (! $autoRefresh) {
                return;
            }

            // Trường hợp 1: Có file hình ảnh/media mới được tải lên trong Admin
            if ($event instanceof MediaFileUploaded) {
                $file = $event->file ?? null;
                if ($file && ! empty($file->url)) {
                    FrontendCacheService::syncUploadedMediaFile($file->url);
                }
                return;
            }

            // Trường hợp 2: Có nội dung (bài viết, dự án, bất động sản, trang...) được tạo/sửa/xóa
            if (
                $event instanceof CreatedContentEvent ||
                $event instanceof UpdatedContentEvent ||
                $event instanceof DeletedContentEvent
            ) {
                // Xóa sạch cache Frontend Nitro & API Proxy
                FrontendCacheService::purgeFrontendCache();

                // Xác định route cụ thể của đối tượng vừa thay đổi (nếu có slug)
                $routesToWarm = ['/', '/dich-vu', '/dich-vu/xay-nha-tron-goi', '/mau-nha-dep', '/du-an', '/tin-tuc', '/api-proxy/settings', '/api-proxy/menus?slug=main-menu'];
                $data = $event->data ?? null;

                if ($data && isset($data->slug)) {
                    $slug = is_string($data->slug) ? $data->slug : ($data->slug->key ?? '');
                    if ($slug) {
                        $table = method_exists($data, 'getTable') ? $data->getTable() : '';
                        if (str_contains($table, 'project')) {
                            $routesToWarm[] = '/du-an';
                            $routesToWarm[] = '/du-an/' . $slug;
                        } elseif (str_contains($table, 'properties')) {
                            $routesToWarm[] = '/mau-nha-dep';
                            $routesToWarm[] = '/mau-nha-dep/' . $slug;
                        } elseif (str_contains($table, 'post') || str_contains($table, 'blog')) {
                            $routesToWarm[] = '/tin-tuc';
                            $routesToWarm[] = '/tin-tuc/' . $slug;
                        }
                    }
                }

                // Chờ Nginx nhận version cache mới rồi render trước cache
                sleep(6);
                FrontendCacheService::warmupFrontendCache($routesToWarm);
            }
        } catch (Exception $e) {
            BaseHelper::logError($e);
        }
    }
}
