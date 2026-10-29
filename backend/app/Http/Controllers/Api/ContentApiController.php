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
            return $this->respondNotFound('Page not found');
        }

        return $this->respondSuccess($page, 'Page details retrieved successfully');
    }

    /**
     * Get menus or specific menu by slug
     */
    public function getMenus(Request $request): JsonResponse
    {
        $slug = $request->input('slug', 'main-menu');
        $menu = Menu::where('slug', $slug)
            ->with(['menuNodes' => function ($q) {
                $q->orderBy('order');
            }])
            ->first();

        if (! $menu) {
            $allMenus = Menu::with('menuNodes')->get();
            return $this->respondSuccess($allMenus, 'Menus retrieved successfully');
        }

        return $this->respondSuccess($menu, 'Menu retrieved successfully');
    }

    /**
     * Get active sliders
     */
    public function getSliders(): JsonResponse
    {
        $sliders = SimpleSlider::where('status', 'published')
            ->with(['sliderItems' => function ($q) {
                $q->orderBy('order');
            }])
            ->get();

        return $this->respondSuccess($sliders, 'Sliders retrieved successfully');
    }

    /**
     * Get testimonials
     */
    public function getTestimonials(): JsonResponse
    {
        $testimonials = Testimonial::where('status', 'published')
            ->latest('id')
            ->get();

        return $this->respondSuccess($testimonials, 'Testimonials retrieved successfully');
    }

    /**
     * Get site settings & public contact info for Frontend
     */
    public function getSettings(Request $request): JsonResponse
    {
        $pageId = $request->query('page_id');

        if ($pageId !== null && (! is_scalar($pageId) || ! ctype_digit((string) $pageId) || (int) $pageId < 1)) {
            return $this->respondError('The page_id must be a positive integer.', null, 422);
        }

        if ($pageId !== null) {
            $pageId = (string) (int) $pageId;
        }

        $page = null;
        if ($pageId !== null) {
            $page = Page::where('status', 'published')->find((int) $pageId);

            if (! $page) {
                return $this->respondNotFound('Page not found');
            }
        }

        $frontendLogo = setting('frontend_logo');
        $frontendLogoDark = setting('frontend_logo_dark');
        $frontendFavicon = setting('frontend_favicon');
        $heroImage = setting('hero_banner_image');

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

        $headerNav = json_decode((string) setting('header_nav_json'), true);
        $exploreLinks = json_decode((string) setting('footer_explore_json'), true);
        $servicesLinks = json_decode((string) setting('footer_services_json'), true);
        $metrics = json_decode((string) setting('metrics_json'), true);

        $defaultHomeValues = [
            ['title' => 'Tư Vấn Tận Tâm', 'subtitle' => 'Lắng Nghe Mọi Mong Muốn', 'description' => 'Chúng tôi dành thời gian thấu hiểu phong cách sống và nhu cầu thực tế của từng gia chủ.'],
            ['title' => 'Thiết Kế Đột Phá', 'subtitle' => 'Tối Ưu Hóa Không Gian', 'description' => 'Mỗi bản vẽ là sự kết hợp hài hòa giữa thẩm mỹ tinh tế và công năng sử dụng.'],
            ['title' => 'Thi Công Chuẩn Mực', 'subtitle' => 'Cam Kết Tiến Độ & Chất Lượng', 'description' => 'Quy trình kiểm soát chất lượng nghiêm ngặt, sử dụng vật liệu chính hãng.'],
        ];
        $storedHomeValues = json_decode((string) setting('weconstruction_home_values_json'), true);

        if (is_array($storedHomeValues) && (array_key_exists('default', $storedHomeValues) || array_key_exists('pages', $storedHomeValues))) {
            $defaultHomeValues = is_array($storedHomeValues['default'] ?? null)
                ? $storedHomeValues['default']
                : $defaultHomeValues;
            $pageHomeValues = is_array($storedHomeValues['pages'] ?? null)
                ? $storedHomeValues['pages']
                : [];
        } else {
            // Existing installations store the original shared list as a top-level array.
            $defaultHomeValues = is_array($storedHomeValues) && array_is_list($storedHomeValues)
                ? $storedHomeValues
                : $defaultHomeValues;
            $pageHomeValues = [];
        }

        $settings = [
            // Contact & Social info
            'hotline'                  => setting('hotline', '+84 353 34 93 92'),
            'phone_secondary'          => setting('phone_secondary', '0903006985'),
            'contact_email'            => setting('contact_email', setting('email_support', 'chanh.pth76@gmail.com')),
            'email_support'            => setting('contact_email', setting('email_support', 'chanh.pth76@gmail.com')),
            'address'                  => setting('address', '148-B Cống Quỳnh, Phường Phạm Ngũ Lão, Quận 1, TP. Hồ Chí Minh'),
            'working_hours'            => setting('working_hours', 'Thứ 2 - Thứ 7: 8:00 - 17:30'),
            'map_iframe'               => setting('map_iframe', 'https://maps.google.com/maps?q=148-B%20Cong%20Quynh%2C%20Ho%20Chi%20Minh%20City&t=&z=15&ie=UTF8&iwloc=&output=embed'),
            'social_zalo'              => setting('social_zalo', 'https://zalo.me/0903006985'),
            'social_facebook'          => setting('social_facebook', 'https://www.facebook.com/'),
            'social_tiktok'            => setting('social_tiktok', 'https://www.tiktok.com/'),
            'social_youtube'           => setting('social_youtube', ''),

            // Logos & Branding
            'logo'                     => $frontendLogo ? (str_starts_with($frontendLogo, 'http') ? $frontendLogo : (function_exists('rv_media_url') ? rv_media_url($frontendLogo) : $frontendLogo)) : '/images/logo.png',
            'logo_dark'                => $frontendLogoDark ? (str_starts_with($frontendLogoDark, 'http') ? $frontendLogoDark : (function_exists('rv_media_url') ? rv_media_url($frontendLogoDark) : $frontendLogoDark)) : '/images/logo.png',
            'favicon'                  => $frontendFavicon ? (str_starts_with($frontendFavicon, 'http') ? $frontendFavicon : (function_exists('rv_media_url') ? rv_media_url($frontendFavicon) : $frontendFavicon)) : '/favicon.ico',

            // Header & Menu
            'header_cta_text'          => setting('header_cta_text', 'Nhận tư vấn'),
            'header_cta_link'          => setting('header_cta_link', '/lien-he#consultation-form'),
            'header_nav'               => is_array($headerNav) && ! empty($headerNav) ? $headerNav : $defaultNav,

            // Footer
            'footer_company_name'      => setting('footer_company_name', 'CÔNG TY CỔ PHẦN XÂY DỰNG WECONS'),
            'footer_tax_id'            => setting('footer_tax_id', '0305361561'),
            'footer_about_text'        => setting('footer_about_text', 'WECONS - Đơn vị thiết kế & thi công xây dựng chuyên nghiệp. Minh bạch pháp lý, chất lượng bền vững.'),
            'footer_copyright'         => setting('footer_copyright', '© ' . date('Y') . ' WECONS JSC. Tất cả quyền được bảo lưu.'),
            'footer_explore_links'     => is_array($exploreLinks) && ! empty($exploreLinks) ? $exploreLinks : $defaultExplore,
            'footer_services_links'    => is_array($servicesLinks) && ! empty($servicesLinks) ? $servicesLinks : $defaultServices,

            // Text & Homepage Content
            'site_title'               => setting('frontend_site_title', setting('site_title', 'WECONS - Thiết kế & Thi công xây dựng uy tín')),
            'site_description'         => setting('frontend_site_description', setting('site_description', 'Chuyên gia thiết kế & thi công xây dựng trọn gói')),
            'hero_title'               => setting('hero_title', 'Kiến tạo không gian sống - Vững bền cùng thời gian'),
            'hero_subtitle'            => setting('hero_subtitle', 'Đồng hành xuyên suốt từ hồ sơ thiết kế đến hoàn thiện, giúp gia chủ an tâm trong từng quyết định.'),
            'hero_banner_image'        => $heroImage ? (str_starts_with($heroImage, 'http') ? $heroImage : (function_exists('rv_media_url') ? rv_media_url($heroImage) : $heroImage)) : null,
            'metrics'                  => is_array($metrics) && ! empty($metrics) ? $metrics : $defaultMetrics,
            'featured_project_slugs'   => array_filter(array_map('trim', explode(',', (string) setting('featured_project_slugs', 'modern-villa,contemporary-townhouse,resort-villa')))),
            'featured_post_slugs'      => array_filter(array_map('trim', explode(',', (string) setting('featured_post_slugs', '')))),
            'home_values'              => $pageId === null
                ? $defaultHomeValues
                : (is_array($pageHomeValues[(string) $pageId] ?? null) ? $pageHomeValues[(string) $pageId] : []),
        ];

        if ($pageId !== null) {
            $settings['page_id'] = (int) $pageId;
        }

        return $this->respondSuccess($settings, 'Settings retrieved successfully');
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
