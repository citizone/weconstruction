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
            ['label' => 'Bài viết', 'pageHref' => '/bai-viet'],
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
            ['label' => 'Bài viết', 'url' => '/bai-viet'],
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

        $defaultMetrics = [
            ['value' => '17+', 'label' => 'NĂM KINH NGHIỆM (TỪ 2007)'],
            ['value' => '99 TỶ', 'label' => 'VỐN ĐIỀU LỆ'],
            ['value' => '0305361561', 'label' => 'MST / GPKD TP.HCM'],
            ['value' => '100%', 'label' => 'MINH BẠCH PHÁP LÝ'],
        ];
        $metricsRaw = setting('weconstruction_metrics_json');
        $metrics = $metricsRaw ? (json_decode($metricsRaw, true) ?: $defaultMetrics) : $defaultMetrics;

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
            'metrics' => $metrics,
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
     * Serialize an enum class to a [{value,label}] option list.
     *
     * @param  class-string<Enum>  $enum
     */
    protected function enumOptions(string $enum): array
    {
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
        if (! is_plugin_active('fob-mortgage-calculator') || ! class_exists(MortgageCalculatorConfig::class)) {
            return [];
        }

        return [
            'default_interest_rate' => (float) setting(
                'mortgage_calculator_default_interest_rate',
                MortgageCalculatorConfig::DEFAULT_INTEREST_RATE
            ),
            'default_term_years' => (int) setting(
                'mortgage_calculator_default_term_years',
                MortgageCalculatorConfig::DEFAULT_TERM_YEARS
            ),
            'default_down_payment_type' => setting(
                'mortgage_calculator_default_down_payment_type',
                MortgageCalculatorConfig::DEFAULT_DOWN_PAYMENT_TYPE
            ),
            'default_down_payment_value' => (float) setting(
                'mortgage_calculator_default_down_payment_value',
                MortgageCalculatorConfig::DEFAULT_DOWN_PAYMENT_VALUE
            ),
            'term_options' => array_values(array_map(
                'intval',
                array_filter(explode(',', MortgageCalculatorConfig::DEFAULT_TERM_OPTIONS))
            )),
        ];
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
            return RvMedia::getImageUrl($path, $fallback, true);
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
                'formatted_total_price' => number_format($totalPrice, 0, ',', '.') . ' đồng',
            ],
        ]);
    }
}

