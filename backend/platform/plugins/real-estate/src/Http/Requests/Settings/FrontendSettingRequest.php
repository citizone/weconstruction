<?php

namespace Botble\RealEstate\Http\Requests\Settings;

use Botble\Support\Http\Requests\Request;

class FrontendSettingRequest extends Request
{
    public function rules(): array
    {
        return [
            'weconstruction_auto_cache_refresh' => ['nullable', 'boolean'],
            'weconstruction_hotline' => ['nullable', 'string', 'max:60'],
            'weconstruction_phone_secondary' => ['nullable', 'string', 'max:60'],
            'weconstruction_contact_email' => ['nullable', 'email', 'max:120'],
            'weconstruction_email_support' => ['nullable', 'email', 'max:120'],
            'weconstruction_address' => ['nullable', 'string', 'max:255'],
            'weconstruction_working_hours' => ['nullable', 'string', 'max:150'],
            'weconstruction_map_iframe' => ['nullable', 'string', 'max:1000'],
            'weconstruction_social_zalo' => ['nullable', 'string', 'max:255'],
            'weconstruction_social_facebook' => ['nullable', 'string', 'max:255'],
            'weconstruction_social_tiktok' => ['nullable', 'string', 'max:255'],
            'weconstruction_social_youtube' => ['nullable', 'string', 'max:255'],
            'weconstruction_logo' => ['nullable', 'string', 'max:255'],
            'weconstruction_logo_dark' => ['nullable', 'string', 'max:255'],
            'weconstruction_favicon' => ['nullable', 'string', 'max:255'],
            'weconstruction_header_cta_text' => ['nullable', 'string', 'max:100'],
            'weconstruction_header_cta_link' => ['nullable', 'string', 'max:255'],
            'weconstruction_footer_company_name' => ['nullable', 'string', 'max:255'],
            'weconstruction_footer_tax_id' => ['nullable', 'string', 'max:50'],
            'weconstruction_footer_about_text' => ['nullable', 'string', 'max:1000'],
            'weconstruction_footer_copyright' => ['nullable', 'string', 'max:255'],
            'weconstruction_hero_title' => ['nullable', 'string', 'max:255'],
            'weconstruction_hero_subtitle' => ['nullable', 'string', 'max:500'],
            'weconstruction_hero_banner_image' => ['nullable', 'string', 'max:255'],
            'weconstruction_hero_video_url' => ['nullable', 'string', 'max:500'],
            'weconstruction_hero_video_media_path' => ['nullable', 'string', 'max:500'],
            'weconstruction_trust_intro_image' => ['nullable', 'string', 'max:500'],
            'weconstruction_about_overview_image' => ['nullable', 'string', 'max:500'],
            'weconstruction_about_vision_image' => ['nullable', 'string', 'max:500'],
            'weconstruction_about_mission_image' => ['nullable', 'string', 'max:500'],
            'weconstruction_about_portfolio_image' => ['nullable', 'string', 'max:500'],
            'weconstruction_default_page_banner' => ['nullable', 'string', 'max:255'],
            'weconstruction_default_page_banner_mobile' => ['nullable', 'string', 'max:255'],
            'weconstruction_about_banner' => ['nullable', 'string', 'max:255'],
            'weconstruction_projects_banner' => ['nullable', 'string', 'max:255'],
            'weconstruction_models_banner' => ['nullable', 'string', 'max:255'],
            'weconstruction_services_banner' => ['nullable', 'string', 'max:255'],
            'weconstruction_pricing_banner' => ['nullable', 'string', 'max:255'],
            'weconstruction_news_banner' => ['nullable', 'string', 'max:255'],
            'weconstruction_contact_banner' => ['nullable', 'string', 'max:255'],
            'weconstruction_contact_sidebar_image' => ['nullable', 'string', 'max:255'],
            'weconstruction_metrics_json' => ['nullable', 'string'],
            'weconstruction_home_values_json' => ['nullable', 'string'],
            'weconstruction_about_overview_json' => ['nullable', 'string'],
            'weconstruction_about_story_json' => ['nullable', 'string'],
            'weconstruction_company_values_json' => ['nullable', 'string'],
            'weconstruction_service_highlights_json' => ['nullable', 'string'],
            'weconstruction_process_steps_json' => ['nullable', 'string'],
            'metrics' => ['nullable', 'array'],
            'metrics.*.value' => ['nullable', 'string', 'max:100'],
            'metrics.*.label' => ['nullable', 'string', 'max:255'],
            'service_highlights' => ['nullable', 'array'],
            'process_steps' => ['nullable', 'array'],
        ];
    }
}
