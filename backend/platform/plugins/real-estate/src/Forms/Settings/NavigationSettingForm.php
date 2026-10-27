<?php

namespace Botble\RealEstate\Forms\Settings;

use Botble\Base\Forms\FieldOptions\HiddenFieldOption;
use Botble\Base\Forms\Fields\HiddenField;
use Botble\RealEstate\Http\Requests\Settings\NavigationSettingRequest;
use Botble\Setting\Forms\SettingForm;

class NavigationSettingForm extends SettingForm
{
    public function setup(): void
    {
        parent::setup();

        $defaultHeaderNav = json_encode([
            ['label' => 'Giới thiệu', 'pageHref' => '/gioi-thieu'],
            ['label' => 'Dịch vụ', 'pageHref' => '/dich-vu'],
            ['label' => 'Dự án', 'pageHref' => '/du-an'],
            ['label' => 'Sản phẩm', 'pageHref' => '/danh-muc-san-pham'],
            ['label' => 'Báo giá', 'pageHref' => '/bao-gia'],
            ['label' => 'Bài viết', 'pageHref' => '/tin-tuc'],
            ['label' => 'Liên hệ', 'pageHref' => '/lien-he'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $defaultExploreLinks = json_encode([
            ['label' => 'Giới thiệu', 'url' => '/gioi-thieu'],
            ['label' => 'Dịch vụ', 'url' => '/dich-vu'],
            ['label' => 'Dự án', 'url' => '/du-an'],
            ['label' => 'Sản phẩm', 'url' => '/danh-muc-san-pham'],
            ['label' => 'Bài viết', 'url' => '/tin-tuc'],
            ['label' => 'Liên hệ', 'url' => '/lien-he'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $defaultServicesLinks = json_encode([
            ['label' => 'Báo giá', 'url' => '/bao-gia'],
            ['label' => 'Quy trình', 'url' => '/process'],
            ['label' => 'Nhận tư vấn', 'url' => '/lien-he#consultation-form'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this
            ->template('plugins/real-estate::settings.navigation-settings')
            ->setSectionTitle(trans('plugins/real-estate::real-estate.navigation_settings'))
            ->setSectionDescription(trans('plugins/real-estate::real-estate.navigation_settings_description'))
            ->setValidatorClass(NavigationSettingRequest::class)
            ->add(
                'weconstruction_header_nav_json',
                HiddenField::class,
                HiddenFieldOption::make()
                    ->value(setting('weconstruction_header_nav_json', $defaultHeaderNav))
            )
            ->add(
                'weconstruction_footer_explore_links_json',
                HiddenField::class,
                HiddenFieldOption::make()
                    ->value(setting('weconstruction_footer_explore_links_json', $defaultExploreLinks))
            )
            ->add(
                'weconstruction_footer_services_links_json',
                HiddenField::class,
                HiddenFieldOption::make()
                    ->value(setting('weconstruction_footer_services_links_json', $defaultServicesLinks))
            );
    }
}
