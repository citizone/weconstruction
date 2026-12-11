<?php

namespace Botble\RealEstate\Http\Controllers\Settings;

use Botble\Base\Supports\Breadcrumb;
use Botble\RealEstate\Http\Requests\Settings\QuotationSettingRequest;
use Botble\RealEstate\Models\QuotationConstructionSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;

class QuotationSettingController extends BaseSettingController
{
    public static function getDefaultSettings(): array
    {
        return [
            'title' => trans('plugins/real-estate::real-estate.quotation.title'),
            'subtitle' => trans('plugins/real-estate::real-estate.quotation.subtitle'),
            'note' => trans('plugins/real-estate::real-estate.quotation.note'),
            'cta_text' => 'Liên hệ tư vấn & Nhận báo giá',
            'cta_link' => '/lien-he#consultation-form',
            // Chữ nổi bật dưới nút CTA trong khung tổng chi phí; admin tự ghi,
            // để trống thì frontend ẩn hẳn (không có nội dung mặc định).
            'cta_note' => '',
            'default_land_area' => 80,
            'default_basement_area' => 20,
            'building_types' => [
                ['id' => 'nha_pho', 'name' => 'Nhà phố', 'unit_price' => 5500000, 'description' => 'Áp dụng cho nhà phố liền kề, nhà ống'],
                ['id' => 'biet_thu', 'name' => 'Biệt thự hiện đại', 'unit_price' => 6800000, 'description' => 'Áp dụng cho biệt thự hiện đại'],
                ['id' => 'villa', 'name' => 'Villa cao cấp', 'unit_price' => 8500000, 'description' => 'Villa kiến trúc đẳng cấp, vật tư cao cấp'],
                ['id' => 'biet_thu_co_dien', 'name' => 'Biệt thự tân cổ điển / Cổ điển', 'unit_price' => 9500000, 'description' => 'Biệt thự phào chỉ hoa văn, kết cấu cầu kỳ'],
                ['id' => 'nha_cao_tang', 'name' => 'Nhà cao tầng / Tòa nhà văn phòng', 'unit_price' => 6200000, 'description' => 'Công trình thương mại, nhà ở kết hợp văn phòng'],
            ],
            'packages' => (array) trans('plugins/real-estate::real-estate.quotation_defaults.packages'),
            'foundations' => (array) trans('plugins/real-estate::real-estate.quotation_defaults.foundations'),
            'floors' => (array) trans('plugins/real-estate::real-estate.quotation_defaults.floors'),
            'mezzanines' => [
                ['id' => 'khong_lung', 'name' => 'Không có gác lửng', 'percent' => 0, 'description' => 'Không thi công gác lửng'],
                ['id' => 'co_lung', 'name' => 'Có gác lửng (BTCT)', 'percent' => 50, 'description' => 'Hệ số tính bằng 50% diện tích sàn'],
            ],
            'basements' => (array) trans('plugins/real-estate::real-estate.quotation_defaults.basements'),
            'ground_floor_heights' => (array) trans('plugins/real-estate::real-estate.quotation_defaults.ground_floor_heights'),
            'roofs' => (array) trans('plugins/real-estate::real-estate.quotation_defaults.roofs'),
            'yards' => (array) trans('plugins/real-estate::real-estate.quotation_defaults.yards'),
            'quotation_items' => (array) trans('plugins/real-estate::real-estate.quotation_defaults.quotation_items'),
        ];
    }

    public static function getSettings(): array
    {
        if (Schema::hasTable('quotation_construction_settings')) {
            $record = QuotationConstructionSetting::query()->first();
            if ($record) {
                $extra = (array) ($record->extra_config ?? []);
                $ctaText = $record->cta_text;
                if (empty($ctaText) || in_array(strtoupper(trim((string) $ctaText)), ['CTA BUTTON TEXT', 'CTA_TEXT', 'CTA_BUTTON_TEXT'])) {
                    $ctaText = 'Liên hệ tư vấn & Nhận báo giá';
                }

                return array_merge(self::getDefaultSettings(), array_filter([
                    'title' => $record->title,
                    'subtitle' => $record->subtitle,
                    'note' => $record->note,
                    'cta_text' => $ctaText,
                    'cta_link' => $record->cta_link,
                    'cta_note' => isset($extra['cta_note']) ? (string) $extra['cta_note'] : '',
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

        $raw = setting('weconstruction_quotation_settings');
        if (! $raw) {
            return self::getDefaultSettings();
        }

        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        if (! is_array($decoded) || empty($decoded)) {
            return self::getDefaultSettings();
        }

        if (isset($decoded['cta_text']) && (empty($decoded['cta_text']) || in_array(strtoupper(trim((string) $decoded['cta_text'])), ['CTA BUTTON TEXT', 'CTA_TEXT', 'CTA_BUTTON_TEXT']))) {
            $decoded['cta_text'] = 'Liên hệ tư vấn & Nhận báo giá';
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
                'cta_note' => trim((string) ($payload['cta_note'] ?? '')),
                'default_land_area' => (float) ($payload['default_land_area'] ?? 80),
                'default_basement_area' => (float) ($payload['default_basement_area'] ?? 20),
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

        // Chữ dưới nút CTA: form admin gửi qua JSON ẩn (cta_note) hoặc field
        // trực tiếp. Payload cũ không có key này thì giữ nguyên giá trị đã lưu.
        $ctaNoteProvided = array_key_exists('cta_note', $cleaned) || array_key_exists('cta_note', $payload);
        $ctaNote = trim((string) ($cleaned['cta_note'] ?? $payload['cta_note'] ?? ''));

        // Lưu vào bảng riêng quotation_construction_settings
        if (Schema::hasTable('quotation_construction_settings')) {
            $record = QuotationConstructionSetting::query()->first();
            if (! $record) {
                $record = new QuotationConstructionSetting();
            }

            $extraConfig = (array) ($record->extra_config ?? []);
            if (! $ctaNoteProvided) {
                $ctaNote = trim((string) ($extraConfig['cta_note'] ?? ''));
            }
            $extraConfig['cta_note'] = $ctaNote;

            $record->fill([
                'title' => $cleaned['title'] ?? null,
                'subtitle' => $cleaned['subtitle'] ?? null,
                'note' => $cleaned['note'] ?? null,
                'cta_text' => $cleaned['cta_text'] ?? null,
                'cta_link' => $cleaned['cta_link'] ?? null,
                'default_land_area' => (float) ($cleaned['default_land_area'] ?? 80),
                'default_basement_area' => (float) ($cleaned['default_basement_area'] ?? 20),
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
                'extra_config' => $extraConfig,
            ]);
            $record->save();
        }

        $cleaned['cta_note'] = $ctaNote;

        // Đồng bộ song song vào settings để tương thích ngược hoàn hảo
        $jsonString = json_encode($cleaned, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $response = $this->performUpdate([
            'weconstruction_quotation_settings' => $jsonString,
        ]);

        // Xóa cache proxy frontend (5 phút) để settings mới hiện ngay trên web.
        $this->purgeFrontendCacheAfterSettingsSave();

        return $response;
    }
}
