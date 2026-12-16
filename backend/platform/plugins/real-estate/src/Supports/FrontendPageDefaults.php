<?php

namespace Botble\RealEstate\Supports;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FrontendPageDefaults
{
    public static function serviceDetailSections(array $service): array
    {
        $name = trim((string) ($service['title'] ?? $service['name'] ?? ''));
        $hero = [
            'section_key' => 'hero',
            'section_type' => 'service_hero',
            'sort_order' => 1,
            'status' => 'published',
            'content' => [
                'title' => $name,
                'description' => (string) ($service['description'] ?? ''),
                'image' => (string) ($service['image'] ?? ''),
                'alt' => (string) ($service['alt'] ?? $name),
                'mobile_image' => '',
            ],
        ];
        $knowledge = [
            'section_key' => 'knowledge',
            'section_type' => 'service_knowledge',
            'sort_order' => 5,
            'status' => 'published',
            'content' => [
                'eyebrow' => '',
                'title' => '',
            ],
        ];

        if (in_array($service['slug'] ?? '', ['thiet-ke-noi-that', 'thiet-ke-kien-truc', 'xay-nha-tron-goi', 'thi-cong-xay-dung'], true)) {
            $sections = [$hero, $knowledge];

            if (in_array($service['slug'] ?? '', ['xay-nha-tron-goi', 'thi-cong-xay-dung'], true)) {
                $sections[] = [
                    'section_key' => 'estimate',
                    'section_type' => 'service_estimate',
                    'sort_order' => 6,
                    'status' => 'published',
                    'content' => ['title' => ''],
                ];
            }

            return $sections;
        }

        return [
            $hero,
            [
                'section_key' => 'process',
                'section_type' => 'service_process',
                'sort_order' => 2,
                'status' => 'published',
                'content' => [
                    'eyebrow' => '',
                    'titleFirstLine' => '',
                    'titleSecondLine' => '',
                    'description' => '',
                    'steps' => [['title' => '', 'description' => '']],
                ],
            ],
            [
                'section_key' => 'gallery',
                'section_type' => 'service_gallery',
                'sort_order' => 3,
                'status' => 'published',
                'content' => [
                    'eyebrow' => '',
                    'title' => '',
                    'description' => '',
                    'fallbackCategory' => '',
                    'fallbackTitle' => '',
                    'items' => [[
                        'title' => '',
                        'category' => '',
                        'image' => '',
                        'alt' => '',
                        'description' => '',
                        'slug' => '',
                    ]],
                ],
            ],
            [
                'section_key' => 'reasons',
                'section_type' => 'service_reasons',
                'sort_order' => 4,
                'status' => 'published',
                'content' => [
                    'eyebrow' => '',
                    'title' => '',
                    'items' => [[
                        'number' => '01',
                        'icon' => 'fa-solid fa-award',
                        'title' => '',
                        'description' => '',
                    ]],
                ],
            ],
            $knowledge,
            [
                'section_key' => 'estimate',
                'section_type' => 'service_estimate',
                'sort_order' => 6,
                'status' => 'published',
                'content' => ['title' => ''],
            ],
        ];
    }

    public static function seedServicePages(): void
    {
        $services = setting('weconstruction_service_highlights_json');
        if (is_string($services)) {
            $services = json_decode($services, true);
        }

        if (! is_array($services) || $services === []) {
            $services = (array) trans('plugins/real-estate::real-estate.defaults.services');
        }

        DB::transaction(function () use ($services): void {
            $now = now();

            foreach ($services as $service) {
                if (! is_array($service)) {
                    continue;
                }

                $name = trim((string) ($service['title'] ?? $service['name'] ?? ''));
                $routeSlug = trim((string) ($service['slug'] ?? Str::slug($name)));

                // Legacy service slug renamed for SEO: never recreate the
                // old service-thi-cong-xay-dung page from stale settings.
                if ($routeSlug === 'thi-cong-xay-dung') {
                    $routeSlug = 'xay-nha-tron-goi';
                    $service['slug'] = $routeSlug;
                    if ($name === 'Thi Công Xây Dựng Trọn Gói') {
                        $name = 'Xây nhà trọn gói';
                    }
                }

                if ($name === '' || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $routeSlug)) {
                    continue;
                }

                if (strlen($routeSlug) > 110) {
                    continue;
                }

                $pageSlug = 'service-' . $routeSlug;
                $pageId = DB::table('frontend_pages')->where('slug', $pageSlug)->value('id');

                if (! $pageId) {
                    $pageId = DB::table('frontend_pages')->insertGetId([
                        'slug' => $pageSlug,
                        'name' => $name,
                        'page_type' => 'service',
                        'status' => 'draft',
                        'seo' => json_encode([
                            'title' => $name . ' | WECONS',
                            'description' => (string) ($service['description'] ?? ''),
                            'canonical_url' => '/dich-vu/' . $routeSlug,
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                foreach (self::serviceDetailSections($service) as $section) {
                    $exists = DB::table('frontend_page_sections')
                        ->where('page_id', $pageId)
                        ->where('section_key', $section['section_key'])
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    DB::table('frontend_page_sections')->insert([
                        ...$section,
                        'page_id' => $pageId,
                        'content' => json_encode($section['content'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        });
    }

    public static function homePage(): array
    {
        return [
            'slug' => 'home',
            'name' => 'Trang chủ',
            'status' => 'published',
            'seo' => [
                'title' => 'WE Construction | Thiết kế & thi công kiến trúc',
                'description' => 'Dịch vụ thiết kế kiến trúc và thi công xây dựng nhà trọn gói uy tín từ WE Construction, kết hợp thẩm mỹ tinh tế, công năng tối ưu và bảo hành bền vững.',
                'keywords' => 'thiết kế nội thất, thi công xây dựng, thiết kế kiến trúc, wecons, weconstruction',
                'canonical_url' => '/',
                'robots' => 'index,follow',
                'og_title' => 'WE Construction | Thiết kế & thi công kiến trúc',
                'og_description' => 'Dịch vụ thiết kế kiến trúc và thi công xây dựng nhà trọn gói uy tín từ WE Construction.',
                'og_image' => '/images/logo.png',
                'twitter_card' => 'summary_large_image',
                'twitter_title' => 'WE Construction | Thiết kế & thi công kiến trúc',
                'twitter_description' => 'Dịch vụ thiết kế kiến trúc và thi công xây dựng nhà trọn gói uy tín từ WE Construction.',
                'twitter_image' => '/images/logo.png',
            ],
        ];
    }

    public static function homeSections(): array
    {
        return [
            [
                'section_key' => 'hero',
                'section_type' => 'hero',
                'sort_order' => 1,
                'status' => 'published',
                'content' => [
                    'eyebrow' => 'WECONS JSC · CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS',
                    'title_1' => 'Kiến tạo không gian',
                    'title_2' => 'sống hiện đại, cao cấp',
                    'description' => 'WECONS (MST: 0305361561) là đơn vị tổng thầu thiết kế kiến trúc và thi công xây dựng trọn gói uy tín hàng đầu với hơn 17 năm kinh nghiệm — khẳng định chất lượng vững bền và thẩm mỹ đẳng cấp.',
                    'button_text' => 'GIỚI THIỆU',
                    'button_url' => '/gioi-thieu',
                    'video_url' => 'https://admin.wecons.vn/storage/introwecons.mp4',
                    'image' => '/images/pg.webp',
                    'poster' => '/images/pg.webp',
                    'image_mobile' => '',
                ],
            ],
            [
                'section_key' => 'metrics',
                'section_type' => 'metrics',
                'sort_order' => 2,
                'status' => 'published',
                'content' => [
                    'aria_label' => 'Chỉ số minh họa',
                    'license_note' => 'Thông tin pháp lý xác thực theo GPKD số 0305361561 · Sở KH&ĐT TP.HCM',
                    'items' => [
                        ['value' => '17+', 'label' => 'NĂM KINH NGHIỆM (TỪ 2007)'],
                        ['value' => '99 TỶ', 'label' => 'VỐN ĐIỀU LỆ'],
                        ['value' => '0305361561', 'label' => 'MST / GPKD TP.HCM'],
                        ['value' => '100%', 'label' => 'MINH BẠCH PHÁP LÝ'],
                    ],
                ],
            ],
            [
                'section_key' => 'trust_intro',
                'section_type' => 'trust_intro',
                'sort_order' => 3,
                'status' => 'published',
                'content' => [
                    'eyebrow' => 'VỀ CHÚNG TÔI',
                    'title_1' => 'Xây dựng bằng tâm huyết.',
                    'title_2' => 'Kiến tạo bằng tầm nhìn.',
                    'description' => 'Thành lập từ năm 2007, CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS với hơn 17 năm kinh nghiệm và vốn điều lệ 99 tỷ đồng, luôn khẳng định uy tín vững chắc trong lĩnh vực thiết kế kiến trúc và thi công xây dựng trọn gói cao cấp.',
                    'image' => '/images/bg-3.webp',
                    'image_alt' => 'Không gian kiến trúc hiện đại kết nối phòng khách với cảnh quan',
                    'image_badge' => '01 / TƯ DUY KIẾN TRÚC',
                    'button_text' => 'TÌM HIỂU THÊM',
                    'button_url' => '/gioi-thieu',
                    'values' => [
                        'Thiết kế có chiều sâu',
                        'Thi công minh bạch',
                        'Chất lượng bền vững',
                    ],
                ],
            ],
            [
                'section_key' => 'services',
                'section_type' => 'services',
                'sort_order' => 4,
                'status' => 'published',
                'content' => [
                    'eyebrow' => 'GIẢI PHÁP KIẾN TẠO KHÔNG GIAN SỐNG',
                    'title' => 'Các dịch vụ tại Wecons',
                    'intro' => 'Từ ý tưởng kiến trúc đến ngày bàn giao, mỗi giai đoạn được kết nối trong một hành trình rõ ràng và phù hợp với gia chủ.',
                    'button_text' => 'KHÁM PHÁ DỊCH VỤ',
                    'button_url' => '/dich-vu',
                    'items' => [
                        [
                            'title' => 'Thiết kế kiến trúc',
                            'category' => '01 / Ý TƯỞNG & THIẾT KẾ',
                            'image' => '/images/image-5.webp',
                            'alt' => 'Không gian kiến trúc nhà ở hiện đại với ánh sáng tự nhiên',
                            'description' => 'Từ ý tưởng, mặt bằng công năng đến phối cảnh 3D — mỗi chi tiết được cân nhắc theo nhu cầu sống riêng.',
                            'slug' => 'thiet-ke-kien-truc',
                        ],
                        [
                            'title' => 'Thi công phần thô',
                            'category' => '02 / KẾT CẤU & GIÁM SÁT',
                            'image' => '/images/image-6.webp',
                            'alt' => 'Công trình nhà ở đang trong giai đoạn thi công',
                            'description' => 'Tổ chức thi công và kiểm soát từng giai đoạn, tạo nền tảng vững chắc cho chất lượng công trình.',
                            'slug' => 'thi-cong-phan-tho',
                        ],
                        [
                            'title' => 'Xây nhà trọn gói',
                            'category' => '03 / HOÀN THIỆN & BÀN GIAO',
                            'image' => '/images/image-4.webp',
                            'alt' => 'Ngôi nhà hiện đại hoàn thiện với không gian sống mở',
                            'description' => 'Đồng hành xuyên suốt từ hồ sơ thiết kế đến hoàn thiện, giúp gia chủ an tâm trong từng quyết định.',
                            'slug' => 'xay-nha-tron-goi',
                        ],
                        [
                            'title' => 'Quản lý dự án',
                            'category' => '04 / QUẢN LÝ & GIÁM SÁT',
                            'image' => '/images/image-7.webp',
                            'alt' => 'Không gian nội thất hiện đại với vật liệu tự nhiên',
                            'description' => 'Theo dõi tiến độ và phối hợp các hạng mục trong suốt quá trình thực hiện công trình.',
                            'slug' => 'quan-ly-du-an',
                        ],
                    ],
                ],
            ],
            [
                'section_key' => 'benefits',
                'section_type' => 'benefits',
                'sort_order' => 5,
                'status' => 'published',
                'content' => [
                    'eyebrow' => 'GIÁ TRỊ KHÁC BIỆT',
                    'title' => 'Vì sao chọn WECONS',
                    'items' => [
                        ['title' => 'Tiếp nhận & khảo sát', 'description' => 'Kiến thức, kinh nghiệm, trải nghiệm thi công chất lượng cao'],
                        ['title' => 'Thiết kế sơ bộ', 'description' => 'Tư vấn chuẩn nhu cầu, bố trí công năng chuyên nghiệp'],
                        ['title' => 'Báo giá & ký hợp đồng', 'description' => 'Tinh tế trong giao tiếp các tình huống xảy ra khi thi công'],
                        ['title' => 'Thi công', 'description' => 'Bảo hành, bảo trì nhiệt tình, cấp bách khi có yêu cầu'],
                        ['title' => 'Bàn giao & nghiệm thu', 'description' => 'Tiết kiệm các chi phí không thật sự cần thiết'],
                        ['title' => 'Bảo hành', 'description' => 'Định hướng sản phẩm theo phong cách khách hàng'],
                    ],
                ],
            ],
            [
                'section_key' => 'featured_projects',
                'section_type' => 'featured_projects',
                'sort_order' => 6,
                'status' => 'draft',
                'content' => [
                    'demo_only' => true,
                    'eyebrow' => 'TUYỂN CHỌN CÔNG TRÌNH',
                    'title' => 'Các công trình tiêu biểu',
                    'intro' => 'Dữ liệu minh họa để kiểm thử giao diện. Cần thay bằng hồ sơ dự án đã được xác nhận trước khi công bố.',
                    'items' => [
                        [
                            'slug' => 'modern-villa',
                            'title' => 'Biệt thự hiện đại',
                            'category' => 'BIỆT THỰ · THIẾT KẾ & THI CÔNG',
                            'image' => '/images/pg.webp',
                            'alt' => 'Biệt thự hiện đại với mặt đứng kính và các khối kiến trúc tối màu',
                            'description' => 'Vị trí và diện tích: cập nhật theo hồ sơ dự án',
                        ],
                        [
                            'slug' => 'contemporary-townhouse',
                            'title' => 'Nhà phố đương đại',
                            'category' => 'NHÀ PHỐ · KIẾN TRÚC ĐƯƠNG ĐẠI',
                            'image' => '/images/image-1.webp',
                            'alt' => 'Mặt tiền nhà ở đương đại với cây xanh và vật liệu tự nhiên',
                            'description' => 'Vị trí và diện tích: cập nhật theo hồ sơ dự án',
                        ],
                    ],
                ],
            ],
            [
                'section_key' => 'journal',
                'section_type' => 'journal',
                'sort_order' => 7,
                'status' => 'draft',
                'content' => [
                    'demo_only' => true,
                    'eyebrow' => 'GÓC CHIA SẺ WECONS',
                    'title' => 'Kiến thức & kinh nghiệm',
                    'items' => [
                        [
                            'slug' => 'chi-phi-xay-nha-tron-goi-tphcm',
                            'title' => 'Kinh nghiệm chuẩn bị ngân sách xây nhà',
                            'category' => 'LẬP KẾ HOẠCH',
                            'image' => '/images/image-1.webp',
                            'alt' => 'Bản vẽ kiến trúc và vật liệu trong quá trình chuẩn bị thiết kế',
                            'description' => 'Những khoản mục cần trao đổi sớm để dự trù ngân sách sát với nhu cầu.',
                            'date' => '2026-10-31',
                        ],
                        [
                            'slug' => 'xay-nha-tron-goi-tphcm',
                            'title' => 'Các yếu tố ảnh hưởng đến chi phí thi công',
                            'category' => 'CHI PHÍ & VẬT LIỆU',
                            'image' => '/images/image-2.webp',
                            'alt' => 'Chi tiết công trình xây dựng trong quá trình thi công',
                            'description' => 'Quy mô, hiện trạng khu đất và lựa chọn hoàn thiện đều tác động đến dự toán.',
                            'date' => '2026-10-31',
                        ],
                        [
                            'slug' => 'xay-biet-thu-tron-goi-tphcm-thiet-ke-vat-tu-ngan-sach',
                            'title' => 'Cách lựa chọn phong cách kiến trúc',
                            'category' => 'CẢM HỨNG THIẾT KẾ',
                            'image' => '/images/image-3.webp',
                            'alt' => 'Nội thất nhà ở đương đại với tông màu tự nhiên',
                            'description' => 'Bắt đầu từ lối sống và nhu cầu sử dụng để tìm ngôn ngữ kiến trúc phù hợp.',
                            'date' => '2026-10-31',
                        ],
                    ],
                ],
            ],
        ];
    }

    public static function aboutPage(): array
    {
        return [
            'slug' => 'about',
            'name' => 'Giới thiệu',
            'status' => 'published',
            'seo' => [
                'title' => 'Giới thiệu WECONS | CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS',
                'description' => 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS (MST: 0305361561) - Hơn 17 năm kinh nghiệm thiết kế kiến trúc và thi công xây dựng trọn gói uy tín.',
                'keywords' => 'giới thiệu WECONS, thiết kế kiến trúc, thi công xây dựng, xây nhà trọn gói',
                'canonical_url' => '/gioi-thieu',
                'robots' => 'index,follow',
                'og_title' => 'Giới thiệu WECONS',
                'og_description' => 'Tìm hiểu về WECONS, đơn vị thiết kế kiến trúc và thi công xây dựng trọn gói.',
                'og_image' => '/images/bg-3.webp',
                'twitter_card' => 'summary_large_image',
                'twitter_title' => 'Giới thiệu WECONS',
                'twitter_description' => 'Hơn 17 năm kinh nghiệm thiết kế kiến trúc và thi công xây dựng trọn gói.',
                'twitter_image' => '/images/bg-3.webp',
            ],
        ];
    }

    public static function aboutSections(): array
    {
        return [
            [
                'section_key' => 'hero',
                'section_type' => 'hero',
                'sort_order' => 1,
                'status' => 'published',
                'content' => [
                    'eyebrow' => 'ABOUT WECONS JSC',
                    'title' => 'Thiết kế có chiều sâu',
                    'title_accent' => 'thi công bằng trách nhiệm',
                    'description' => 'CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS (MST: 0305361561 - thành lập từ năm 2007) đồng hành cùng gia chủ kiến tạo không gian sống đỉnh cao — từ định hướng kiến trúc đến thi công xây dựng trọn gói.',
                    'image' => '/images/bg-3.webp',
                    'image_mobile' => '/images/bg-3.webp',
                    'image_alt' => 'Biệt thự đương đại với mặt kính rộng và ánh sáng kiến trúc ấm',
                    'cta_label' => 'BẮT ĐẦU TRAO ĐỔI',
                    'cta_url' => '/lien-he#consultation-form',
                    'caption' => 'WECONS JSC · ARCHITECTURE · BUILD · LIVING',
                ],
            ],
            [
                'section_key' => 'overview',
                'section_type' => 'overview',
                'sort_order' => 2,
                'status' => 'published',
                'content' => [
                    'title' => 'WECONS – Thiết kế và thi công trọn gói uy tín',
                    'description' => 'WECONS hướng đến trở thành đơn vị thiết kế và thi công nhà ở được khách hàng tin tưởng lựa chọn khi tìm kiếm sự chỉn chu, hiện đại và bền vững trong không gian sống. Chúng tôi mong muốn tạo nên những công trình mang tính cá nhân hóa cao, nơi mỗi gia đình đều có thể tìm thấy sự thoải mái, tiện nghi và giá trị thẩm mỹ dài lâu. Bằng việc liên tục cập nhật xu hướng, ứng dụng công nghệ và nâng cao năng lực đội ngũ, WECONS đặt mục tiêu đóng góp vào sự phát triển của kiến trúc nhà ở hiện đại.',
                    'image' => '/images/bg-3.webp',
                    'image_alt' => 'Biệt thự hiện đại do WECONS thiết kế và thi công',
                    'statistics_label' => 'Thống kê về WECONS',
                    'metrics' => [
                        ['value' => '17+', 'label' => 'NĂM KINH NGHIỆM (TỪ 2007)'],
                        ['value' => '99 TỶ', 'label' => 'VỐN ĐIỀU LỆ'],
                        ['value' => '0305361561', 'label' => 'MST / GPKD TP.HCM'],
                        ['value' => '100%', 'label' => 'MINH BẠCH PHÁP LÝ'],
                    ],
                ],
            ],
            [
                'section_key' => 'vision_mission',
                'section_type' => 'vision_mission',
                'sort_order' => 3,
                'status' => 'published',
                'content' => [
                    'vision_label' => 'TẦM NHÌN',
                    'vision_title' => 'Tầm nhìn chiến lược trong hành trình kiến tạo không gian sống',
                    'vision_description' => 'WECONS hướng đến trở thành đơn vị thiết kế và thi công nhà ở được khách hàng tin tưởng lựa chọn khi tìm kiếm sự chỉn chu, hiện đại và bền vững trong không gian sống. Chúng tôi mong muốn tạo nên những công trình mang tính cá nhân hóa cao, nơi mỗi gia đình đều có thể tìm thấy sự thoải mái, tiện nghi và giá trị thẩm mỹ dài lâu. Bằng việc liên tục cập nhật xu hướng, ứng dụng công nghệ và nâng cao năng lực đội ngũ, WECONS đặt mục tiêu đóng góp vào sự phát triển của kiến trúc nhà ở hiện đại.',
                    'vision_image' => '/images/imae-home-1.webp',
                    'vision_image_alt' => 'Nhà phố hiện đại với mặt tiền xanh và thiết kế tinh tế',
                    'mission_label' => 'SỨ MỆNH',
                    'mission_title' => 'Sứ mệnh mang đến những giá trị bền vững trong thiết kế và thi công nhà ở',
                    'mission_description' => 'Sứ mệnh của WECONS là kiến tạo những không gian sống tối ưu, kết hợp hài hòa giữa thẩm mỹ và công năng, mang đến trải nghiệm trọn vẹn cho khách hàng. Chúng tôi cam kết minh bạch trong quy trình, tận tâm trong từng chi tiết và luôn lấy nhu cầu của gia chủ làm trọng tâm cho mọi quyết định. Mỗi công trình hoàn thiện là minh chứng cho nỗ lực cải tiến không ngừng, nhằm mang lại những giá trị sống tốt đẹp và bền vững cho cộng đồng.',
                    'mission_image' => '/images/image-1.webp',
                    'mission_image_alt' => 'Đội ngũ kỹ sư WECONS trao đổi bản vẽ tại công trường',
                ],
            ],
            [
                'section_key' => 'services',
                'section_type' => 'services',
                'sort_order' => 4,
                'status' => 'published',
                'content' => [
                    'title' => 'Các dịch vụ tại WECONS',
                    'items' => [
                        [
                            'slug' => 'thiet-ke-noi-that',
                            'title' => 'Thiết kế nội thất',
                            'description' => 'Từ ý tưởng, mặt bằng công năng đến phối cảnh 3D — mỗi chi tiết được cân nhắc theo nhu cầu sống riêng.',
                            'image' => '/images/image-3.webp',
                            'alt' => 'Không gian nội thất phòng khách hiện đại do WECONS thiết kế',
                        ],
                        [
                            'slug' => 'thi-cong-noi-that',
                            'title' => 'Thi công nội thất',
                            'description' => 'Tổ chức thi công và kiểm soát từng giai đoạn, tạo nền tảng vững chắc cho chất lượng công trình.',
                            'image' => '/images/image-4.webp',
                            'alt' => 'Đội ngũ đang thi công hoàn thiện không gian nội thất',
                        ],
                        [
                            'slug' => 'xay-nha-tron-goi',
                            'title' => 'Xây dựng trọn gói',
                            'description' => 'Đồng hành xuyên suốt từ hồ sơ thiết kế đến hoàn thiện, giúp gia chủ an tâm trong từng quyết định.',
                            'image' => '/images/image-5.webp',
                            'alt' => 'Nhà phố hiện đại do WECONS thiết kế và thi công',
                        ],
                        [
                            'slug' => 'quan-ly-du-an',
                            'title' => 'Quản lý dự án',
                            'description' => 'Theo dõi tiến độ và phối hợp các hạng mục trong suốt quá trình thực hiện công trình.',
                            'image' => '/images/image-6.webp',
                            'alt' => 'Không gian công trình được quản lý và giám sát',
                        ],
                    ],
                ],
            ],
            [
                'section_key' => 'values',
                'section_type' => 'values',
                'sort_order' => 5,
                'status' => 'published',
                'content' => [
                    'eyebrow' => 'OUR VALUES',
                    'title' => 'Vì sao chọn',
                    'title_accent' => 'WECONS',
                    'intro' => 'Kiến thức, kinh nghiệm và sự tận tâm được thể hiện trong từng bước tư vấn, thiết kế, thi công và đồng hành cùng khách hàng.',
                    'items' => [
                        [
                            'number' => '01',
                            'title' => 'Kiến thức, kinh nghiệm, trải nghiệm thi công chất lượng cao',
                            'description' => 'Đội ngũ kỹ sư, kiến trúc sư dày dặn kinh nghiệm thực chiến.',
                        ],
                        [
                            'number' => '02',
                            'title' => 'Tư vấn chuẩn nhu cầu, bố trí công năng chuyên nghiệp',
                            'description' => 'Tối ưu hóa từng mét vuông sử dụng, khoa học và thẩm mỹ.',
                        ],
                        [
                            'number' => '03',
                            'title' => 'Tinh tế trong giao tiếp các tình huống xảy ra khi thi công',
                            'description' => 'Lắng nghe, thấu hiểu và xử lý nhanh chóng mọi phản hồi của khách hàng.',
                        ],
                        [
                            'number' => '04',
                            'title' => 'Bảo hành, bảo trì nhiệt tình, cấp bách khi có yêu cầu',
                            'description' => 'Cam kết đồng hành lâu dài, hỗ trợ kỹ thuật khi khách hàng cần.',
                        ],
                        [
                            'number' => '05',
                            'title' => 'Tiết kiệm các chi phí không thật sự cần thiết',
                            'description' => 'Bóc tách dự toán BOQ rõ ràng theo nhu cầu và phạm vi công việc.',
                        ],
                        [
                            'number' => '06',
                            'title' => 'Định hướng sản phẩm theo phong cách khách hàng',
                            'description' => 'Hiện thực hóa phong cách cá nhân của gia chủ trong từng công trình.',
                        ],
                    ],
                ],
            ],
            [
                'section_key' => 'portfolio',
                'section_type' => 'portfolio',
                'sort_order' => 6,
                'status' => 'published',
                'content' => [
                    'title' => 'Dự án tiêu biểu',
                    'description' => 'Mỗi công trình là một tác phẩm kiến trúc được phát triển từ nhu cầu và phong cách riêng của gia chủ.',
                    'description_secondary' => 'Khám phá các công trình biệt thự, nhà phố và tòa nhà trong hồ sơ năng lực WECONS.',
                    'link_label' => 'XEM DỰ ÁN',
                    'link_url' => '/du-an',
                    'image' => '/images/image-2.webp',
                    'image_alt' => 'Đội ngũ kiến trúc sư WECONS làm việc tại văn phòng',
                ],
            ],
            [
                'section_key' => 'events',
                'section_type' => 'events',
                'sort_order' => 7,
                'status' => 'published',
                'content' => [
                    'title' => 'Sự kiện nổi bật',
                    'view_all_label' => 'XEM TẤT CẢ',
                    'view_all_url' => '/tin-tuc',
                    'empty_message' => 'Hiện chưa có sự kiện nổi bật.',
                    'tag_id' => 75,
                    'per_page' => 4,
                ],
            ],
        ];
    }

    public static function seed(): void
    {
        $now = now();
        $page = self::homePage();

        DB::table('frontend_pages')->updateOrInsert(
            ['slug' => $page['slug']],
            [
                'name' => $page['name'],
                'status' => $page['status'],
                'seo' => json_encode($page['seo'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        $pageId = DB::table('frontend_pages')->where('slug', 'home')->value('id');

        foreach (self::homeSections() as $section) {
            DB::table('frontend_page_sections')->updateOrInsert(
                ['page_id' => $pageId, 'section_key' => $section['section_key']],
                [
                    'section_type' => $section['section_type'],
                    'sort_order' => $section['sort_order'],
                    'status' => $section['status'],
                    'content' => json_encode($section['content'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }

    public static function seedAbout(): void
    {
        DB::transaction(function (): void {
            $now = now();
            $page = self::aboutPage();
            $pageId = DB::table('frontend_pages')->where('slug', $page['slug'])->value('id');

            if (! $pageId) {
                $pageId = DB::table('frontend_pages')->insertGetId([
                    ...$page,
                    'seo' => json_encode($page['seo'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            foreach (self::aboutSections() as $section) {
                $sectionExists = DB::table('frontend_page_sections')
                    ->where('page_id', $pageId)
                    ->where('section_key', $section['section_key'])
                    ->exists();

                if ($sectionExists) {
                    continue;
                }

                DB::table('frontend_page_sections')->insert([
                    ...$section,
                    'page_id' => $pageId,
                    'content' => json_encode($section['content'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    }

    public static function remainingPages(): array
    {
        return [
            [
                'slug' => 'services',
                'name' => 'Dịch vụ',
                'status' => 'published',
                'seo' => [
                    'title' => 'Dịch vụ thiết kế và thi công | WE Construction',
                    'description' => 'Khám phá các dịch vụ thiết kế kiến trúc, thi công xây dựng trọn gói và cải tạo nội thất từ WE Construction.',
                    'keywords' => 'dịch vụ thiết kế kiến trúc, thi công xây dựng, xây nhà trọn gói',
                    'canonical_url' => '/dich-vu',
                    'robots' => 'index,follow',
                    'og_title' => 'Dịch vụ thiết kế và thi công | WE Construction',
                    'og_description' => 'Tìm hiểu các giải pháp thiết kế, thi công và hoàn thiện công trình cùng WECONS.',
                    'og_image' => '/images/pg.webp',
                    'twitter_card' => 'summary_large_image',
                    'twitter_title' => 'Dịch vụ thiết kế và thi công | WE Construction',
                    'twitter_description' => 'Tìm hiểu các giải pháp thiết kế, thi công và hoàn thiện công trình cùng WECONS.',
                    'twitter_image' => '/images/pg.webp',
                ],
                'sections' => [
                    [
                        'section_key' => 'hero',
                        'section_type' => 'hero',
                        'sort_order' => 1,
                        'content' => [
                            'eyebrow' => 'DESIGN & BUILD',
                            'title' => 'Giải pháp kiến trúc',
                            'title_accent' => 'cho hành trình xây nhà',
                            'description' => 'Từ định hướng thiết kế đến thi công và hoàn thiện, các dịch vụ được kết nối theo nhu cầu và phạm vi công trình của bạn.',
                            'image' => '/images/pg.webp',
                            'image_mobile' => '/images/pg-mobile.webp',
                            'image_alt' => 'Không gian nhà ở hiện đại với ánh sáng tự nhiên',
                            'cta_label' => 'TRAO ĐỔI VỀ NHU CẦU',
                            'cta_url' => '/lien-he#consultation-form',
                            'caption' => 'ARCHITECTURE · CONSTRUCTION · LIVING',
                        ],
                    ],
                    [
                        'section_key' => 'service_catalog',
                        'section_type' => 'service_catalog',
                        'sort_order' => 2,
                        'content' => [
                            'eyebrow' => 'OUR SERVICES',
                            'title' => 'Các dịch vụ tại WECONS',
                            'description' => 'Cùng tìm hiểu hạng mục phù hợp với công trình, mục tiêu sử dụng và định hướng đầu tư của bạn.',
                            'items' => [
                                ['slug' => 'thiet-ke-noi-that', 'title' => 'Thiết kế nội thất', 'category' => '01', 'image' => '/images/image-3.webp', 'alt' => 'Không gian nội thất phòng khách hiện đại do WECONS thiết kế', 'description' => 'Giải pháp thiết kế dựa trên nhu cầu sống, phong cách cá nhân, công năng, vật liệu và ánh sáng.'],
                                ['slug' => 'thi-cong-noi-that', 'title' => 'Thi công nội thất', 'category' => '02', 'image' => '/images/image-4.webp', 'alt' => 'Đội ngũ đang thi công hoàn thiện không gian nội thất', 'description' => 'Bóc tách hạng mục, thống nhất tiêu chí nghiệm thu và tổ chức thi công theo hồ sơ.'],
                                ['slug' => 'thiet-ke-kien-truc', 'title' => 'Thiết kế kiến trúc', 'category' => '03', 'image' => '/images/image-5.webp', 'alt' => 'Phối cảnh nhà ở hiện đại do WECONS thiết kế kiến trúc', 'description' => 'Từ định hướng ý tưởng, mặt bằng công năng đến hồ sơ kiến trúc theo phạm vi thống nhất.'],
                                ['slug' => 'xay-nha-tron-goi', 'title' => 'Xây nhà trọn gói', 'category' => '04', 'image' => '/images/image-6.webp', 'alt' => 'Nhà phố đang được xây dựng và giám sát tại công trường', 'description' => 'Kết nối thiết kế, thi công, kiểm soát tiến độ và bàn giao theo thỏa thuận.'],
                            ],
                        ],
                    ],
                    [
                        'section_key' => 'featured_projects_slider',
                        'section_type' => 'slider',
                        'sort_order' => 3,
                        'content' => [
                            'title' => 'Dự án tiêu biểu',
                            'source' => 'project_catalog',
                            'autoplay' => false,
                            'slides' => [
                                ['title' => 'Biệt thự hiện đại', 'category' => 'BIỆT THỰ · THIẾT KẾ & THI CÔNG', 'image' => '/images/pg.webp', 'alt' => 'Biệt thự hiện đại với mặt đứng kính', 'url' => '/du-an', 'demo_only' => true],
                                ['title' => 'Nhà phố đương đại', 'category' => 'NHÀ PHỐ · KIẾN TRÚC ĐƯƠNG ĐẠI', 'image' => '/images/image-1.webp', 'alt' => 'Mặt tiền nhà ở đương đại với cây xanh', 'url' => '/du-an', 'demo_only' => true],
                                ['title' => 'Biệt thự nghỉ dưỡng', 'category' => 'BIỆT THỰ · KHÔNG GIAN NGHỈ DƯỠNG', 'image' => '/images/image-2.webp', 'alt' => 'Kiến trúc biệt thự nghỉ dưỡng hòa cùng cảnh quan xanh', 'url' => '/du-an', 'demo_only' => true],
                            ],
                        ],
                    ],
                    [
                        'section_key' => 'process',
                        'section_type' => 'process_steps',
                        'sort_order' => 4,
                        'content' => [
                            'title' => 'Quy trình thực hiện',
                            'subtitle' => 'Các bước triển khai bài bản và minh bạch',
                            'items' => [
                                ['title' => 'Tiếp nhận nhu cầu', 'description' => 'Tìm hiểu loại công trình, mục tiêu sử dụng, địa điểm và định hướng ban đầu.'],
                                ['title' => 'Khảo sát hiện trạng', 'description' => 'Trao đổi về hiện trạng khu đất hoặc công trình và các thông tin kỹ thuật cần thiết.'],
                                ['title' => 'Tư vấn và lên phương án', 'description' => 'Định hình giải pháp kiến trúc, công năng và phạm vi công việc phù hợp.'],
                                ['title' => 'Thiết kế và dự toán', 'description' => 'Phát triển hồ sơ và dự toán theo phạm vi, vật liệu và yêu cầu đã thống nhất.'],
                                ['title' => 'Triển khai, nghiệm thu và bàn giao', 'description' => 'Tổ chức thi công, theo dõi tiến độ và bàn giao theo thỏa thuận.'],
                            ],
                        ],
                    ],
                    [
                        'section_key' => 'journal',
                        'section_type' => 'article_carousel',
                        'sort_order' => 5,
                        'content' => ['title' => 'Góc nhìn về kiến trúc & xây dựng', 'source' => 'published_articles', 'limit' => 4, 'view_all_url' => '/tin-tuc'],
                    ],
                ],
            ],
            [
                'slug' => 'models',
                'name' => 'Mẫu nhà',
                'status' => 'published',
                'seo' => [
                    'title' => 'Mẫu nhà đẹp | WE Construction',
                    'description' => 'Khám phá bộ sưu tập mẫu nhà và ý tưởng kiến trúc được tuyển chọn bởi WE Construction.',
                    'keywords' => 'mẫu nhà đẹp, mẫu biệt thự, mẫu nhà phố, thiết kế kiến trúc',
                    'canonical_url' => '/mau-nha-dep',
                    'robots' => 'index,follow',
                    'og_title' => 'Mẫu nhà đẹp | WE Construction',
                    'og_description' => 'Tham khảo bộ sưu tập ý tưởng nhà ở và kiến trúc từ WECONS.',
                    'og_image' => '/images/pg.webp',
                    'twitter_card' => 'summary_large_image',
                    'twitter_title' => 'Mẫu nhà đẹp | WE Construction',
                    'twitter_description' => 'Tham khảo bộ sưu tập ý tưởng nhà ở và kiến trúc từ WECONS.',
                    'twitter_image' => '/images/pg.webp',
                ],
                'sections' => [
                    [
                        'section_key' => 'hero',
                        'section_type' => 'hero',
                        'sort_order' => 1,
                        'content' => [
                            'eyebrow' => 'MẪU NHÀ ĐẸP',
                            'title' => 'Mẫu nhà đẹp',
                            'description' => 'Khám phá bộ sưu tập ý tưởng nhà ở, biệt thự và giải pháp kiến trúc phù hợp với nhu cầu của bạn.',
                            'image' => '/images/pg.webp',
                            'image_mobile' => '/images/pg-mobile.webp',
                            'image_alt' => 'Bộ sưu tập mẫu nhà và kiến trúc WECONS',
                        ],
                    ],
                    [
                        'section_key' => 'featured_projects_slider',
                        'section_type' => 'slider',
                        'sort_order' => 2,
                        'content' => [
                            'title' => 'Công trình truyền cảm hứng',
                            'source' => 'project_catalog',
                            'autoplay' => false,
                            'slides' => [
                                ['title' => 'Biệt thự hiện đại', 'category' => 'BIỆT THỰ · THIẾT KẾ & THI CÔNG', 'image' => '/images/pg.webp', 'alt' => 'Biệt thự hiện đại với mặt đứng kính', 'url' => '/du-an', 'demo_only' => true],
                                ['title' => 'Nhà phố đương đại', 'category' => 'NHÀ PHỐ · KIẾN TRÚC ĐƯƠNG ĐẠI', 'image' => '/images/image-1.webp', 'alt' => 'Mặt tiền nhà ở đương đại với cây xanh', 'url' => '/du-an', 'demo_only' => true],
                                ['title' => 'Nhà ở tối giản', 'category' => 'NHÀ Ở · NGÔN NGỮ TỐI GIẢN', 'image' => '/images/image-3.webp', 'alt' => 'Không gian nhà ở tối giản với chất liệu gỗ', 'url' => '/du-an', 'demo_only' => true],
                            ],
                        ],
                    ],
                    [
                        'section_key' => 'collection_header',
                        'section_type' => 'section_heading',
                        'sort_order' => 3,
                        'content' => [
                            'eyebrow' => 'BỘ SƯU TẬP',
                            'title' => 'Tìm ý tưởng phù hợp cho ngôi nhà của bạn',
                            'description' => 'Lọc các mẫu thiết kế theo loại hình công trình và khám phá phương án phù hợp.',
                        ],
                    ],
                    [
                        'section_key' => 'model_catalog',
                        'section_type' => 'model_catalog',
                        'sort_order' => 4,
                        'content' => [
                            'source' => 'house_models',
                            'category_filter_enabled' => true,
                            'pagination_enabled' => true,
                            'page_size' => 12,
                            'empty_message' => 'Chưa có mẫu nhà trong danh mục này.',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'pricing',
                'name' => 'Báo giá',
                'status' => 'published',
                'seo' => [
                    'title' => 'Công cụ ước tính chi phí xây dựng | WE Construction',
                    'description' => 'Điều chỉnh quy mô và hạng mục để xem ước tính tham khảo cho công trình. Kết quả không phải đơn giá chính thức hoặc báo giá.',
                    'keywords' => 'ước tính chi phí xây nhà, dự toán xây dựng, báo giá xây dựng',
                    'canonical_url' => '/bao-gia',
                    'robots' => 'index,follow',
                    'og_title' => 'Ước tính chi phí xây dựng | WE Construction',
                    'og_description' => 'Tham khảo các yếu tố ảnh hưởng đến chi phí và trao đổi phạm vi công trình cùng WECONS.',
                    'og_image' => '/images/pg.webp',
                    'twitter_card' => 'summary_large_image',
                    'twitter_title' => 'Ước tính chi phí xây dựng | WE Construction',
                    'twitter_description' => 'Tham khảo các yếu tố ảnh hưởng đến chi phí công trình.',
                    'twitter_image' => '/images/pg.webp',
                ],
                'sections' => [
                    [
                        'section_key' => 'hero',
                        'section_type' => 'hero',
                        'sort_order' => 1,
                        'content' => [
                            'eyebrow' => 'PROJECT ESTIMATOR',
                            'title' => 'Định hình phạm vi',
                            'title_accent' => 'cho công trình của bạn',
                            'description' => 'Điều chỉnh các lựa chọn để xem cách cấu hình công trình ảnh hưởng tới một ước tính tham khảo.',
                            'image' => '/images/pg.webp',
                            'image_mobile' => '/images/pg-mobile.webp',
                            'image_alt' => 'Không gian biệt thự đương đại với ánh sáng kiến trúc',
                            'cta_label' => 'TRAO ĐỔI VỚI CHÚNG TÔI',
                            'cta_url' => '/lien-he#consultation-form',
                            'caption' => 'ESTIMATE TOOL · NOT A QUOTATION',
                        ],
                    ],
                    [
                        'section_key' => 'estimator_intro',
                        'section_type' => 'section_intro',
                        'sort_order' => 2,
                        'content' => [
                            'eyebrow' => 'CONFIGURE YOUR PROJECT',
                            'title' => 'Một ước tính từ lựa chọn ban đầu',
                            'description' => 'Chọn loại công trình, quy mô và các hạng mục bạn muốn tham khảo. Bạn có thể thay đổi lựa chọn bất cứ lúc nào.',
                            'notice' => 'Đơn giá thực tế cần được WE Construction xác nhận theo hồ sơ và phạm vi công trình; kết quả tham khảo không phải báo giá.',
                        ],
                    ],
                    [
                        'section_key' => 'estimator',
                        'section_type' => 'estimate_calculator',
                        'sort_order' => 3,
                        'content' => [
                            'source' => 'quotation_settings',
                            'inputs' => ['building_type', 'floor_area', 'floor_count', 'construction_package', 'optional_items'],
                            'cta_label' => 'Liên hệ tư vấn & Nhận báo giá',
                            'cta_url' => '/lien-he#consultation-form',
                            'notice' => 'Các con số tham khảo chỉ minh họa cách calculator hoạt động, không dùng làm căn cứ dự toán hoặc quyết định xây dựng.',
                        ],
                    ],
                    [
                        'section_key' => 'quotation_items',
                        'section_type' => 'price_table',
                        'sort_order' => 4,
                        'content' => [
                            'title' => 'Các hạng mục có thể tham khảo',
                            'source' => 'quotation_settings',
                            'items' => [
                                ['id' => 'architecture', 'name' => 'Thiết kế kiến trúc', 'unit' => 'm²'],
                                ['id' => 'mep', 'name' => 'Thiết kế cơ điện (MEP)', 'unit' => 'm²'],
                                ['id' => 'interior_3d', 'name' => 'Thiết kế nội thất 3D', 'unit' => 'm²'],
                                ['id' => 'technical_2d', 'name' => 'Hồ sơ kỹ thuật thi công 2D', 'unit' => 'm²'],
                            ],
                            'show_prices' => false,
                        ],
                    ],
                    [
                        'section_key' => 'disclaimer',
                        'section_type' => 'disclaimer',
                        'sort_order' => 5,
                        'content' => [
                            'text' => 'Kết quả chỉ là minh họa theo dữ liệu tham khảo, không phải báo giá ràng buộc. Phạm vi và chi phí thực tế cần được WE Construction xác nhận theo hồ sơ công trình.',
                            'cta_label' => 'Liên hệ tư vấn & Nhận báo giá',
                            'cta_url' => '/lien-he#consultation-form',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'news',
                'name' => 'Tin tức',
                'status' => 'published',
                'seo' => [
                    'title' => 'Tin tức kiến trúc & xây dựng | WE Construction',
                    'description' => 'Cập nhật góc nhìn, kiến thức và thông tin về kiến trúc, xây dựng và quản lý chi phí công trình từ WE Construction.',
                    'keywords' => 'tin tức kiến trúc, kinh nghiệm xây nhà, kiến thức xây dựng',
                    'canonical_url' => '/tin-tuc',
                    'robots' => 'index,follow',
                    'og_title' => 'Tin tức kiến trúc & xây dựng | WE Construction',
                    'og_description' => 'Những bài viết và thông tin được công bố về không gian sống, kiến trúc và hành trình xây nhà.',
                    'og_image' => '/images/pg.webp',
                    'twitter_card' => 'summary_large_image',
                    'twitter_title' => 'Tin tức kiến trúc & xây dựng | WE Construction',
                    'twitter_description' => 'Góc nhìn về không gian sống, kiến trúc và xây dựng từ WECONS.',
                    'twitter_image' => '/images/pg.webp',
                ],
                'sections' => [
                    [
                        'section_key' => 'hero',
                        'section_type' => 'hero',
                        'sort_order' => 1,
                        'content' => [
                            'eyebrow' => 'THE JOURNAL',
                            'title' => 'Góc nhìn về',
                            'title_accent' => 'kiến trúc & xây dựng',
                            'description' => 'Những bài viết và thông tin được công bố về không gian sống, kiến trúc và hành trình xây nhà.',
                            'image' => '/images/pg.webp',
                            'image_mobile' => '/images/pg-mobile.webp',
                            'image_alt' => 'Không gian kiến trúc và xây dựng WECONS',
                        ],
                    ],
                    [
                        'section_key' => 'featured_articles',
                        'section_type' => 'article_carousel',
                        'sort_order' => 2,
                        'content' => [
                            'title' => 'Bài viết nổi bật',
                            'source' => 'published_articles',
                            'limit' => 4,
                            'display' => 'carousel',
                            'show_when_filtered' => false,
                        ],
                    ],
                    [
                        'section_key' => 'article_archive',
                        'section_type' => 'article_catalog',
                        'sort_order' => 3,
                        'content' => [
                            'title' => 'Tất cả bài viết',
                            'source' => 'published_articles',
                            'categories_filter_enabled' => true,
                            'search_enabled' => true,
                            'pagination_enabled' => true,
                            'per_page' => 16,
                            'empty_message' => 'Chưa có bài viết phù hợp.',
                        ],
                    ],
                    [
                        'section_key' => 'seo_topics',
                        'section_type' => 'article_carousel',
                        'sort_order' => 4,
                        'content' => [
                            'title' => 'Cẩm nang & báo giá xây dựng tiêu biểu',
                            'source' => 'seo_articles',
                            'limit' => 4,
                            'display' => 'grid',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'contact',
                'name' => 'Liên hệ',
                'status' => 'published',
                'seo' => [
                    'title' => 'Liên hệ | CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS',
                    'description' => 'Thông tin liên hệ, địa chỉ trụ sở và kênh hỗ trợ tư vấn thiết kế thi công xây dựng của CÔNG TY CỔ PHẦN ĐẦU TƯ XÂY DỰNG WECONS.',
                    'keywords' => 'liên hệ WECONS, tư vấn thiết kế, tư vấn xây dựng',
                    'canonical_url' => '/lien-he',
                    'robots' => 'index,follow',
                    'og_title' => 'Liên hệ WECONS',
                    'og_description' => 'Chia sẻ nhu cầu để WE Construction tư vấn giải pháp thiết kế và thi công phù hợp.',
                    'og_image' => '/images/pg.webp',
                    'twitter_card' => 'summary_large_image',
                    'twitter_title' => 'Liên hệ WECONS',
                    'twitter_description' => 'Kết nối với đội ngũ WE Construction.',
                    'twitter_image' => '/images/pg.webp',
                ],
                'sections' => [
                    [
                        'section_key' => 'hero',
                        'section_type' => 'hero',
                        'sort_order' => 1,
                        'content' => [
                            'eyebrow' => 'CONTACT & HEADQUARTERS',
                            'title' => 'Kết nối trực tiếp',
                            'title_accent' => 'với đội ngũ WECONS',
                            'description' => 'Chúng tôi luôn sẵn sàng lắng nghe mọi dự định, yêu cầu tư vấn và trao đổi chuyên sâu về kiến trúc, xây dựng.',
                            'image' => '/images/pg.webp',
                            'image_mobile' => '/images/pg-mobile.webp',
                            'image_alt' => 'Văn phòng làm việc và không gian kiến trúc WECONS',
                            'cta_label' => 'GỬI YÊU CẦU',
                            'cta_url' => '#consultation-form',
                            'caption' => 'WECONS JSC · HEADQUARTERS · VIETNAM',
                        ],
                    ],
                    [
                        'section_key' => 'contact_details',
                        'section_type' => 'contact_details',
                        'sort_order' => 2,
                        'content' => [
                            'eyebrow' => 'GET IN TOUCH',
                            'title' => 'Thông tin liên hệ & Trụ sở chính',
                            'source' => 'site_settings',
                            'fields' => [
                                ['key' => 'address', 'label' => 'Địa chỉ'],
                                ['key' => 'hotline', 'label' => 'Điện thoại'],
                                ['key' => 'contact_email', 'label' => 'Email'],
                                ['key' => 'working_hours', 'label' => 'Giờ làm việc'],
                            ],
                            'map_source' => 'map_iframe',
                        ],
                    ],
                    [
                        'section_key' => 'consultation_form',
                        'section_type' => 'consultation_form',
                        'sort_order' => 3,
                        'content' => [
                            'eyebrow' => 'SEND A MESSAGE',
                            'title' => 'Liên hệ với chúng tôi',
                            'description' => 'Chia sẻ mong muốn của bạn. WECONS sẽ đồng hành để tư vấn giải pháp không gian sống phù hợp với định hướng và ngân sách.',
                            'submit_label' => 'Gửi tin nhắn',
                            'fields' => ['name', 'phone', 'email', 'project_type', 'location', 'services', 'budget', 'note'],
                            'privacy_note' => 'Email, địa điểm, ngân sách và mô tả đều không bắt buộc. Bạn chỉ cần cung cấp họ tên và số điện thoại.',
                        ],
                    ],
                    [
                        'section_key' => 'contact_sidebar',
                        'section_type' => 'contact_media',
                        'sort_order' => 4,
                        'content' => [
                            'image' => '/images/image-3.webp',
                            'image_alt' => 'Không gian nội thất phòng khách hiện đại do WECONS thiết kế',
                        ],
                    ],
                ],
            ],
        ];
    }

    public static function seedRemainingPages(): void
    {
        DB::transaction(function (): void {
            $now = now();

            foreach (self::remainingPages() as $page) {
                $pageId = DB::table('frontend_pages')->where('slug', $page['slug'])->value('id');

                if (! $pageId) {
                    $pageId = DB::table('frontend_pages')->insertGetId([
                        'slug' => $page['slug'],
                        'name' => $page['name'],
                        'status' => $page['status'],
                        'seo' => json_encode($page['seo'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                foreach ($page['sections'] as $section) {
                    $sectionExists = DB::table('frontend_page_sections')
                        ->where('page_id', $pageId)
                        ->where('section_key', $section['section_key'])
                        ->exists();

                    if ($sectionExists) {
                        continue;
                    }

                    DB::table('frontend_page_sections')->insert([
                        ...$section,
                        'page_id' => $pageId,
                        'status' => 'published',
                        'content' => json_encode($section['content'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        });
    }
}
