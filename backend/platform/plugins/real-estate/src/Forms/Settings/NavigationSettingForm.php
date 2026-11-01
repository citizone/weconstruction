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

        $defaultHeaderNav = json_encode((array) trans('plugins/real-estate::real-estate.defaults.navigation_header'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $defaultExploreLinks = json_encode((array) trans('plugins/real-estate::real-estate.defaults.navigation_explore'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $defaultServicesLinks = json_encode((array) trans('plugins/real-estate::real-estate.defaults.navigation_services'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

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
