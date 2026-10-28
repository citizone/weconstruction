<?php

namespace Database\Seeders;

use Botble\ACL\Models\User;
use Botble\Base\Models\MetaBox as MetaBoxModel;
use Botble\Base\Supports\BaseSeeder;
use Botble\Blog\Models\Category;
use Botble\Blog\Models\Post;
use Botble\Blog\Models\Tag;
use Botble\Slug\Facades\SlugHelper;
use Botble\Slug\Models\Slug;

class SeoArticlesSeeder extends BaseSeeder
{
    public function run(): void
    {
        $jsonPath = database_path('data/seoArticles.json');
        if (! file_exists($jsonPath)) {
            $jsonPath = base_path('../frontend/app/data/seoArticles.json');
        }

        if (! file_exists($jsonPath)) {
            if ($this->command) {
                $this->command->error('File seoArticles.json not found!');
            }
            return;
        }

        $items = json_decode(file_get_contents($jsonPath), true);
        if (! is_array($items)) {
            if ($this->command) {
                $this->command->error('Invalid json format!');
            }
            return;
        }

        $author = User::query()->first();
        $authorId = $author ? $author->id : 1;

        $defaultCategory = Category::query()->firstOrCreate(
            ['name' => 'Kinh nghiệm xây dựng'],
            ['author_id' => $authorId, 'author_type' => User::class]
        );

        $sampleImages = [
            'imae-home-1.png',
            'image-1.png',
            'image-2.png',
            'image-3.png',
            'image-4.png',
            'image-5.png',
            'image-6.png',
            'image-7.png',
        ];

        foreach ($items as $idx => $item) {
            $assignedImage = $sampleImages[$idx % count($sampleImages)];
            $cleanSlug = trim($item['clean_slug'] ?? str_replace('/', '', $item['slug']));
            $name = $item['meta_title'] ?? $item['focus_keyword'];
            $description = $item['meta_description'] ?? '';
            $content = sprintf(
                "<h2>%s</h2>\n<p>%s</p>\n<p><strong>Từ khóa trọng tâm:</strong> %s</p>\n<p><strong>Thị trường mục tiêu:</strong> %s</p>\n<p><strong>Mã tài liệu:</strong> %s</p>",
                e($name),
                e($description),
                e($item['focus_keyword'] ?? ''),
                e($item['market'] ?? 'TP.HCM'),
                e($item['source_code'] ?? '')
            );

            // Tìm post theo slug nếu đã tồn tại
            $existingSlug = Slug::query()
                ->where('reference_type', Post::class)
                ->where('key', $cleanSlug)
                ->first();

            if ($existingSlug && $existingSlug->reference_id) {
                $post = Post::query()->find($existingSlug->reference_id);
            } else {
                $post = Post::query()->where('name', $name)->first();
            }

            if (! $post) {
                $post = Post::query()->create([
                    'name' => $name,
                    'description' => $description,
                    'content' => $content,
                    'status' => 'published',
                    'author_id' => $authorId,
                    'author_type' => User::class,
                    'views' => rand(100, 500),
                    'is_featured' => ($item['seo_category'] ?? '') === 'pillar',
                    'image' => $assignedImage,
                ]);
            } else {
                $updateData = [
                    'name' => $name,
                    'description' => $description,
                    'status' => 'published',
                ];
                if (empty($post->image) || str_contains($post->image, 'news/1.jpg') || str_contains($post->image, '600x600')) {
                    $updateData['image'] = $assignedImage;
                }
                $post->update($updateData);
            }

            // Sync category
            $post->categories()->sync([$defaultCategory->id]);

            // Sync tags từ focus_keyword & secondary_keywords
            $tagNames = array_merge(
                [$item['focus_keyword']],
                $item['secondary_keywords'] ?? []
            );
            $tagIds = [];
            foreach ($tagNames as $tagName) {
                if (! empty($tagName)) {
                    $tag = Tag::query()->firstOrCreate(
                        ['name' => $tagName],
                        ['author_id' => $authorId, 'author_type' => User::class]
                    );
                    $tagIds[] = $tag->id;
                }
            }
            if (! empty($tagIds)) {
                $post->tags()->sync($tagIds);
            }

            // Tạo/cập nhật slug
            Slug::query()->updateOrCreate(
                [
                    'reference_type' => Post::class,
                    'reference_id' => $post->id,
                ],
                [
                    'key' => $cleanSlug,
                    'prefix' => SlugHelper::getPrefix(Post::class),
                ]
            );

            // Tạo/cập nhật SEO meta trong meta_boxes cho Admin Botble CMS
            $seoMeta = [
                'seo_title' => $item['meta_title'],
                'seo_description' => $item['meta_description'],
                'index' => 'index',
            ];

            MetaBoxModel::query()->updateOrCreate(
                [
                    'meta_key' => 'seo_meta',
                    'reference_type' => Post::class,
                    'reference_id' => $post->id,
                ],
                [
                    'meta_value' => [$seoMeta],
                ]
            );
        }

        if ($this->command) {
            $this->command->info('Successfully seeded ' . count($items) . ' SEO articles into Admin database!');
        }
    }
}
