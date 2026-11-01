<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Http\Resources\FeatureResource;
use Botble\RealEstate\Models\Feature;
use Botble\RealEstate\Repositories\Interfaces\FeatureInterface;
use Illuminate\Http\Request;

class FeatureController extends BaseController
{
    public function __construct(protected FeatureInterface $featureRepository)
    {
    }

    /**
     * List features
     *
      Construction
     * @queryParam page                 Current page of the collection. Default: 1
     * @queryParam per_page             Maximum number of items to be returned in result set. Default: 10
     * @queryParam search               Limit results to those matching a string.
     * @queryParam order                Order sort attribute ascending or descending. Default: asc. One of: asc, desc
     * @queryParam order_by             Sort collection by object attribute. Default: name. One of: created_at, updated_at, name
     */
    public function index(Request $request)
    {
        $conditions = ['status' => BaseStatusEnum::PUBLISHED];

        $data = $this->featureRepository->advancedGet([
            'condition' => $conditions,
            'order_by' => [
                $request->input('order_by', 'name') => $request->input('order', 'asc'),
            ],
            'paginate' => [
                'per_page' => min($request->integer('per_page', 10), 100),
                'current_paged' => $request->integer('page', 1),
            ],
        ]);

        return $this
            ->httpResponse()
            ->setData(FeatureResource::collection($data))
            ->toApiResponse();
    }

    /**
     * Get all features (without pagination)
     *
      Construction
     * @queryParam search               Limit results to those matching a string.
     * @queryParam order                Order sort attribute ascending or descending. Default: asc. One of: asc, desc
     * @queryParam order_by             Sort collection by object attribute. Default: name. One of: created_at, updated_at, name
     */
    public function all(Request $request)
    {
        $conditions = ['status' => BaseStatusEnum::PUBLISHED];

        $data = $this->featureRepository->advancedGet([
            'condition' => $conditions,
            'order_by' => [
                $request->input('order_by', 'name') => $request->input('order', 'asc'),
            ],
        ]);

        return $this
            ->httpResponse()
            ->setData(FeatureResource::collection($data))
            ->toApiResponse();
    }

    /**
     * Get feature by ID
     *
      Construction
     * @urlParam id integer required The ID of the feature.
     */
    public function show(int $id)
    {
        $feature = Feature::query()
            ->where([
                'id' => $id,
                'status' => BaseStatusEnum::PUBLISHED,
            ])
            ->first();

        if (! $feature) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(404)
                ->setMessage('Feature not found');
        }

        return $this
            ->httpResponse()
            ->setData(new FeatureResource($feature))
            ->toApiResponse();
    }

    /**
     * Create feature (Management)
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $feature = new Feature();
        $feature->fill($request->all());
        $feature->save();

        return $this
            ->httpResponse()
            ->setData(new FeatureResource($feature))
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.feature_created_success'))
            ->setCode(201);
    }

    /**
     * Update feature (Management)
     */
    public function update(Request $request, int $id)
    {
        $feature = Feature::query()->findOrFail($id);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $feature->fill($request->all());
        $feature->save();

        return $this
            ->httpResponse()
            ->setData(new FeatureResource($feature))
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.feature_updated_success'));
    }

    /**
     * Delete feature
     */
    public function destroy(int $id)
    {
        $feature = Feature::query()->findOrFail($id);
        $feature->delete();

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.feature_deleted_success'));
    }
}
