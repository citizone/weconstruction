<?php

use Botble\RealEstate\Models\FrontendPage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    public function up(): void
    {
        $page = FrontendPage::query()->updateOrCreate(
            ['slug' => 'projects'],
            [
                'name' => 'Dự án',
                'page_type' => 'general',
                'status' => 'published',
                'seo' => [
                    'title' => 'Dự án kiến trúc và thi công | WE Construction',
                    'description' => 'Khám phá các dự án thiết kế kiến trúc và thi công xây dựng trọn gói tiêu biểu của WE Construction. Cam kết chất lượng, tiến độ và giải pháp tối ưu.',
                    'keywords' => 'dự án xây dựng, dự án kiến trúc, công trình wecons',
                    'robots' => 'index,follow',
                    'canonical_url' => '/du-an',
                    'og_title' => 'Dự án kiến trúc và thi công | WE Construction',
                    'og_description' => 'Khám phá các dự án thiết kế kiến trúc và thi công xây dựng trọn gói tiêu biểu của WE Construction. Cam kết chất lượng, tiến độ và giải pháp tối ưu.',
                    'og_image' => '/images/pg.webp',
                    'twitter_card' => 'summary_large_image',
                    'twitter_title' => 'Dự án kiến trúc và thi công | WE Construction',
                    'twitter_description' => 'Khám phá các dự án thiết kế kiến trúc và thi công xây dựng trọn gói tiêu biểu của WE Construction. Cam kết chất lượng, tiến độ và giải pháp tối ưu.',
                    'twitter_image' => '/images/pg.webp',
                ],
            ]
        );

        // Hero/heading texts of the projects listing page, previously only in
        // the i18n locale files. Editable in admin from now on.
        DB::table('frontend_page_sections')->updateOrInsert(
            ['page_id' => $page->id, 'section_key' => 'hero'],
            [
                'section_type' => 'hero',
                'sort_order' => 1,
                'status' => 'published',
                'content' => json_encode([
                    'eyebrow' => 'SELECTED PROJECTS',
                    'title' => 'Không gian định hình từ nhu cầu thực',
                    'description' => 'Tuyển chọn công trình được công bố trong danh mục dự án WE Construction.',
                    'cta_text' => 'TRAO ĐỔI VỀ DỰ ÁN CỦA BẠN',
                    'section_eyebrow' => 'OUR WORK',
                    'section_title' => 'Công trình được công bố',
                    'section_description' => 'Thông tin và hình ảnh được hiển thị theo dữ liệu dự án hiện có.',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        $page = FrontendPage::query()->where('slug', 'projects')->first();

        if ($page) {
            DB::table('frontend_page_sections')->where('page_id', $page->id)->delete();
            $page->delete();
        }
    }
};
