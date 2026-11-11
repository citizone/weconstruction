<?php

namespace Botble\RealEstate\Http\Controllers\Settings;

use Botble\Base\Supports\Breadcrumb;
use Botble\RealEstate\Http\Requests\Settings\QuotationSettingRequest;
use Illuminate\Contracts\View\View;

class QuotationSettingController extends BaseSettingController
{
    public static function getDefaultSettings(): array
    {
        return [
            'title' => trans('plugins/real-estate::real-estate.quotation.title'),
            'subtitle' => trans('plugins/real-estate::real-estate.quotation.subtitle'),
            'note' => trans('plugins/real-estate::real-estate.quotation.note'),
            'cta_text' => trans('plugins/real-estate::real-estate.quotation.cta_text'),
            'cta_link' => '/lien-he#consultation-form',
            'default_land_area' => 200,
            'default_basement_area' => 20,
            'packages' => (array) trans('plugins/real-estate::real-estate.quotation_defaults.packages'),
            'foundations' => (array) trans('plugins/real-estate::real-estate.quotation_defaults.foundations'),
            'floors' => (array) trans('plugins/real-estate::real-estate.quotation_defaults.floors'),
            'basements' => (array) trans('plugins/real-estate::real-estate.quotation_defaults.basements'),
            'ground_floor_heights' => (array) trans('plugins/real-estate::real-estate.quotation_defaults.ground_floor_heights'),
            'roofs' => (array) trans('plugins/real-estate::real-estate.quotation_defaults.roofs'),
            'yards' => (array) trans('plugins/real-estate::real-estate.quotation_defaults.yards'),
            'quotation_items' => (array) trans('plugins/real-estate::real-estate.quotation_defaults.quotation_items'),
        ];
    }

    public static function getSettings(): array
    {
        $raw = setting('weconstruction_quotation_settings');
        if (! $raw) {
            return self::getDefaultSettings();
        }

        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        if (! is_array($decoded) || empty($decoded)) {
            return self::getDefaultSettings();
        }

        return array_merge(self::getDefaultSettings(), $decoded);
    }

    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/real-estate::real-estate.quotation_settings'));
    }

    public function edit(): View
    {
        $this->pageTitle(trans('plugins/real-estate::real-estate.quotation_settings'));

        $config = self::getSettings();

        return view('plugins/real-estate::settings.quotation', compact('config'));
    }

    public function update(QuotationSettingRequest $request)
    {
        $payload = $request->validated();

        if ($request->has('weconstruction_quotation_settings') && is_string($request->input('weconstruction_quotation_settings')) && ! empty($request->input('weconstruction_quotation_settings'))) {
            $jsonDecoded = json_decode($request->input('weconstruction_quotation_settings'), true);
            if (is_array($jsonDecoded)) {
                $cleaned = $jsonDecoded;
            }
        }

        if (! isset($cleaned)) {
            $cleaned = [
                'title' => (string) ($payload['title'] ?? trans('plugins/real-estate::real-estate.quotation.title')),
                'subtitle' => (string) ($payload['subtitle'] ?? ''),
                'note' => (string) ($payload['note'] ?? ''),
                'cta_text' => (string) ($payload['cta_text'] ?? trans('plugins/real-estate::real-estate.quotation.cta_text')),
                'cta_link' => (string) ($payload['cta_link'] ?? '/lien-he#consultation-form'),
                'default_land_area' => (float) ($payload['default_land_area'] ?? 200),
                'default_basement_area' => (float) ($payload['default_basement_area'] ?? 20),
                'packages' => array_values(array_filter((array) ($payload['packages'] ?? []), fn ($i) => ! empty($i['name']))),
                'foundations' => array_values(array_filter((array) ($payload['foundations'] ?? []), fn ($i) => ! empty($i['name']))),
                'floors' => array_values(array_filter((array) ($payload['floors'] ?? []), fn ($i) => ! empty($i['name']))),
                'basements' => array_values(array_filter((array) ($payload['basements'] ?? []), fn ($i) => ! empty($i['name']))),
                'ground_floor_heights' => array_values(array_filter((array) ($payload['ground_floor_heights'] ?? []), fn ($i) => ! empty($i['name']))),
                'roofs' => array_values(array_filter((array) ($payload['roofs'] ?? []), fn ($i) => ! empty($i['name']))),
                'yards' => array_values(array_filter((array) ($payload['yards'] ?? []), fn ($i) => ! empty($i['name']))),
                'quotation_items' => array_values(array_filter((array) ($payload['quotation_items'] ?? []), fn ($i) => ! empty($i['name']))),
            ];
        }

        $jsonString = json_encode($cleaned, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $this->performUpdate([
            'weconstruction_quotation_settings' => $jsonString,
        ]);
    }
}

