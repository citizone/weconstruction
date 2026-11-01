<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Resources\CategoryResource;
use Botble\RealEstate\Http\Resources\ListCategoryResource;
use Botble\RealEstate\Http\Resources\ListPropertyResource;
use Botble\RealEstate\Models\Category;
use Botble\RealEstate\Repositories\Interfaces\CategoryInterface;
use Botble\Slug\Facades\SlugHelper;
use Illuminate\Http\Request;

class CategoryController extends BaseController
{
    public function __construct(protected CategoryInterface $categoryRepository)
    {
    }

    /**
     * List categories
     *
      Construction
     * @queryParam page                 Current page of the collection. Default: 1
     * @queryParam per_page             Maximum number of items to be returned in result set. Default: 10
     * @queryParam search               Limit results to those matching a string.
     * @queryParam parent_id            Filter by parent category ID.
     * @queryParam order                Order sort attribute ascending or descending. Default: asc. One of: asc, desc
     * @queryParam order_by             Sort collection by object attribute. Default: order. One of: created_at, updated_at, name, order
     */
    public function index(Request $request)
    {
        $conditions = ['status' => BaseStatusEnum::PUBLISHED];

        if ($request->has('parent_id')) {
            $conditions['parent_id'] = $request->input('parent_id');
        }

        $data = $this->categoryRepository->advancedGet([
            'condition' => $conditions,
            'order_by' => [
                $request->input('order_by', 'order') => $request->input('order', 'asc'),
            ],
            'paginate' => [
                'per_page' => min($request->integer('per_page', 10), 100),
                'current_paged' => $request->integer('page', 1),
            ],
            'with' => ['slugable'],
        ]);

        return $this
            ->httpResponse()
            ->setData(ListCategoryResource::collection($data))
            ->toApiResponse();
    }

    /**
     * Get category filters
     *
      Construction
     * @queryParam parent_id            Filter by parent category ID.
     * @queryParam order                Order sort attribute ascending or descending. Default: asc. One of: asc, desc
     * @queryParam order_by             Sort collection by object attribute. Default: order. One of: created_at, updated_at, name, order
     */
    public function getFilters(Request $request)
    {
        $conditions = ['status' => BaseStatusEnum::PUBLISHED];

        if ($request->has('parent_id')) {
            $conditions['parent_id'] = $request->input('parent_id');
        }

        $data = $this->categoryRepository->advancedGet([
            'condition' => $conditions,
            'order_by' => [
                $request->input('order_by', 'order') => $request->input('order', 'asc'),
            ],
            'with' => ['slugable'],
        ]);

        return $this
            ->httpResponse()
            ->setData(ListCategoryResource::collection($data))
            ->toApiResponse();
    }

    /**
     * Get category by slug
     *
      Construction
     * @urlParam slug string required The slug of the category.
     */
    public function findBySlug(string $slug)
    {
        $category = null;

        if (is_numeric($slug)) {
            $category = Category::query()
                ->where([
                    'id' => (int) $slug,
                    'status' => BaseStatusEnum::PUBLISHED,
                ])
                ->with(['slugable', 'children'])
                ->first();
        }

        if (! $category) {
            $slugModel = SlugHelper::getSlug($slug, SlugHelper::getPrefix(Category::class));
            if (! $slugModel) {
                $slugModel = \Botble\Slug\Models\Slug::query()
                    ->where('key', $slug)
                    ->where('reference_type', Category::class)
                    ->first();
            }

            if ($slugModel) {
                $category = Category::query()
                    ->where([
                        'id' => $slugModel->reference_id,
                        'status' => BaseStatusEnum::PUBLISHED,
                    ])
                    ->with(['slugable', 'children'])
                    ->first();
            }
        }

        if (! $category) {
            $category = Category::query()
                ->where('name', 'LIKE', str_replace('-', ' ', $slug))
                ->where('status', BaseStatusEnum::PUBLISHED)
                ->with(['slugable', 'children'])
                ->first();
        }

        if (! $category) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(404)
                ->setMessage('Category not found');
        }

        return $this
            ->httpResponse()
            ->setData(new CategoryResource($category))
            ->toApiResponse();
    }

    /**
     * Get category by ID
     *
      Construction
     * @urlParam id integer required The ID of the category.
     */
    public function show(int $id)
    {
        $category = Category::query()
            ->where([
                'id' => $id,
                'status' => BaseStatusEnum::PUBLISHED,
            ])
            ->with(['slugable', 'children'])
            ->first();

        if (! $category) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(404)
                ->setMessage('Category not found');
        }

        return $this
            ->httpResponse()
            ->setData(new CategoryResource($category))
            ->toApiResponse();
    }

    /**
     * Get properties of a category
     *
      Construction
     * @urlParam id integer|string required The ID or slug of the category.
     * @queryParam page                 Current page of the collection. Default: 1
     * @queryParam per_page             Maximum number of items to be returned in result set. Default: 10
     */
    public function getProperties(int|string $id, Request $request)
    {
        $category = null;

        if (is_numeric($id)) {
            $category = Category::query()
                ->where([
                    'id' => (int) $id,
                    'status' => BaseStatusEnum::PUBLISHED,
                ])
                ->first();
        } else {
            $slugModel = SlugHelper::getSlug($id, SlugHelper::getPrefix(Category::class));
            if (! $slugModel) {
                $slugModel = \Botble\Slug\Models\Slug::query()
                    ->where('key', $id)
                    ->where('reference_type', Category::class)
                    ->first();
            }

            if ($slugModel) {
                $category = Category::query()
                    ->where([
                        'id' => $slugModel->reference_id,
                        'status' => BaseStatusEnum::PUBLISHED,
                    ])
                    ->first();
            }
        }

        if (! $category) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(404)
                ->setMessage('Category not found');
        }

        $perPage = $request->integer('per_page', 10);
        $perPage = min($perPage, 100);

        // Canonical visibility filter — the old `status = 'published'` matched no property (and
        // skipped the moderation gate entirely), so this returned empty. Eager-load via helper.
        $properties = $category->properties()
            ->where(RealEstateHelper::getPropertyDisplayQueryConditions())
            ->with(RealEstateHelper::getPropertyRelationsQuery())
            ->paginate($perPage);

        return $this
            ->httpResponse()
            ->setData(ListPropertyResource::collection($properties))
            ->toApiResponse();
    }

    /**
     * Create category (Management)
     *
     Categories
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $category = new Category();
        $category->fill($request->all());
        $category->save();

        return $this
            ->httpResponse()
            ->setData(new CategoryResource($category))
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.category_created_success'))
            ->setCode(201);
    }

    /**
     * Update category (Management)
     *
     Categories
     */
    public function update(Request $request, int $id)
    {
        $category = Category::query()->findOrFail($id);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $category->fill($request->all());
        $category->save();

        return $this
            ->httpResponse()
            ->setData(new CategoryResource($category))
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.category_updated_success'));
    }

    /**
     * Delete category
     *
     Categories
     */
    public function destroy(int $id)
    {
        $category = Category::query()->findOrFail($id);
        $category->delete();

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.category_deleted_success'));
    }

    /**
     * Update category tree hierarchy
     *
     Categories
     */
    public function updateTree(Request $request)
    {
        $data = $request->input('data', []);
        foreach ($data as $index => $item) {
            if (isset($item['id'])) {
                Category::query()->where('id', $item['id'])->update([
                    'parent_id' => $item['parent_id'] ?? 0,
                    'order' => $index,
                ]);
            }
        }

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.category_structure_updated_success'));
    }
}
