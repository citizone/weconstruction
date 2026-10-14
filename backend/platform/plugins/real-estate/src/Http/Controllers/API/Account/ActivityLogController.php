<?php

namespace Botble\RealEstate\Http\Controllers\API\Account;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Http\Resources\ActivityLogResource;
use Botble\RealEstate\Models\AccountActivityLog;
use Illuminate\Http\Request;

/**
 * Agent activity feed. Mirrors PublicAccountController@getActivityLogs (already JSON),
 * scoped to the authenticated account.
 */
class ActivityLogController extends BaseController
{
    /**
     * List activity logs
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function index(Request $request)
    {
        $activities = AccountActivityLog::query()
            ->where('account_id', $request->user()->getKey())
            ->latest()
            ->paginate(min($request->integer('per_page', 15), 50));

        return $this
            ->httpResponse()
            ->setData(ActivityLogResource::collection($activities))
            ->toApiResponse();
    }
}
