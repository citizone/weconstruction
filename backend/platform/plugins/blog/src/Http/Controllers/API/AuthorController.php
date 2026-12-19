<?php

namespace Botble\Blog\Http\Controllers\API;

use Botble\ACL\Models\User;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Blog\Enums\PostStatusEnum;
use Botble\Blog\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class AuthorController extends BaseController
{
    public function index(): JsonResponse
    {
        $authorIds = Post::query()
            ->where('author_type', User::class)
            ->where('status', PostStatusEnum::PUBLISHED)
            ->distinct()
            ->pluck('author_id');
        $authors = User::query()->whereIn('id', $authorIds)->get()
            ->map(fn (User $user) => $this->profile($user, false))
            ->values();

        return $this->httpResponse()->setData($authors)->toApiResponse();
    }

    public function show(string $slug): JsonResponse
    {
        $user = User::query()
            ->where('author_slug', $slug)
            ->first()
            ?: User::query()->get()->first(fn (User $candidate) => Str::slug($candidate->name) === $slug);

        if (! $user) {
            return $this->httpResponse()->setError()->setCode(404)->setMessage('Author not found.')->toApiResponse();
        }

        return $this->httpResponse()->setData($this->profile($user, true))->toApiResponse();
    }

    protected function profile(User $user, bool $withPosts): array
    {
        $posts = Post::query()
            ->where('author_id', $user->id)
            ->where('author_type', User::class)
            ->where('status', PostStatusEnum::PUBLISHED)
            ->with('slugable')
            ->latest('created_at');

        $data = [
            'name' => $user->name,
            'slug' => $user->author_slug ?: Str::slug($user->name),
            'title' => $user->author_title,
            'expertise' => $user->blog_expertise,
            'bio' => $user->author_bio,
            'credentials' => $this->lines($user->author_credentials),
            'experience' => $user->author_experience,
            'projects' => $this->lines($user->author_projects),
            'avatar_url' => $user->avatar_url,
            'posts_count' => (clone $posts)->count(),
            'updated_at' => $user->updated_at?->toIso8601String(),
        ];

        if ($withPosts) {
            $data['posts'] = $posts->limit(100)->get()->map(fn (Post $post) => [
                'id' => $post->id,
                'name' => $post->name,
                'slug' => $post->slugable?->key,
                'description' => $post->description,
                'image' => $post->image,
                'created_at' => $post->created_at?->toIso8601String(),
            ])->values();
        }

        return $data;
    }

    protected function lines(?string $value): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $value))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }
}
