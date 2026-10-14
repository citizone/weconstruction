<?php

namespace Botble\RealEstate\Http\Resources;

use Botble\Media\Facades\RvMedia;
use Botble\RealEstate\Models\Property;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Owner-facing property detail for the agent portal.
 *
 * Unlike Property::toWebhookData() (compact display shape) this returns the RAW editable
 * fields the mobile edit form needs: foreign-key ids, facility distances, custom fields,
 * floor plans and private notes — none of which are exposed publicly.
 *
 * @mixin Property
 */
class AccountPropertyResource extends JsonResource
{
    public function toArray($request): array
    {
        $images = $this->images ?? [];

        return [
            'id' => $this->getKey(),
            'name' => $this->name,
            'description' => $this->description,
            'content' => $this->content,
            'unique_id' => $this->unique_id,
            'type' => $this->enumOption($this->type),
            'status' => $this->enumOption($this->status),
            'moderation_status' => $this->enumOption($this->moderation_status),
            'is_featured' => (bool) $this->is_featured,
            'price' => $this->price,
            'price_formatted' => $this->price_format,
            'currency_id' => $this->currency_id,
            'period' => $this->enumOption($this->period),
            'square' => $this->square,
            'number_bedroom' => $this->number_bedroom,
            'number_bathroom' => $this->number_bathroom,
            'number_floor' => $this->number_floor,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'location' => $this->location,
            'zip_code' => $this->zip_code,
            'city_id' => $this->city_id,
            'state_id' => $this->state_id,
            'country_id' => $this->country_id,
            'project_id' => $this->project_id,
            'private_notes' => $this->private_notes,
            'auto_renew' => (bool) $this->auto_renew,
            'images' => $images,
            'image_urls' => array_map(fn ($image) => RvMedia::getImageUrl($image), $images),
            'floor_plans' => collect($this->floor_plans)->map(function ($plan) {
                if (isset($plan['image']['value'])) {
                    $plan['image']['value'] = RvMedia::getImageUrl($plan['image']['value']);
                }

                return $plan;
            })->toArray(),
            'features' => $this->whenLoaded('features', fn () => $this->features->pluck('id')->all()),
            'facilities' => $this->whenLoaded('facilities', fn () => $this->facilities->map(fn ($facility) => [
                'id' => $facility->id,
                'name' => $facility->name,
                'distance' => $facility->pivot->distance ?? null,
            ])->all()),
            'categories' => $this->whenLoaded('categories', fn () => $this->categories->pluck('id')->all()),
            'custom_fields' => $this->whenLoaded('customFields', fn () => $this->customFields->map(fn ($field) => [
                'name' => $field->name,
                'value' => $field->value,
            ])->all()),
            'expire_date' => $this->expire_date?->toISOString(),
            'never_expired' => (bool) $this->never_expired,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    /**
     * Null-safe {value,label} for a Botble enum cast, matching the consumer resource convention
     * (the app's `EnumOption` / `seedFromProperty` read `.value`, so type/status/period must be
     * objects, not plain strings).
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
