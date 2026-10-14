<?php

namespace App\Http\Controllers\Api;

use Botble\Blog\Models\Category;
use Botble\Blog\Models\Post;
use Botble\Blog\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BlogApiController extends BaseApiController
{
    /**
     * Get posts list with pagination & category filter
     */
    public function getPosts(Request $request): JsonResponse
    {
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

        return $this->respondSuccess($paginator->items(), 'Posts retrieved successfully', $this->paginationMeta($paginator));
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

        return $this->respondSuccess($post, 'Post retrieved successfully');
    }

    /**
     * Get blog categories
     */
    public function getCategories(): JsonResponse
    {
        $categories = Category::where('status', 'published')
            ->with(['slugable'])
            ->withCount('posts')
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
