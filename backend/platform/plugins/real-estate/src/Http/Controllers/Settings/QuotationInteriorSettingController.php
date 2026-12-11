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
            'note' => 'Bảng giá dự toán dành cho Thiết kế & Hoàn thiện Nội - Ngoại thất (Tùy chọn). Quý khách có thể lựa chọn các hạng mục cần thiết; nếu không chọn hạng mục nào, chi phí phần này là 0 đ và không tính vào dự toán.',
            'cta_text' => 'Liên hệ tư vấn & Nhận báo giá',
            'cta_link' => '/lien-he#consultation-form',
            'default_land_area' => 80,
            'default_basement_area' => 0,
            'vat_percent' => 10,
            'vat_enabled_default' => false,
            'vat_note' => 'Thuế giá trị gia tăng (VAT 10%)',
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
            'floors' => [],
            'mezzanines' => [],
            'foundations' => [],
            'ground_floor_heights' => [],
            'basements' => [],
            'roofs' => [],
            'yards' => [],
            'quotation_items' => [
                [
                    'id' => 'tk_kien_truc',
                    'name' => 'Thiết kế kiến trúc',
                    'group' => 'design',
                    'unit_price' => 160000,
                    'unit' => 'm²',
                    'description' => 'Bản vẽ phương án thiết kế cơ sở mặt bằng',
                    'default_checked' => true,
                ],
                [
                    'id' => 'tk_dien_nuoc',
                    'name' => 'Thiết kế hệ thống điện, nước',
                    'group' => 'design',
                    'unit_price' => 90000,
                    'unit' => 'm²',
                    'description' => 'Bản vẽ sơ đồ nguyên lý và mặt bằng bố trí điện nước',
                    'default_checked' => true,
                ],
                [
                    'id' => 'tk_3d_noi_that',
                    'name' => 'Thiết kế 3D nội thất',
                    'group' => 'design',
                    'unit_price' => 60000,
                    'unit' => 'm²',
                    'description' => 'Bản vẽ phối cảnh 3D phòng khách, ngủ',
                    'default_checked' => true,
                ],
                [
                    'id' => 'trien_khai_2d',
                    'name' => 'Triển khai 2D chi tiết kỹ thuật thi công',
                    'group' => 'design',
                    'unit_price' => 260000,
                    'unit' => 'm²',
                    'description' => 'Chi tiết trần, đèn, công tắc, ổ cắm',
                    'default_checked' => true,
                ],
                [
                    'id' => 'tk_san_vuon',
                    'name' => 'Thiết kế cảnh quan sân vườn',
                    'group' => 'design',
                    'unit_price' => 110000,
                    'unit' => 'm²',
                    'description' => 'Thiết kế 3D & 2D chi tiết sân vườn',
                    'default_checked' => false,
                ],
                [
                    'id' => 'tk_ho_boi',
                    'name' => 'Thiết kế hồ bơi',
                    'group' => 'design',
                    'unit_price' => 240000,
                    'unit' => 'm²',
                    'description' => 'Bản vẽ kỹ thuật & kết cấu hồ bơi',
                    'default_checked' => false,
                ],
                [
                    'id' => 'du_tru_tho',
                    'name' => 'Dự trù chi phí thi công phần thô',
                    'group' => 'construction',
                    'unit_price' => 1000000,
                    'unit' => 'm²',
                    'description' => 'Bao gồm chi phí xây thô các tầng + chi phí điện nước âm',
                    'default_checked' => false,
                ],
                [
                    'id' => 'du_tru_hoan_thien',
                    'name' => 'Dự trù chi phí công nhân hoàn thiện',
                    'group' => 'construction',
                    'unit_price' => 1000000,
                    'unit' => 'm²',
                    'description' => 'Trát ngoài, ốp lát, sơn bả, lắp thiết bị',
                    'default_checked' => false,
                ],
            ],
            'other_items' => [],
        ];
    }

    public static function getSettings(): array
    {
        $defaults = self::getDefaultSettings();

        if (Schema::hasTable('quotation_interior_settings')) {
            $record = QuotationInteriorSetting::query()->first();
            if ($record) {
                $extra = (array) ($record->extra_config ?? []);
                return array_merge($defaults, array_filter([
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
                    'quotation_items' => ! empty($record->quotation_items) ? $record->quotation_items : $defaults['quotation_items'],
                    'other_items' => $extra['other_items'] ?? $defaults['other_items'],
                    'vat_percent' => isset($extra['vat_percent']) ? (float) $extra['vat_percent'] : $defaults['vat_percent'],
                    'vat_enabled_default' => isset($extra['vat_enabled_default']) ? (bool) $extra['vat_enabled_default'] : $defaults['vat_enabled_default'],
                    'vat_note' => $extra['vat_note'] ?? $defaults['vat_note'],
                ], fn ($val) => $val !== null));
            }
        }

        return $defaults;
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
                'cta_text' => (string) ($payload['cta_text'] ?? 'Liên hệ tư vấn & Nhận báo giá'),
                'cta_link' => (string) ($payload['cta_link'] ?? '/lien-he#consultation-form'),
                'default_land_area' => (float) ($payload['default_land_area'] ?? 80),
                'default_basement_area' => (float) ($payload['default_basement_area'] ?? 0),
                'vat_percent' => isset($payload['vat_percent']) ? (float) $payload['vat_percent'] : 10,
                'vat_enabled_default' => ! empty($payload['vat_enabled_default']),
                'vat_note' => (string) ($payload['vat_note'] ?? 'Thuế giá trị gia tăng (VAT 10%)'),
                'building_types' => array_values(array_filter((array) ($payload['building_types'] ?? []), fn ($i) => ! empty($i['name']))),
                'packages' => array_values(array_filter((array) ($payload['packages'] ?? []), fn ($i) => ! empty($i['name']))),
                'quotation_items' => array_values(array_filter((array) ($payload['quotation_items'] ?? []), fn ($i) => ! empty($i['name']))),
                'other_items' => array_values(array_filter((array) ($payload['other_items'] ?? []), fn ($i) => ! empty($i['name']))),
            ];
        }

        $otherItems = array_values(array_filter((array) ($cleaned['other_items'] ?? $payload['other_items'] ?? []), fn ($i) => ! empty($i['name'])));
        $vatPercent = isset($cleaned['vat_percent']) ? (float) $cleaned['vat_percent'] : (float) ($payload['vat_percent'] ?? 10);
        $vatEnabledDefault = ! empty($cleaned['vat_enabled_default'] ?? $payload['vat_enabled_default']);
        $vatNote = (string) ($cleaned['vat_note'] ?? $payload['vat_note'] ?? 'Thuế giá trị gia tăng (VAT 10%)');

        $cleaned['other_items'] = $otherItems;
        $cleaned['vat_percent'] = $vatPercent;
        $cleaned['vat_enabled_default'] = $vatEnabledDefault;
        $cleaned['vat_note'] = $vatNote;
        $cleaned['floors'] = [];
        $cleaned['mezzanines'] = [];
        $cleaned['foundations'] = [];
        $cleaned['ground_floor_heights'] = [];
        $cleaned['basements'] = [];
        $cleaned['roofs'] = [];
        $cleaned['yards'] = [];

        if (Schema::hasTable('quotation_interior_settings')) {
            $record = QuotationInteriorSetting::query()->first();
            if (! $record) {
                $record = new QuotationInteriorSetting();
            }

            $extraConfig = (array) ($record->extra_config ?? []);
            $extraConfig['other_items'] = $otherItems;
            $extraConfig['vat_percent'] = $vatPercent;
            $extraConfig['vat_enabled_default'] = $vatEnabledDefault;
            $extraConfig['vat_note'] = $vatNote;

            $record->fill([
                'title' => $cleaned['title'] ?? null,
                'subtitle' => $cleaned['subtitle'] ?? null,
                'note' => $cleaned['note'] ?? null,
                'cta_text' => $cleaned['cta_text'] ?? null,
                'cta_link' => $cleaned['cta_link'] ?? null,
                'default_land_area' => (float) ($cleaned['default_land_area'] ?? 80),
                'default_basement_area' => 0,
                'building_types' => $cleaned['building_types'] ?? [],
                'packages' => $cleaned['packages'] ?? [],
                'floors' => [],
                'mezzanines' => [],
                'foundations' => [],
                'ground_floor_heights' => [],
                'basements' => [],
                'roofs' => [],
                'yards' => [],
                'quotation_items' => $cleaned['quotation_items'] ?? [],
                'extra_config' => $extraConfig,
            ]);
            $record->save();
        }

        $jsonString = json_encode($cleaned, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $response = $this->performUpdate([
            'weconstruction_quotation_interior_settings' => $jsonString,
        ]);

        // Xóa cache proxy frontend (5 phút) để settings mới hiện ngay trên web.
        $this->purgeFrontendCacheAfterSettingsSave();

        return $response;
    }
}

