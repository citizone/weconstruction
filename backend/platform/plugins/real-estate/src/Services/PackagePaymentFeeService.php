<?php

namespace Botble\RealEstate\Services;

use Botble\Payment\Facades\PaymentMethods;
use Botble\Payment\Supports\PaymentFeeHelper;

/**
 * Resolves the payment surcharge for a package checkout.
 *
 * The payment plugin stores a per-method fee (fixed or percentage) but only the ecommerce
 * checkout ever applied it, so the fee configured on Cash on delivery / Bank transfer was
 * silently ignored on package purchases. Every call is guarded by is_plugin_active('payment')
 * because the real estate plugin is usable without it - the checkout routes 404 in that case,
 * but the order summary is also rendered from places that must not blow up.
 */
class PackagePaymentFeeService
{
    /**
     * The method the fee should be quoted for: the one posted with the form when there is one,
     * otherwise whatever the checkout page currently has selected (session, then default).
     */
    public function resolveMethod(?string $paymentMethod = null): ?string
    {
        if ($paymentMethod) {
            return $paymentMethod;
        }

        if (! is_plugin_active('payment')) {
            return null;
        }

        return PaymentMethods::getSelectingMethod();
    }

    /**
     * $amount must be the fee-exclusive payable (package price after coupon discount). Passing an
     * amount that already carries the fee would compound a percentage surcharge - the same trap
     * PaymentHelper::storeLocalPayment() documents.
     */
    public function calculate(float $amount, ?string $paymentMethod = null): float
    {
        if (! is_plugin_active('payment')) {
            return 0;
        }

        $paymentMethod = $this->resolveMethod($paymentMethod);

        if (! $paymentMethod) {
            return 0;
        }

        return PaymentFeeHelper::calculateFee($paymentMethod, $amount);
    }
}
