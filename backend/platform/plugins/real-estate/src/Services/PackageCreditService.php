<?php

namespace Botble\RealEstate\Services;

use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\Package;
use Botble\RealEstate\Models\Transaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The single place that adds a package's listing credits to an account.
 *
 * Credits are money, and several paths can grant them for the same purchase: the web
 * subscribe callback, the gateway webhook / admin "mark completed" listener, the admin
 * COD/bank-transfer hook and the free-package routes (web + API). They can also run at the
 * same moment. Every grant therefore happens inside one DB transaction that:
 *  - locks the payment row (when there is one), so a charge is redeemed exactly once across
 *    all paths - the ledger row carrying payment_id is the redemption marker;
 *  - locks the account row, so the balance is added to the latest value (no lost update) and
 *    the per-account purchase limit is checked against committed purchases.
 */
class PackageCreditService
{
    /**
     * @return bool true when this call granted the credits; false when the payment was already
     *              redeemed or (free package) the account reached the package's purchase limit.
     */
    public function grant(Account $account, Package $package, ?Model $payment = null): bool
    {
        return DB::transaction(function () use ($account, $package, $payment) {
            if ($payment) {
                // Lock order is always payment -> account to avoid deadlocks between paths.
                $payment::query()->whereKey($payment->getKey())->lockForUpdate()->first();

                if ($this->isRedeemed($account, $payment)) {
                    return false;
                }
            }

            $lockedAccount = Account::query()->whereKey($account->getKey())->lockForUpdate()->firstOrFail();

            // A paid package is honoured even past the limit: the money has already been taken, and
            // the limit was enforced before checkout. Free packages are only limited here.
            if (! $payment && $this->hasReachedLimit($lockedAccount, $package)) {
                return false;
            }

            $lockedAccount->credits += $package->number_of_listings;
            $lockedAccount->save();

            $lockedAccount->packages()->attach($package);

            Transaction::query()->create([
                'user_id' => 0,
                'account_id' => $lockedAccount->getKey(),
                'credits' => $package->number_of_listings,
                'payment_id' => $payment?->getKey(),
            ]);

            // Keep the caller's model in sync so it can render the new balance.
            $account->credits = $lockedAccount->credits;

            return true;
        });
    }

    public function isRedeemed(Account $account, Model $payment): bool
    {
        return Transaction::query()
            ->where('account_id', $account->getKey())
            ->where('payment_id', $payment->getKey())
            ->exists();
    }

    public function hasReachedLimit(Account $account, Package $package): bool
    {
        return $package->account_limit
            && $account->packages()->where('package_id', $package->getKey())->count() >= $package->account_limit;
    }
}
