<?php

namespace Botble\RealEstate\Http\Controllers\Settings;

use Botble\Base\Supports\Breadcrumb;
use Botble\RealEstate\Forms\Settings\NavigationSettingForm;
use Botble\RealEstate\Http\Requests\Settings\NavigationSettingRequest;

class NavigationSettingController extends BaseSettingController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/real-estate::real-estate.navigation_settings'));
    }

    public function edit()
    {
        $this->pageTitle(trans('plugins/real-estate::real-estate.navigation_settings'));

        return NavigationSettingForm::create()->renderForm();
    }

    public function update(NavigationSettingRequest $request)
    {
        return $this->performUpdate($request->validated());
    }
}
