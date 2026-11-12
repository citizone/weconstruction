<?php

namespace Botble\RealEstate\Http\Controllers\Settings;

use Botble\Base\Supports\Breadcrumb;
use Botble\RealEstate\Http\Requests\Settings\QuotationSettingRequest;
use Botble\RealEstate\Models\QuotationInteriorSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;

class QuotationInteriorSettingController extends BaseSettingController
{
    public static function getDefaultSettings(): array
    {
        return [
            'title' => 'Báo giá Thiết kế Nội thất & Ngoại thất',
            'subtitle' => 'Dự toán kinh phí thiết kế phối cảnh 3D và hồ sơ kỹ thuật thi công nội - ngoại thất chi tiết.',
            'note' => 'Đơn giá thiết kế tính theo m² diện tích sàn sử dụng. Chi phí thiết kế sẽ được hoàn lại 50% - 100% khi ký hợp đồng thi công trọn gói.',
            'cta_text' => 'Tư vấn thiết kế nội thất',
            'cta_link' => '/lien-he#consultation-form',
            'default_land_area' => 80,
            'default_basement_area' => 0,
            'building_types' => [
                ['id' => 'nha_pho', 'name' => 'Thiết kế nội thất Nhà phố', 'unit_price' => 250000, 'description' => 'Bản vẽ 3D và hồ sơ kỹ thuật thi công nội thất'],
                ['id' => 'biet_thu', 'name' => 'Thiết kế nội thất Biệt thự', 'unit_price' => 350000, 'description' => 'Thiết kế cao cấp không gian biệt thự'],
                ['id' => 'villa', 'name' => 'Thiết kế nội thất Villa', 'unit_price' => 450000, 'description' => 'Thiết kế Luxury cá nhân hóa không gian'],
                ['id' => 'chung_cu', 'name' => 'Thiết kế nội thất Căn hộ / Chung cư', 'unit_price' => 220000, 'description' => 'Tối ưu công năng và không gian căn hộ'],
                ['id' => 'ngoai_that', 'name' => 'Thiết kế Ngoại thất & Cảnh quan', 'unit_price' => 280000, 'description' => 'Mặt đứng, sân vườn và cảnh quan ngoại thất'],
            ],
            'packages' => [
                ['id' => 'goi_basic', 'name' => 'Gói Hiện đại (Modern)', 'price' => 0, 'description' => 'Phong cách hiện đại tinh gọn, thẩm mỹ cao'],
                ['id' => 'goi_neoclassic', 'name' => 'Gói Tân cổ điển (Neo Classic)', 'price' => 80000, 'description' => 'Phào chỉ tinh tế, vật liệu sang trọng'],
                ['id' => 'goi_luxury', 'name' => 'Gói Đẳng cấp (Luxury / Indochine)', 'price' => 150000, 'description' => 'Vật liệu độc bản, gia công tỉ mỉ từng chi tiết'],
            ],
            'floors' => [
                ['id' => 'tang_1', 'name' => '1 Tầng', 'value' => 1, 'percent' => 100],
                ['id' => 'tang_2', 'name' => '2 Tầng', 'value' => 2, 'percent' => 100],
                ['id' => 'tang_3', 'name' => '3 Tầng', 'value' => 3, 'percent' => 100],
                ['id' => 'tang_4', 'name' => '4 Tầng', 'value' => 4, 'percent' => 100],
            ],
            'mezzanines' => [
                ['id' => 'khong_lung', 'name' => 'Không có gác lửng', 'percent' => 0, 'description' => 'Không có gác lửng'],
                ['id' => 'co_lung', 'name' => 'Có gác lửng', 'percent' => 50, 'description' => 'Thiết kế nội thất khu vực gác lửng'],
            ],
            'foundations' => [],
            'ground_floor_heights' => [],
            'basements' => [],
            'roofs' => [],
            'yards' => [],
            'quotation_items' => [],
        ];
    }

    public static function getSettings(): array
    {
        if (Schema::hasTable('quotation_interior_settings')) {
            $record = QuotationInteriorSetting::query()->first();
            if ($record) {
                return array_merge(self::getDefaultSettings(), array_filter([
                    'title' => $record->title,
                    'subtitle' => $record->subtitle,
                    'note' => $record->note,
                    'cta_text' => $record->cta_text,
                    'cta_link' => $record->cta_link,
                    'default_land_area' => $record->default_land_area,
                    'default_basement_area' => $record->default_basement_area,
                    'building_types' => $record->building_types,
                    'packages' => $record->packages,
                    'floors' => $record->floors,
                    'mezzanines' => $record->mezzanines,
                    'foundations' => $record->foundations,
                    'ground_floor_heights' => $record->ground_floor_heights,
                    'basements' => $record->basements,
                    'roofs' => $record->roofs,
                    'yards' => $record->yards,
                    'quotation_items' => $record->quotation_items,
                ], fn ($val) => $val !== null));
            }
        }

        return self::getDefaultSettings();
    }

    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add('Báo giá Thiết kế Nội thất & Ngoại thất');
    }

    public function edit(): View
    {
        $this->pageTitle('Báo giá Thiết kế Nội thất & Ngoại thất');

        $config = self::getSettings();

        return view('plugins/real-estate::settings.quotation', [
            'config' => $config,
            'isInterior' => true,
            'formRoute' => 'real-estate.settings.quotation-interior.update',
            'hiddenInputName' => 'weconstruction_quotation_interior_settings',
            'pageHeading' => 'Báo giá Thiết kế Nội thất & Ngoại thất',
            'pageDescription' => 'Cấu hình chi tiết bảng giá, gói thiết kế, hệ số diện tích và công thức tính tiền cho trang Thiết kế Nội thất & Ngoại thất.',
        ]);
    }

    public function update(QuotationSettingRequest $request)
    {
        $payload = $request->validated();

        if ($request->has('weconstruction_quotation_interior_settings') && is_string($request->input('weconstruction_quotation_interior_settings')) && ! empty($request->input('weconstruction_quotation_interior_settings'))) {
            $jsonDecoded = json_decode($request->input('weconstruction_quotation_interior_settings'), true);
            if (is_array($jsonDecoded)) {
                $cleaned = $jsonDecoded;
            }
        }

        if (! isset($cleaned)) {
            $cleaned = [
                'title' => (string) ($payload['title'] ?? 'Báo giá Thiết kế Nội thất & Ngoại thất'),
                'subtitle' => (string) ($payload['subtitle'] ?? ''),
                'note' => (string) ($payload['note'] ?? ''),
                'cta_text' => (string) ($payload['cta_text'] ?? 'Tư vấn thiết kế nội thất'),
                'cta_link' => (string) ($payload['cta_link'] ?? '/lien-he#consultation-form'),
                'default_land_area' => (float) ($payload['default_land_area'] ?? 80),
                'default_basement_area' => (float) ($payload['default_basement_area'] ?? 0),
                'building_types' => array_values(array_filter((array) ($payload['building_types'] ?? []), fn ($i) => ! empty($i['name']))),
                'packages' => array_values(array_filter((array) ($payload['packages'] ?? []), fn ($i) => ! empty($i['name']))),
                'foundations' => array_values(array_filter((array) ($payload['foundations'] ?? []), fn ($i) => ! empty($i['name']))),
                'floors' => array_values(array_filter((array) ($payload['floors'] ?? []), fn ($i) => ! empty($i['name']))),
                'mezzanines' => array_values(array_filter((array) ($payload['mezzanines'] ?? []), fn ($i) => ! empty($i['name']))),
                'basements' => array_values(array_filter((array) ($payload['basements'] ?? []), fn ($i) => ! empty($i['name']))),
                'ground_floor_heights' => array_values(array_filter((array) ($payload['ground_floor_heights'] ?? []), fn ($i) => ! empty($i['name']))),
                'roofs' => array_values(array_filter((array) ($payload['roofs'] ?? []), fn ($i) => ! empty($i['name']))),
                'yards' => array_values(array_filter((array) ($payload['yards'] ?? []), fn ($i) => ! empty($i['name']))),
                'quotation_items' => array_values(array_filter((array) ($payload['quotation_items'] ?? []), fn ($i) => ! empty($i['name']))),
            ];
        }

        if (Schema::hasTable('quotation_interior_settings')) {
            $record = QuotationInteriorSetting::query()->first();
            if (! $record) {
                $record = new QuotationInteriorSetting();
            }

            $record->fill([
                'title' => $cleaned['title'] ?? null,
                'subtitle' => $cleaned['subtitle'] ?? null,
                'note' => $cleaned['note'] ?? null,
                'cta_text' => $cleaned['cta_text'] ?? null,
                'cta_link' => $cleaned['cta_link'] ?? null,
                'default_land_area' => (float) ($cleaned['default_land_area'] ?? 80),
                'default_basement_area' => (float) ($cleaned['default_basement_area'] ?? 0),
                'building_types' => $cleaned['building_types'] ?? [],
                'packages' => $cleaned['packages'] ?? [],
                'floors' => $cleaned['floors'] ?? [],
                'mezzanines' => $cleaned['mezzanines'] ?? [],
                'foundations' => $cleaned['foundations'] ?? [],
                'ground_floor_heights' => $cleaned['ground_floor_heights'] ?? [],
                'basements' => $cleaned['basements'] ?? [],
                'roofs' => $cleaned['roofs'] ?? [],
                'yards' => $cleaned['yards'] ?? [],
                'quotation_items' => $cleaned['quotation_items'] ?? [],
            ]);
            $record->save();
        }

        $jsonString = json_encode($cleaned, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $this->performUpdate([
            'weconstruction_quotation_interior_settings' => $jsonString,
        ]);
    }
}

