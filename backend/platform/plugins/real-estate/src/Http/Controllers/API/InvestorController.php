<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Resources\InvestorResource;
use Botble\RealEstate\Http\Resources\ListProjectResource;
use Botble\RealEstate\Models\Investor;
use Illuminate\Http\Request;

class InvestorController extends BaseController
{
    /**
     * List all investors
     *
      Construction
     */
    public function index(Request $request)
    {
        $perPage = min($request->integer('per_page', 10), 100);

        $investors = Investor::query()
            ->where('status', BaseStatusEnum::PUBLISHED)
            ->withCount('projects')
            ->orderBy('name')
            ->paginate($perPage);

        return $this
            ->httpResponse()
            ->setData(InvestorResource::collection($investors))
            ->toApiResponse();
    }

    /**
     * Get investor detail by ID
     *
      Construction
     */
    public function show(int|string $id)
    {
        $investor = Investor::query()
            ->where('status', BaseStatusEnum::PUBLISHED)
            ->withCount('projects')
            ->findOrFail($id);

        return $this
            ->httpResponse()
            ->setData(new InvestorResource($investor))
            ->toApiResponse();
    }

    /**
     * Get projects by investor
     *
      Construction
     */
    public function getProjects(int|string $id, Request $request)
    {
        $investor = Investor::query()
            ->where('status', BaseStatusEnum::PUBLISHED)
            ->findOrFail($id);

        $perPage = min($request->integer('per_page', 10), 100);

        $projects = $investor
            ->projects()
            ->where(RealEstateHelper::getProjectDisplayQueryConditions())
            ->with(RealEstateHelper::getProjectApiListRelations())
            ->withCount(['properties'])
            ->paginate($perPage);

        return $this
            ->httpResponse()
            ->setData(ListProjectResource::collection($projects))
            ->toApiResponse();
    }

    /**
     * Create investor (Management)
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $investor = new Investor();
        $investor->fill($request->all());
        $investor->save();

        return $this
            ->httpResponse()
            ->setData(new InvestorResource($investor))
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.investor_created_success'))
            ->setCode(201);
    }

    /**
     * Update investor (Management)
     */
    public function update(Request $request, int|string $id)
    {
        $investor = Investor::query()->findOrFail($id);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $investor->fill($request->all());
        $investor->save();

        return $this
            ->httpResponse()
            ->setData(new InvestorResource($investor))
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.investor_updated_success'));
    }

    /**
     * Delete investor
     */
    public function destroy(int|string $id)
    {
        $investor = Investor::query()->findOrFail($id);
        $investor->delete();

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.investor_deleted_success'));
    }
}

