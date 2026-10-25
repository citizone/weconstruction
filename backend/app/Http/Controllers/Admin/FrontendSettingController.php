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
        return $this->performUpdate($request->validated());
    }
}
