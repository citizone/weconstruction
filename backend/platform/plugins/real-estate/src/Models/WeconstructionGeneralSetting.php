<?php

namespace Botble\RealEstate\Models;

use Botble\Base\Models\BaseModel;
use Illuminate\Support\Facades\Schema;

class WeconstructionGeneralSetting extends BaseModel
{
    protected $table = 'weconstruction_general_settings';

    protected $guarded = ['id'];

    public static function defaultSettings(): array
    {
        return [
            // Core SEO
            'site_title' => 'WECONS | CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS - Thiết Kế & Thi Công Trọn Gói',
            'meta_author' => 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS',
            'meta_keywords' => 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS, WECONS, WECONS JSC, 0305361561, xây nhà trọn gói tphcm, thi công tòa nhà văn phòng 5-20 tầng tphcm, tổng thầu tòa nhà văn phòng, xây biệt thự trọn gói tphcm, bóc tách BOQ dự toán, đơn giá xây dựng phần thô tphcm, hoàn thiện nhà thô tphcm, cải tạo thẩm mỹ viện tphcm, thiết kế khách sạn 5-15 tầng tphcm, thiết kế thi công nhà hàng tphcm, hoàn thiện nhà liền kề tphcm, thiết kế nhà phố tphcm, thủ tục xin giấy phép xây dựng nhà ở tphcm, quản lý tiến độ tòa nhà 10 tầng, bảng vật tư xây nhà trọn gói, kinh nghiệm chọn nhà thầu xây dựng tphcm, tổng thầu thiết kế thi công D&B, wecons.vn',
            'meta_description' => 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS (MST: 0305361561) - Tổng thầu thiết kế kiến trúc và thi công xây dựng trọn gói cao cấp TPHCM chuyên Biệt thự, Tòa nhà văn phòng, Khách sạn 5–20 tầng (5–20+ tỷ). Dự toán BOQ BIM 5D minh bạch, cam kết không phát sinh.',

            // Open Graph & Social
            'og_site_name' => 'WECONS JSC - wecons.vn',
            'og_title' => 'WECONS | CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS',
            'og_description' => 'WECONS (MST: 0305361561) - Tổng thầu thiết kế kiến trúc & thi công xây nhà trọn gói TPHCM cho Biệt thự, Tòa nhà văn phòng, Khách sạn 5-20 tầng (5-20+ tỷ). Dự toán BOQ BIM 5D minh bạch.',
            'og_image' => '/images/logo.png',
            'twitter_card' => 'summary_large_image',
            'twitter_title' => 'WECONS | CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS',
            'twitter_description' => 'Tổng thầu thiết kế kiến trúc và thi công xây dựng trọn gói cao cấp hàng đầu Việt Nam cho Biệt thự và Tòa nhà 5-20 tầng.',
            'twitter_image' => '/images/logo.png',

            // Geo Coordinates
            'geo_placename' => 'Quận 1, Thành phố Hồ Chí Minh',
            'geo_region' => 'VN-SG',
            'geo_position' => '10.7678;106.6859',
            'geo_icbm' => '10.7678, 106.6859',

            // Schema Organization
            'company_name' => 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS',
            'company_legal_name' => 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS',
            'company_alternate_names' => "WECONS CONSTRUCTION INVESTMENT JOINT STOCK COMPANY\nWECONS JSC\nWE Construction",
            'company_tax_id' => '0305361561',
            'company_founding_date' => '2007-11-28',
            'company_telephone' => '+84903006985',
            'company_fax' => '+842839208137',
            'company_email' => 'info@wecons.vn',
            'company_street_address' => 'Tầng 3, 14B-C Cống Quỳnh, Phường Nguyễn Cư Trinh',
            'company_address_locality' => 'Quận 1',
            'company_address_region' => 'Thành phố Hồ Chí Minh',
            'company_postal_code' => '700000',
            'company_country' => 'VN',
            'company_latitude' => '10.7678',
            'company_longitude' => '106.6859',
            'company_same_as' => '',

            // Tracking & Analytics
            'gtag_id' => 'G-1JMDD7P3N3',
            'ahrefs_analytics_key' => '1inyAPLurw5U9kqE9BIvuQ',
            'ahrefs_analytics_enabled' => true,
            'ahrefs_analytics_src' => 'https://analytics.ahrefs.com/analytics.js',
            'ahrefs_custom_script' => '<script src="https://analytics.ahrefs.com/analytics.js" data-key="1inyAPLurw5U9kqE9BIvuQ" async></script>',
            'custom_header_script' => null,
            'custom_body_script' => null,
        ];
    }

    public static function getSettings(): array
    {
        $defaults = static::defaultSettings();

        try {
            if (Schema::hasTable('weconstruction_general_settings')) {
                $record = static::query()->first();
                if ($record) {
                    $data = $record->toArray();
                    foreach ($defaults as $k => $v) {
                        if (array_key_exists($k, $data) && $data[$k] !== null && $data[$k] !== '') {
                            $defaults[$k] = $data[$k];
                        }
                    }
                }
            }
        } catch (\Throwable) {
            // Graceful fallback to default values
        }

        return $defaults;
    }

    public static function saveSettings(array $data): void
    {
        $defaults = static::defaultSettings();
        $filtered = [];

        foreach ($defaults as $k => $v) {
            if (array_key_exists($k, $data)) {
                $filtered[$k] = $data[$k];
            }
        }

        if (Schema::hasTable('weconstruction_general_settings')) {
            $record = static::query()->first();
            if ($record) {
                $record->update($filtered);
            } else {
                static::query()->create($filtered);
            }
        }
    }
}
