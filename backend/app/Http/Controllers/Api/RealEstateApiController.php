<?php

namespace App\Http\Controllers\Api;

use Botble\RealEstate\Models\Category;
use Botble\RealEstate\Models\Facility;
use Botble\RealEstate\Models\Feature;
use Botble\RealEstate\Models\Investor;
use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RealEstateApiController extends BaseApiController
{
    /**
     * Get list of properties with filters & pagination
     */
    public function getProperties(Request $request): JsonResponse
    {
        $query = Property::query()
            ->with(['categories', 'city', 'features', 'project', 'slugable'])
            ->where(function ($q) {
                $q->where('status', 'selling')
                  ->orWhere('status', 'renting');
            });

        // Search by keyword
        if ($keyword = $request->input('keyword')) {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('description', 'like', "%{$keyword}%")
                  ->orWhere('location', 'like', "%{$keyword}%");
            });
        }

        // Filter by category
        if ($categoryId = $request->input('category_id')) {
            $query->whereHas('categories', function ($q) use ($categoryId) {
                $q->where('re_categories.id', $categoryId);
            });
        }

        // Filter by type (sale / rent)
        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        // Filter by city
        if ($cityId = $request->input('city_id')) {
            $query->where('city_id', $cityId);
        }

        // Filter by featured
        if ($request->boolean('featured') || $request->input('is_featured') === '1') {
            $query->where('is_featured', true);
        }

        // Filter price range
        if ($minPrice = $request->input('min_price')) {
            $query->where('price', '>=', (float) $minPrice);
        }
        if ($maxPrice = $request->input('max_price')) {
            $query->where('price', '<=', (float) $maxPrice);
        }

        // Sort
        $sort = $request->input('sort', 'latest');
        match ($sort) {
            'price_asc'  => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'oldest'     => $query->oldest('id'),
            default      => $query->latest('id'),
        };

        $perPage = min((int) $request->input('per_page', 12), 50);
        $paginator = $query->paginate($perPage);

        return $this->respondSuccess($paginator->items(), 'Properties retrieved successfully', $this->paginationMeta($paginator));
    }

    /**
     * Get single property by ID or slug
     */
    public function getProperty(string $idOrSlug): JsonResponse
    {
        $property = Property::with(['categories', 'city', 'features', 'facilities', 'project', 'slugable'])
            ->when(is_numeric($idOrSlug), function ($q) use ($idOrSlug) {
                $q->where('id', $idOrSlug);
            }, function ($q) use ($idOrSlug) {
                $q->whereHas('slugable', function ($sub) use ($idOrSlug) {
                    $sub->where('key', $idOrSlug);
                });
            })
            ->first();

        if (! $property) {
            return $this->respondNotFound('Property not found');
        }

        return $this->respondSuccess($property, 'Property details retrieved successfully');
    }

    /**
     * Get list of projects with filters & pagination
     */
    public function getProjects(Request $request): JsonResponse
    {
        $query = Project::query()
            ->with(['categories', 'city', 'features', 'investor', 'slugable'])
            ->whereIn('status', ['selling', 'building', 'completed']);

        if ($keyword = $request->input('keyword')) {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('description', 'like', "%{$keyword}%")
                  ->orWhere('location', 'like', "%{$keyword}%");
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->whereHas('categories', function ($q) use ($categoryId) {
                $q->where('re_categories.id', $categoryId);
            });
        }

        if ($cityId = $request->input('city_id')) {
            $query->where('city_id', $cityId);
        }

        if ($investorId = $request->input('investor_id')) {
            $query->where('investor_id', $investorId);
        }

        if ($request->boolean('featured') || $request->input('is_featured') === '1') {
            $query->where('is_featured', true);
        }

        $perPage = min((int) $request->input('per_page', 12), 50);
        $paginator = $query->latest('id')->paginate($perPage);

        return $this->respondSuccess($paginator->items(), 'Projects retrieved successfully', $this->paginationMeta($paginator));
    }

    /**
     * Get single project by ID or slug
     */
    public function getProject(string $idOrSlug): JsonResponse
    {
        $project = Project::with(['categories', 'city', 'features', 'facilities', 'investor', 'properties', 'slugable'])
            ->when(is_numeric($idOrSlug), function ($q) use ($idOrSlug) {
                $q->where('id', $idOrSlug);
            }, function ($q) use ($idOrSlug) {
                $q->whereHas('slugable', function ($sub) use ($idOrSlug) {
                    $sub->where('key', $idOrSlug);
                });
            })
            ->first();

        if (! $project) {
            return $this->respondNotFound('Project not found');
        }

        return $this->respondSuccess($project, 'Project details retrieved successfully');
    }

    /**
     * Get real estate categories
     */
    public function getCategories(): JsonResponse
    {
        $categories = Category::query()
            ->where('status', 'published')
            ->with(['slugable'])
            ->orderBy('order')
            ->get();

        return $this->respondSuccess($categories, 'Categories retrieved successfully');
    }

    /**
     * Get features list
     */
    public function getFeatures(): JsonResponse
    {
        $features = Feature::all();
        return $this->respondSuccess($features, 'Features retrieved successfully');
    }

    /**
     * Get facilities list
     */
    public function getFacilities(): JsonResponse
    {
        $facilities = Facility::all();
        return $this->respondSuccess($facilities, 'Facilities retrieved successfully');
    }

    /**
     * Get investors list
     */
    public function getInvestors(): JsonResponse
    {
        $investors = Investor::where('status', 'published')->get();
        return $this->respondSuccess($investors, 'Investors retrieved successfully');
    }
}
