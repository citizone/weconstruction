<?php

namespace Botble\RealEstate\Http\Controllers\API\Account;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Resources\TransactionResource;
use Botble\RealEstate\Models\Transaction;
use Illuminate\Http\Request;

/**
 * Credit transaction history. Mirrors PublicAccountController@ajaxGetTransactions,
 * scoped to the authenticated account and gated by the credits system.
 */
class TransactionController extends BaseController
{
    /**
     * List credit transactions
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function index(Request $request)
    {
        abort_unless(RealEstateHelper::isEnabledCreditsSystem(), 404);

        $transactions = Transaction::query()
            ->where('account_id', $request->user()->getKey())
            ->with(['payment', 'user'])
            ->latest()
            ->paginate(min($request->integer('per_page', 15), 50));

        return $this
            ->httpResponse()
            ->setData(TransactionResource::collection($transactions))
            ->toApiResponse();
    }
}
