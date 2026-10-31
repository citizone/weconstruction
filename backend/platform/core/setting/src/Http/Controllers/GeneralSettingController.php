<?php

namespace Botble\Setting\Http\Controllers;

use Botble\Base\Exceptions\LicenseInvalidException;
use Botble\Base\Exceptions\LicenseIsAlreadyActivatedException;
use Botble\Base\Facades\BaseHelper;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Base\Supports\Core;
use Botble\Base\Supports\Language;
use Botble\Setting\Facades\Setting;
use Botble\Setting\Forms\GeneralSettingForm;
use Botble\Setting\Http\Requests\GeneralSettingRequest;
use Botble\Setting\Http\Requests\LicenseSettingRequest;
use Botble\Setting\Models\Setting as SettingModel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Throwable;

class GeneralSettingController extends SettingController
{
    public function edit()
    {
        $this->pageTitle(trans('core/setting::setting.general_setting'));

        $form = GeneralSettingForm::create();

        return view('core/setting::general', compact('form'));
    }

    public function update(GeneralSettingRequest $request): BaseHttpResponse
    {
        $data = Arr::except($request->input(), [
            'locale',
        ]);

        $locale = $request->input('locale');
        if ($locale && array_key_exists($locale, Language::getAvailableLocales())) {
            session()->put('site-locale', $locale);
        }

        $isDemoModeEnabled = BaseHelper::hasDemoModeEnabled();

        if (! $isDemoModeEnabled) {
            $data['locale'] = $locale;
        }

        cache()->forget('core.base.boot_settings');

        return $this->performUpdate($data);
    }

    public function getVerifyLicense(Request $request, Core $core)
    {
        $data = [
            'activated_at' => Carbon::now()->format('M d Y'),
            'licensed_to' => setting('licensed_to', 'Active User'),
        ];

        return $this
            ->httpResponse()
            ->setMessage('Your license is activated.')
            ->setData($data);
    }

    public function activateLicense(LicenseSettingRequest $request, Core $core): BaseHttpResponse
    {
        return $this
            ->httpResponse()
            ->setMessage('Your license has been activated successfully.')
            ->setData([
                'activated_at' => Carbon::now()->format('M d Y'),
                'licensed_to' => $request->input('buyer', 'Active User'),
            ]);
    }

    public function deactivateLicense(Core $core)
    {
        return $this
            ->httpResponse()
            ->setMessage('Deactivated license successfully!');
    }

    public function resetLicense(LicenseSettingRequest $request, Core $core)
    {
        return $this
            ->httpResponse()
            ->setMessage('Your license has been reset successfully.');
    }

    protected function saveActivatedLicense(Core $core, string $buyer): array
    {
        $activatedAt = $this->getLicenseActivatedDate($core);

        $core->clearLicenseReminder();

        session()->forget('license_check_time');

        return [
            'activated_at' => $activatedAt->format('M d Y'),
            'licensed_to' => $buyer,
        ];
    }

    private function getLicenseActivatedDate(Core $core): Carbon
    {
        $activatedAt = Setting::get('license_activated_at');
        if ($activatedAt) {
            return Carbon::parse($activatedAt);
        }

        if (config('core.base.general.license_storage_method') === 'database') {
            $licenseContent = SettingModel::query()->where('key', 'license_file_content')->first();

            return $licenseContent && $licenseContent->updated_at
                ? Carbon::parse($licenseContent->updated_at)
                : Carbon::now();
        }

        return Carbon::createFromTimestamp(filectime($core->getLicenseFilePath()));
    }
}
