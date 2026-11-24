<?php

namespace App\Http\Controllers\Api;

use Botble\Contact\Models\Contact;
use Botble\Menu\Models\Menu;
use Botble\Page\Models\Page;
use Botble\RealEstate\Models\Consult;
use Botble\SimpleSlider\Models\SimpleSlider;
use Botble\Testimonial\Models\Testimonial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ContentApiController extends BaseApiController
{
    /**
     * Get published pages
     */
    public function getPages(): JsonResponse
    {
        $pages = Page::where('status', 'published')
            ->with(['slugable'])
            ->get();

        if (class_exists(\Botble\RealEstate\Models\FrontendPage::class)) {
            $cmsPages = \Botble\RealEstate\Models\FrontendPage::query()
                ->where('status', 'published')
                ->get()
                ->map(fn ($cp) => [
                    'id' => $cp->id,
                    'name' => $cp->name,
                    'slug' => $cp->slug,
                    'is_cms_frontend' => true,
                    'description' => $cp->seo['description'] ?? '',
                ]);

            return $this->respondSuccess([
                'pages' => $pages,
                'frontend_pages' => $cmsPages,
            ], 'Pages retrieved successfully');
        }

        return $this->respondSuccess($pages, 'Pages retrieved successfully');
    }

    /**
     * Get single page by slug or ID
     */
    public function getPage(string $slugOrId): JsonResponse
    {
        $page = Page::where('status', 'published')
            ->when(is_numeric($slugOrId), function ($q) use ($slugOrId) {
                $q->where('id', $slugOrId);
            }, function ($q) use ($slugOrId) {
                $q->whereHas('slugable', function ($sub) use ($slugOrId) {
                    $sub->where('key', $slugOrId);
                });
            })
            ->first();

        if (! $page) {
            if (class_exists(\Botble\RealEstate\Models\FrontendPage::class)) {
                $cmsPage = \Botble\RealEstate\Models\FrontendPage::query()
                    ->where('slug', $slugOrId)
                    ->where('status', 'published')
                    ->with(['sections' => fn ($q) => $q->where('status', 'published')->orderBy('sort_order')])
                    ->first();

                if ($cmsPage) {
                    $data = class_exists(\Botble\RealEstate\Supports\FrontendPageHelper::class)
                        ? \Botble\RealEstate\Supports\FrontendPageHelper::formatPageForApi($cmsPage)
                        : $cmsPage->toArray();

                    return $this->respondSuccess($data, 'Frontend page details retrieved successfully');
                }
            }

            return $this->respondNotFound('Page not found');
        }

        return $this->respondSuccess($page, 'Page details retrieved successfully');
    }

    /**
     * Get menus or specific menu by slug
     */
    public function getMenus(Request $request): JsonResponse
    {
        try {
            $slug = $request->input('slug', 'main-menu');
            $menu = Menu::where('slug', $slug)
                ->with(['menuNodes' => function ($q) {
                    $q->orderBy('position');
                }])
                ->first();

            if (! $menu) {
                $allMenus = Menu::with(['menuNodes' => function ($q) {
                    $q->orderBy('position');
                }])->get();
                return $this->respondSuccess($allMenus, 'Menus retrieved successfully');
            }

            return $this->respondSuccess($menu, 'Menu retrieved successfully');
        } catch (\Throwable $e) {
            return $this->respondSuccess([], 'Menus retrieved (fallback)');
        }
    }

    /**
     * Get active sliders
     */
    public function getSliders(): JsonResponse
    {
        try {
            $sliders = SimpleSlider::where('status', 'published')
                ->with(['sliderItems' => function ($q) {
                    $q->orderBy('order');
                }])
                ->get();

            return $this->respondSuccess($sliders, 'Sliders retrieved successfully');
        } catch (\Throwable $e) {
            return $this->respondSuccess([], 'Sliders retrieved (fallback)');
        }
    }

    /**
     * Get testimonials
     */
    public function getTestimonials(): JsonResponse
    {
        try {
            $testimonials = Testimonial::where('status', 'published')
                ->latest('id')
                ->get();

            return $this->respondSuccess($testimonials, 'Testimonials retrieved successfully');
        } catch (\Throwable $e) {
            return $this->respondSuccess([], 'Testimonials retrieved (fallback)');
        }
    }

    /**
     * Get site settings & public contact info for Frontend
     */
    public function getSettings(): JsonResponse
    {
        try {
            if (class_exists(\Botble\RealEstate\Http\Controllers\API\SettingController::class)) {
                $settingController = app(\Botble\RealEstate\Http\Controllers\API\SettingController::class);
                return $settingController->index();
            }

            $frontendLogo = setting('weconstruction_logo', setting('frontend_logo'));
            $frontendLogoDark = setting('weconstruction_logo_dark', setting('frontend_logo_dark'));
            $frontendFavicon = setting('weconstruction_favicon', setting('frontend_favicon'));
            $heroImage = setting('weconstruction_hero_banner_image', setting('hero_banner_image'));

            $defaultNav = [
                ['label' => 'Giới thiệu', 'pageHref' => '/gioi-thieu'],
                ['label' => 'Dịch vụ', 'pageHref' => '/dich-vu'],
                ['label' => 'Sản phẩm', 'pageHref' => '/danh-muc-san-pham'],
                ['label' => 'Báo giá', 'pageHref' => '/bao-gia'],
                ['label' => 'Bài viết', 'pageHref' => '/tin-tuc'],
                ['label' => 'Liên hệ', 'pageHref' => '/lien-he'],
            ];

            $defaultExplore = [
                ['label' => 'Giới thiệu', 'url' => '/gioi-thieu'],
                ['label' => 'Dịch vụ', 'url' => '/dich-vu'],
                ['label' => 'Dự án', 'url' => '/du-an'],
                ['label' => 'Sản phẩm', 'url' => '/danh-muc-san-pham'],
                ['label' => 'Bài viết', 'url' => '/tin-tuc'],
                ['label' => 'Liên hệ', 'url' => '/lien-he'],
            ];

            $defaultServices = [
                ['label' => 'Báo giá', 'url' => '/bao-gia'],
                ['label' => 'Quy trình', 'url' => '/process'],
                ['label' => 'Nhận tư vấn', 'url' => '/lien-he#consultation-form'],
            ];

            $defaultMetrics = [
                ['value' => '17+', 'label' => 'NĂM KINH NGHIỆM (TỪ 2007)'],
                ['value' => '99 TỶ', 'label' => 'VỐN ĐIỀU LỆ'],
                ['value' => '0305361561', 'label' => 'MST / GPKD TP.HCM'],
                ['value' => '100%', 'label' => 'MINH BẠCH PHÁP LÝ'],
            ];

            $headerNav = json_decode((string) setting('weconstruction_header_nav_json', setting('header_nav_json')), true);
            $exploreLinks = json_decode((string) setting('weconstruction_footer_explore_links_json', setting('footer_explore_json')), true);
            $servicesLinks = json_decode((string) setting('weconstruction_footer_services_links_json', setting('footer_services_json')), true);
            $metrics = json_decode((string) setting('weconstruction_metrics_json', setting('metrics_json')), true);
            $serviceHighlights = json_decode((string) setting('weconstruction_service_highlights_json'), true);
            $processSteps = json_decode((string) setting('weconstruction_process_steps_json'), true);
            $homeValues = json_decode((string) setting('weconstruction_home_values_json'), true);

            $settings = [
                // Contact & Social info
                'hotline'                  => setting('weconstruction_hotline', setting('hotline', '0961616150')),
                'phone_secondary'          => setting('weconstruction_phone_secondary', setting('phone_secondary', '0961616150')),
                'contact_email'            => setting('weconstruction_contact_email', setting('contact_email', 'cskh@wecons.vn')),
                'email_support'            => setting('weconstruction_email_support', setting('email_support', 'cskh@wecons.vn')),
                'address'                  => setting('weconstruction_address', setting('address', '148-C Cống Quỳnh, Phường Cầu Ông Lãnh, TP. Hồ Chí Minh')),
                'working_hours'            => setting('weconstruction_working_hours', setting('working_hours', 'Thứ 2 - Thứ 7: 8:00 - 17:30')),
                'map_iframe'               => setting('weconstruction_map_iframe', setting('map_iframe', 'https://maps.google.com/maps?q=148-B%20Cong%20Quynh%2C%20Ho%20Chi%20Minh%20City&t=&z=15&ie=UTF8&iwloc=&output=embed')),
                'social_zalo'              => setting('weconstruction_social_zalo', setting('social_zalo', 'https://zalo.me/0961616150')),
                'social_facebook'          => setting('weconstruction_social_facebook', setting('social_facebook', 'https://www.facebook.com/')),
                'social_tiktok'            => setting('weconstruction_social_tiktok', setting('social_tiktok', 'https://www.tiktok.com/')),
                'social_youtube'           => setting('weconstruction_social_youtube', setting('social_youtube', '')),

                // Logos & Branding
                'logo'                     => $frontendLogo ? (str_starts_with($frontendLogo, 'http') ? $frontendLogo : (function_exists('rv_media_url') ? rv_media_url($frontendLogo) : $frontendLogo)) : '/images/logo.png',
                'logo_dark'                => $frontendLogoDark ? (str_starts_with($frontendLogoDark, 'http') ? $frontendLogoDark : (function_exists('rv_media_url') ? rv_media_url($frontendLogoDark) : $frontendLogoDark)) : '/images/logo.png',
                'favicon'                  => $frontendFavicon ? (str_starts_with($frontendFavicon, 'http') ? $frontendFavicon : (function_exists('rv_media_url') ? rv_media_url($frontendFavicon) : $frontendFavicon)) : '/favicon.ico',

                // Header & Menu
                'header_cta_text'          => setting('weconstruction_header_cta_text', setting('header_cta_text', 'Nhận tư vấn')),
                'header_cta_link'          => setting('weconstruction_header_cta_link', setting('header_cta_link', '/lien-he#consultation-form')),
                'header_nav'               => is_array($headerNav) && ! empty($headerNav) ? $headerNav : $defaultNav,

                // Footer
                'footer_company_name'      => setting('weconstruction_footer_company_name', setting('footer_company_name', 'CÔNG TY CỔ PHẦN XÂY DỰNG WECONS')),
                'footer_tax_id'            => setting('weconstruction_footer_tax_id', setting('footer_tax_id', '0305361561')),
                'footer_about_text'        => setting('weconstruction_footer_about_text', setting('footer_about_text', 'WECONS - Đơn vị thiết kế & thi công xây dựng chuyên nghiệp. Minh bạch pháp lý, chất lượng bền vững.')),
                'footer_copyright'         => setting('weconstruction_footer_copyright', setting('footer_copyright', '© ' . date('Y') . ' WECONS JSC. Tất cả quyền được bảo lưu.')),
                'footer_explore_links'     => is_array($exploreLinks) && ! empty($exploreLinks) ? $exploreLinks : $defaultExplore,
                'footer_services_links'    => is_array($servicesLinks) && ! empty($servicesLinks) ? $servicesLinks : $defaultServices,

                // Text & Homepage Content
                'site_title'               => setting('weconstruction_site_title', setting('frontend_site_title', setting('site_title', 'WECONS - Thiết kế & Thi công xây dựng uy tín'))),
                'site_description'         => setting('weconstruction_site_description', setting('frontend_site_description', setting('site_description', 'Chuyên gia thiết kế & thi công xây dựng trọn gói'))),
                'hero_title'               => setting('weconstruction_hero_title', setting('hero_title', 'Kiến tạo không gian sống - Vững bền cùng thời gian')),
                'hero_subtitle'            => setting('weconstruction_hero_subtitle', setting('hero_subtitle', 'Đồng hành xuyên suốt từ hồ sơ thiết kế đến hoàn thiện, giúp gia chủ an tâm trong từng quyết định.')),
                'hero_banner_image'        => $heroImage ? (str_starts_with($heroImage, 'http') ? $heroImage : (function_exists('rv_media_url') ? rv_media_url($heroImage) : $heroImage)) : null,
                'hero_video_url'           => setting('weconstruction_hero_video_url', 'https://pub-2e90956b68ba42d8816c2794eb84e1b8.r2.dev/wecons-intro.mp4'),
                'metrics'                  => is_array($metrics) && ! empty($metrics) ? $metrics : $defaultMetrics,
                'service_highlights'       => is_array($serviceHighlights) ? $serviceHighlights : null,
                'process_steps'            => is_array($processSteps) ? $processSteps : null,
                'home_values'              => is_array($homeValues) ? $homeValues : null,
                'featured_project_slugs'   => array_filter(array_map('trim', explode(',', (string) setting('featured_project_slugs', 'modern-villa,contemporary-townhouse,resort-villa')))),
                'featured_post_slugs'      => array_filter(array_map('trim', explode(',', (string) setting('featured_post_slugs', '')))),
                'general_settings'         => class_exists(\Botble\RealEstate\Models\WeconstructionGeneralSetting::class) ? \Botble\RealEstate\Models\WeconstructionGeneralSetting::getSettings() : [],
                'ahrefs_analytics_key'     => class_exists(\Botble\RealEstate\Models\WeconstructionGeneralSetting::class) ? (\Botble\RealEstate\Models\WeconstructionGeneralSetting::getSettings()['ahrefs_analytics_key'] ?? '1inyAPLurw5U9kqE9BIvuQ') : '1inyAPLurw5U9kqE9BIvuQ',
                'ahrefs_analytics_enabled' => class_exists(\Botble\RealEstate\Models\WeconstructionGeneralSetting::class) ? (bool) (\Botble\RealEstate\Models\WeconstructionGeneralSetting::getSettings()['ahrefs_analytics_enabled'] ?? true) : true,
                'ahrefs_analytics_src'     => class_exists(\Botble\RealEstate\Models\WeconstructionGeneralSetting::class) ? (\Botble\RealEstate\Models\WeconstructionGeneralSetting::getSettings()['ahrefs_analytics_src'] ?? 'https://analytics.ahrefs.com/analytics.js') : 'https://analytics.ahrefs.com/analytics.js',
                'ahrefs_custom_script'     => class_exists(\Botble\RealEstate\Models\WeconstructionGeneralSetting::class) ? (\Botble\RealEstate\Models\WeconstructionGeneralSetting::getSettings()['ahrefs_custom_script'] ?? '<script src="https://analytics.ahrefs.com/analytics.js" data-key="1inyAPLurw5U9kqE9BIvuQ" async></script>') : '<script src="https://analytics.ahrefs.com/analytics.js" data-key="1inyAPLurw5U9kqE9BIvuQ" async></script>',
            ];

            return $this->respondSuccess($settings, 'Settings retrieved successfully');
        } catch (\Throwable $e) {
            return $this->respondSuccess([
                'hotline' => '0961616150',
                'phone_secondary' => '0961616150',
                'contact_email' => 'cskh@wecons.vn',
                'email_support' => 'cskh@wecons.vn',
                'address' => '148-C Cống Quỳnh, Phường Cầu Ông Lãnh, TP. Hồ Chí Minh',
                'site_title' => 'WECONS - Thiết kế & Thi công xây dựng uy tín',
                'site_description' => 'Chuyên gia thiết kế & thi công xây dựng trọn gói',
                'logo' => '/images/logo.png',
                'favicon' => '/favicon.ico',
            ], 'Settings fallback');
        }
    }


    /**
     * Submit general contact inquiry form
     */
    public function submitContact(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'    => 'required|string|max:120',
            'email'   => 'required|email|max:120',
            'phone'   => 'nullable|string|max:20',
            'subject' => 'nullable|string|max:255',
            'content' => 'required|string|max:2000',
        ]);

        if ($validator->fails()) {
            return $this->respondError('Validation error', $validator->errors(), 422);
        }

        $contact = Contact::create([
            'name'    => $request->input('name'),
            'email'   => $request->input('email'),
            'phone'   => $request->input('phone'),
            'subject' => $request->input('subject', 'Yêu cầu tư vấn xây dựng'),
            'content' => $request->input('content'),
            'status'  => 'unread',
        ]);

        return $this->respondSuccess($contact, 'Your message has been sent successfully. We will contact you soon.', [], 201);
    }

    /**
     * Submit real estate / project consultation request
     */
    public function submitConsult(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:120',
            'email'       => 'nullable|email|max:120',
            'phone'       => 'required|string|max:20',
            'content'     => 'nullable|string|max:2000',
            'property_id' => 'nullable|integer',
            'project_id'  => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return $this->respondError('Validation error', $validator->errors(), 422);
        }

        $consult = Consult::create([
            'name'        => $request->input('name'),
            'email'       => $request->input('email'),
            'phone'       => $request->input('phone'),
            'content'     => $request->input('content', 'Tôi muốn nhận tư vấn về công trình này.'),
            'property_id' => $request->input('property_id'),
            'project_id'  => $request->input('project_id'),
            'status'      => 'unread',
        ]);

        return $this->respondSuccess($consult, 'Consultation request submitted successfully.', [], 201);
    }
}
