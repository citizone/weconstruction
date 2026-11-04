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
            'packages' => [
                ['id' => 'standard', 'name' => 'Tiêu chuẩn', 'price' => 7500000, 'description' => 'Vật tư hoàn thiện khá, tối ưu chi phí'],
                ['id' => 'premium', 'name' => 'Cao cấp', 'price' => 9400000, 'description' => 'Vật tư hoàn thiện cao cấp, thẩm mỹ sang trọng'],
                ['id' => 'luxury', 'name' => 'Sang trọng', 'price' => 11000000, 'description' => 'Vật tư nhập khẩu cao cấp, đẳng cấp biệt thự'],
                ['id' => 'structural', 'name' => 'Thi công phần thô', 'price' => 3800000, 'description' => 'Vật tư thô và nhân công hoàn thiện'],
            ],
            'foundations' => [
                ['id' => 'mong_don', 'name' => 'Móng đơn', 'percent' => 30, 'description' => 'Phù hợp công trình tải nhỏ, nền đất tốt'],
                ['id' => 'mong_bang', 'name' => 'Móng băng', 'percent' => 50, 'description' => 'Phổ biến cho nhà phố 2-4 tầng'],
                ['id' => 'mong_coc', 'name' => 'Móng cọc (đài móng)', 'percent' => 40, 'description' => 'Nền đất yếu, ép cọc BTCT'],
                ['id' => 'mong_be', 'name' => 'Móng bè', 'percent' => 70, 'description' => 'Nhà có hầm hoặc nền địa chất phức tạp'],
            ],
            'floors' => [
                ['id' => 'tang_1', 'name' => '1 tầng', 'value' => 1],
                ['id' => 'tang_2', 'name' => '2 tầng', 'value' => 2],
                ['id' => 'tang_3', 'name' => '3 tầng', 'value' => 3],
                ['id' => 'tang_4', 'name' => '4 tầng', 'value' => 4],
                ['id' => 'tang_5', 'name' => '5 tầng', 'value' => 5],
                ['id' => 'tang_6', 'name' => '6 tầng', 'value' => 6],
            ],
            'basements' => [
                ['id' => 'ham_0', 'name' => '0 hầm', 'count' => 0, 'percent' => 0, 'description' => 'Không làm tầng hầm'],
                ['id' => 'ham_1', 'name' => '1 hầm', 'count' => 1, 'percent' => 150, 'description' => 'Độ sâu < 1.5m (150% diện tích hầm)'],
                ['id' => 'ham_2', 'name' => '2 hầm', 'count' => 2, 'percent' => 200, 'description' => 'Độ sâu 1.5m - 2.0m (200% diện tích hầm)'],
                ['id' => 'ham_3', 'name' => '3 hầm', 'count' => 3, 'percent' => 250, 'description' => 'Độ sâu > 2.0m (250% diện tích hầm)'],
            ],
            'ground_floor_heights' => [
                ['id' => 'h_33', 'height' => 3.3, 'name' => '3.3 m', 'extra_percent' => 0, 'description' => 'Chiều cao chuẩn (không điều chỉnh)'],
                ['id' => 'h_36', 'height' => 3.6, 'name' => '3.6 m', 'extra_percent' => 1.5, 'description' => 'Thông thoáng (+1.5% diện tích đất)'],
                ['id' => 'h_40', 'height' => 4.0, 'name' => '4.0 m', 'extra_percent' => 3.5, 'description' => 'Cao ráo (+3.5% diện tích đất)'],
                ['id' => 'h_45', 'height' => 4.5, 'name' => '4.5 m', 'extra_percent' => 6.0, 'description' => 'Kinh doanh / lửng (+6.0% diện tích đất)'],
            ],
            'roofs' => [
                ['id' => 'mai_ton', 'name' => 'Mái tôn', 'percent' => 15, 'description' => 'Mái tôn lạnh tiết kiệm chi phí'],
                ['id' => 'mai_btct', 'name' => 'Mái BTCT', 'percent' => 50, 'description' => 'Mái bê tông cốt thép chống nóng, bền vững'],
                ['id' => 'mai_ngoi_sat', 'name' => 'Mái ngói vì kèo sắt', 'percent' => 70, 'description' => 'Khung kèo thép hộp mạ kẽm lợp ngói'],
                ['id' => 'mai_ngoi_btct', 'name' => 'Mái ngói dán BTCT', 'percent' => 100, 'description' => 'Đổ bê tông dán ngói cao cấp'],
            ],
            'yards' => [
                ['id' => 'khong_san', 'name' => 'Không có sân', 'percent' => 0, 'description' => 'Xây dựng hết diện tích'],
                ['id' => 'san_truoc', 'name' => 'Sân trước', 'percent' => 50, 'description' => 'Sân trước có móng (50% diện tích đất)'],
                ['id' => 'san_truoc_sau', 'name' => 'Sân trước và sau', 'percent' => 70, 'description' => 'Sân trước & sân sau (70% diện tích đất)'],
            ],
            'quotation_items' => [
                ['id' => 'architecture', 'group' => 'design', 'name' => 'Thiết kế kiến trúc', 'unit_price' => 180000, 'unit' => 'm²', 'description' => 'Bản vẽ 2D phối cảnh ngoại thất, hồ sơ xin phép xây dựng'],
                ['id' => 'mep', 'group' => 'design', 'name' => 'Thiết kế cơ điện (MEP)', 'unit_price' => 70000, 'unit' => 'm²', 'description' => 'Sơ đồ cấp thoát nước, hệ thống điện chiếu sáng & động lực'],
                ['id' => 'interior_3d', 'group' => 'design', 'name' => 'Thiết kế nội thất 3D', 'unit_price' => 180000, 'unit' => 'm²', 'description' => 'Phối cảnh 3D không gian phòng khách, bếp, phòng ngủ'],
                ['id' => 'technical_2d', 'group' => 'design', 'name' => 'Hồ sơ kỹ thuật thi công 2D', 'unit_price' => 120000, 'unit' => 'm²', 'description' => 'Bản vẽ chi tiết kết cấu, thi công sàn, dầm, cột, trần'],
                ['id' => 'supervision', 'group' => 'design', 'name' => 'Giám sát tác giả', 'unit_price' => 50000, 'unit' => 'm²', 'description' => 'Kiểm tra hiện trường các giai đoạn đổ móng, sàn, cất nóc'],
            ],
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

