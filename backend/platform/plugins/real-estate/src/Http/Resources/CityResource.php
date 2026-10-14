<?php

namespace Botble\RealEstate\Http\Resources;

use Botble\Media\Facades\RvMedia;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Botble\Location\Models\City
 */
class CityResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'state_id' => $this->state_id,
            'country_id' => $this->country_id,
            'zip_code' => $this->zip_code,
            'image' => $this->image ? RvMedia::getImageUrl($this->image) : null,
            'is_default' => (bool) $this->is_default,
            'order' => (int) $this->order,
            // Only present when the endpoint is called with ?with_counts=1 (see LocationController).
            'properties_count' => $this->when($this->properties_count !== null, fn () => (int) $this->properties_count),
        ];
    }
}
