<?php

use Botble\RealEstate\Models\FrontendPage;
use Illuminate\Database\Migrations\Migration;

return new class () extends Migration {
    public function up(): void
    {
        // The /process page previously took its SEO purely from locale files.
        // Give it a CMS record (seeded with the current Vietnamese meta) so
        // admins can edit its SEO under Frontend Pages like every other page.
        FrontendPage::query()->updateOrCreate(
            ['slug' => 'process'],
            [
                'name' => 'Quy trình',
                'page_type' => 'general',
                'status' => 'published',
                'seo' => [
                    'title' => 'Quy trình thiết kế và thi công | WE Construction',
                    'description' => 'Quy trình 6 bước thiết kế và thi công xây dựng trọn gói chuẩn mực tại WE Construction: từ khảo sát, lập dự toán BOQ, cấp phép đến bàn giao và bảo hành.',
                    'keywords' => 'quy trình thiết kế, quy trình thi công, xây nhà trọn gói, wecons',
                    'canonical_url' => '/process',
                    'robots' => 'index,follow',
                    'og_title' => 'Quy trình thiết kế và thi công | WE Construction',
                    'og_description' => 'Quy trình 6 bước thiết kế và thi công xây dựng trọn gói chuẩn mực tại WE Construction.',
                    'og_image' => '/images/pg.webp',
                    'twitter_card' => 'summary_large_image',
                    'twitter_title' => 'Quy trình thiết kế và thi công | WE Construction',
                    'twitter_description' => 'Quy trình 6 bước thiết kế và thi công xây dựng trọn gói chuẩn mực tại WE Construction.',
                    'twitter_image' => '/images/pg.webp',
                ],
            ]
        );
    }

    public function down(): void
    {
        FrontendPage::query()->where('slug', 'process')->delete();
    }
};
