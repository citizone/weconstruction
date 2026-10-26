<?php

namespace Botble\RealEstate\Forms\Settings;

use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\RealEstate\Http\Requests\Settings\NavigationSettingRequest;
use Botble\Setting\Forms\SettingForm;

class NavigationSettingForm extends SettingForm
{
    public function setup(): void
    {
        parent::setup();

        $formatJson = function (?string $raw, string $default): string {
            $value = setting($raw, $default);
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            return $value;
        };

        $defaultHeaderNav = json_encode([
            ['label' => 'Giới thiệu', 'pageHref' => '/gioi-thieu'],
            ['label' => 'Dịch vụ', 'pageHref' => '/dich-vu'],
            ['label' => 'Dự án', 'pageHref' => '/du-an'],
            ['label' => 'Sản phẩm', 'pageHref' => '/danh-muc-san-pham'],
            ['label' => 'Báo giá', 'pageHref' => '/bao-gia'],
            ['label' => 'Bài viết', 'pageHref' => '/bai-viet'],
            ['label' => 'Liên hệ', 'pageHref' => '/lien-he'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $defaultExploreLinks = json_encode([
            ['label' => 'Giới thiệu', 'url' => '/gioi-thieu'],
            ['label' => 'Dịch vụ', 'url' => '/dich-vu'],
            ['label' => 'Dự án', 'url' => '/du-an'],
            ['label' => 'Sản phẩm', 'url' => '/danh-muc-san-pham'],
            ['label' => 'Bài viết', 'url' => '/bai-viet'],
            ['label' => 'Liên hệ', 'url' => '/lien-he'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $defaultServicesLinks = json_encode([
            ['label' => 'Báo giá', 'url' => '/bao-gia'],
            ['label' => 'Quy trình', 'url' => '/process'],
            ['label' => 'Nhận tư vấn', 'url' => '/lien-he#consultation-form'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this
            ->setSectionTitle(trans('plugins/real-estate::real-estate.navigation_settings'))
            ->setSectionDescription(trans('plugins/real-estate::real-estate.navigation_settings_description'))
            ->setValidatorClass(NavigationSettingRequest::class)
            ->add(
                'weconstruction_header_nav_json',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.navigation.header_menu'))
                    ->rows(8)
                    ->helperText(trans('plugins/real-estate::real-estate.navigation.header_menu_helper'))
                    ->value($formatJson('weconstruction_header_nav_json', $defaultHeaderNav))
            )
            ->add(
                'weconstruction_footer_explore_links_json',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.navigation.footer_explore'))
                    ->rows(8)
                    ->helperText(trans('plugins/real-estate::real-estate.navigation.footer_links_helper'))
                    ->value($formatJson('weconstruction_footer_explore_links_json', $defaultExploreLinks))
            )
            ->add(
                'weconstruction_footer_services_links_json',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.navigation.footer_services'))
                    ->rows(6)
                    ->helperText(trans('plugins/real-estate::real-estate.navigation.footer_links_helper'))
                    ->value($formatJson('weconstruction_footer_services_links_json', $defaultServicesLinks))
            );
    }
}
