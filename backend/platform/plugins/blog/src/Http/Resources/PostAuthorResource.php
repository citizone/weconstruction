<?php

namespace Botble\Blog\Http\Resources;

use Botble\ACL\Models\User;
use Illuminate\Http\Resources\Json\JsonResource;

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
            'expertise' => $author instanceof User ? $author->blog_expertise : null,
            'avatar_url' => $author instanceof User ? $author->avatar_url : null,
        ];
    }
}
