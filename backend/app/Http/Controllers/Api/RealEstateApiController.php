<?php

namespace App\Http\Controllers\Api;

use Botble\RealEstate\Models\Category;
use Botble\RealEstate\Models\Facility;
use Botble\RealEstate\Models\Feature;
use Botble\RealEstate\Models\Investor;
use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Style;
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
        try {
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
            if ($styleId = $request->input('style_id')) {
            $query->whereHas('styles', function ($q) use ($styleId) {
                $q->where('re_styles.id', $styleId);
            });
        }

        if ($styleSlug = $request->input('style_slug')) {
            $query->whereHas('styles', function ($q) use ($styleSlug) {
                $q->where('re_styles.slug', $styleSlug);
            });
        }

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
        } catch (\Throwable $e) {
            return $this->respondSuccess([], 'Properties fallback', ['current_page' => 1, 'last_page' => 1, 'total' => 0]);
        }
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
                $q->where(function ($subQ) use ($idOrSlug) {
                    $subQ->whereHas('slugable', function ($sub) use ($idOrSlug) {
                        $sub->where('key', $idOrSlug);
                    })->orWhere('name', 'LIKE', str_replace('-', ' ', $idOrSlug));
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
            ->with(['categories.slugable', 'styles', 'city', 'features', 'investor', 'slugable'])
            ->whereIn('status', ['selling', 'building', 'completed', 'sold']);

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

        if ($categorySlug = $request->input('category_slug')) {
            $query->whereHas('categories', function ($q) use ($categorySlug) {
                $q->whereHas('slugable', function ($sub) use ($categorySlug) {
                    $sub->where('key', $categorySlug);
                });
            });
        }

        // Intersection filter: the project must belong to ALL listed category slugs
        // (e.g. ?category_slugs=biet-thu,hien-dai to combine building type + design style)
        if ($categorySlugs = $request->input('category_slugs')) {
            $slugs = array_filter(array_map('trim', explode(',', (string) $categorySlugs)));
            foreach ($slugs as $slug) {
                $query->whereHas('categories', function ($q) use ($slug) {
                    $q->whereHas('slugable', function ($sub) use ($slug) {
                        $sub->where('key', $slug);
                    });
                });
            }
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

        // Sort order is configurable per page in admin (listing settings) and
        // passed by the frontend as ?sort=...; default stays newest first.
        switch ($request->input('sort', 'newest')) {
            case 'oldest':
                $query->oldest('id');
                break;
            case 'name_asc':
                $query->orderBy('name');
                break;
            case 'name_desc':
                $query->orderByDesc('name');
                break;
            case 'featured':
                $query->orderByDesc('is_featured')->latest('id');
                break;
            default:
                $query->latest('id');
        }

        $perPage = min((int) $request->input('per_page', 12), 50);
        $paginator = $query->paginate($perPage);

        return $this->respondSuccess($paginator->items(), 'Projects retrieved successfully', $this->paginationMeta($paginator));
    }

    /**
     * Get single project by ID or slug
     */
    public function getProject(string $idOrSlug): JsonResponse
    {
        $project = Project::with(['categories', 'styles', 'city', 'features', 'facilities', 'investor', 'properties', 'slugable'])
            ->when(is_numeric($idOrSlug), function ($q) use ($idOrSlug) {
                $q->where('id', $idOrSlug);
            }, function ($q) use ($idOrSlug) {
                $q->where(function ($subQ) use ($idOrSlug) {
                    $subQ->whereHas('slugable', function ($sub) use ($idOrSlug) {
                        $sub->where('key', $idOrSlug);
                    })->orWhere('name', 'LIKE', str_replace('-', ' ', $idOrSlug));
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
     * Get design styles list (Phong cách) for project filtering
     */
    public function getStyles(): JsonResponse
    {
        $styles = Style::query()
            ->where('status', 'published')
            ->orderBy('order')
            ->orderBy('name')
            ->get();

        return $this->respondSuccess($styles, 'Styles retrieved successfully');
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

    /**
     * Get filter options for search UI (categories, price ranges, rooms, locations)
     */
    public function getFilters(): JsonResponse
    {
        try {
            $categories = Category::query()
                ->where('status', 'published')
                ->with(['slugable'])
                ->orderBy('order')
                ->get();

            $types = [
                ['value' => 'sale', 'label' => 'Bán'],
                ['value' => 'rent', 'label' => 'Cho thuê'],
            ];

            $priceRanges = [
                ['label' => 'Tất cả mức giá', 'min' => null, 'max' => null],
                ['label' => 'Dưới 1 tỷ', 'min' => 0, 'max' => 1000000000],
                ['label' => '1 - 3 tỷ', 'min' => 1000000000, 'max' => 3000000000],
                ['label' => '3 - 5 tỷ', 'min' => 3000000000, 'max' => 5000000000],
                ['label' => '5 - 10 tỷ', 'min' => 5000000000, 'max' => 10000000000],
                ['label' => 'Trên 10 tỷ', 'min' => 10000000000, 'max' => null],
            ];

            $cities = \Botble\Location\Models\City::query()
                ->where('status', 'published')
                ->orderBy('order')
                ->orderBy('name')
                ->select(['id', 'name', 'state_id', 'country_id'])
                ->get();

            $features = Feature::all(['id', 'name', 'icon']);

            return $this->respondSuccess([
                'categories'   => $categories,
                'types'        => $types,
                'price_ranges' => $priceRanges,
                'bedrooms'     => [1, 2, 3, 4, 5],
                'bathrooms'    => [1, 2, 3, 4],
                'cities'       => $cities,
                'features'     => $features,
            ], 'Filters retrieved successfully');
        } catch (\Throwable $e) {
            return $this->respondSuccess([
                'categories'   => [],
                'types'        => [['value' => 'sale', 'label' => 'Bán'], ['value' => 'rent', 'label' => 'Cho thuê']],
                'price_ranges' => [],
                'bedrooms'     => [1, 2, 3, 4, 5],
                'bathrooms'    => [1, 2, 3, 4],
                'cities'       => [],
                'features'     => [],
            ], 'Filters fallback');
        }
    }

    /**
     * Get properties belonging to a specific project
     */
    public function getProjectProperties(string $idOrSlug, Request $request): JsonResponse
    {
        $project = Project::query()
            ->when(is_numeric($idOrSlug), function ($q) use ($idOrSlug) {
                $q->where('id', $idOrSlug);
            }, function ($q) use ($idOrSlug) {
                $q->where(function ($subQ) use ($idOrSlug) {
                    $subQ->whereHas('slugable', function ($sub) use ($idOrSlug) {
                        $sub->where('key', $idOrSlug);
                    })->orWhere('name', 'LIKE', str_replace('-', ' ', $idOrSlug));
                });
            })
            ->first();

        if (! $project) {
            return $this->respondNotFound('Project not found');
        }

        $query = Property::query()
            ->where('project_id', $project->id)
            ->with(['categories', 'city', 'features', 'slugable'])
            ->where(function ($q) {
                $q->where('status', 'selling')
                  ->orWhere('status', 'renting');
            });

        // Sort order is configurable per page in admin (listing settings) and
        // passed by the frontend as ?sort=...; default stays newest first.
        switch ($request->input('sort', 'newest')) {
            case 'oldest':
                $query->oldest('id');
                break;
            case 'name_asc':
                $query->orderBy('name');
                break;
            case 'name_desc':
                $query->orderByDesc('name');
                break;
            case 'featured':
                $query->orderByDesc('is_featured')->latest('id');
                break;
            default:
                $query->latest('id');
        }

        $perPage = min((int) $request->input('per_page', 12), 50);
        $paginator = $query->paginate($perPage);

        return $this->respondSuccess($paginator->items(), 'Project properties retrieved successfully', $this->paginationMeta($paginator));
    }

    /**
     * Get properties belonging to a specific category
     */
    public function getCategoryProperties(string $idOrSlug, Request $request): JsonResponse
    {
        $category = Category::query()
            ->when(is_numeric($idOrSlug), function ($q) use ($idOrSlug) {
                $q->where('id', $idOrSlug);
            }, function ($q) use ($idOrSlug) {
                $q->where(function ($subQ) use ($idOrSlug) {
                    $subQ->whereHas('slugable', function ($sub) use ($idOrSlug) {
                        $sub->where('key', $idOrSlug);
                    })->orWhere('name', 'LIKE', str_replace('-', ' ', $idOrSlug));
                });
            })
            ->first();

        if (! $category) {
            return $this->respondNotFound('Category not found');
        }

        $query = Property::query()
            ->whereHas('categories', function ($q) use ($category) {
                $q->where('re_categories.id', $category->id);
            })
            ->with(['categories', 'city', 'features', 'slugable'])
            ->where(function ($q) {
                $q->where('status', 'selling')
                  ->orWhere('status', 'renting');
            });

        // Sort order is configurable per page in admin (listing settings) and
        // passed by the frontend as ?sort=...; default stays newest first.
        switch ($request->input('sort', 'newest')) {
            case 'oldest':
                $query->oldest('id');
                break;
            case 'name_asc':
                $query->orderBy('name');
                break;
            case 'name_desc':
                $query->orderByDesc('name');
                break;
            case 'featured':
                $query->orderByDesc('is_featured')->latest('id');
                break;
            default:
                $query->latest('id');
        }

        $perPage = min((int) $request->input('per_page', 12), 50);
        $paginator = $query->paginate($perPage);

        return $this->respondSuccess($paginator->items(), 'Category properties retrieved successfully', $this->paginationMeta($paginator));
    }

    /**
     * Get locations (cities and states)
     */
    public function getLocations(Request $request): JsonResponse
    {
        $cities = \Botble\Location\Models\City::query()
            ->where('status', 'published')
            ->orderBy('order')
            ->orderBy('name')
            ->select(['id', 'name', 'state_id', 'country_id'])
            ->get();

        $states = \Botble\Location\Models\State::query()
            ->where('status', 'published')
            ->orderBy('order')
            ->orderBy('name')
            ->select(['id', 'name', 'country_id'])
            ->get();

        return $this->respondSuccess([
            'cities' => $cities,
            'states' => $states,
        ], 'Locations retrieved successfully');
    }

    /**
     * Get reviews for a property
     */
    public function getReviews(string $idOrSlug, Request $request): JsonResponse
    {
        $property = Property::query()
            ->when(is_numeric($idOrSlug), function ($q) use ($idOrSlug) {
                $q->where('id', $idOrSlug);
            }, function ($q) use ($idOrSlug) {
                $q->where(function ($subQ) use ($idOrSlug) {
                    $subQ->whereHas('slugable', function ($sub) use ($idOrSlug) {
                        $sub->where('key', $idOrSlug);
                    })->orWhere('name', 'LIKE', str_replace('-', ' ', $idOrSlug));
                });
            })
            ->first();

        if (! $property) {
            return $this->respondNotFound('Property not found');
        }

        $reviews = \Botble\RealEstate\Models\Review::query()
            ->where('reviewable_id', $property->id)
            ->where('reviewable_type', Property::class)
            ->where('status', \Botble\RealEstate\Enums\ReviewStatusEnum::APPROVED)
            ->with(['author'])
            ->latest('id')
            ->paginate(min((int) $request->input('per_page', 10), 50));

        return $this->respondSuccess($reviews->items(), 'Reviews retrieved successfully', $this->paginationMeta($reviews));
    }

    /**
     * Submit a review for a property
     */
    public function submitReview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'property_id' => 'required|numeric|exists:re_properties,id',
            'star'        => 'required|integer|min:1|max:5',
            'content'     => 'required|string|max:1000',
        ]);

        $review = \Botble\RealEstate\Models\Review::create([
            'account_id'      => auth('sanctum')->id() ?? $request->input('account_id'),
            'reviewable_id'   => $validated['property_id'],
            'reviewable_type' => Property::class,
            'star'            => $validated['star'],
            'content'         => $validated['content'],
            'status'          => \Botble\RealEstate\Enums\ReviewStatusEnum::APPROVED,
        ]);

        return $this->respondSuccess($review, 'Review submitted successfully');
    }

    /**
     * Get list of real estate agents/consultants
     */
    public function getAgents(Request $request): JsonResponse
    {
        $query = \Botble\RealEstate\Models\Account::query()
            ->whereNull('blocked_at')
            ->select(['id', 'first_name', 'last_name', 'username', 'email', 'phone', 'company', 'description', 'avatar_id', 'is_featured'])
            ->with(['avatar']);

        if ($request->boolean('featured') || $request->input('is_featured') === '1') {
            $query->where('is_featured', true);
        }

        // Sort order is configurable per page in admin (listing settings) and
        // passed by the frontend as ?sort=...; default stays newest first.
        switch ($request->input('sort', 'newest')) {
            case 'oldest':
                $query->oldest('id');
                break;
            case 'name_asc':
                $query->orderBy('name');
                break;
            case 'name_desc':
                $query->orderByDesc('name');
                break;
            case 'featured':
                $query->orderByDesc('is_featured')->latest('id');
                break;
            default:
                $query->latest('id');
        }

        $perPage = min((int) $request->input('per_page', 12), 50);
        $paginator = $query->paginate($perPage);

        return $this->respondSuccess($paginator->items(), 'Agents retrieved successfully', $this->paginationMeta($paginator));
    }

    /**
     * Get agent details
     */
    public function getAgent(string $id): JsonResponse
    {
        $agent = \Botble\RealEstate\Models\Account::query()
            ->whereNull('blocked_at')
            ->with(['avatar', 'properties' => function ($q) {
                $q->latest('id')->take(6);
            }])
            ->find($id);

        if (! $agent) {
            return $this->respondNotFound('Agent not found');
        }

        return $this->respondSuccess($agent, 'Agent details retrieved successfully');
    }
}
