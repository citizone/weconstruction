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

        $generalSettings = \Botble\RealEstate\Models\WeconstructionGeneralSetting::getSettings();

        $hotline = setting('weconstruction_hotline', theme_option('hotline', trans('plugins/real-estate::real-estate.defaults.hotline')));
        $phoneSecondary = setting('weconstruction_phone_secondary', trans('plugins/real-estate::real-estate.defaults.phone_secondary'));
        $contactEmail = setting('weconstruction_contact_email', theme_option('email', setting('admin_email', trans('plugins/real-estate::real-estate.defaults.contact_email'))));
        $emailSupport = setting('weconstruction_email_support', trans('plugins/real-estate::real-estate.defaults.email_support'));
        $address = setting('weconstruction_address', theme_option('address', trans('plugins/real-estate::real-estate.defaults.address')));
        $workingHours = setting('weconstruction_working_hours', trans('plugins/real-estate::real-estate.defaults.working_hours'));
        $mapIframe = setting('weconstruction_map_iframe', trans('plugins/real-estate::real-estate.defaults.map_iframe'));
        $socialZalo = setting('weconstruction_social_zalo', trans('plugins/real-estate::real-estate.defaults.social_zalo'));
        $socialFacebook = setting('weconstruction_social_facebook', trans('plugins/real-estate::real-estate.defaults.social_facebook'));
        $socialTiktok = setting('weconstruction_social_tiktok', trans('plugins/real-estate::real-estate.defaults.social_tiktok'));
        $socialYoutube = setting('weconstruction_social_youtube', trans('plugins/real-estate::real-estate.defaults.social_youtube'));

        $logoVal = setting('weconstruction_logo', theme_option('logo', '/images/logo.png'));
        $logo = $this->resolveMediaUrl($logoVal, '/images/logo.png');

        $logoDarkVal = setting('weconstruction_logo_dark', theme_option('logo_white', '/images/logo.png'));
        $logoDark = $this->resolveMediaUrl($logoDarkVal, '/images/logo.png');

        $faviconVal = setting('weconstruction_favicon', theme_option('favicon', '/favicon.ico'));
        $favicon = $this->resolveMediaUrl($faviconVal, '/favicon.ico');

        $headerCtaText = setting('weconstruction_header_cta_text', trans('plugins/real-estate::real-estate.defaults.header_cta_text'));
        $headerCtaLink = setting('weconstruction_header_cta_link', trans('plugins/real-estate::real-estate.defaults.header_cta_link'));

        $defaultHeaderNav = (array) trans('plugins/real-estate::real-estate.defaults.navigation_header');
        $headerNavRaw = setting('weconstruction_header_nav_json');
        $headerNav = $headerNavRaw ? (json_decode($headerNavRaw, true) ?: $defaultHeaderNav) : $defaultHeaderNav;

        $footerCompanyName = setting('weconstruction_footer_company_name', theme_option('company_name', setting('admin_title', trans('plugins/real-estate::real-estate.defaults.footer_company_name'))));
        $footerTaxId = setting('weconstruction_footer_tax_id', trans('plugins/real-estate::real-estate.defaults.footer_tax_id'));
        $footerAboutText = setting('weconstruction_footer_about_text', theme_option('about-us', trans('plugins/real-estate::real-estate.defaults.footer_about_text')));
        $footerCopyright = setting('weconstruction_footer_copyright', theme_option('copyright', trans('plugins/real-estate::real-estate.defaults.footer_copyright')));

        $defaultExploreLinks = (array) trans('plugins/real-estate::real-estate.defaults.navigation_explore');
        $exploreLinksRaw = setting('weconstruction_footer_explore_links_json');
        $footerExploreLinks = $exploreLinksRaw ? (json_decode($exploreLinksRaw, true) ?: $defaultExploreLinks) : $defaultExploreLinks;

        $defaultServicesLinks = (array) trans('plugins/real-estate::real-estate.defaults.navigation_services');
        $servicesLinksRaw = setting('weconstruction_footer_services_links_json');
        $footerServicesLinks = $servicesLinksRaw ? (json_decode($servicesLinksRaw, true) ?: $defaultServicesLinks) : $defaultServicesLinks;

        $siteTitle = $generalSettings['site_title'] ?? setting('weconstruction_site_title', setting('site_title', trans('plugins/real-estate::real-estate.seo.placeholders.site_title')));
        $siteDescription = $generalSettings['meta_description'] ?? setting('weconstruction_site_description', setting('site_description', trans('plugins/real-estate::real-estate.seo.placeholders.site_description')));
        $seoKeywords = $generalSettings['meta_keywords'] ?? setting('weconstruction_seo_keywords', trans('plugins/real-estate::real-estate.seo.placeholders.seo_keywords'));
        $seoOgImage = $this->resolveMediaUrl($generalSettings['og_image'] ?? setting('weconstruction_seo_og_image'), $logo);

        $heroTitle = setting('weconstruction_hero_title', trans('plugins/real-estate::real-estate.defaults.hero_title'));
        $heroSubtitle = setting('weconstruction_hero_subtitle', trans('plugins/real-estate::real-estate.defaults.hero_subtitle'));
        $heroBannerImage = $this->resolveMediaUrl(setting('weconstruction_hero_banner_image'), null);
        $heroVideoUrl = setting('weconstruction_hero_video_url', trans('plugins/real-estate::real-estate.defaults.hero_video_url'));
        $trustIntroImage = $this->resolveMediaUrl(setting('weconstruction_trust_intro_image'), 'https://images.unsplash.com/photo-1600607687920-4e2a09cf159d');

        $defaultPageBanner = $this->resolveMediaUrl(setting('weconstruction_default_page_banner'), '/images/pg.webp');
        $defaultPageBannerMobile = $this->resolveMediaUrl(setting('weconstruction_default_page_banner_mobile'), '/images/pg-mobile.webp');
        $aboutBanner = $this->resolveMediaUrl(setting('weconstruction_about_banner'), '/images/bg-3.webp');
        $projectsBanner = $this->resolveMediaUrl(setting('weconstruction_projects_banner'), '/images/pg.webp');
        $servicesBanner = $this->resolveMediaUrl(setting('weconstruction_services_banner'), '/images/pg.webp');
        $pricingBanner = $this->resolveMediaUrl(setting('weconstruction_pricing_banner'), '/images/pg.webp');
        $newsBanner = $this->resolveMediaUrl(setting('weconstruction_news_banner'), '/images/pg.webp');
        $contactBanner = $this->resolveMediaUrl(setting('weconstruction_contact_banner'), '/images/pg.webp');
        $contactSidebarImage = $this->resolveMediaUrl(setting('weconstruction_contact_sidebar_image'), '/images/image-3.webp');

        $defaultHomeValues = (array) trans('plugins/real-estate::real-estate.defaults.home_values');
        $homeValuesRaw = setting('weconstruction_home_values_json');
        $homeValues = $homeValuesRaw ? (json_decode($homeValuesRaw, true) ?: $defaultHomeValues) : $defaultHomeValues;

        $defaultAboutOverview = [
            'title' => trans('plugins/real-estate::real-estate.defaults.about_overview_title'),
            'subtitle' => trans('plugins/real-estate::real-estate.defaults.about_overview_subtitle'),
            'description' => trans('plugins/real-estate::real-estate.defaults.about_overview_description'),
            'image' => $this->resolveMediaUrl(setting('weconstruction_about_overview_image'), '/images/bg-3.webp'),
        ];
        $aboutOverviewRaw = setting('weconstruction_about_overview_json');
        $aboutOverview = $aboutOverviewRaw ? (json_decode($aboutOverviewRaw, true) ?: $defaultAboutOverview) : $defaultAboutOverview;

        $defaultAboutPortfolio = [
            'title' => trans('plugins/real-estate::real-estate.defaults.about_portfolio_title'),
            'description' => trans('plugins/real-estate::real-estate.defaults.about_portfolio_description'),
            'image' => $this->resolveMediaUrl(setting('weconstruction_about_portfolio_image'), '/images/image-2.webp'),
        ];
        $aboutPortfolioRaw = setting('weconstruction_about_portfolio_json');
        $aboutPortfolio = $aboutPortfolioRaw ? (json_decode($aboutPortfolioRaw, true) ?: $defaultAboutPortfolio) : $defaultAboutPortfolio;

        $defaultAboutStory = [
            'history_title' => trans('plugins/real-estate::real-estate.defaults.about_history_title'),
            'history_badge' => trans('plugins/real-estate::real-estate.defaults.about_history_badge'),
            'history_description' => trans('plugins/real-estate::real-estate.defaults.about_history_description'),
            'history_image' => $this->resolveMediaUrl(setting('weconstruction_about_history_image'), '/images/imae-home-1.webp'),
            'milestones' => (array) trans('plugins/real-estate::real-estate.defaults.about_milestones'),
            'vision_badge' => trans('plugins/real-estate::real-estate.defaults.about_vision_badge'),
            'vision_title' => trans('plugins/real-estate::real-estate.defaults.about_vision_title'),
            'vision_description' => trans('plugins/real-estate::real-estate.defaults.about_vision_description'),
            'vision_image' => $this->resolveMediaUrl(setting('weconstruction_about_vision_image'), '/images/imae-home-1.webp'),
            'mission_badge' => trans('plugins/real-estate::real-estate.defaults.about_mission_badge'),
            'mission_title' => trans('plugins/real-estate::real-estate.defaults.about_mission_title'),
            'mission_description' => trans('plugins/real-estate::real-estate.defaults.about_mission_description'),
            'mission_image' => $this->resolveMediaUrl(setting('weconstruction_about_mission_image'), '/images/image-1.webp'),
        ];
        $aboutStoryRaw = setting('weconstruction_about_story_json');
        $aboutStory = $aboutStoryRaw ? (json_decode($aboutStoryRaw, true) ?: $defaultAboutStory) : $defaultAboutStory;

        $defaultCompanyValues = (array) trans('plugins/real-estate::real-estate.defaults.company_values');
        $companyValuesRaw = setting('weconstruction_company_values_json');
        $companyValues = $companyValuesRaw ? (json_decode($companyValuesRaw, true) ?: $defaultCompanyValues) : $defaultCompanyValues;

        $defaultMetrics = (array) trans('plugins/real-estate::real-estate.defaults.metrics');
        $metricsRaw = setting('weconstruction_metrics_json');
        $metrics = $metricsRaw ? (json_decode($metricsRaw, true) ?: $defaultMetrics) : $defaultMetrics;

        $defaultServiceHighlights = (array) trans('plugins/real-estate::real-estate.defaults.services');
        $serviceHighlightsRaw = setting('weconstruction_service_highlights_json');
        $serviceHighlights = $serviceHighlightsRaw ? (json_decode($serviceHighlightsRaw, true) ?: $defaultServiceHighlights) : $defaultServiceHighlights;

        $defaultProcessSteps = (array) trans('plugins/real-estate::real-estate.defaults.process');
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
            'general_settings' => $generalSettings,
            'ahrefs_analytics_key' => $generalSettings['ahrefs_analytics_key'] ?? setting('weconstruction_ahrefs_analytics_key', setting('ahrefs_analytics_key', '1inyAPLurw5U9kqE9BIvuQ')),
            'ahrefs_analytics_enabled' => (bool) ($generalSettings['ahrefs_analytics_enabled'] ?? setting('weconstruction_ahrefs_analytics_enabled', setting('ahrefs_analytics_enabled', true))),
            'ahrefs_analytics_src' => $generalSettings['ahrefs_analytics_src'] ?? setting('weconstruction_ahrefs_analytics_src', setting('ahrefs_analytics_src', 'https://analytics.ahrefs.com/analytics.js')),
            'ahrefs_custom_script' => $generalSettings['ahrefs_custom_script'] ?? setting('weconstruction_ahrefs_custom_script', setting('ahrefs_custom_script', '<script src="https://analytics.ahrefs.com/analytics.js" data-key="1inyAPLurw5U9kqE9BIvuQ" async></script>')),
            'custom_header_script' => $generalSettings['custom_header_script'] ?? setting('weconstruction_custom_header_script', setting('custom_header_script')),
            'custom_body_script' => $generalSettings['custom_body_script'] ?? setting('weconstruction_custom_body_script', setting('custom_body_script')),
            'cost_estimation' => \Botble\RealEstate\Http\Controllers\Settings\CostEstimationSettingController::getSettings(),
            'quotation' => \Botble\RealEstate\Http\Controllers\Settings\QuotationSettingController::getSettings(),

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
     * Get dynamic quotation configuration (Construction)
     */
    public function quotation(Request $request): JsonResponse
    {
        $config = \Botble\RealEstate\Http\Controllers\Settings\QuotationSettingController::getSettings();

        return response()->json([
            'success' => true,
            'data' => $config,
        ]);
    }

    /**
     * Get dynamic interior quotation configuration
     */
    public function quotationInterior(Request $request): JsonResponse
    {
        $config = \Botble\RealEstate\Http\Controllers\Settings\QuotationInteriorSettingController::getSettings();

        return response()->json([
            'success' => true,
            'data' => $config,
        ]);
    }

    /**
     * Calculate quotation estimate based on 8-step input params
     */
    public function calculateQuotation(Request $request): JsonResponse
    {
        $request->validate([
            'land_area' => ['required', 'numeric', 'min:0.1'],
            'building_type_price' => ['nullable', 'numeric', 'min:0'],
            'package_price' => ['nullable', 'numeric', 'min:0'],
            'floors' => ['nullable', 'numeric', 'min:1'],
            'mezzanine_percent' => ['nullable', 'numeric', 'min:0'],
            'foundation_percent' => ['nullable', 'numeric', 'min:0'],
            'foundation_name' => ['nullable', 'string', 'max:120'],
            'roof_percent' => ['nullable', 'numeric', 'min:0'],
            'roof_name' => ['nullable', 'string', 'max:120'],
            'yard_percent' => ['nullable', 'numeric', 'min:0'],
            'yard_name' => ['nullable', 'string', 'max:120'],
            'basement_count' => ['nullable', 'numeric', 'min:0'],
            'basement_area' => ['nullable', 'numeric', 'min:0'],
            'height_extra_percent' => ['nullable', 'numeric', 'min:0'],
        ]);

        $landArea = (float) $request->input('land_area');
        $floors = max(1, (int) ($request->input('floors') ?: 1));
        $buildingTypePrice = (float) ($request->input('building_type_price') ?: 5500000);
        $packagePrice = (float) ($request->input('package_price') ?: 0);
        $unitPrice = $buildingTypePrice + $packagePrice;

        $foundationPercent = (float) ($request->input('foundation_percent') ?: 0);
        $foundationName = (string) ($request->input('foundation_name') ?: 'Móng nhà');
        $mezzaninePercent = (float) ($request->input('mezzanine_percent') ?: 0);
        $roofPercent = (float) ($request->input('roof_percent') ?: 0);
        $roofName = (string) ($request->input('roof_name') ?: 'Mái');
        $yardPercent = (float) ($request->input('yard_percent') ?: 0);
        $yardName = (string) ($request->input('yard_name') ?: 'Sân');

        $breakdown = [];
        $totalConvertedArea = 0;

        // 1. Móng nhà
        if ($foundationPercent > 0) {
            $fndArea = round($landArea * ($foundationPercent / 100), 2);
            $breakdown[] = [
                'component' => $foundationName,
                'real_area' => $landArea,
                'coefficient_percent' => $foundationPercent,
                'converted_area' => $fndArea,
            ];
            $totalConvertedArea += $fndArea;
        }

        // 2. Sàn trệt (100%)
        $breakdown[] = [
            'component' => 'Sàn trệt',
            'real_area' => $landArea,
            'coefficient_percent' => 100,
            'converted_area' => $landArea,
        ];
        $totalConvertedArea += $landArea;

        // 3. Các lầu (mỗi lầu 100%)
        for ($i = 1; $i < $floors; $i++) {
            $breakdown[] = [
                'component' => "Lầu {$i}",
                'real_area' => $landArea,
                'coefficient_percent' => 100,
                'converted_area' => $landArea,
            ];
            $totalConvertedArea += $landArea;
        }

        // 4. Gác lửng (nếu có)
        if ($mezzaninePercent > 0) {
            $mezArea = round($landArea * ($mezzaninePercent / 100), 2);
            $breakdown[] = [
                'component' => 'Gác lửng',
                'real_area' => $landArea,
                'coefficient_percent' => $mezzaninePercent,
                'converted_area' => $mezArea,
            ];
            $totalConvertedArea += $mezArea;
        }

        // 5. Mái
        if ($roofPercent > 0) {
            $rfArea = round($landArea * ($roofPercent / 100), 2);
            $breakdown[] = [
                'component' => $roofName,
                'real_area' => $landArea,
                'coefficient_percent' => $roofPercent,
                'converted_area' => $rfArea,
            ];
            $totalConvertedArea += $rfArea;
        }

        // 6. Sân
        if ($yardPercent > 0) {
            $ydArea = round($landArea * ($yardPercent / 100), 2);
            $breakdown[] = [
                'component' => $yardName,
                'real_area' => $landArea,
                'coefficient_percent' => $yardPercent,
                'converted_area' => $ydArea,
            ];
            $totalConvertedArea += $ydArea;
        }

        $totalConvertedArea = round($totalConvertedArea, 2);
        $totalPrice = round($totalConvertedArea * $unitPrice);

        return response()->json([
            'success' => true,
            'data' => [
                'land_area' => $landArea,
                'floors' => $floors,
                'building_type_price' => $buildingTypePrice,
                'package_price' => $packagePrice,
                'unit_price' => $unitPrice,
                'total_converted_area' => $totalConvertedArea,
                'total_price' => $totalPrice,
                'formatted_unit_price' => number_format($unitPrice, 0, ',', '.') . ' đ/m²',
                'formatted_total_price' => number_format($totalPrice, 0, ',', '.') . ' đ',
                'breakdown' => $breakdown,
            ],
        ]);
    }

    /**
     * Calculate interior quotation estimate
     */
    public function calculateQuotationInterior(Request $request): JsonResponse
    {
        return $this->calculateQuotation($request);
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
            'message' => trans('plugins/real-estate::real-estate.api_messages.general_settings_retrieved'),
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
            'message' => trans('plugins/real-estate::real-estate.api_messages.general_settings_updated'),
        ]);
    }

    /**
     * Get Ahrefs & Analytics tracking settings
     */
    public function getAnalyticsSetting(): JsonResponse
    {
        $gs = \Botble\RealEstate\Models\WeconstructionGeneralSetting::getSettings();

        $data = [
            'ahrefs_analytics_key' => $gs['ahrefs_analytics_key'] ?? setting('weconstruction_ahrefs_analytics_key', setting('ahrefs_analytics_key', '1inyAPLurw5U9kqE9BIvuQ')),
            'ahrefs_analytics_enabled' => (bool) ($gs['ahrefs_analytics_enabled'] ?? setting('weconstruction_ahrefs_analytics_enabled', setting('ahrefs_analytics_enabled', true))),
            'ahrefs_analytics_src' => $gs['ahrefs_analytics_src'] ?? setting('weconstruction_ahrefs_analytics_src', setting('ahrefs_analytics_src', 'https://analytics.ahrefs.com/analytics.js')),
            'ahrefs_custom_script' => $gs['ahrefs_custom_script'] ?? setting('weconstruction_ahrefs_custom_script', setting('ahrefs_custom_script', '<script src="https://analytics.ahrefs.com/analytics.js" data-key="1inyAPLurw5U9kqE9BIvuQ" async></script>')),
            'gtag_id' => $gs['gtag_id'] ?? setting('weconstruction_gtag_id', setting('gtag_id', 'G-1JMDD7P3N3')),
            'custom_header_script' => $gs['custom_header_script'] ?? setting('weconstruction_custom_header_script', setting('custom_header_script')),
            'custom_body_script' => $gs['custom_body_script'] ?? setting('weconstruction_custom_body_script', setting('custom_body_script')),
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => trans('plugins/real-estate::real-estate.api_messages.analytics_settings_retrieved'),
        ]);
    }

    /**
     * Update Ahrefs & Analytics tracking settings
     */
    public function updateAnalyticsSetting(Request $request): JsonResponse
    {
        $payload = $request->except(['_token', '_method', 'api_key']);

        if ($request->has('ahrefs_analytics_enabled')) {
            $payload['ahrefs_analytics_enabled'] = $request->boolean('ahrefs_analytics_enabled');
        }

        \Botble\RealEstate\Models\WeconstructionGeneralSetting::saveSettings($payload);

        $botbleSettings = [];
        foreach ($payload as $k => $v) {
            $botbleSettings[$k] = $v;
            $botbleSettings["weconstruction_{$k}"] = $v;
        }
        if (! empty($botbleSettings)) {
            setting($botbleSettings)->save();
        }

        return response()->json([
            'success' => true,
            'data' => \Botble\RealEstate\Models\WeconstructionGeneralSetting::getSettings(),
            'message' => trans('plugins/real-estate::real-estate.api_messages.analytics_settings_updated'),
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
            'message' => trans('plugins/real-estate::real-estate.api_messages.currency_settings_retrieved'),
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
            'message' => trans('plugins/real-estate::real-estate.api_messages.currency_settings_updated'),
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
            'message' => trans('plugins/real-estate::real-estate.api_messages.account_settings_retrieved'),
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
            'message' => trans('plugins/real-estate::real-estate.api_messages.account_settings_updated'),
        ]);
    }

    /**
     * Get invoice settings
     */
    public function getInvoiceSetting(): JsonResponse
    {
        $settings = [
            'company_name_for_invoicing' => setting('company_name_for_invoicing', 'WECONS JSC'),
            'company_address_for_invoicing' => setting('company_address_for_invoicing', trans('plugins/real-estate::real-estate.defaults.address')),
            'company_email_for_invoicing' => setting('company_email_for_invoicing', 'info@wecons.vn'),
            'company_phone_for_invoicing' => setting('company_phone_for_invoicing', '+84 353 34 93 92'),
            'company_tax_id_for_invoicing' => setting('company_tax_id_for_invoicing', '0305361561'),
        ];

        return response()->json([
            'success' => true,
            'data' => $settings,
            'message' => trans('plugins/real-estate::real-estate.api_messages.invoice_settings_retrieved'),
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
            'message' => trans('plugins/real-estate::real-estate.api_messages.invoice_settings_updated'),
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
            'message' => trans('plugins/real-estate::real-estate.api_messages.invoice_template_retrieved'),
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
            'message' => trans('plugins/real-estate::real-estate.api_messages.invoice_template_updated'),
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
            'message' => trans('plugins/real-estate::real-estate.api_messages.invoice_template_reset'),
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
            'message' => trans('plugins/real-estate::real-estate.api_messages.preview_url_generated'),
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
            'message' => trans('plugins/real-estate::real-estate.api_messages.webhook_settings_retrieved'),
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
            'message' => trans('plugins/real-estate::real-estate.api_messages.webhook_settings_updated'),
        ]);
    }

    /**
     * Test webhook trigger
     */
    public function testWebhook(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => trans('plugins/real-estate::real-estate.api_messages.webhook_test_sent'),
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
            'message' => trans('plugins/real-estate::real-estate.api_messages.sync_frontend_media_success'),
        ]);
    }

    /**
     * Get SEO settings
     */
    public function getSeoSetting(): JsonResponse
    {
        $settings = [
            'seo_title' => setting('weconstruction_site_title', trans('plugins/real-estate::real-estate.seo.placeholders.site_title')),
            'seo_description' => setting('weconstruction_site_description', trans('plugins/real-estate::real-estate.seo.placeholders.site_description')),
            'seo_keywords' => setting('weconstruction_seo_keywords', trans('plugins/real-estate::real-estate.seo.placeholders.seo_keywords')),
            'seo_og_image' => $this->resolveMediaUrl(setting('weconstruction_seo_og_image', 'banners/bg-3.webp')),
        ];

        return response()->json([
            'success' => true,
            'data' => $settings,
            'message' => trans('plugins/real-estate::real-estate.api_messages.seo_settings_retrieved'),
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
            'message' => trans('plugins/real-estate::real-estate.api_messages.seo_settings_updated'),
        ]);
    }

    /**
     * Get navigation settings
     */
    public function getNavigationSetting(): JsonResponse
    {
        $defaultHeaderNav = (array) trans('plugins/real-estate::real-estate.defaults.navigation_header');

        $raw = setting('weconstruction_header_nav_json');
        $nav = $raw ? (json_decode($raw, true) ?: $defaultHeaderNav) : $defaultHeaderNav;

        return response()->json([
            'success' => true,
            'data' => [
                'header_nav' => $nav,
            ],
            'message' => trans('plugins/real-estate::real-estate.api_messages.navigation_settings_retrieved'),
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
            'message' => trans('plugins/real-estate::real-estate.api_messages.navigation_settings_updated'),
        ]);
    }
}

