<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Ads\Facades\AdsManager;
use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Supports\RepositoryHelper;
use Botble\Media\Facades\RvMedia;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Resources\ListAccountResource;
use Botble\RealEstate\Http\Resources\ListCategoryResource;
use Botble\RealEstate\Http\Resources\ListProjectResource;
use Botble\RealEstate\Http\Resources\ListPropertyResource;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\Category;
use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Property;
use Illuminate\Database\Eloquent\Builder;

/**
 * Aggregated home-feed for the mobile Home tab — one request returns banners, featured & latest
 * properties, featured projects, property categories with counts and featured agents. Public,
 * read-only; every listing respects the same visibility gates as the standalone endpoints.
 */
class HomeController extends BaseController
{
    /**
     * Get home feed
     *
     * @group Real Estate
     * @queryParam limit  Items per section (max 20). Default: 8
     */
    public function index()
    {
        $limit = min((int) request()->integer('limit', 8), 20);

        $data = [
            'banners' => $this->banners(),
            'featured_properties' => ListPropertyResource::collection($this->properties($limit, true)),
            'latest_properties' => ListPropertyResource::collection($this->properties($limit, false)),
            'featured_projects' => ListProjectResource::collection($this->projects($limit)),
            'categories' => ListCategoryResource::collection($this->categoriesWithCounts()),
            'featured_agents' => ListAccountResource::collection($this->featuredAgents($limit)),
        ];

        return $this
            ->httpResponse()
            ->setData($data)
            ->toApiResponse();
    }

    /**
     * Featured (or latest) publicly-visible properties, with list relations + feature/facility counts.
     */
    protected function properties(int $limit, bool $featuredOnly)
    {
        return Property::query()
            ->active()
            ->when($featuredOnly, fn (Builder $query) => $query->where('is_featured', true))
            ->with(RealEstateHelper::getPropertyApiListRelations())
            ->withCount(RealEstateHelper::getPropertyApiListWithCount())
            ->orderByDesc('is_featured')
            ->orderByDesc('featured_priority')
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Featured publicly-visible projects.
     */
    protected function projects(int $limit)
    {
        return Project::query()
            ->active()
            ->where('is_featured', true)
            ->with(RealEstateHelper::getProjectApiListRelations())
            ->withCount('properties')
            ->orderByDesc('featured_priority')
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Published property categories with a publicly-visible properties_count (single query per row
     * via withCount, constrained to the same visibility gate as the property listings).
     */
    protected function categoriesWithCounts()
    {
        return Category::query()
            ->wherePublished()
            ->with('slugable')
            ->withCount(['properties' => fn (Builder $query) => $query->where(RealEstateHelper::getPropertyDisplayQueryConditions())])
            ->orderBy('order')
            ->get();
    }

    /**
     * Featured, publicly-listed agents with property/project counts.
     */
    protected function featuredAgents(int $limit)
    {
        return Account::query()
            ->where('is_public_profile', true)
            ->where('is_featured', true)
            ->with('avatar')
            ->withCount([
                'properties' => fn ($query) => RepositoryHelper::applyBeforeExecuteQuery($query, $query->getModel()),
                'projects' => fn ($query) => RepositoryHelper::applyBeforeExecuteQuery($query, $query->getModel()),
            ])
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Home banners/sliders sourced from the ads plugin (homzen ships no simple-slider). Returns an
     * empty list gracefully when the ads plugin is inactive or has no published, non-expired ads.
     */
    protected function banners(): array
    {
        if (! is_plugin_active('ads')) {
            return [];
        }

        return AdsManager::getData(true, true)
            ->filter(fn ($ad) => $ad->status->getValue() === BaseStatusEnum::PUBLISHED && $ad->image)
            ->sortBy('order')
            ->map(fn ($ad) => [
                'id' => $ad->id,
                'name' => $ad->name,
                'key' => $ad->key,
                'location' => $ad->location,
                'image' => RvMedia::getImageUrl($ad->image),
                'mobile_image' => RvMedia::getImageUrl($ad->mobile_image ?: $ad->image),
                'url' => $ad->url,
                'open_in_new_tab' => (bool) $ad->open_in_new_tab,
            ])
            ->values()
            ->all();
    }
}
