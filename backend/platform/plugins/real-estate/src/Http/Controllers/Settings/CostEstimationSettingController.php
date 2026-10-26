<?php

namespace Botble\RealEstate\Http\Controllers\Settings;

use Botble\Base\Supports\Breadcrumb;
use Botble\RealEstate\Http\Requests\Settings\CostEstimationSettingRequest;
use Illuminate\Contracts\View\View;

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
                ['id' => 'mong_don', 'name' => 'Móng đơn', 'percent' => 30, 'description' => '30% diện tích sàn trệt'],
                ['id' => 'mong_bang', 'name' => 'Móng băng', 'percent' => 50, 'description' => '50% diện tích sàn trệt'],
                ['id' => 'mong_coc', 'name' => 'Móng cọc', 'percent' => 40, 'description' => '40% diện tích sàn trệt (chưa tính cọc)'],
                ['id' => 'mong_be', 'name' => 'Móng bè', 'percent' => 70, 'description' => '70% diện tích sàn trệt'],
            ],
            'floors' => [
                ['id' => 'tang_1', 'name' => '1 tầng (trệt)', 'value' => 1],
                ['id' => 'tang_2', 'name' => '2 tầng (1 trệt 1 lầu)', 'value' => 2],
                ['id' => 'tang_3', 'name' => '3 tầng', 'value' => 3],
                ['id' => 'tang_4', 'name' => '4 tầng', 'value' => 4],
                ['id' => 'tang_5', 'name' => '5 tầng', 'value' => 5],
                ['id' => 'tang_6', 'name' => '6 tầng', 'value' => 6],
            ],
            'roofs' => [
                ['id' => 'mai_ton', 'name' => 'Mái tôn', 'percent' => 30, 'description' => '30% diện tích'],
                ['id' => 'mai_btct', 'name' => 'Mái bê tông cốt thép', 'percent' => 50, 'description' => '50% diện tích'],
                ['id' => 'mai_ngoi_sat', 'name' => 'Mái ngói kèo sắt', 'percent' => 70, 'description' => '70% diện tích nghiêng'],
                ['id' => 'mai_ngoi_btct', 'name' => 'Mái ngói BTCT', 'percent' => 100, 'description' => '100% diện tích'],
            ],
            'yards' => [
                ['id' => 'khong_san', 'name' => 'Không có sân', 'percent' => 0],
                ['id' => 'san_co_mong', 'name' => 'Sân trước / sau (có móng)', 'percent' => 50],
                ['id' => 'san_khong_mong', 'name' => 'Sân trước / sau (không móng)', 'percent' => 30],
            ],
            'packages' => [
                ['id' => 'goi_tho', 'name' => 'Thi công phần thô', 'price' => 3800000, 'description' => 'Nhân công & vật tư phần thô'],
                ['id' => 'goi_tieu_chuan', 'name' => 'Xây nhà trọn gói - tiêu chuẩn', 'price' => 7500000, 'description' => 'Vật tư khá, hoàn thiện trọn gói chất lượng'],
                ['id' => 'goi_nang_cao', 'name' => 'Xây nhà trọn gói - nâng cao', 'price' => 9000000, 'description' => 'Vật tư cao cấp, thiết bị hoàn thiện hiện đại'],
            ],
        ];
    }

    public static function getSettings(): array
    {
        $raw = setting('weconstruction_cost_estimation_settings');
        if (!$raw) {
            return self::getDefaultSettings();
        }

        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        if (!is_array($decoded) || empty($decoded)) {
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

        $jsonString = json_encode($cleaned, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $this->performUpdate([
            'weconstruction_cost_estimation_settings' => $jsonString,
        ]);
    }
}
