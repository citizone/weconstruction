<?php

namespace Botble\RealEstate\Http\Resources;

use Botble\RealEstate\Models\Package;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Package
 */
class PackageResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->getKey(),
            'name' => $this->name,
            'description' => $this->description,
            // Cast to bool for the app (`AgentPackage.is_default: boolean`); web reads it as a
            // Vue truthy check (`:class="{ active: item.is_default }"`) so bool is drop-in safe.
            'is_default' => (bool) $this->is_default,
            'price' => $this->price,
            // App reads `price_formatted`; web keeps the existing `price_text` (same value).
            'price_formatted' => $this->price_text,
            'price_text' => $this->price_text,
            'price_per_post_text' => $this->price_per_post_text,
            'percent_save' => $this->percent_save,
            'number_of_listings' => $this->number_of_listings,
            'number_posts_free' => $this->number_posts_free,
            'price_text_with_sale_off' => $this->price_text_with_sale_off,
            'percent_save_text' => $this->percent_save_text,
            'features' => $this->formatted_features,
        ];
    }
}
