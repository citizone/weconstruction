<?php

namespace Botble\RealEstate\Http\Resources;

use Botble\RealEstate\Enums\ReviewStatusEnum;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'star' => $this->star,
            // The column is `content`; `comment` was the historically-advertised key but there is
            // no such attribute, so it always emitted null. Keep the client-facing key, read the
            // real column behind it.
            'comment' => $this->content,
            'content' => $this->content,
            'status' => $this->status instanceof ReviewStatusEnum
                ? $this->status->getValue()
                : $this->status,
            'reviewable_id' => $this->reviewable_id,
            'reviewable_type' => $this->reviewable_type,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),

            // Author information
            'author' => $this->whenLoaded('author', function () {
                return [
                    'id' => $this->author->id,
                    'first_name' => $this->author->first_name,
                    'last_name' => $this->author->last_name,
                    'display_name' => $this->author->name,
                    'avatar_url' => $this->author->avatar_url,
                ];
            }),
        ];
    }
}
