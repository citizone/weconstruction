<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Enums\CouponTypeEnum;
use Botble\RealEstate\Models\Coupon;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CouponController extends BaseController
{
    /**
     * List coupons
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 10), 50);

        $coupons = Coupon::query()
            ->when($request->filled('keyword'), function ($q) use ($request) {
                $q->where('code', 'like', '%' . $request->input('keyword') . '%');
            })
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $coupons,
            'message' => trans('plugins/real-estate::real-estate.api_messages.coupons_retrieved'),
        ]);
    }

    /**
     * Show coupon details
     */
    public function show(int|string $id): JsonResponse
    {
        $coupon = Coupon::query()->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $coupon,
            'message' => trans('plugins/real-estate::real-estate.api_messages.coupon_retrieved'),
        ]);
    }

    /**
     * Create new coupon
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:re_coupons,code'],
            'type' => ['required', 'string', 'in:percentage,fixed'],
            'value' => ['required', 'numeric', 'min:0'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'expires_date' => ['nullable', 'date'],
        ]);

        $coupon = Coupon::query()->create([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'type' => $request->input('type'),
            'value' => (float) $request->input('value'),
            'quantity' => $request->input('quantity'),
            'total_used' => 0,
            'expires_date' => $request->input('expires_date'),
        ]);

        return response()->json([
            'success' => true,
            'data' => $coupon,
            'message' => trans('plugins/real-estate::real-estate.api_messages.coupon_created'),
        ], 201);
    }

    /**
     * Update coupon
     */
    public function update(Request $request, int|string $id): JsonResponse
    {
        $coupon = Coupon::query()->findOrFail($id);

        $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:re_coupons,code,' . $coupon->id],
            'type' => ['required', 'string', 'in:percentage,fixed'],
            'value' => ['required', 'numeric', 'min:0'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'expires_date' => ['nullable', 'date'],
        ]);

        $coupon->update([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'type' => $request->input('type'),
            'value' => (float) $request->input('value'),
            'quantity' => $request->input('quantity'),
            'expires_date' => $request->input('expires_date'),
        ]);

        return response()->json([
            'success' => true,
            'data' => $coupon,
            'message' => trans('plugins/real-estate::real-estate.api_messages.coupon_updated'),
        ]);
    }

    /**
     * Delete coupon
     */
    public function destroy(int|string $id): JsonResponse
    {
        $coupon = Coupon::query()->findOrFail($id);
        $coupon->delete();

        return response()->json([
            'success' => true,
            'message' => trans('plugins/real-estate::real-estate.api_messages.coupon_deleted'),
        ]);
    }

    /**
     * Generate unique random coupon code
     */
    public function generateCouponCode(): JsonResponse
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (Coupon::query()->where('code', $code)->exists());

        return response()->json([
            'success' => true,
            'data' => [
                'code' => $code,
            ],
            'message' => trans('plugins/real-estate::real-estate.api_messages.coupon_code_generated'),
        ]);
    }

    /**
     * Apply coupon and compute discount
     */
    public function apply(Request $request): JsonResponse
    {
        $request->validate([
            'coupon_code' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        $code = strtoupper(trim((string) $request->input('coupon_code')));
        $amount = (float) $request->input('amount');

        /** @var Coupon|null $coupon */
        $coupon = Coupon::query()->where('code', $code)->first();

        if (! $coupon) {
            return response()->json([
                'success' => false,
                'message' => trans('plugins/real-estate::real-estate.api_messages.coupon_not_found'),
            ], 404);
        }

        if ($coupon->expires_date && Carbon::now()->gt($coupon->expires_date)) {
            return response()->json([
                'success' => false,
                'message' => trans('plugins/real-estate::real-estate.api_messages.coupon_expired'),
            ], 422);
        }

        if ($coupon->quantity !== null && $coupon->total_used >= $coupon->quantity) {
            return response()->json([
                'success' => false,
                'message' => trans('plugins/real-estate::real-estate.api_messages.coupon_exhausted'),
            ], 422);
        }

        $type = is_object($coupon->type) && method_exists($coupon->type, 'getValue')
            ? $coupon->type->getValue()
            : (string) $coupon->type;

        $discount = 0.0;
        if ($type === 'percentage') {
            $discount = round(($amount * (float) $coupon->value) / 100, 2);
        } else {
            $discount = min((float) $coupon->value, $amount);
        }

        $finalAmount = max(0.0, round($amount - $discount, 2));

        return response()->json([
            'success' => true,
            'data' => [
                'coupon' => $coupon,
                'original_amount' => $amount,
                'discount_amount' => $discount,
                'final_amount' => $finalAmount,
            ],
            'message' => trans('plugins/real-estate::real-estate.api_messages.coupon_applied_success'),
        ]);
    }
}

