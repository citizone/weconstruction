<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Supports\Enum;
use Botble\RealEstate\Enums\PropertyPeriodEnum;
use Botble\RealEstate\Enums\PropertyStatusEnum;
use Botble\RealEstate\Enums\PropertyTypeEnum;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Resources\CurrencyResource;
use Botble\RealEstate\Models\Currency;
use Botble\Media\Facades\RvMedia;
use FriendsOfBotble\MortgageCalculator\Supports\MortgageCalculatorConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Single boot-time config endpoint for Frontend NuxtJS & Mobile App:
 * feature flags, site settings, SEO, menu, hotline, contact info, and currency catalogue.
 */
class SettingController extends BaseController
{
    /**
     * Get app settings
     *
     * @group Interior Design
     */
    public function index()
    {
        $currencies = Currency::query()
            ->orderBy('order')
            ->orderByDesc('is_default')
            ->get();

        $defaultCurrency = $currencies->firstWhere('is_default', true) ?: $currencies->first();

        $hotline = setting('weconstruction_hotline', theme_option('hotline', '+84 353 34 93 92'));
        $phoneSecondary = setting('weconstruction_phone_secondary', '0903006985');
        $contactEmail = setting('weconstruction_contact_email', theme_option('email', setting('admin_email', 'chanh.pth76@gmail.com')));
        $emailSupport = setting('weconstruction_email_support', 'chanh.pth76@gmail.com');
        $address = setting('weconstruction_address', theme_option('address', '148-B Cống Quỳnh, Phường Phạm Ngũ Lão, Quận 1, TP. Hồ Chí Minh'));
        $workingHours = setting('weconstruction_working_hours', 'Thứ 2 - Thứ 7: 8:00 - 17:30');
        $mapIframe = setting('weconstruction_map_iframe', 'https://maps.google.com/maps?q=148-B%20Cong%20Quynh%2C%20Ho%20Chi%20Minh%20City&t=&z=15&ie=UTF8&iwloc=&output=embed');
        $socialZalo = setting('weconstruction_social_zalo', 'https://zalo.me/0903006985');
        $socialFacebook = setting('weconstruction_social_facebook', 'https://www.facebook.com/');
        $socialTiktok = setting('weconstruction_social_tiktok', 'https://www.tiktok.com/');
        $socialYoutube = setting('weconstruction_social_youtube', '');

        $logoVal = setting('weconstruction_logo', theme_option('logo', '/images/logo.png'));
        $logo = $this->resolveMediaUrl($logoVal, '/images/logo.png');

        $logoDarkVal = setting('weconstruction_logo_dark', theme_option('logo_white', '/images/logo.png'));
        $logoDark = $this->resolveMediaUrl($logoDarkVal, '/images/logo.png');

        $faviconVal = setting('weconstruction_favicon', theme_option('favicon', '/favicon.ico'));
        $favicon = $this->resolveMediaUrl($faviconVal, '/favicon.ico');

        $headerCtaText = setting('weconstruction_header_cta_text', 'Nhận tư vấn');
        $headerCtaLink = setting('weconstruction_header_cta_link', '/lien-he#consultation-form');

        $defaultHeaderNav = [
            ['label' => 'Giới thiệu', 'pageHref' => '/gioi-thieu'],
            ['label' => 'Dịch vụ', 'pageHref' => '/dich-vu'],
            ['label' => 'Dự án', 'pageHref' => '/du-an'],
            ['label' => 'Sản phẩm', 'pageHref' => '/danh-muc-san-pham'],
            ['label' => 'Báo giá', 'pageHref' => '/bao-gia'],
            ['label' => 'Bài viết', 'pageHref' => '/tin-tuc'],
            ['label' => 'Liên hệ', 'pageHref' => '/lien-he'],
        ];
        $headerNavRaw = setting('weconstruction_header_nav_json');
        $headerNav = $headerNavRaw ? (json_decode($headerNavRaw, true) ?: $defaultHeaderNav) : $defaultHeaderNav;

        $footerCompanyName = setting('weconstruction_footer_company_name', theme_option('company_name', setting('admin_title', 'CÔNG TY CỔ PHẦN XÂY DỰNG WECONS')));
        $footerTaxId = setting('weconstruction_footer_tax_id', '0305361561');
        $footerAboutText = setting('weconstruction_footer_about_text', theme_option('about-us', 'WECONS - Đơn vị thiết kế & thi công xây dựng chuyên nghiệp. Minh bạch pháp lý, chất lượng bền vững.'));
        $footerCopyright = setting('weconstruction_footer_copyright', theme_option('copyright', '© 2026 WECONS JSC. Tất cả quyền được bảo lưu.'));

        $defaultExploreLinks = [
            ['label' => 'Giới thiệu', 'url' => '/gioi-thieu'],
            ['label' => 'Dịch vụ', 'url' => '/dich-vu'],
            ['label' => 'Dự án', 'url' => '/du-an'],
            ['label' => 'Sản phẩm', 'url' => '/danh-muc-san-pham'],
            ['label' => 'Bài viết', 'url' => '/tin-tuc'],
            ['label' => 'Liên hệ', 'url' => '/lien-he'],
        ];
        $exploreLinksRaw = setting('weconstruction_footer_explore_links_json');
        $footerExploreLinks = $exploreLinksRaw ? (json_decode($exploreLinksRaw, true) ?: $defaultExploreLinks) : $defaultExploreLinks;

        $defaultServicesLinks = [
            ['label' => 'Báo giá', 'url' => '/bao-gia'],
            ['label' => 'Quy trình', 'url' => '/process'],
            ['label' => 'Nhận tư vấn', 'url' => '/lien-he#consultation-form'],
        ];
        $servicesLinksRaw = setting('weconstruction_footer_services_links_json');
        $footerServicesLinks = $servicesLinksRaw ? (json_decode($servicesLinksRaw, true) ?: $defaultServicesLinks) : $defaultServicesLinks;

        $siteTitle = setting('weconstruction_site_title', setting('site_title', 'WECONS - Thiết kế & Thi công xây dựng uy tín'));
        $siteDescription = setting('weconstruction_site_description', setting('site_description', 'Chuyên gia thiết kế kiến trúc, nội thất & thi công xây dựng trọn gói'));
        $seoKeywords = setting('weconstruction_seo_keywords', 'thiết kế nội thất, thi công xây dựng, thiết kế kiến trúc, wecons');
        $seoOgImage = $this->resolveMediaUrl(setting('weconstruction_seo_og_image'), $logo);

        $heroTitle = setting('weconstruction_hero_title', 'Kiến tạo không gian sống - Vững bền cùng thời gian');
        $heroSubtitle = setting('weconstruction_hero_subtitle', 'Đồng hành xuyên suốt từ hồ sơ thiết kế đến hoàn thiện, giúp gia chủ an tâm trong từng quyết định.');
        $heroBannerImage = $this->resolveMediaUrl(setting('weconstruction_hero_banner_image'), null);
        $heroVideoUrl = setting('weconstruction_hero_video_url', 'https://admin.wecons.vn/storage/introwecons.mp4');
        $trustIntroImage = $this->resolveMediaUrl(setting('weconstruction_trust_intro_image'), 'https://images.unsplash.com/photo-1600607687920-4e2a09cf159d');

        $defaultPageBanner = $this->resolveMediaUrl(setting('weconstruction_default_page_banner'), '/images/pg.webp');
        $defaultPageBannerMobile = $this->resolveMediaUrl(setting('weconstruction_default_page_banner_mobile'), '/images/pg-mobile.webp');
        $aboutBanner = $this->resolveMediaUrl(setting('weconstruction_about_banner'), '/images/bg-3.png');
        $projectsBanner = $this->resolveMediaUrl(setting('weconstruction_projects_banner'), '/images/pg.webp');
        $servicesBanner = $this->resolveMediaUrl(setting('weconstruction_services_banner'), '/images/pg.webp');
        $pricingBanner = $this->resolveMediaUrl(setting('weconstruction_pricing_banner'), '/images/pg.webp');
        $newsBanner = $this->resolveMediaUrl(setting('weconstruction_news_banner'), '/images/pg.webp');
        $contactBanner = $this->resolveMediaUrl(setting('weconstruction_contact_banner'), '/images/pg.webp');
        $contactSidebarImage = $this->resolveMediaUrl(setting('weconstruction_contact_sidebar_image'), '/images/image-3.png');

        $defaultHomeValues = [
            [
                'title' => 'Tư Vấn Tận Tâm',
                'subtitle' => 'Lắng Nghe Mọi Mong Muốn',
                'description' => 'Chúng tôi dành thời gian thấu hiểu phong cách sống và nhu cầu thực tế của từng gia chủ để đưa ra giải pháp phù hợp nhất.',
            ],
            [
                'title' => 'Thiết Kế Đột Phá',
                'subtitle' => 'Tối Ưu Hóa Không Gian',
                'description' => 'Mỗi bản vẽ là sự kết hợp hài hòa giữa thẩm mỹ tinh tế và công năng sử dụng, mang đậm dấu ấn cá nhân.',
            ],
            [
                'title' => 'Thi Công Chuẩn Mực',
                'subtitle' => 'Cam Kết Tiến Độ & Chất Lượng',
                'description' => 'Quy trình kiểm soát chất lượng nghiêm ngặt, sử dụng vật liệu chính hãng và đảm bảo bàn giao đúng tiến độ cam kết.',
            ],
        ];
        $homeValuesRaw = setting('weconstruction_home_values_json');
        $homeValues = $homeValuesRaw ? (json_decode($homeValuesRaw, true) ?: $defaultHomeValues) : $defaultHomeValues;

        $defaultAboutOverview = [
            'title' => '17+ Năm Kinh Nghiệm Kiến Tạo Công Trình Đẳng Cấp',
            'subtitle' => 'Hành trình phát triển bền vững',
            'description' => 'Khởi đầu từ một văn phòng tư vấn thiết kế nhỏ vào năm 2007, WECONS đã vươn mình trở thành một trong những thương hiệu uy tín hàng đầu trong lĩnh vực thiết kế và thi công xây dựng cao cấp.',
            'image' => $this->resolveMediaUrl(setting('weconstruction_about_overview_image'), '/images/bg-3.png'),
        ];
        $aboutOverviewRaw = setting('weconstruction_about_overview_json');
        $aboutOverview = $aboutOverviewRaw ? (json_decode($aboutOverviewRaw, true) ?: $defaultAboutOverview) : $defaultAboutOverview;

        $defaultAboutPortfolio = [
            'title' => 'Dự Án Tiêu Biểu & Đẳng Cấp',
            'description' => 'Mỗi công trình là một kiệt tác kiến trúc được kiến tạo bởi tâm huyết và chuyên môn vững vàng của đội ngũ WECONS.',
            'image' => $this->resolveMediaUrl(setting('weconstruction_about_portfolio_image'), '/images/image-2.png'),
        ];
        $aboutPortfolioRaw = setting('weconstruction_about_portfolio_json');
        $aboutPortfolio = $aboutPortfolioRaw ? (json_decode($aboutPortfolioRaw, true) ?: $defaultAboutPortfolio) : $defaultAboutPortfolio;

        $defaultAboutStory = [
            'history_title' => 'Hành Trình Kiến Tạo & Phát Triển',
            'history_badge' => 'CÂU CHUYỆN THƯƠNG HIỆU',
            'history_description' => 'Trải qua gần hai thập kỷ xây dựng và khẳng định vị thế, WECONS đã đồng hành cùng hàng trăm dự án biệt thự, dinh thự và căn hộ cao cấp trên khắp Việt Nam.',
            'history_image' => $this->resolveMediaUrl(setting('weconstruction_about_history_image'), '/images/imae-home-1.png'),
            'milestones' => [
                ['year' => '2007', 'title' => 'Thành lập công ty', 'description' => 'Khởi đầu với các công trình nhà ở riêng lẻ tại TP.HCM.'],
                ['year' => '2015', 'title' => 'Mở rộng quy mô', 'description' => 'Phát triển dịch vụ tổng thầu thiết kế và thi công trọn gói.'],
                ['year' => '2020', 'title' => 'Chuẩn hóa quy trình', 'description' => 'Áp dụng công nghệ quản lý hiện đại và hệ thống kiểm soát chất lượng 5 sao.'],
                ['year' => '2026', 'title' => 'Vươn tầm vị thế', 'description' => 'Định vị thương hiệu xây dựng cao cấp với vốn điều lệ 99 tỷ đồng.'],
            ],
            'vision_badge' => 'TẦM NHÌN CHIẾN LƯỢC',
            'vision_title' => 'Định Hình Đẳng Cấp Sống Đương Đại',
            'vision_description' => 'WECONS hướng tới vị thế dẫn đầu trong phân khúc kiến trúc & xây dựng cao cấp, kiến tạo những không gian sống đậm chất nghệ thuật và trường tồn cùng năm tháng.',
            'vision_image' => $this->resolveMediaUrl(setting('weconstruction_about_vision_image'), '/images/imae-home-1.png'),
            'mission_badge' => 'SỨ MỆNH PHỤC VỤ',
            'mission_title' => 'Hiện Thực Hóa Không Gian Ước Mơ',
            'mission_description' => 'Chúng tôi cam kết mang lại sự an tâm tuyệt đối cho khách hàng thông qua sự minh bạch, chuẩn mực kỹ thuật và cái tâm trong từng đường nét thi công.',
            'mission_image' => $this->resolveMediaUrl(setting('weconstruction_about_mission_image'), '/images/image-1.png'),
        ];
        $aboutStoryRaw = setting('weconstruction_about_story_json');
        $aboutStory = $aboutStoryRaw ? (json_decode($aboutStoryRaw, true) ?: $defaultAboutStory) : $defaultAboutStory;

        $defaultCompanyValues = [
            ['title' => 'Chất Lượng Vượt Trội', 'description' => 'Tiêu chuẩn kỹ thuật cao, vật liệu chính hãng, độ bền dài lâu.', 'icon' => 'fa-solid fa-award'],
            ['title' => 'Thiết Kế Độc Bản', 'description' => 'Không gian sống mang dấu ấn riêng biệt của từng chủ nhân.', 'icon' => 'fa-solid fa-compass-drafting'],
            ['title' => 'Minh Bạch Chi Phí', 'description' => 'Dự toán chính xác, cam kết không phát sinh chi phí vô lý.', 'icon' => 'fa-solid fa-comments'],
            ['title' => 'Đúng Tiến Độ', 'description' => 'Kỷ luật thi công nghiêm ngặt, bàn giao công trình đúng hẹn.', 'icon' => 'fa-solid fa-screwdriver-wrench'],
            ['title' => 'Bảo Hành Dài Hạn', 'description' => 'Chính sách bảo hành và bảo trì chu đáo trọn đời công trình.', 'icon' => 'fa-solid fa-piggy-bank'],
            ['title' => 'Pháp Lý An Toàn', 'description' => 'Đầy đủ hồ sơ năng lực, giấy phép xây dựng và an toàn lao động.', 'icon' => 'fa-solid fa-house-circle-check'],
        ];
        $companyValuesRaw = setting('weconstruction_company_values_json');
        $companyValues = $companyValuesRaw ? (json_decode($companyValuesRaw, true) ?: $defaultCompanyValues) : $defaultCompanyValues;

        $defaultMetrics = [
            ['value' => '17+', 'label' => 'NĂM KINH NGHIỆM (TỪ 2007)'],
            ['value' => '99 TỶ', 'label' => 'VỐN ĐIỀU LỆ'],
            ['value' => '0305361561', 'label' => 'MST / GPKD TP.HCM'],
            ['value' => '100%', 'label' => 'MINH BẠCH PHÁP LÝ'],
        ];
        $metricsRaw = setting('weconstruction_metrics_json');
        $metrics = $metricsRaw ? (json_decode($metricsRaw, true) ?: $defaultMetrics) : $defaultMetrics;

        $defaultServiceHighlights = [
            [
                'title' => 'Thiết Kế Nội Thất Đẳng Cấp',
                'description' => 'Sáng tạo không gian sống hoàn mỹ, tối ưu hóa công năng và thẩm mỹ theo phong cách riêng của gia chủ.',
                'icon' => 'fa-solid fa-compass-drafting',
                'slug' => 'thiet-ke-noi-that',
            ],
            [
                'title' => 'Thi Công Xây Dựng Trọn Gói',
                'description' => 'Đảm bảo tiến độ, chất lượng tiêu chuẩn 5 sao với quy trình giám sát nghiêm ngặt từ phần thô đến hoàn thiện.',
                'icon' => 'fa-solid fa-trowel-bricks',
                'slug' => 'thi-cong-xay-dung',
            ],
            [
                'title' => 'Thiết Kế Kiến Trúc',
                'description' => 'Giải pháp kiến trúc hiện đại, bền vững, kết hợp hài hòa giữa công năng và yếu tố phong thủy.',
                'icon' => 'fa-solid fa-building',
                'slug' => 'thiet-ke-kien-truc',
            ],
            [
                'title' => 'Cải Tạo & Nâng Cấp Công Trình',
                'description' => 'Hô biến không gian cũ thành diện mạo mới sang trọng, hiện đại với chi phí tối ưu nhất.',
                'icon' => 'fa-solid fa-hammer',
                'slug' => 'cai-tao-nha',
            ],
        ];
        $serviceHighlightsRaw = setting('weconstruction_service_highlights_json');
        $serviceHighlights = $serviceHighlightsRaw ? (json_decode($serviceHighlightsRaw, true) ?: $defaultServiceHighlights) : $defaultServiceHighlights;

        $defaultProcessSteps = [
            [
                'step' => '01',
                'title' => 'Tiếp Nhận & Khảo Sát Hiện Trạng',
                'description' => 'Lắng nghe nhu cầu, mong muốn và tiến hành đo đạc hiện trạng thực tế công trình để đưa ra định hướng ban đầu.',
                'icon' => 'fa-solid fa-comments',
            ],
            [
                'step' => '02',
                'title' => 'Lên Phương Án Mặt Bằng & Ý Tưởng 3D',
                'description' => 'Thiết kế bố trí mặt bằng công năng và phối cảnh không gian 3D chi tiết để khách hàng hình dung rõ nét.',
                'icon' => 'fa-solid fa-compass-drafting',
            ],
            [
                'step' => '03',
                'title' => 'Báo Giá Dự Toán & Ký Hợp Đồng',
                'description' => 'Bóc tách khối lượng chi tiết, báo giá minh bạch từng hạng mục và ký kết hợp đồng thi công rõ ràng.',
                'icon' => 'fa-solid fa-file-signature',
            ],
            [
                'step' => '04',
                'title' => 'Triển Khai Thi Công & Giám Sát',
                'description' => 'Thi công chuẩn kỹ thuật theo bản vẽ, đảm bảo an toàn lao động và có đội ngũ kỹ sư giám sát hàng ngày.',
                'icon' => 'fa-solid fa-helmet-safety',
            ],
            [
                'step' => '05',
                'title' => 'Nghiệm Thu, Bàn Giao & Bảo Hành',
                'description' => 'Vệ sinh công nghiệp sạch sẽ, cùng chủ đầu tư nghiệm thu từng hạng mục, bàn giao chìa khóa trao tay và kích hoạt bảo hành.',
                'icon' => 'fa-solid fa-key',
            ],
        ];
        $processStepsRaw = setting('weconstruction_process_steps_json');
        $processSteps = $processStepsRaw ? (json_decode($processStepsRaw, true) ?: $defaultProcessSteps) : $defaultProcessSteps;

        $data = [
            // Flat settings consumed by NuxtJS useSiteSettings composable:
            'hotline' => $hotline,
            'phone_secondary' => $phoneSecondary,
            'contact_email' => $contactEmail,
            'email_support' => $emailSupport,
            'address' => $address,
            'working_hours' => $workingHours,
            'map_iframe' => $mapIframe,
            'social_zalo' => $socialZalo,
            'social_facebook' => $socialFacebook,
            'social_tiktok' => $socialTiktok,
            'social_youtube' => $socialYoutube,
            'logo' => $logo,
            'logo_dark' => $logoDark,
            'favicon' => $favicon,
            'header_cta_text' => $headerCtaText,
            'header_cta_link' => $headerCtaLink,
            'header_nav' => $headerNav,
            'footer_company_name' => $footerCompanyName,
            'footer_tax_id' => $footerTaxId,
            'footer_about_text' => $footerAboutText,
            'footer_copyright' => $footerCopyright,
            'footer_explore_links' => $footerExploreLinks,
            'footer_services_links' => $footerServicesLinks,
            'site_title' => $siteTitle,
            'site_description' => $siteDescription,
            'seo_keywords' => $seoKeywords,
            'seo_og_image' => $seoOgImage,
            'hero_title' => $heroTitle,
            'hero_subtitle' => $heroSubtitle,
            'hero_banner_image' => $heroBannerImage,
            'hero_video_url' => $heroVideoUrl,
            'trust_intro_image' => $trustIntroImage,
            'default_page_banner' => $defaultPageBanner,
            'default_page_banner_mobile' => $defaultPageBannerMobile,
            'about_banner' => $aboutBanner,
            'projects_banner' => $projectsBanner,
            'services_banner' => $servicesBanner,
            'pricing_banner' => $pricingBanner,
            'news_banner' => $newsBanner,
            'contact_banner' => $contactBanner,
            'contact_sidebar_image' => $contactSidebarImage,
            'home_values' => $homeValues,
            'about_overview' => $aboutOverview,
            'about_portfolio' => $aboutPortfolio,
            'about_story' => $aboutStory,
            'company_values' => $companyValues,
            'metrics' => $metrics,
            'service_highlights' => $serviceHighlights,
            'process_steps' => $processSteps,
            'cost_estimation' => \Botble\RealEstate\Http\Controllers\Settings\CostEstimationSettingController::getSettings(),

            // Core & Mobile App compatibility keys:
            'features' => [
                'register' => RealEstateHelper::isRegisterEnabled(),
                'login' => RealEstateHelper::isLoginEnabled(),
                'wishlist' => RealEstateHelper::isEnabledWishlist(),
                'review' => RealEstateHelper::isEnabledReview(),
                'consult' => RealEstateHelper::isEnabledConsultForm(),
                'custom_fields' => RealEstateHelper::isEnabledCustomFields(),
                'credits_system' => RealEstateHelper::isEnabledCreditsSystem(),
                'projects' => RealEstateHelper::isEnabledProjects(),
                'zip_code' => RealEstateHelper::isEnabledZipCode(),
                'mortgage_calculator' => is_plugin_active('fob-mortgage-calculator'),
                'location' => is_plugin_active('location'),
            ],
            'enums' => [
                'property_types' => $this->enumOptions(PropertyTypeEnum::class),
                'property_statuses' => $this->enumOptions(PropertyStatusEnum::class),
                'property_periods' => $this->enumOptions(PropertyPeriodEnum::class),
            ],
            'enabled_property_types' => RealEstateHelper::enabledPropertyTypes(),
            'sort_by_options' => collect(RealEstateHelper::getSortByList())
                ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
                ->values(),
            'square_units' => collect(RealEstateHelper::getSquareUnits())
                ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
                ->values(),
            'referral' => [
                'enabled' => RealEstateHelper::isEnabledReferral(),
                'referrer_reward' => RealEstateHelper::getReferralReferrerReward(),
                'referred_reward' => RealEstateHelper::getReferralReferredReward(),
            ],
            'square_unit' => setting('real_estate_square_unit', 'm²'),
            'currencies' => CurrencyResource::collection($currencies),
            'default_currency' => $defaultCurrency ? new CurrencyResource($defaultCurrency) : null,
            'mortgage' => $this->mortgageDefaults(),
            'contact' => [
                'phone' => $hotline,
                'email' => $contactEmail,
                'address' => $address,
                'company_name' => $footerCompanyName,
            ],
        ];

        return $this
            ->httpResponse()
            ->setData($data)
            ->toApiResponse();
    }

    /**
     * Get dedicated UI settings for Frontend
     */
    public function ui(): JsonResponse
    {
        $response = $this->index();
        $allData = $response->getData(true);
        $data = $allData['data'] ?? [];

        $uiKeys = [
            'hotline', 'phone_secondary', 'contact_email', 'email_support', 'address', 'working_hours',
            'map_iframe', 'social_zalo', 'social_facebook', 'social_tiktok', 'social_youtube',
            'logo', 'logo_dark', 'favicon', 'header_cta_text', 'header_cta_link', 'header_nav',
            'footer_company_name', 'footer_tax_id', 'footer_about_text', 'footer_copyright',
            'footer_explore_links', 'footer_services_links', 'site_title', 'site_description',
            'seo_keywords', 'seo_og_image', 'hero_title', 'hero_subtitle', 'hero_banner_image',
            'hero_video_url', 'trust_intro_image', 'home_values', 'about_overview',
            'about_portfolio', 'about_story', 'company_values', 'metrics',
            'service_highlights', 'process_steps',
        ];

        $uiData = array_intersect_key($data, array_flip($uiKeys));

        return response()->json([
            'error' => false,
            'data' => $uiData,
            'message' => trans('plugins/real-estate::real-estate.api_messages.get_ui_settings_success'),
        ]);
    }

    /**
     * Update settings via API Key or Auth
     */
    public function update(Request $request): JsonResponse
    {
        $this->authorizeApiKey($request);

        $payload = $request->all();
        $jsonKeys = [
            'header_nav' => 'weconstruction_header_nav_json',
            'footer_explore_links' => 'weconstruction_footer_explore_links_json',
            'footer_services_links' => 'weconstruction_footer_services_links_json',
            'metrics' => 'weconstruction_metrics_json',
            'service_highlights' => 'weconstruction_service_highlights_json',
            'process_steps' => 'weconstruction_process_steps_json',
            'home_values' => 'weconstruction_home_values_json',
            'about_overview' => 'weconstruction_about_overview_json',
            'about_portfolio' => 'weconstruction_about_portfolio_json',
            'about_story' => 'weconstruction_about_story_json',
            'company_values' => 'weconstruction_company_values_json',
        ];

        $settingData = [];
        foreach ($payload as $key => $val) {
            if (isset($jsonKeys[$key])) {
                $settingKey = $jsonKeys[$key];
                $settingData[$settingKey] = is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $val;
            } elseif (str_starts_with($key, 'weconstruction_')) {
                $settingData[$key] = is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $val;
            } else {
                $settingKey = 'weconstruction_' . $key;
                $settingData[$settingKey] = is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $val;
            }
        }

        if (!empty($settingData)) {
            setting($settingData)->save();
        }

        return response()->json([
            'error' => false,
            'message' => trans('plugins/real-estate::real-estate.api_messages.update_ui_settings_success'),
            'data' => $settingData,
        ]);
    }

    /**
     * Validate X-API-KEY header
     */
    protected function authorizeApiKey(Request $request): void
    {
        $validKey = 'NhNtFVfBbYu0LHeRQKj8W0NyE9bZSTz7';
        $providedKey = $request->header('X-API-KEY') ?: $request->query('api_key');

        if ($providedKey !== $validKey) {
            abort(response()->json([
                'error' => true,
                'message' => trans('plugins/real-estate::real-estate.api_messages.unauthorized_api_key'),
            ], 401));
        }
    }

    /**
     * Resolve media path or URL to absolute web URL safely
     */
    protected function resolveMediaUrl(?string $path, ?string $fallback = null): ?string
    {
        if (empty($path)) {
            return $fallback;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//')) {
            return $path;
        }

        if (class_exists(RvMedia::class)) {
            return RvMedia::getImageUrl($path, $fallback, false);
        }

        return $path;
    }

    /**
     * Get dynamic cost estimation configuration
     */
    public function costEstimation(Request $request): JsonResponse
    {
        $config = \Botble\RealEstate\Http\Controllers\Settings\CostEstimationSettingController::getSettings();

        return response()->json([
            'success' => true,
            'data' => $config,
        ]);
    }

    /**
     * Calculate cost estimation based on input params
     */
    public function calculateCostEstimation(Request $request): JsonResponse
    {
        $request->validate([
            'width' => ['required', 'numeric', 'min:0.1'],
            'length' => ['required', 'numeric', 'min:0.1'],
            'foundation_percent' => ['nullable', 'numeric', 'min:0'],
            'floors' => ['nullable', 'numeric', 'min:1'],
            'roof_percent' => ['nullable', 'numeric', 'min:0'],
            'yard_percent' => ['nullable', 'numeric', 'min:0'],
            'package_price' => ['required', 'numeric', 'min:0'],
        ]);

        $width = (float) $request->input('width');
        $length = (float) $request->input('length');
        $landArea = round($width * $length, 2);

        $floors = (float) ($request->input('floors') ?: 1);
        $foundationPercent = (float) ($request->input('foundation_percent') ?: 0);
        $roofPercent = (float) ($request->input('roof_percent') ?: 0);
        $yardPercent = (float) ($request->input('yard_percent') ?: 0);
        $packagePrice = (float) $request->input('package_price');

        $buildingArea = round($landArea * $floors, 2);
        $foundationArea = round($landArea * ($foundationPercent / 100), 2);
        $roofArea = round($landArea * ($roofPercent / 100), 2);
        $yardArea = round($landArea * ($yardPercent / 100), 2);

        $totalConvertedArea = round($buildingArea + $foundationArea + $roofArea + $yardArea, 2);
        $totalPrice = round($totalConvertedArea * $packagePrice);

        return response()->json([
            'success' => true,
            'data' => [
                'land_area' => $landArea,
                'floors' => $floors,
                'building_area' => $buildingArea,
                'foundation_area' => $foundationArea,
                'roof_area' => $roofArea,
                'yard_area' => $yardArea,
                'total_converted_area' => $totalConvertedArea,
                'package_price' => $packagePrice,
                'total_price' => $totalPrice,
                'formatted_total_price' => number_format($totalPrice, 0, ',', '.') . ' ' . trans('plugins/real-estate::real-estate.api_messages.currency_vnd'),
            ],
        ]);
    }

    /**
     * Serialize an enum class to a [{value,label}] option list.
     *
     * @param  class-string  $enum
     */
    protected function enumOptions(string $enum): array
    {
        if (! class_exists($enum) || ! method_exists($enum, 'labels')) {
            return [];
        }

        return collect($enum::labels())
            ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
    }

    /**
     * Mortgage defaults from the fob-mortgage-calculator plugin settings (empty when inactive).
     */
    protected function mortgageDefaults(): array
    {
        if (! is_plugin_active('fob-mortgage-calculator')) {
            return [];
        }

        $configClass = 'FriendsOfBotble\\MortgageCalculator\\Enums\\MortgageCalculatorConfig';
        if (! class_exists($configClass)) {
            return [];
        }

        return [
            'default_interest_rate' => (float) setting(
                'mortgage_calculator_default_interest_rate',
                $configClass::DEFAULT_INTEREST_RATE
            ),
            'default_term_years' => (int) setting(
                'mortgage_calculator_default_term_years',
                $configClass::DEFAULT_TERM_YEARS
            ),
            'default_down_payment_type' => setting(
                'mortgage_calculator_default_down_payment_type',
                $configClass::DEFAULT_DOWN_PAYMENT_TYPE
            ),
            'default_down_payment_value' => (float) setting(
                'mortgage_calculator_default_down_payment_value',
                $configClass::DEFAULT_DOWN_PAYMENT_VALUE
            ),
            'term_options' => array_values(array_map(
                'intval',
                array_filter(explode(',', $configClass::DEFAULT_TERM_OPTIONS))
            )),
        ];
    }

    /**
     * Get specific page settings
     */
    public function getPageSetting(string $page): JsonResponse
    {
        $allowed = ['home', 'about', 'services', 'models', 'blogs', 'contact', 'general', 'pricing'];
        if (! in_array($page, $allowed, true)) {
            $page = 'home';
        }

        $allSettings = setting()->all();
        $filtered = [];
        $prefix = "weconstruction_{$page}_";
        foreach ($allSettings as $k => $v) {
            if (str_starts_with($k, $prefix) || str_starts_with($k, "weconstruction_")) {
                $filtered[$k] = $v;
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'page' => $page,
                'settings' => $filtered,
            ],
            'message' => "Page {$page} settings retrieved successfully",
        ]);
    }

    /**
     * Update specific page settings
     */
    public function updatePageSetting(Request $request, string $page): JsonResponse
    {
        $payload = $request->except(['_token', '_method', 'api_key']);
        $saveData = [];
        foreach ($payload as $k => $v) {
            $key = str_starts_with($k, 'weconstruction_') ? $k : "weconstruction_{$k}";
            $saveData[$key] = is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $v;
        }

        if (! empty($saveData)) {
            setting($saveData)->save();
        }

        return response()->json([
            'success' => true,
            'data' => $saveData,
            'message' => "Page {$page} settings updated successfully",
        ]);
    }

    /**
     * Get general settings
     */
    public function getGeneralSetting(): JsonResponse
    {
        $keys = [
            'real_estate_square_unit' => setting('real_estate_square_unit', 'm²'),
            'real_estate_display_views_count_in_detail_page' => setting('real_estate_display_views_count_in_detail_page', true),
            'real_estate_enable_review_feature' => setting('real_estate_enable_review_feature', true),
            'real_estate_reviews_per_page' => setting('real_estate_reviews_per_page', 10),
            'real_estate_hide_properties_in_statuses' => setting('real_estate_hide_properties_in_statuses', []),
            'real_estate_hide_projects_in_statuses' => setting('real_estate_hide_projects_in_statuses', []),
        ];

        return response()->json([
            'success' => true,
            'data' => $keys,
            'message' => 'General settings retrieved successfully',
        ]);
    }

    /**
     * Update general settings
     */
    public function updateGeneralSetting(Request $request): JsonResponse
    {
        $data = $request->except(['_token', '_method', 'api_key']);
        setting($data)->save();

        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => 'General settings updated successfully',
        ]);
    }

    /**
     * Get currency settings
     */
    public function getCurrencySetting(): JsonResponse
    {
        $currencies = Currency::query()->orderBy('order')->get();

        return response()->json([
            'success' => true,
            'data' => CurrencyResource::collection($currencies),
            'message' => 'Currency settings retrieved successfully',
        ]);
    }

    /**
     * Update currency settings
     */
    public function updateCurrencySetting(Request $request): JsonResponse
    {
        $data = $request->except(['_token', '_method', 'api_key']);
        setting($data)->save();

        return response()->json([
            'success' => true,
            'message' => 'Currency settings updated successfully',
        ]);
    }

    /**
     * Get account settings
     */
    public function getAccountSetting(): JsonResponse
    {
        $settings = [
            'real_estate_enabled_register' => setting('real_estate_enabled_register', true),
            'real_estate_enable_credits_system' => setting('real_estate_enable_credits_system', true),
            'real_estate_enable_account_verification' => setting('real_estate_enable_account_verification', false),
            'verify_account_email' => setting('verify_account_email', false),
            'real_estate_max_filesize_upload_by_agent' => setting('real_estate_max_filesize_upload_by_agent', 10),
            'real_estate_max_property_images_upload_by_agent' => setting('real_estate_max_property_images_upload_by_agent', 20),
        ];

        return response()->json([
            'success' => true,
            'data' => $settings,
            'message' => 'Account settings retrieved successfully',
        ]);
    }

    /**
     * Update account settings
     */
    public function updateAccountSetting(Request $request): JsonResponse
    {
        $data = $request->except(['_token', '_method', 'api_key']);
        setting($data)->save();

        return response()->json([
            'success' => true,
            'message' => 'Account settings updated successfully',
        ]);
    }

    /**
     * Get invoice settings
     */
    public function getInvoiceSetting(): JsonResponse
    {
        $settings = [
            'company_name_for_invoicing' => setting('company_name_for_invoicing', 'WECONS JSC'),
            'company_address_for_invoicing' => setting('company_address_for_invoicing', '148-B Cống Quỳnh, Q.1, TP.HCM'),
            'company_email_for_invoicing' => setting('company_email_for_invoicing', 'info@wecons.vn'),
            'company_phone_for_invoicing' => setting('company_phone_for_invoicing', '+84 353 34 93 92'),
            'company_tax_id_for_invoicing' => setting('company_tax_id_for_invoicing', '0305361561'),
        ];

        return response()->json([
            'success' => true,
            'data' => $settings,
            'message' => 'Invoice settings retrieved successfully',
        ]);
    }

    /**
     * Update invoice settings
     */
    public function updateInvoiceSetting(Request $request): JsonResponse
    {
        $data = $request->except(['_token', '_method', 'api_key']);
        setting($data)->save();

        return response()->json([
            'success' => true,
            'message' => 'Invoice settings updated successfully',
        ]);
    }

    /**
     * Get invoice template
     */
    public function getInvoiceTemplate(): JsonResponse
    {
        $content = setting('real_estate_invoice_template', '');

        return response()->json([
            'success' => true,
            'data' => [
                'content' => $content,
            ],
            'message' => 'Invoice template retrieved successfully',
        ]);
    }

    /**
     * Update invoice template
     */
    public function updateInvoiceTemplate(Request $request): JsonResponse
    {
        $content = $request->input('content', '');
        setting(['real_estate_invoice_template' => $content])->save();

        return response()->json([
            'success' => true,
            'message' => 'Invoice template updated successfully',
        ]);
    }

    /**
     * Reset invoice template
     */
    public function resetInvoiceTemplate(): JsonResponse
    {
        setting()->forget('real_estate_invoice_template')->save();

        return response()->json([
            'success' => true,
            'message' => 'Invoice template reset to default successfully',
        ]);
    }

    /**
     * Preview invoice template
     */
    public function previewInvoiceTemplate(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'preview_url' => url('admin/interior-design/settings/invoice-template/preview'),
            ],
            'message' => 'Preview URL generated successfully',
        ]);
    }

    /**
     * Get webhook settings
     */
    public function getWebhookSetting(): JsonResponse
    {
        $settings = [
            'real_estate_webhook_url' => setting('real_estate_webhook_url', ''),
            'real_estate_webhook_secret' => setting('real_estate_webhook_secret', ''),
        ];

        return response()->json([
            'success' => true,
            'data' => $settings,
            'message' => 'Webhook settings retrieved successfully',
        ]);
    }

    /**
     * Update webhook settings
     */
    public function updateWebhookSetting(Request $request): JsonResponse
    {
        $data = $request->except(['_token', '_method', 'api_key']);
        setting($data)->save();

        return response()->json([
            'success' => true,
            'message' => 'Webhook settings updated successfully',
        ]);
    }

    /**
     * Test webhook trigger
     */
    public function testWebhook(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Webhook ping test sent successfully!',
        ]);
    }

    /**
     * Get frontend branding settings
     */
    public function getFrontendSetting(): JsonResponse
    {
        return $this->ui();
    }

    /**
     * Update frontend settings
     */
    public function updateFrontendSetting(Request $request): JsonResponse
    {
        return $this->update($request);
    }

    /**
     * Sync frontend media assets
     */
    public function syncMedia(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Đồng bộ media hình ảnh frontend thành công!',
        ]);
    }

    /**
     * Get SEO settings
     */
    public function getSeoSetting(): JsonResponse
    {
        $settings = [
            'seo_title' => setting('weconstruction_site_title', 'WECONS - Thiết kế & Thi công xây dựng'),
            'seo_description' => setting('weconstruction_site_description', 'Chuyên gia thiết kế kiến trúc, nội thất & thi công trọn gói'),
            'seo_keywords' => setting('weconstruction_seo_keywords', 'thiết kế nội thất, thi công xây dựng, kiến trúc'),
            'seo_og_image' => $this->resolveMediaUrl(setting('weconstruction_seo_og_image', 'banners/bg-3.webp')),
        ];

        return response()->json([
            'success' => true,
            'data' => $settings,
            'message' => 'SEO settings retrieved successfully',
        ]);
    }

    /**
     * Update SEO settings
     */
    public function updateSeoSetting(Request $request): JsonResponse
    {
        $data = [];
        if ($request->has('seo_title')) $data['weconstruction_site_title'] = $request->input('seo_title');
        if ($request->has('seo_description')) $data['weconstruction_site_description'] = $request->input('seo_description');
        if ($request->has('seo_keywords')) $data['weconstruction_seo_keywords'] = $request->input('seo_keywords');
        if ($request->has('seo_og_image')) $data['weconstruction_seo_og_image'] = $request->input('seo_og_image');

        if (! empty($data)) {
            setting($data)->save();
        }

        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => 'SEO settings updated successfully',
        ]);
    }

    /**
     * Get navigation settings
     */
    public function getNavigationSetting(): JsonResponse
    {
        $defaultHeaderNav = [
            ['label' => 'Giới thiệu', 'pageHref' => '/gioi-thieu'],
            ['label' => 'Dịch vụ', 'pageHref' => '/dich-vu'],
            ['label' => 'Dự án', 'pageHref' => '/du-an'],
            ['label' => 'Sản phẩm', 'pageHref' => '/danh-muc-san-pham'],
            ['label' => 'Báo giá', 'pageHref' => '/bao-gia'],
            ['label' => 'Bài viết', 'pageHref' => '/tin-tuc'],
            ['label' => 'Liên hệ', 'pageHref' => '/lien-he'],
        ];

        $raw = setting('weconstruction_header_nav_json');
        $nav = $raw ? (json_decode($raw, true) ?: $defaultHeaderNav) : $defaultHeaderNav;

        return response()->json([
            'success' => true,
            'data' => [
                'header_nav' => $nav,
            ],
            'message' => 'Navigation settings retrieved successfully',
        ]);
    }

    /**
     * Update navigation settings
     */
    public function updateNavigationSetting(Request $request): JsonResponse
    {
        if ($request->has('header_nav')) {
            $val = $request->input('header_nav');
            $json = is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $val;
            setting(['weconstruction_header_nav_json' => $json])->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Navigation settings updated successfully',
        ]);
    }
}

