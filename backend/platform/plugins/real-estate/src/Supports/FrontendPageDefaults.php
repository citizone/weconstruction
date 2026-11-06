<?php

namespace Botble\RealEstate\Supports;

use Illuminate\Support\Facades\DB;

class FrontendPageDefaults
{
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
                            'slug' => 'kinh-nghiem-chuan-bi-ngan-sach-xay-nha',
                            'title' => 'Kinh nghiệm chuẩn bị ngân sách xây nhà',
                            'category' => 'LẬP KẾ HOẠCH',
                            'image' => '/images/image-1.webp',
                            'alt' => 'Bản vẽ kiến trúc và vật liệu trong quá trình chuẩn bị thiết kế',
                            'description' => 'Những khoản mục cần trao đổi sớm để dự trù ngân sách sát với nhu cầu.',
                            'date' => '2026-10-31',
                        ],
                        [
                            'slug' => 'cac-yeu-to-anh-huong-den-chi-phi-thi-cong',
                            'title' => 'Các yếu tố ảnh hưởng đến chi phí thi công',
                            'category' => 'CHI PHÍ & VẬT LIỆU',
                            'image' => '/images/image-2.webp',
                            'alt' => 'Chi tiết công trình xây dựng trong quá trình thi công',
                            'description' => 'Quy mô, hiện trạng khu đất và lựa chọn hoàn thiện đều tác động đến dự toán.',
                            'date' => '2026-10-31',
                        ],
                        [
                            'slug' => 'cach-lua-chon-phong-cach-kien-truc',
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
}
