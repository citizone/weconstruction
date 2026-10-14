<?php

namespace Botble\RealEstate\Http\Controllers\API\Account;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Http\Resources\ConsultResource;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\Consult;
use Illuminate\Http\Request;

/**
 * Consults (leads & inquiries) for the agent portal.
 *
 * - received (default): consults left on THIS account's own listings — the agent "Leads"
 *   view, mirroring Fronts\ConsultController via the Consult whereAccount() scope.
 * - sent: inquiries this account submitted elsewhere, matched by the account email — the
 *   buyer "My Inquiries" view.
 */
class ConsultController extends BaseController
{
    /**
     * List consults (?type=received|sent)
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function index(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        $type = $request->input('type', 'received');

        $query = Consult::query()->with(['project', 'property']);

        if ($type === 'sent') {
            $query->where('email', $account->email);
        } else {
            $query->whereAccount($account);
        }

        $consults = $query
            ->latest()
            ->paginate(min($request->integer('per_page', 15), 50));

        return $this
            ->httpResponse()
            ->setData(ConsultResource::collection($consults))
            ->toApiResponse();
    }

    /**
     * Get a consult owned by the agent (on their listings)
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function show(int|string $id, Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        $consult = Consult::query()
            ->where(function ($query) use ($account): void {
                $query
                    ->whereAccount($account)
                    ->orWhere('email', $account->email);
            })
            ->with(['project', 'property'])
            ->findOrFail($id);

        return $this
            ->httpResponse()
            ->setData(new ConsultResource($consult))
            ->toApiResponse();
    }
}
