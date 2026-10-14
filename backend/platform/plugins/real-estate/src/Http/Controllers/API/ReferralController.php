<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Enums\TransactionTypeEnum;
use Botble\RealEstate\Models\Referral;
use Botble\RealEstate\Models\Transaction;
use Botble\RealEstate\Services\ReferralService;
use Illuminate\Http\Request;

/**
 * "Invite a friend, you both earn listing credits."
 *
 * Everything the app's Refer & Earn card needs: the account's code, the link to share, how
 * their invites are doing, and their credit balance + ledger.
 */
class ReferralController extends BaseController
{
    public function __construct(protected ReferralService $referralService)
    {
    }

    /**
     * The signed-in account's referral code and progress
     *
     * @group Real Estate - Referral
     * @authenticated
     */
    public function index(Request $request)
    {
        $account = $request->user();

        if (! $this->referralService->isEnabled()) {
            return $this
                ->httpResponse()
                ->setData(['enabled' => false])
                ->toApiResponse();
        }

        $stats = $this->referralService->statsFor($account);

        $invites = Referral::query()
            ->where('referrer_id', $account->getKey())
            ->with('referred')
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (Referral $referral): array => [
                'name' => $referral->referred?->name,
                'avatar_url' => $referral->referred?->avatar_url,
                'status' => $referral->status->getValue(),
                'reward' => (int) $referral->referrer_amount,
                'credited_at' => $referral->credited_at?->toIso8601String(),
                'created_at' => $referral->created_at?->toIso8601String(),
            ])
            ->all();

        return $this
            ->httpResponse()
            ->setData([
                'enabled' => true,
                'code' => $stats['code'],
                // The code, not a signed token: it is meant to be read aloud, texted and typed
                // by hand, and it grants nothing on its own — the reward is only ever awarded
                // after the friend actually pays for their first package.
                'share_url' => url('/?ref=' . $stats['code']),
                'referrer_reward' => (int) $this->referralService->referrerReward(),
                'referred_reward' => (int) $this->referralService->referredReward(),
                'stats' => [
                    'invited' => $stats['invited'],
                    'credited' => $stats['credited'],
                    'pending' => $stats['pending'],
                    'earned' => $stats['earned'],
                ],
                'balance' => (int) $account->credits,
                'invites' => $invites,
            ])
            ->toApiResponse();
    }

    /**
     * The credit ledger behind the balance — every credit added or removed.
     *
     * @group Real Estate - Referral
     * @authenticated
     */
    public function credits(Request $request)
    {
        $account = $request->user();

        $transactions = Transaction::query()
            ->where('account_id', $account->getKey())
            ->latest()
            ->limit(50)
            ->get()
            ->map(function (Transaction $transaction): array {
                $isCredit = $transaction->type == TransactionTypeEnum::ADD;

                return [
                    'id' => $transaction->id,
                    'amount' => $isCredit ? (int) $transaction->credits : -(int) $transaction->credits,
                    'type' => $transaction->type->getValue(),
                    'is_credit' => $isCredit,
                    'description' => $transaction->description ?: $transaction->getDescription(),
                    'created_at' => $transaction->created_at?->toIso8601String(),
                ];
            })
            ->all();

        return $this
            ->httpResponse()
            ->setData([
                'balance' => (int) $account->credits,
                'transactions' => $transactions,
            ])
            ->toApiResponse();
    }
}
