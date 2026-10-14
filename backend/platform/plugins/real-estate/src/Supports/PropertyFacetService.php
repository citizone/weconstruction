<?php

namespace Botble\RealEstate\Supports;

use Botble\Location\Models\City;
use Botble\RealEstate\Enums\PropertyTypeEnum;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Models\Category;
use Botble\RealEstate\Models\Facility;
use Botble\RealEstate\Models\Feature;
use Botble\RealEstate\Models\Property;
use Illuminate\Database\Eloquent\Builder;

/**
 * Builds the facet/option payload for the `properties/filters` endpoint: the option lists and
 * numeric ranges a search UI needs, all scoped to publicly-visible properties. Kept out of the
 * controller so the aggregation queries stay in one focused, testable place.
 */
class PropertyFacetService
{
    public function build(): array
    {
        return [
            'categories' => $this->categories(),
            'features' => $this->features(),
            'facilities' => $this->facilities(),
            'cities' => $this->cities(),
            'types' => $this->enumOptions(PropertyTypeEnum::class),
            'price' => $this->range('price'),
            'square' => $this->range('square'),
            'bedrooms' => $this->distinct('number_bedroom'),
            'bathrooms' => $this->distinct('number_bathroom'),
        ];
    }

    protected function categories(): array
    {
        return Category::query()
            ->wherePublished()
            ->with('slugable')
            ->withCount(['properties' => fn (Builder $query) => $query->where(RealEstateHelper::getPropertyDisplayQueryConditions())])
            ->orderBy('order')
            ->get()
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'properties_count' => (int) $category->properties_count,
            ])
            ->all();
    }

    protected function features(): array
    {
        return Feature::query()
            ->wherePublished()
            ->orderBy('name')
            ->get(['id', 'name', 'icon'])
            ->map(fn (Feature $feature) => [
                'id' => $feature->id,
                'name' => $feature->name,
                'icon' => $feature->icon,
            ])
            ->all();
    }

    protected function facilities(): array
    {
        return Facility::query()
            ->wherePublished()
            ->orderBy('name')
            ->get(['id', 'name', 'icon'])
            ->map(fn (Facility $facility) => [
                'id' => $facility->id,
                'name' => $facility->name,
                'icon' => $facility->icon,
            ])
            ->all();
    }

    /**
     * Cities that actually have publicly-visible properties, with their counts. One grouped query
     * for the counts + one lookup for the names — no per-city query.
     */
    protected function cities(): array
    {
        if (! is_plugin_active('location')) {
            return [];
        }

        $counts = Property::query()
            ->active()
            ->whereNotNull('city_id')
            ->toBase()
            ->selectRaw('city_id, COUNT(*) as aggregate')
            ->groupBy('city_id')
            ->pluck('aggregate', 'city_id');

        if ($counts->isEmpty()) {
            return [];
        }

        return City::query()
            ->wherePublished()
            ->whereIn('id', $counts->keys())
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'state_id'])
            ->map(fn (City $city) => [
                'id' => $city->id,
                'name' => $city->name,
                'slug' => $city->slug,
                'state_id' => $city->state_id,
                'properties_count' => (int) ($counts[$city->getKey()] ?? 0),
            ])
            ->all();
    }

    protected function enumOptions(string $enum): array
    {
        return collect($enum::labels())
            ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
    }

    /**
     * Min/max of a numeric column across publicly-visible properties.
     */
    protected function range(string $column): array
    {
        $row = Property::query()
            ->active()
            ->toBase()
            ->selectRaw("MIN($column) as min_value, MAX($column) as max_value")
            ->first();

        return [
            'min' => $row?->min_value !== null ? (float) $row->min_value : 0,
            'max' => $row?->max_value !== null ? (float) $row->max_value : 0,
        ];
    }

    /**
     * Distinct, ascending non-null values of a column (e.g. available bedroom/bathroom counts).
     */
    protected function distinct(string $column): array
    {
        return Property::query()
            ->active()
            ->whereNotNull($column)
            ->where($column, '>', 0)
            ->toBase()
            ->distinct()
            ->orderBy($column)
            ->pluck($column)
            ->map(fn ($value) => (float) $value)
            ->all();
    }
}
