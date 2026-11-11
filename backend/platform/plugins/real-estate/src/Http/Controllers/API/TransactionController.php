<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends BaseController
{
    /**
     * List all system transactions
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 20), 100);

        $transactions = Transaction::query()
            ->with(['account', 'user'])
            ->when($request->filled('account_id'), fn ($q) => $q->where('account_id', $request->input('account_id')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $transactions,
            'message' => trans('plugins/real-estate::real-estate.api_messages.transactions_retrieved'),
        ]);
    }
}

