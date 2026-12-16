<?php

namespace Botble\RealEstate\Forms\Settings;

use Botble\Base\Forms\FieldOptions\HiddenFieldOption;
use Botble\Base\Forms\FieldOptions\MediaFileFieldOption;
use Botble\Base\Forms\FieldOptions\MediaImageFieldOption;
use Botble\Base\Forms\FieldOptions\OnOffFieldOption;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\HiddenField;
use Botble\Base\Forms\Fields\MediaFileField;
use Botble\Base\Forms\Fields\MediaImageField;
use Botble\Base\Forms\Fields\OnOffField;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\Base\Forms\Fields\TextField;
use Botble\RealEstate\Http\Requests\Settings\FrontendSettingRequest;
use Botble\Setting\Forms\SettingForm;

class FrontendSettingForm extends SettingForm
{
    public function setup(): void
    {
        parent::setup();

        $this
            ->template('plugins/real-estate::settings.frontend-settings')
            ->setSectionTitle(trans('plugins/real-estate::real-estate.frontend_settings'))
            ->setSectionDescription(trans('plugins/real-estate::real-estate.frontend_settings_description'))
            ->setValidatorClass(FrontendSettingRequest::class)
            ->add(
                'weconstruction_auto_cache_refresh',
                OnOffField::class,
                OnOffFieldOption::make()
                    ->label('Tự động xóa cache & làm ấm Frontend khi cập nhật nội dung/hình ảnh mới')
                    ->defaultValue(true)
                    ->value(setting('weconstruction_auto_cache_refresh', true))
            )
            ->add(
                'weconstruction_hotline',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.hotline'))
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.hotline'))
                    ->value(setting('weconstruction_hotline', '0961616150'))
            )
            ->add(
                'weconstruction_phone_secondary',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.phone_secondary'))
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.phone_secondary'))
                    ->value(setting('weconstruction_phone_secondary', '0961616150'))
            )
            ->add(
                'weconstruction_contact_email',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.contact_email'))
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.contact_email'))
                    ->value(setting('weconstruction_contact_email', 'congtywecons@gmail.com'))
            )
            ->add(
                'weconstruction_email_support',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.email_support'))
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.email_support'))
                    ->value(setting('weconstruction_email_support', 'congtywecons@gmail.com'))
            )
            ->add(
                'weconstruction_address',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.address'))
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.address'))
                    ->value(setting('weconstruction_address', trans('plugins/real-estate::real-estate.defaults.address')))
            )
            ->add(
                'weconstruction_working_hours',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.working_hours'))
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.working_hours'))
                    ->value(setting('weconstruction_working_hours', trans('plugins/real-estate::real-estate.defaults.working_hours')))
            )
            ->add(
                'weconstruction_map_iframe',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.map_iframe'))
                    ->rows(2)
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.map_iframe'))
                    ->value(setting('weconstruction_map_iframe', 'https://maps.google.com/maps?q=14B-C%20Cong%20Quynh%2C%20Phuong%20Cau%20Ong%20Lanh%2C%20Ho%20Chi%20Minh%20City&t=&z=15&ie=UTF8&iwloc=&output=embed'))
            )
            ->add(
                'weconstruction_social_zalo',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.social_zalo'))
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.social_zalo'))
                    ->value(setting('weconstruction_social_zalo', 'https://zalo.me/0961616150'))
            )
            ->add(
                'weconstruction_social_facebook',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.social_facebook'))
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.social_facebook'))
                    ->value(setting('weconstruction_social_facebook', 'https://www.facebook.com/'))
            )
            ->add(
                'weconstruction_social_tiktok',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.social_tiktok'))
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.social_tiktok'))
                    ->value(setting('weconstruction_social_tiktok', 'https://www.tiktok.com/'))
            )
            ->add(
                'weconstruction_social_youtube',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.social_youtube'))
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.social_youtube'))
                    ->value(setting('weconstruction_social_youtube', ''))
            )
            ->add(
                'weconstruction_logo',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.logo'))
                    ->value($this->cleanMediaSetting('weconstruction_logo', 'logo/logo.png'))
            )
            ->add(
                'weconstruction_logo_dark',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.logo_dark'))
                    ->value($this->cleanMediaSetting('weconstruction_logo_dark', 'logo/logo.png'))
            )
            ->add(
                'weconstruction_favicon',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.favicon'))
                    ->value($this->cleanMediaSetting('weconstruction_favicon', 'logo/favicon.ico'))
            )
            ->add(
                'weconstruction_header_cta_text',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.header_cta_text'))
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.header_cta_text'))
                    ->value(setting('weconstruction_header_cta_text', trans('plugins/real-estate::real-estate.defaults.header_cta_text')))
            )
            ->add(
                'weconstruction_header_cta_link',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.header_cta_link'))
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.header_cta_link'))
                    ->value(setting('weconstruction_header_cta_link', '/lien-he#consultation-form'))
            )
            ->add(
                'weconstruction_footer_company_name',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.footer_company_name'))
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.footer_company_name'))
                    ->value(setting('weconstruction_footer_company_name', trans('plugins/real-estate::real-estate.defaults.footer_company_name')))
            )
            ->add(
                'weconstruction_footer_tax_id',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.footer_tax_id'))
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.footer_tax_id'))
                    ->value(setting('weconstruction_footer_tax_id', '0305361561'))
            )
            ->add(
                'weconstruction_footer_about_text',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.footer_about_text'))
                    ->rows(3)
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.footer_about_text'))
                    ->value(setting('weconstruction_footer_about_text', trans('plugins/real-estate::real-estate.defaults.footer_about_text')))
            )
            ->add(
                'weconstruction_footer_copyright',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.footer_copyright'))
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.footer_copyright'))
                    ->value(setting('weconstruction_footer_copyright', trans('plugins/real-estate::real-estate.defaults.footer_copyright')))
            )
            ->add(
                'weconstruction_hero_title',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.hero_title'))
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.hero_title'))
                    ->value(setting('weconstruction_hero_title', trans('plugins/real-estate::real-estate.defaults.hero_title')))
            )
            ->add(
                'weconstruction_hero_subtitle',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.hero_subtitle'))
                    ->rows(2)
                    ->placeholder(trans('plugins/real-estate::real-estate.placeholders.hero_subtitle'))
                    ->value(setting('weconstruction_hero_subtitle', trans('plugins/real-estate::real-estate.defaults.hero_subtitle')))
            )
            ->add(
                'weconstruction_hero_banner_image',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.hero_banner_image'))
                    ->value(setting('weconstruction_hero_banner_image'))
            )
            ->add(
                'weconstruction_hero_video_url',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.hero_video_url'))
                    ->helperText(trans('plugins/real-estate::real-estate.fields.hero_video_url_helper'))
                    ->placeholder('https://admin.wecons.vn/storage/introwecons.mp4')
                    ->value(setting('weconstruction_hero_video_url', 'https://admin.wecons.vn/storage/introwecons.mp4'))
            )
            ->add(
                'weconstruction_hero_video_media_path',
                MediaFileField::class,
                MediaFileFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.hero_video_file'))
                    ->value(setting('weconstruction_hero_video_media_path'))
            )
            ->add(
                'weconstruction_trust_intro_image',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.trust_intro_image'))
                    ->value($this->cleanMediaSetting('weconstruction_trust_intro_image', 'banners/bg-3.webp'))
            )
            ->add(
                'weconstruction_about_overview_image',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.about_overview_image'))
                    ->value($this->cleanMediaSetting('weconstruction_about_overview_image', 'banners/bg-3.webp'))
            )
            ->add(
                'weconstruction_about_vision_image',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.about_vision_image'))
                    ->value($this->cleanMediaSetting('weconstruction_about_vision_image', 'about/imae-home-1.webp'))
            )
            ->add(
                'weconstruction_about_mission_image',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.about_mission_image'))
                    ->value($this->cleanMediaSetting('weconstruction_about_mission_image', 'about/image-1.webp'))
            )
            ->add(
                'weconstruction_about_portfolio_image',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.about_portfolio_image'))
                    ->value($this->cleanMediaSetting('weconstruction_about_portfolio_image', 'about/image-2.webp'))
            )
            ->add(
                'weconstruction_default_page_banner',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.default_page_banner'))
                    ->value($this->cleanMediaSetting('weconstruction_default_page_banner', 'banners/pg.webp'))
            )
            ->add(
                'weconstruction_default_page_banner_mobile',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.default_page_banner_mobile'))
                    ->value($this->cleanMediaSetting('weconstruction_default_page_banner_mobile', 'banners/pg-mobile.webp'))
            )
            ->add(
                'weconstruction_about_banner',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.about_banner'))
                    ->value($this->cleanMediaSetting('weconstruction_about_banner', 'banners/bg-3.webp'))
            )
            ->add(
                'weconstruction_projects_banner',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.projects_banner'))
                    ->value($this->cleanMediaSetting('weconstruction_projects_banner', 'banners/pg.webp'))
            )
            ->add(
                'weconstruction_models_banner',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.models_banner'))
                    ->value($this->cleanMediaSetting('weconstruction_models_banner', 'banners/pg.webp'))
            )
            ->add(
                'weconstruction_services_banner',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.services_banner'))
                    ->value($this->cleanMediaSetting('weconstruction_services_banner', 'banners/pg.webp'))
            )
            ->add(
                'weconstruction_pricing_banner',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.pricing_banner'))
                    ->value($this->cleanMediaSetting('weconstruction_pricing_banner', 'banners/pg.webp'))
            )
            ->add(
                'weconstruction_news_banner',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.news_banner'))
                    ->value($this->cleanMediaSetting('weconstruction_news_banner', 'banners/pg.webp'))
            )
            ->add(
                'weconstruction_contact_banner',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.contact_banner'))
                    ->value($this->cleanMediaSetting('weconstruction_contact_banner', 'banners/pg.webp'))
            )
            ->add(
                'weconstruction_contact_sidebar_image',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.fields.contact_sidebar_image'))
                    ->value($this->cleanMediaSetting('weconstruction_contact_sidebar_image', 'services/image-3.webp'))
            )
            ->add(
                'weconstruction_metrics_json',
                HiddenField::class,
                HiddenFieldOption::make()
                    ->value(setting('weconstruction_metrics_json'))
            )
            ->add(
                'weconstruction_home_values_json',
                HiddenField::class,
                HiddenFieldOption::make()
                    ->value(setting('weconstruction_home_values_json'))
            )
            ->add(
                'weconstruction_about_overview_json',
                HiddenField::class,
                HiddenFieldOption::make()
                    ->value(setting('weconstruction_about_overview_json'))
            )
            ->add(
                'weconstruction_about_story_json',
                HiddenField::class,
                HiddenFieldOption::make()
                    ->value(setting('weconstruction_about_story_json'))
            )
            ->add(
                'weconstruction_company_values_json',
                HiddenField::class,
                HiddenFieldOption::make()
                    ->value(setting('weconstruction_company_values_json'))
            )
            ->add(
                'weconstruction_service_highlights_json',
                HiddenField::class,
                HiddenFieldOption::make()
                    ->value(setting('weconstruction_service_highlights_json'))
            )
            ->add(
                'weconstruction_process_steps_json',
                HiddenField::class,
                HiddenFieldOption::make()
                    ->value(setting('weconstruction_process_steps_json'))
            );
    }

    protected function cleanMediaSetting(string $key, string $default): string
    {
        $value = (string) setting($key, $default);
        $clean = ltrim(str_replace(['/images/', 'images/'], '', $value), '/');

        return $clean ?: $default;
    }
}
