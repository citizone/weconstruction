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
        $data = $request->validated();

        if ($request->has('metrics') && is_array($request->input('metrics'))) {
            $metrics = [];
            foreach ($request->input('metrics') as $item) {
                $val = trim((string) ($item['value'] ?? ''));
                $lbl = trim((string) ($item['label'] ?? ''));
                if ($val !== '' || $lbl !== '') {
                    $metrics[] = [
                        'value' => $val,
                        'label' => $lbl,
                    ];
                }
            }
            $data['weconstruction_metrics_json'] = json_encode(
                $metrics,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        }

        unset($data['metrics']);

        return $this->performUpdate($data);
    }
}
