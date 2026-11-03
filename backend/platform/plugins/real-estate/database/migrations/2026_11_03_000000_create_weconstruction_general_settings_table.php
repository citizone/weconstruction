<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('weconstruction_general_settings')) {
            Schema::create('weconstruction_general_settings', function (Blueprint $table): void {
                $table->id();

                // 1. Core SEO & Meta
                $table->string('site_title', 500)->nullable();
                $table->string('meta_author', 255)->nullable();
                $table->text('meta_keywords')->nullable();
                $table->text('meta_description')->nullable();

                // 2. Open Graph & Social
                $table->string('og_site_name', 255)->nullable();
                $table->string('og_title', 500)->nullable();
                $table->text('og_description')->nullable();
                $table->string('og_image', 500)->nullable();
                $table->string('twitter_card', 60)->default('summary_large_image');
                $table->string('twitter_title', 500)->nullable();
                $table->text('twitter_description')->nullable();
                $table->string('twitter_image', 500)->nullable();

                // 3. Geo Location & Coordinates
                $table->string('geo_placename', 255)->nullable();
                $table->string('geo_region', 60)->nullable();
                $table->string('geo_position', 100)->nullable();
                $table->string('geo_icbm', 100)->nullable();

                // 4. Schema.org Organization Data
                $table->string('company_name', 255)->nullable();
                $table->string('company_legal_name', 255)->nullable();
                $table->text('company_alternate_names')->nullable();
                $table->string('company_tax_id', 60)->nullable();
                $table->string('company_founding_date', 30)->nullable();
                $table->string('company_telephone', 60)->nullable();
                $table->string('company_fax', 60)->nullable();
                $table->string('company_email', 120)->nullable();
                $table->string('company_street_address', 500)->nullable();
                $table->string('company_address_locality', 120)->nullable();
                $table->string('company_address_region', 120)->nullable();
                $table->string('company_postal_code', 30)->nullable();
                $table->string('company_country', 30)->default('VN');
                $table->string('company_latitude', 50)->nullable();
                $table->string('company_longitude', 50)->nullable();
                $table->text('company_same_as')->nullable();

                // 5. Tracking & Analytics
                $table->string('gtag_id', 100)->nullable();

                $table->timestamps();
            });

            // Seed default values matching frontend/nuxt.config.ts exactly
            DB::table('weconstruction_general_settings')->insert([
                'site_title' => 'WECONS | CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS - Thiết Kế & Thi Công Trọn Gói',
                'meta_author' => 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS',
                'meta_keywords' => 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS, WECONS, WECONS JSC, 0305361561, xây nhà trọn gói tphcm, thi công tòa nhà văn phòng 5-20 tầng tphcm, tổng thầu tòa nhà văn phòng, xây biệt thự trọn gói tphcm, bóc tách BOQ dự toán, đơn giá xây dựng phần thô tphcm, hoàn thiện nhà thô tphcm, cải tạo thẩm mỹ viện tphcm, thiết kế khách sạn 5-15 tầng tphcm, thiết kế thi công nhà hàng tphcm, hoàn thiện nhà liền kề tphcm, thiết kế nhà phố tphcm, thủ tục xin giấy phép xây dựng nhà ở tphcm, quản lý tiến độ tòa nhà 10 tầng, bảng vật tư xây nhà trọn gói, kinh nghiệm chọn nhà thầu xây dựng tphcm, tổng thầu thiết kế thi công D&B, wecons.vn',
                'meta_description' => 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS (MST: 0305361561) - Tổng thầu thiết kế kiến trúc và thi công xây dựng trọn gói cao cấp TPHCM chuyên Biệt thự, Tòa nhà văn phòng, Khách sạn 5–20 tầng (5–20+ tỷ). Dự toán BOQ BIM 5D minh bạch, cam kết không phát sinh.',
                'og_site_name' => 'WECONS JSC - wecons.vn',
                'og_title' => 'WECONS | CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS',
                'og_description' => 'WECONS (MST: 0305361561) - Tổng thầu thiết kế kiến trúc & thi công xây nhà trọn gói TPHCM cho Biệt thự, Tòa nhà văn phòng, Khách sạn 5-20 tầng (5-20+ tỷ). Dự toán BOQ BIM 5D minh bạch.',
                'og_image' => '/images/logo.png',
                'twitter_card' => 'summary_large_image',
                'twitter_title' => 'WECONS | CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS',
                'twitter_description' => 'Tổng thầu thiết kế kiến trúc và thi công xây dựng trọn gói cao cấp hàng đầu Việt Nam cho Biệt thự và Tòa nhà 5-20 tầng.',
                'twitter_image' => '/images/logo.png',
                'geo_placename' => 'Quận 1, Thành phố Hồ Chí Minh',
                'geo_region' => 'VN-SG',
                'geo_position' => '10.7678;106.6859',
                'geo_icbm' => '10.7678, 106.6859',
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
                'company_same_as' => null,
                'gtag_id' => 'G-1JMDD7P3N3',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('weconstruction_general_settings');
    }
};
