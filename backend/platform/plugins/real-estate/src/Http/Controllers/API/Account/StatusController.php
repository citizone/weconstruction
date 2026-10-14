<?php

namespace Botble\RealEstate\Http\Controllers\API\Account;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Models\Account;
use Illuminate\Http\Request;

/**
 * Approval / block / verification state for the authenticated agent.
 *
 * Deliberately OUTSIDE EnsureApiAccountIsActive so a pending or blocked agent can still
 * read why they are gated (the web equivalent is the pending-approval screen).
 */
class StatusController extends BaseController
{
    /**
     * Get account status
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function index(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        $verificationEnabled = (bool) setting('real_estate_enable_account_verification', false);

        return $this
            ->httpResponse()
            ->setData([
                'is_approved' => ! $verificationEnabled || (bool) $account->approved_at,
                'approval_required' => $verificationEnabled,
                'approved_at' => $account->approved_at?->toISOString(),
                'is_blocked' => (bool) $account->blocked_at,
                'blocked_reason' => $account->blocked_reason,
                'is_verified' => (bool) $account->is_verified,
                'verified_at' => $account->verified_at?->toISOString(),
                'credits_enabled' => RealEstateHelper::isEnabledCreditsSystem(),
                'credits' => $account->credits,
                'can_post' => $account->canPost(),
            ])
            ->toApiResponse();
    }
}
