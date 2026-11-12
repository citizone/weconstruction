<?php

namespace Botble\RealEstate\Http\Controllers\Settings;

use Botble\Base\Supports\Breadcrumb;
use Botble\RealEstate\Http\Requests\Settings\CostEstimationSettingRequest;
use Botble\RealEstate\Models\CostEstimationSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;

class CostEstimationSettingController extends BaseSettingController
{
    public static function getDefaultSettings(): array
    {
        return [
            'title' => trans('plugins/real-estate::real-estate.cost_estimation_settings'),
            'subtitle' => trans('plugins/real-estate::real-estate.cost_estimation.tool_subtitle'),
            'note' => trans('plugins/real-estate::real-estate.cost_estimation.tool_note'),
            'cta_text' => trans('plugins/real-estate::real-estate.cost_estimation.cta_text'),
            'cta_link' => '/lien-he#consultation-form',
            'foundations' => [
                ['id' => 'mong_don', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_foundations.mong_don'), 'percent' => 30, 'description' => trans('plugins/real-estate::real-estate.cost_estimation.default_foundations.mong_don_desc')],
                ['id' => 'mong_bang', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_foundations.mong_bang'), 'percent' => 50, 'description' => trans('plugins/real-estate::real-estate.cost_estimation.default_foundations.mong_bang_desc')],
                ['id' => 'mong_coc', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_foundations.mong_coc'), 'percent' => 40, 'description' => trans('plugins/real-estate::real-estate.cost_estimation.default_foundations.mong_coc_desc')],
                ['id' => 'mong_be', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_foundations.mong_be'), 'percent' => 70, 'description' => trans('plugins/real-estate::real-estate.cost_estimation.default_foundations.mong_be_desc')],
            ],
            'floors' => [
                ['id' => 'tang_1', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_floors.tang_1'), 'value' => 1],
                ['id' => 'tang_2', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_floors.tang_2'), 'value' => 2],
                ['id' => 'tang_3', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_floors.tang_3'), 'value' => 3],
                ['id' => 'tang_4', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_floors.tang_4'), 'value' => 4],
                ['id' => 'tang_5', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_floors.tang_5'), 'value' => 5],
                ['id' => 'tang_6', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_floors.tang_6'), 'value' => 6],
            ],
            'roofs' => [
                ['id' => 'mai_ton', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_roofs.mai_ton'), 'percent' => 30, 'description' => trans('plugins/real-estate::real-estate.cost_estimation.default_roofs.mai_ton_desc')],
                ['id' => 'mai_btct', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_roofs.mai_btct'), 'percent' => 50, 'description' => trans('plugins/real-estate::real-estate.cost_estimation.default_roofs.mai_btct_desc')],
                ['id' => 'mai_ngoi_sat', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_roofs.mai_ngoi_sat'), 'percent' => 70, 'description' => trans('plugins/real-estate::real-estate.cost_estimation.default_roofs.mai_ngoi_sat_desc')],
                ['id' => 'mai_ngoi_btct', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_roofs.mai_ngoi_btct'), 'percent' => 100, 'description' => trans('plugins/real-estate::real-estate.cost_estimation.default_roofs.mai_ngoi_btct_desc')],
            ],
            'yards' => [
                ['id' => 'khong_san', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_yards.khong_san'), 'percent' => 0],
                ['id' => 'san_co_mong', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_yards.san_co_mong'), 'percent' => 50],
                ['id' => 'san_khong_mong', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_yards.san_khong_mong'), 'percent' => 30],
            ],
            'packages' => [
                ['id' => 'goi_tho', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_packages.goi_tho'), 'price' => 3800000, 'description' => trans('plugins/real-estate::real-estate.cost_estimation.default_packages.goi_tho_desc')],
                ['id' => 'goi_tieu_chuan', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_packages.goi_tieu_chuan'), 'price' => 7500000, 'description' => trans('plugins/real-estate::real-estate.cost_estimation.default_packages.goi_tieu_chuan_desc')],
                ['id' => 'goi_nang_cao', 'name' => trans('plugins/real-estate::real-estate.cost_estimation.default_packages.goi_nang_cao'), 'price' => 9000000, 'description' => trans('plugins/real-estate::real-estate.cost_estimation.default_packages.goi_nang_cao_desc')],
            ],
        ];
    }

    public static function getSettings(): array
    {
        if (Schema::hasTable('cost_estimation_settings')) {
            $record = CostEstimationSetting::query()->first();
            if ($record) {
                return array_merge(self::getDefaultSettings(), array_filter([
                    'title' => $record->title,
                    'subtitle' => $record->subtitle,
                    'note' => $record->note,
                    'cta_text' => $record->cta_text,
                    'cta_link' => $record->cta_link,
                    'foundations' => $record->foundations,
                    'floors' => $record->floors,
                    'roofs' => $record->roofs,
                    'yards' => $record->yards,
                    'packages' => $record->packages,
                ], fn ($val) => $val !== null));
            }
        }

        $raw = setting('weconstruction_cost_estimation_settings');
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
            ->add(trans('plugins/real-estate::real-estate.cost_estimation_settings'));
    }

    public function edit(): View
    {
        $this->pageTitle(trans('plugins/real-estate::real-estate.cost_estimation_settings'));

        $config = self::getSettings();

        return view('plugins/real-estate::settings.cost-estimation', compact('config'));
    }

    public function update(CostEstimationSettingRequest $request)
    {
        $payload = $request->validated();

        if ($request->has('weconstruction_cost_estimation_settings') && is_string($request->input('weconstruction_cost_estimation_settings')) && !empty($request->input('weconstruction_cost_estimation_settings'))) {
            $jsonDecoded = json_decode($request->input('weconstruction_cost_estimation_settings'), true);
            if (is_array($jsonDecoded)) {
                $cleaned = $jsonDecoded;
            }
        }

        if (!isset($cleaned)) {
            $cleaned = [
                'title' => (string) ($payload['title'] ?? trans('plugins/real-estate::real-estate.cost_estimation_settings')),
                'subtitle' => (string) ($payload['subtitle'] ?? ''),
                'note' => (string) ($payload['note'] ?? ''),
                'cta_text' => (string) ($payload['cta_text'] ?? trans('plugins/real-estate::real-estate.cost_estimation.cta_text')),
                'cta_link' => (string) ($payload['cta_link'] ?? '/lien-he#consultation-form'),
                'foundations' => array_values(array_filter((array) ($payload['foundations'] ?? []), fn ($i) => !empty($i['name']))),
                'floors' => array_values(array_filter((array) ($payload['floors'] ?? []), fn ($i) => !empty($i['name']))),
                'roofs' => array_values(array_filter((array) ($payload['roofs'] ?? []), fn ($i) => !empty($i['name']))),
                'yards' => array_values(array_filter((array) ($payload['yards'] ?? []), fn ($i) => !empty($i['name']))),
                'packages' => array_values(array_filter((array) ($payload['packages'] ?? []), fn ($i) => !empty($i['name']))),
            ];
        }

        if (Schema::hasTable('cost_estimation_settings')) {
            $record = CostEstimationSetting::query()->first();
            if (! $record) {
                $record = new CostEstimationSetting();
            }

            $record->fill([
                'title' => $cleaned['title'] ?? null,
                'subtitle' => $cleaned['subtitle'] ?? null,
                'note' => $cleaned['note'] ?? null,
                'cta_text' => $cleaned['cta_text'] ?? null,
                'cta_link' => $cleaned['cta_link'] ?? null,
                'foundations' => $cleaned['foundations'] ?? [],
                'floors' => $cleaned['floors'] ?? [],
                'roofs' => $cleaned['roofs'] ?? [],
                'yards' => $cleaned['yards'] ?? [],
                'packages' => $cleaned['packages'] ?? [],
            ]);
            $record->save();
        }

        $jsonString = json_encode($cleaned, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $this->performUpdate([
            'weconstruction_cost_estimation_settings' => $jsonString,
        ]);
    }
}
