<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Location\Models\City;
use Botble\Location\Models\State;
use Botble\RealEstate\Http\Resources\CityResource;
use Botble\RealEstate\Http\Resources\StateResource;
use Botble\RealEstate\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Location facets (cities / states) sourced from the location plugin for the mobile search UI.
 *
 * Public, read-only. Only published locations are returned. Optional ?with_counts=1 appends a
 * `properties_count` computed with a single grouped query (no N+1) using the same visibility gate
 * as every other property endpoint.
 */
class LocationController extends BaseController
{
    /**
     * List cities
     *
     * @group Real Estate
     * @queryParam state_id     Filter cities by state ID.
     * @queryParam country_id   Filter cities by country ID.
     * @queryParam with_counts  Append properties_count per city (1 or 0). Default: 0
     */
    public function cities(Request $request)
    {
        abort_unless(is_plugin_active('location'), 404);

        $cities = City::query()
            ->wherePublished()
            ->when($request->filled('state_id'), fn ($query) => $query->where('state_id', $request->integer('state_id')))
            ->when($request->filled('country_id'), fn ($query) => $query->where('country_id', $request->integer('country_id')))
            ->orderBy('order')
            ->orderBy('name')
            ->get();

        if ($request->boolean('with_counts')) {
            $counts = $this->countPropertiesGroupedBy('city_id');
            $cities->each(fn (City $city) => $city->setAttribute('properties_count', (int) ($counts[$city->getKey()] ?? 0)));
        }

        return $this
            ->httpResponse()
            ->setData(CityResource::collection($cities))
            ->toApiResponse();
    }

    /**
     * List states
     *
     * @group Real Estate
     * @queryParam country_id   Filter states by country ID.
     * @queryParam with_counts  Append properties_count per state (1 or 0). Default: 0
     */
    public function states(Request $request)
    {
        abort_unless(is_plugin_active('location'), 404);

        $states = State::query()
            ->wherePublished()
            ->when($request->filled('country_id'), fn ($query) => $query->where('country_id', $request->integer('country_id')))
            ->orderBy('order')
            ->orderBy('name')
            ->get();

        if ($request->boolean('with_counts')) {
            $counts = $this->countPropertiesGroupedBy('state_id');
            $states->each(fn (State $state) => $state->setAttribute('properties_count', (int) ($counts[$state->getKey()] ?? 0)));
        }

        return $this
            ->httpResponse()
            ->setData(StateResource::collection($states))
            ->toApiResponse();
    }

    /**
     * Count publicly-visible properties grouped by a location column. One query, keyed by id.
     */
    protected function countPropertiesGroupedBy(string $column): Collection
    {
        return Property::query()
            ->active()
            ->whereNotNull($column)
            ->toBase()
            ->selectRaw("$column, COUNT(*) as aggregate")
            ->groupBy($column)
            ->pluck('aggregate', $column);
    }
}
