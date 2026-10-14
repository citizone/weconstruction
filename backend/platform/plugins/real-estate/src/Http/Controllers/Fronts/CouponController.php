<?php

namespace Botble\RealEstate\Http\Controllers\Fronts;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Models\Package;
use Botble\RealEstate\Services\CouponService;
use Botble\RealEstate\Services\PackagePaymentFeeService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class CouponController extends BaseController
{
    public function __construct()
    {
        $this->middleware(function (Request $request, Closure $next) {
            abort_if(! RealEstateHelper::isEnabledCreditsSystem() || ! $request->ajax(), 404);

            return $next($request);
        });
    }

    public function apply(Request $request, CouponService $couponService)
    {
        $request->validate([
            'coupon_code' => ['required', 'string'],
        ]);

        $coupon = $couponService->getCouponByCode($request->input('coupon_code'));

        if ($coupon === null) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/real-estate::coupon.invalid'));
        }

        $discountAmount = $couponService->getDiscountAmount(
            $coupon->type->getValue(),
            $coupon->value,
            Session::get('cart_total')
        );

        Session::put('applied_coupon_code', $coupon->code);
        Session::put('coupon_discount_amount', $discountAmount);

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::coupon.applied_success', ['code' => $coupon->code]));
    }

    public function remove()
    {
        if (! Session::has('applied_coupon_code')) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/real-estate::coupon.not_used'));
        }

        Session::forget('applied_coupon_code');
        Session::forget('coupon_discount_amount');

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::coupon.removed_success', ['code' => session('applied_coupon_code')]));
    }

    public function refresh(
        string $id,
        Request $request,
        CouponService $service,
        PackagePaymentFeeService $paymentFeeService
    ) {
        $package = Package::query()->findOrFail($id);

        $totalAmount = $service->getAmountAfterDiscount(
            Session::get('coupon_discount_amount', 0),
            $package->price
        );

        // The checkout page re-fetches this box when the visitor picks another payment method, so the
        // surcharge is quoted for the method passed in rather than the one selected server-side.
        $paymentFee = $paymentFeeService->calculate($totalAmount, $request->input('payment_method'));

        return $this
            ->httpResponse()
            ->setData(
                view(
                    'plugins/real-estate::coupons.partials.form',
                    compact('package', 'totalAmount', 'paymentFee')
                )->render()
            );
    }
}
