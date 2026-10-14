<?php

namespace Botble\RealEstate\Services;

use Botble\RealEstate\Enums\ReferralStatusEnum;
use Botble\RealEstate\Enums\TransactionTypeEnum;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\Referral;
use Botble\RealEstate\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * "Invite a friend, you both earn listing credits after their first package purchase."
 *
 * The reward is deliberately NOT paid at sign-up. A code that pays on registration pays
 * for throwaway accounts; paying on the friend's first *completed payment* means a
 * referral only ever costs credits once it has generated a sale.
 *
 * The reward is integer listing credits, awarded exactly like a package purchase: it bumps
 * re_accounts.credits and writes an ADD row to the shared `transactions` ledger — no separate
 * wallet or ledger is introduced.
 */
class ReferralService
{
    public function isEnabled(): bool
    {
        return RealEstateHelper::isEnabledReferral();
    }

    public function referrerReward(): int
    {
        return RealEstateHelper::getReferralReferrerReward();
    }

    public function referredReward(): int
    {
        return RealEstateHelper::getReferralReferredReward();
    }

    /**
     * How many *successful* referrals one account may be paid for. Blank/0 = unlimited.
     */
    public function maxReferrals(): int
    {
        return RealEstateHelper::getReferralMaxPerAccount();
    }

    /**
     * This account's shareable code, minted on first use.
     *
     * Lazy rather than at registration, so accounts that already exist get a code the moment
     * they open the referral screen instead of needing a backfill.
     *
     * Ambiguous characters (0/O, 1/I) are excluded: the code is meant to be read aloud and
     * typed by hand.
     */
    public function codeFor(Account $account): string
    {
        if ($account->referral_code) {
            return $account->referral_code;
        }

        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

        do {
            $code = '';

            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (Account::query()->where('referral_code', $code)->exists());

        $account->referral_code = $code;
        $account->save();

        return $code;
    }

    public function findByCode(string $code): ?Account
    {
        return Account::query()
            ->where('referral_code', Str::upper(trim($code)))
            ->first();
    }

    /**
     * Record a referral at sign-up. Pending — nothing is awarded yet.
     *
     * Every refusal is silent: an invalid code must not fail the registration the account
     * is in the middle of. They still get an account; they just do not get the credits.
     */
    public function attach(Account $account, ?string $code): ?Referral
    {
        if (! $this->isEnabled() || ! $code) {
            return null;
        }

        $referrer = $this->findByCode($code);

        if (! $referrer) {
            return null;
        }

        // Referring yourself is the most obvious way to farm this.
        if ($referrer->getKey() === $account->getKey()) {
            return null;
        }

        // An account can only ever be referred once (the DB enforces it too).
        if ($account->referred_by || Referral::query()->where('referred_id', $account->getKey())->exists()) {
            return null;
        }

        if ($this->hasReachedLimit($referrer)) {
            return null;
        }

        return DB::transaction(function () use ($account, $referrer) {
            $account->referred_by = $referrer->getKey();
            $account->save();

            return Referral::query()->create([
                'referrer_id' => $referrer->getKey(),
                'referred_id' => $account->getKey(),
                'status' => ReferralStatusEnum::PENDING,
                // Snapshot the rewards as they stand today, so changing them in admin later
                // cannot alter what an outstanding invite was promised.
                'referrer_amount' => $this->referrerReward(),
                'referred_amount' => $this->referredReward(),
            ]);
        });
    }

    /**
     * The cap counts referrals that have paid out or still might — a reversed one freed its
     * slot, since it never cost anything.
     */
    protected function hasReachedLimit(Account $referrer): bool
    {
        $max = $this->maxReferrals();

        if ($max <= 0) {
            return false;
        }

        return Referral::query()
            ->where('referrer_id', $referrer->getKey())
            ->whereIn('status', [ReferralStatusEnum::PENDING, ReferralStatusEnum::CREDITED])
            ->count() >= $max;
    }

    /**
     * Pay out both sides once the referred account's first package purchase is actually paid.
     *
     * Called from SubscribedPackageListener, i.e. only after a payment reached COMPLETED.
     * Idempotent: a referral leaves PENDING exactly once, so a retried webhook or a second
     * payment row cannot double-credit.
     */
    public function creditForAccount(Account $referred, ?int $paymentId = null): ?Referral
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $referral = Referral::query()
            ->where('referred_id', $referred->getKey())
            ->where('status', ReferralStatusEnum::PENDING)
            ->first();

        if (! $referral) {
            return null;
        }

        $referrer = $referral->referrer;

        if (! $referrer) {
            return null;
        }

        return DB::transaction(function () use ($referral, $referrer, $referred, $paymentId) {
            // Claim the referral first, inside the transaction. Whichever caller wins this
            // update is the one that credits; a concurrent one finds no PENDING row.
            $claimed = Referral::query()
                ->whereKey($referral->getKey())
                ->where('status', ReferralStatusEnum::PENDING)
                ->update([
                    'status' => ReferralStatusEnum::CREDITED,
                    'payment_id' => $paymentId,
                    'credited_at' => Carbon::now(),
                ]);

            if (! $claimed) {
                return null;
            }

            $this->awardCredits(
                $referrer,
                (int) $referral->referrer_amount,
                trans('plugins/real-estate::referral.referrer_credit_description', ['name' => $referred->name]),
                $paymentId
            );

            $this->awardCredits(
                $referred,
                (int) $referral->referred_amount,
                trans('plugins/real-estate::referral.referred_credit_description'),
                $paymentId
            );

            return $referral->refresh();
        });
    }

    /**
     * Award listing credits, mirroring SubscribedPackageListener: bump re_accounts.credits and
     * write an ADD row to the shared `transactions` ledger. No-op for a non-positive amount.
     */
    public function awardCredits(Account $account, int $amount, string $description, ?int $paymentId = null): void
    {
        if ($amount <= 0) {
            return;
        }

        $account->credits += $amount;
        $account->save();

        Transaction::query()->create([
            'user_id' => 0,
            'account_id' => $account->getKey(),
            'credits' => $amount,
            'type' => TransactionTypeEnum::ADD,
            'payment_id' => $paymentId,
            'description' => $description,
        ]);
    }

    /**
     * What the referral screen shows: the code, and how the invites are doing.
     *
     * @return array{code: string, invited: int, credited: int, pending: int, earned: int, balance: int}
     */
    public function statsFor(Account $account): array
    {
        $counts = Referral::query()
            ->where('referrer_id', $account->getKey())
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $earned = (int) Referral::query()
            ->where('referrer_id', $account->getKey())
            ->where('status', ReferralStatusEnum::CREDITED)
            ->sum('referrer_amount');

        return [
            'code' => $this->codeFor($account),
            'invited' => (int) $counts->sum(),
            'credited' => (int) ($counts[ReferralStatusEnum::CREDITED] ?? 0),
            'pending' => (int) ($counts[ReferralStatusEnum::PENDING] ?? 0),
            'earned' => $earned,
            'balance' => (int) $account->credits,
        ];
    }
}
