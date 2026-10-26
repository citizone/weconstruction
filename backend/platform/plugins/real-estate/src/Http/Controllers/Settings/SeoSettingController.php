<?php

namespace Botble\RealEstate\Http\Controllers\Settings;

use Botble\Base\Supports\Breadcrumb;
use Botble\RealEstate\Forms\Settings\SeoSettingForm;
use Botble\RealEstate\Http\Requests\Settings\SeoSettingRequest;

class SeoSettingController extends BaseSettingController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/real-estate::real-estate.seo_settings'));
    }

    public function edit()
    {
        $this->pageTitle(trans('plugins/real-estate::real-estate.seo_settings'));

        return SeoSettingForm::create()->renderForm();
    }

    public function update(SeoSettingRequest $request)
    {
        return $this->performUpdate($request->validated());
    }
}
