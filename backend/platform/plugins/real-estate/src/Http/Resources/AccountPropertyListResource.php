<?php

namespace Botble\RealEstate\Http\Resources;

use Botble\Media\Facades\RvMedia;
use Botble\RealEstate\Enums\PropertyTypeEnum;
use Botble\RealEstate\Models\Property;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Lean "my listings" row for the agent portal (GET account/properties).
 *
 * Emits the flat `{value,label}` enum convention used by every consumer (Phase-01) resource
 * so the paginated list flattens to `{error, data:[...rows], links, meta}` — the same envelope
 * the app's `AgentPropertyListItem` was built against. Unlike Property::toWebhookData() (which
 * uses `{value,text}` and a heavier display shape) this exposes only the fields the list row and
 * "My Listings" screen actually read.
 *
 * @mixin Property
 */
class AccountPropertyListResource extends JsonResource
{
    public function toArray($request): array
    {
        $images = $this->images ?? [];
        $imageUrls = array_map(fn ($image) => RvMedia::getImageUrl($image), $images);

        return [
            'id' => $this->getKey(),
            'unique_id' => $this->unique_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'type' => $this->enumOption($this->type),
            'status' => $this->enumOption($this->status),
            // MM-5: field name `moderation` (not `moderation_status`), as {value,label}.
            'moderation' => $this->enumOption($this->moderation_status),
            'period' => $this->type == PropertyTypeEnum::RENT ? $this->enumOption($this->period) : null,
            'price' => $this->price,
            'price_formatted' => $this->price_format,
            'is_featured' => (bool) $this->is_featured,
            'images' => $imageUrls,
            'image_urls' => $imageUrls,
            // MM-5: location.lat / location.lng (not latitude / longitude).
            'location' => [
                'full_address' => implode(', ', array_filter([
                    $this->location,
                    $this->city?->name,
                    $this->state?->name,
                    $this->country?->name,
                    $this->zip_code,
                ])),
                'lat' => $this->latitude,
                'lng' => $this->longitude,
            ],
            'city' => $this->whenLoaded('city', fn () => $this->city ? [
                'id' => $this->city->id,
                'name' => $this->city->name,
            ] : null),
            'expire_date' => $this->expire_date?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }

    /**
     * Null-safe {value,label} for a Botble enum cast, matching the consumer resource convention.
     */
    protected function enumOption($enum): ?array
    {
        if (! $enum) {
            return null;
        }

        return [
            'value' => $enum->getValue(),
            'label' => $enum->label(),
        ];
    }
}
