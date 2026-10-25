<?php

namespace App\Http\Requests\Admin;

use Botble\Support\Http\Requests\Request;

class FrontendSettingRequest extends Request
{
    public function rules(): array
    {
        return [
            // Contact & Socials
            'hotline'                  => ['nullable', 'string', 'max:100'],
            'phone_secondary'          => ['nullable', 'string', 'max:100'],
            'contact_email'            => ['nullable', 'string', 'max:150'],
            'social_zalo'              => ['nullable', 'string', 'max:255'],
            'social_facebook'          => ['nullable', 'string', 'max:255'],
            'social_tiktok'            => ['nullable', 'string', 'max:255'],
            'social_youtube'           => ['nullable', 'string', 'max:255'],
            'address'                  => ['nullable', 'string', 'max:500'],
            'working_hours'            => ['nullable', 'string', 'max:255'],
            'map_iframe'               => ['nullable', 'string', 'max:2000'],

            // Branding & Logos
            'frontend_logo'            => ['nullable', 'string', 'max:255'],
            'frontend_logo_dark'       => ['nullable', 'string', 'max:255'],
            'frontend_favicon'         => ['nullable', 'string', 'max:255'],

            // Header & Menu
            'header_cta_text'          => ['nullable', 'string', 'max:100'],
            'header_cta_link'          => ['nullable', 'string', 'max:255'],
            'header_nav_json'          => ['nullable', 'string', 'max:10000'],

            // Footer
            'footer_company_name'      => ['nullable', 'string', 'max:255'],
            'footer_tax_id'            => ['nullable', 'string', 'max:100'],
            'footer_about_text'        => ['nullable', 'string', 'max:2000'],
            'footer_copyright'         => ['nullable', 'string', 'max:255'],
            'footer_explore_json'      => ['nullable', 'string', 'max:10000'],
            'footer_services_json'     => ['nullable', 'string', 'max:10000'],

            // Content & Editorial Text
            'frontend_site_title'      => ['nullable', 'string', 'max:255'],
            'frontend_site_description'=> ['nullable', 'string', 'max:1000'],
            'hero_title'               => ['nullable', 'string', 'max:255'],
            'hero_subtitle'            => ['nullable', 'string', 'max:1000'],
            'hero_banner_image'        => ['nullable', 'string', 'max:255'],
            'metrics_json'             => ['nullable', 'string', 'max:10000'],
            'featured_post_slugs'      => ['nullable', 'string', 'max:500'],
            'featured_project_slugs'   => ['nullable', 'string', 'max:500'],
        ];
    }
}
