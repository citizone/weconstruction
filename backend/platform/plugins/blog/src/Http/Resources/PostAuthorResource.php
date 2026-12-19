<?php

namespace Botble\Blog\Http\Resources;

use Botble\ACL\Models\User;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @mixin User
 */
class PostAuthorResource extends JsonResource
{
    public function toArray($request): array
    {
        $author = $this->resource;

        return [
            'name' => $author->name,
            'slug' => $author instanceof User ? ($author->author_slug ?: Str::slug($author->name)) : null,
            'title' => $author instanceof User ? $author->author_title : null,
            'expertise' => $author instanceof User ? $author->blog_expertise : null,
            'avatar_url' => $author instanceof User ? $author->avatar_url : null,
        ];
    }
}
