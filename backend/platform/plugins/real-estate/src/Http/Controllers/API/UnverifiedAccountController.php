<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Http\Resources\AccountResource;
use Botble\RealEstate\Models\Account;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UnverifiedAccountController extends BaseController
{
    /**
     * List all unverified accounts
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 10), 50);

        $accounts = Account::query()
            ->whereNull('approved_at')
            ->when($request->filled('keyword'), function ($q) use ($request) {
                $kw = '%' . $request->input('keyword') . '%';
                $q->where(fn ($sub) => $sub->where('first_name', 'like', $kw)->orWhere('last_name', 'like', $kw)->orWhere('email', 'like', $kw));
            })
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => AccountResource::collection($accounts),
            'pagination' => [
                'current_page' => $accounts->currentPage(),
                'last_page' => $accounts->lastPage(),
                'per_page' => $accounts->perPage(),
                'total' => $accounts->total(),
            ],
            'message' => trans('plugins/real-estate::real-estate.api_messages.unverified_accounts_retrieved'),
        ]);
    }

    /**
     * Show unverified account detail
     */
    public function show(int|string $id): JsonResponse
    {
        $account = Account::query()->whereNull('approved_at')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => new AccountResource($account),
            'message' => trans('plugins/real-estate::real-estate.api_messages.account_detail_retrieved'),
        ]);
    }

    /**
     * Approve unverified account
     */
    public function approve(int|string $id): JsonResponse
    {
        $account = Account::query()->whereNull('approved_at')->findOrFail($id);
        $account->approved_at = Carbon::now();
        $account->save();

        return response()->json([
            'success' => true,
            'data' => new AccountResource($account),
            'message' => trans('plugins/real-estate::real-estate.api_messages.account_approved_success'),
        ]);
    }

    /**
     * Reject unverified account
     */
    public function reject(Request $request, int|string $id): JsonResponse
    {
        $account = Account::query()->whereNull('approved_at')->findOrFail($id);
        $account->delete();

        return response()->json([
            'success' => true,
            'message' => trans('plugins/real-estate::real-estate.api_messages.account_rejected_success'),
        ]);
    }
}

