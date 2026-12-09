<?php

namespace App\Http\Controllers\Api;

use Botble\Blog\Models\Category;
use Botble\Blog\Models\Post;
use Botble\Blog\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BlogApiController extends BaseApiController
{
    public const DEFAULT_POST_IMAGES = [
        'https://admin.wecons.vn/storage/baiviet/492536886-1291188203016092-6311466195178556235-n.jpg',
        'https://admin.wecons.vn/storage/baiviet/476461538-2154135418338671-205613224683527185-n.jpg',
        'https://admin.wecons.vn/storage/baiviet/476313331-2154135671671979-2585084009610320091-n.jpg',
        'https://admin.wecons.vn/storage/baiviet/476282480-2154135778338635-7678392319224563497-n.jpg',
        'https://admin.wecons.vn/storage/baiviet/123242820-1098150883937135-7732433185182210545-n.jpg',
    ];

    /**
     * Resolve default image for post if image is empty
     */
    protected function assignDefaultImage($post)
    {
        if (! $post) {
            return $post;
        }

        if (empty($post->image)) {
            $seed = (int) ($post->id ?? 0);
            if ($seed <= 0 && !empty($post->slug)) {
                $seed = crc32((string) $post->slug);
            }
            $index = abs($seed) % count(self::DEFAULT_POST_IMAGES);
            $post->image = self::DEFAULT_POST_IMAGES[$index];
        }

        return $post;
    }

    /**
     * Get posts list with pagination & category filter
     */
    public function getPosts(Request $request): JsonResponse
    {
        try {
            $query = Post::query()
                ->where('status', 'published')
                ->with(['categories', 'tags', 'author', 'slugable']);

            if ($keyword = $request->input('keyword')) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                      ->orWhere('description', 'like', "%{$keyword}%");
                });
            }

            if ($categoryId = $request->input('category_id')) {
                $query->whereHas('categories', function ($q) use ($categoryId) {
                    $q->where('categories.id', $categoryId);
                });
            }

            if ($tagId = $request->input('tag_id')) {
                $query->whereHas('tags', function ($q) use ($tagId) {
                    $q->where('tags.id', $tagId);
                });
            }

            if ($request->boolean('featured') || $request->input('is_featured') === '1') {
                $query->where('is_featured', true);
            }

            $perPage = min((int) $request->input('per_page', 10), 50);
            $paginator = $query->latest('id')->paginate($perPage);

            $items = collect($paginator->items())->map(function ($post) {
                return $this->assignDefaultImage($post);
            });

            return $this->respondSuccess($items, 'Posts retrieved successfully', $this->paginationMeta($paginator));
        } catch (\Throwable $e) {
            return $this->respondSuccess([], 'Posts fallback', ['current_page' => 1, 'last_page' => 1, 'total' => 0]);
        }
    }

    /**
     * Get single post by ID or slug
     */
    public function getPost(string $idOrSlug): JsonResponse
    {
        $post = Post::with(['categories', 'tags', 'author', 'slugable'])
            ->where('status', 'published')
            ->when(is_numeric($idOrSlug), function ($q) use ($idOrSlug) {
                $q->where('id', $idOrSlug);
            }, function ($q) use ($idOrSlug) {
                $q->whereHas('slugable', function ($sub) use ($idOrSlug) {
                    $sub->where('key', $idOrSlug);
                });
            })
            ->first();

        if (! $post) {
            return $this->respondNotFound('Post not found');
        }

        // Increase views count
        $post->increment('views');

        $this->assignDefaultImage($post);

        return $this->respondSuccess($post, 'Post retrieved successfully');
    }

    /**
     * Get blog categories
     */
    public function getCategories(): JsonResponse
    {
        $categories = Category::where('status', 'published')
            ->with(['slugable'])
            ->withCount(['posts' => function ($q) {
                // Count only published posts so storefront pagination math
                // (postsCount / per_page) matches what visitors can open.
                $q->where('status', 'published');
            }])
            ->orderBy('order')
            ->get();

        return $this->respondSuccess($categories, 'Blog categories retrieved successfully');
    }

    /**
     * Get tags list
     */
    public function getTags(): JsonResponse
    {
        $tags = Tag::where('status', 'published')
            ->with(['slugable'])
            ->withCount('posts')
            ->get();

        return $this->respondSuccess($tags, 'Tags retrieved successfully');
    }
}
