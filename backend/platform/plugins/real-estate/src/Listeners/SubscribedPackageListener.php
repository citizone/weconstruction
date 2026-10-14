<?php

namespace Botble\RealEstate\Listeners;

use Botble\Base\Facades\EmailHandler;
use Botble\RealEstate\Events\PaymentCompleted;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\Package;
use Botble\RealEstate\Services\PackageCreditService;
use Botble\RealEstate\Services\ReferralService;

class SubscribedPackageListener
{
    public function handle(object $event)
    {
        if (! is_plugin_active('payment')) {
            return;
        }

        if ($event instanceof PaymentCompleted) {
            $payment = $event->payment;
        } else {
            $paymentModel = 'Botble\\Payment\\Models\\Payment';
            $payment = $paymentModel::query()->where('charge_id', $event->chargeId)->first();
        }

        if (! $payment) {
            return;
        }

        $packageId = $payment->order_id;

        if (! $packageId) {
            return;
        }

        $package = Package::query()->find($packageId);

        if (! $package) {
            return;
        }

        $accountId = $payment->customer_id;

        // Payments of other modules (e.g. ecommerce orders) share the payments table; an id
        // collision with a package must not credit a real-estate account.
        if (! $accountId || ($payment->customer_type && $payment->customer_type !== Account::class)) {
            return;
        }

        /**
         * @var Account $account
         */
        $account = Account::query()->whereKey($accountId)->first();

        if (! $account) {
            return;
        }

        $paymentStatusEnum = 'Botble\\Payment\\Enums\\PaymentStatusEnum';

        // PaymentCompleted is only dispatched when the payment is being marked completed; on the
        // admin bulk-status path the new status is not saved yet, so trust the event there.
        // Anything else (webhooks) must carry a completed status. Nothing is recorded otherwise,
        // so a later completion can still credit the payment.
        if (! $event instanceof PaymentCompleted && $payment->status != $paymentStatusEnum::COMPLETED) {
            return;
        }

        // Locked + idempotent: the web callback and the admin COD hook may settle the same
        // payment at the same time; only one of them credits it.
        if (! app(PackageCreditService::class)->grant($account, $package, $payment)) {
            return;
        }

        // Pay out any pending referral this account was signed up with. Only reached by the
        // call that actually credited the payment, so a retried webhook never double-credits.
        // Reward is integer listing credits (see ReferralService).
        app(ReferralService::class)->creditForAccount($account, $payment->id);

        $emailHandler = EmailHandler::setModule(REAL_ESTATE_MODULE_SCREEN_NAME)
            ->setVariableValues([
                'account_name' => $account->name,
                'account_email' => $account->email,
                'package_name' => $package->name,
                'package_price' => $package->price,
                'package_percent_discount' => $package->percent_save,
                'package_number_of_listings' => $package->number_of_listings,
                'package_price_per_credit' => $package->price ? $package->price / ($package->number_of_listings ?: 1) : 0,
            ]);

        if (! $package->price) {
            $emailHandler->sendUsingTemplate('free-credit-claimed');
        } else {
            $emailHandler->sendUsingTemplate('payment-received');
        }

        $emailHandler->sendUsingTemplate('payment-receipt', $account->email);
    }
}
