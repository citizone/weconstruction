<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Facades\BaseHelper;
use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Resources\ListProjectResource;
use Botble\RealEstate\Http\Resources\ListPropertyResource;
use Botble\RealEstate\Http\Resources\ProjectResource;
use Botble\RealEstate\Models\Project;
use Botble\Slug\Facades\SlugHelper;
use Illuminate\Http\Request;

class ProjectController extends BaseController
{
    /**
     * List projects
     *
      Construction
     * @queryParam page                 Current page of the collection. Default: 1
     * @queryParam per_page             Maximum number of items to be returned in result set. Default: 10
     * @queryParam search               Limit results to those matching a string.
     * @queryParam city_id              Filter by city ID.
     * @queryParam state_id             Filter by state ID.
     * @queryParam country_id           Filter by country ID.
     * @queryParam category_id          Filter by category ID.
     * @queryParam investor_id          Filter by investor ID.
     * @queryParam min_price            Filter by minimum price.
     * @queryParam max_price            Filter by maximum price.
     * @queryParam is_featured          Filter by featured projects (1 or 0).
     * @queryParam order                Order sort attribute ascending or descending. Default: desc. One of: asc, desc
     * @queryParam order_by             Sort collection by object attribute. Default: created_at. One of: created_at, updated_at, name, price_from
     */
    public function index(Request $request)
    {
        $perPage = $request->integer('per_page', 10);
        $perPage = min($perPage, 100);

        $projects = RealEstateHelper::getProjectsFilter($perPage, $this->listEagerLoad());

        return $this
            ->httpResponse()
            ->setData(ListProjectResource::collection($projects))
            ->toApiResponse();
    }

    /**
     * API list eager-load: override the shared web `with` set with the API list relations (adds
     * author) and count properties, without mutating the shared web query builder.
     */
    protected function listEagerLoad(): array
    {
        return [
            'with' => RealEstateHelper::getProjectApiListRelations(),
            'withCount' => ['properties'],
        ];
    }

    /**
     * Search projects
     *
     * @bodyParam q string required The search keyword.
     *
      Construction
     */
    public function getSearch(Request $request)
    {
        $query = BaseHelper::stringify($request->input('q'));

        $request->merge(['keyword' => $query]);

        $projects = RealEstateHelper::getProjectsFilter();

        $data = [
            'items' => ListProjectResource::collection($projects),
            'query' => $query,
            'count' => $projects->count(),
        ];

        if ($data['count'] > 0) {
            return $this
                ->httpResponse()
                ->setData($data);
        }

        return $this
            ->httpResponse()
            ->setError()
            ->setMessage(trans('core/base::layouts.no_search_result'));
    }

    /**
     * Get project filters
     *
      Construction
     * @queryParam page                 Current page of the collection. Default: 1
     * @queryParam per_page             Maximum number of items to be returned in result set. Default: 10
     * @queryParam search               Limit results to those matching a string.
     * @queryParam city_id              Filter by city ID.
     * @queryParam state_id             Filter by state ID.
     * @queryParam country_id           Filter by country ID.
     * @queryParam category_id          Filter by category ID.
     * @queryParam investor_id          Filter by investor ID.
     * @queryParam min_price            Filter by minimum price.
     * @queryParam max_price            Filter by maximum price.
     * @queryParam is_featured          Filter by featured projects (1 or 0).
     * @queryParam order                Order sort attribute ascending or descending. Default: desc. One of: asc, desc
     * @queryParam order_by             Sort collection by object attribute. Default: created_at. One of: created_at, updated_at, name, price_from
     */
    public function getFilters(Request $request)
    {
        $perPage = $request->integer('per_page', 10);
        $perPage = min($perPage, 100);

        $projects = RealEstateHelper::getProjectsFilter($perPage);

        return $this
            ->httpResponse()
            ->setData(ListProjectResource::collection($projects))
            ->toApiResponse();
    }

    /**
     * Get project by slug or ID
     *
      Construction
     * @urlParam slug string required The slug or ID of the project.
     */
    public function findBySlug(string $slug)
    {
        $project = null;

        if (is_numeric($slug)) {
            $project = Project::query()
                ->where('id', (int) $slug)
                ->where(RealEstateHelper::getProjectDisplayQueryConditions())
                ->with(RealEstateHelper::getProjectApiDetailRelations())
                ->first();
        }

        if (! $project) {
            $slugModel = SlugHelper::getSlug($slug, SlugHelper::getPrefix(Project::class));
            if (! $slugModel) {
                $slugModel = \Botble\Slug\Models\Slug::query()
                    ->where('key', $slug)
                    ->where('reference_type', Project::class)
                    ->first();
            }

            if ($slugModel) {
                $project = Project::query()
                    ->where('id', $slugModel->reference_id)
                    ->where(RealEstateHelper::getProjectDisplayQueryConditions())
                    ->with(RealEstateHelper::getProjectApiDetailRelations())
                    ->first();
            }
        }

        if (! $project) {
            $project = Project::query()
                ->where('name', 'LIKE', str_replace('-', ' ', $slug))
                ->where(RealEstateHelper::getProjectDisplayQueryConditions())
                ->with(RealEstateHelper::getProjectApiDetailRelations())
                ->first();
        }

        if (! $project) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(404)
                ->setMessage(trans('plugins/real-estate::project.not_found') ?: 'Project not found');
        }

        return $this
            ->httpResponse()
            ->setData(new ProjectResource($project))
            ->toApiResponse();
    }

    /**
     * Get project by ID
     *
      Construction
     * @urlParam id integer required The ID of the project.
     */
    public function show(int $id)
    {
        $project = Project::query()
            ->where('id', $id)
            ->where(RealEstateHelper::getProjectDisplayQueryConditions())
            ->with(RealEstateHelper::getProjectApiDetailRelations())
            ->first();

        if (! $project) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(404)
                ->setMessage(trans('plugins/real-estate::project.not_found') ?: 'Project not found');
        }

        return $this
            ->httpResponse()
            ->setData(new ProjectResource($project))
            ->toApiResponse();
    }

    /**
     * Get properties of a project
     *
      Construction
     * @urlParam id integer|string required The ID or slug of the project.
     * @queryParam page                 Current page of the collection. Default: 1
     * @queryParam per_page             Maximum number of items to be returned in result set. Default: 10
     */
    public function getProperties(int|string $id, Request $request)
    {
        $project = null;
        if (is_numeric($id)) {
            $project = Project::query()
                ->where('id', (int) $id)
                ->where(RealEstateHelper::getProjectDisplayQueryConditions())
                ->first();
        } else {
            $slugModel = SlugHelper::getSlug($id, SlugHelper::getPrefix(Project::class));
            if (! $slugModel) {
                $slugModel = \Botble\Slug\Models\Slug::query()
                    ->where('key', $id)
                    ->where('reference_type', Project::class)
                    ->first();
            }

            if ($slugModel) {
                $project = Project::query()
                    ->where('id', $slugModel->reference_id)
                    ->where(RealEstateHelper::getProjectDisplayQueryConditions())
                    ->first();
            }
        }

        if (! $project) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(404)
                ->setMessage(trans('plugins/real-estate::project.not_found') ?: 'Project not found');
        }

        $perPage = $request->integer('per_page', 10);
        $perPage = min($perPage, 100);

        $properties = $project
            ->properties()
            ->where(RealEstateHelper::getPropertyDisplayQueryConditions())
            ->with(RealEstateHelper::getPropertyRelationsQuery())
            ->paginate($perPage);

        return $this
            ->httpResponse()
            ->setData(ListPropertyResource::collection($properties))
            ->toApiResponse();
    }

    /**
     * Create project (Management)
     *
     Projects
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $project = new Project();
        $project->fill($request->all());
        $project->author_type = 'Botble\\RealEstate\\Models\\Account';
        $project->author_id = auth()->id() ?: 1;
        $project->save();

        if ($request->has('categories')) {
            $project->categories()->sync($request->input('categories'));
        }
        if ($request->has('features')) {
            $project->features()->sync($request->input('features'));
        }
        if ($request->has('facilities')) {
            $project->facilities()->sync($request->input('facilities'));
        }

        return $this
            ->httpResponse()
            ->setData(new ProjectResource($project->load(RealEstateHelper::getProjectApiDetailRelations())))
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.project_created_success'))
            ->setCode(201);
    }

    /**
     * Update project (Management)
     *
     Projects
     */
    public function update(Request $request, int $id)
    {
        $project = Project::query()->findOrFail($id);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $project->fill($request->all());
        $project->save();

        if ($request->has('categories')) {
            $project->categories()->sync($request->input('categories'));
        }
        if ($request->has('features')) {
            $project->features()->sync($request->input('features'));
        }
        if ($request->has('facilities')) {
            $project->facilities()->sync($request->input('facilities'));
        }

        return $this
            ->httpResponse()
            ->setData(new ProjectResource($project->load(RealEstateHelper::getProjectApiDetailRelations())))
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.project_updated_success'));
    }

    /**
     * Delete project
     *
     Projects
     */
    public function destroy(int $id)
    {
        $project = Project::query()->findOrFail($id);
        $project->delete();

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.project_deleted_success'));
    }
}
