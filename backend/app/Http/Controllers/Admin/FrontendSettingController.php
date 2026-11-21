<?php

namespace App\Http\Controllers\Admin;

use App\Forms\FrontendSettingForm;
use App\Http\Requests\Admin\FrontendSettingRequest;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Setting\Http\Controllers\SettingController;

class FrontendSettingController extends SettingController
{
    public function edit()
    {
        $this->pageTitle('Cấu hình Frontend (Frontend Settings)');

        return FrontendSettingForm::create()->renderForm();
    }

    public function update(FrontendSettingRequest $request): BaseHttpResponse
    {
        $response = $this->performUpdate($request->validated());

        try {
            if (class_exists(\Botble\RealEstate\Services\FrontendCacheService::class)) {
                \Botble\RealEstate\Services\FrontendCacheService::purgeAndWarmup();
            }
        } catch (\Throwable) {
        }

        return $response;
    }
}
