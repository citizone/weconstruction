<?php

namespace Botble\RealEstate\Http\Controllers\Settings;

use Botble\Base\Supports\Breadcrumb;
use Botble\RealEstate\Forms\Settings\FrontendSettingForm;
use Botble\RealEstate\Http\Requests\Settings\FrontendSettingRequest;

class FrontendSettingController extends BaseSettingController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/real-estate::real-estate.frontend_settings'));
    }

    public function edit()
    {
        $this->pageTitle(trans('plugins/real-estate::real-estate.frontend_settings'));

        return FrontendSettingForm::create()->renderForm();
    }

    public function update(FrontendSettingRequest $request)
    {
        return $this->performUpdate($request->validated());
    }
}
