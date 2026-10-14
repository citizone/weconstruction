<?php

namespace Botble\RealEstate\Http\Controllers\API\Account;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Enums\ModerationStatusEnum;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Resources\AccountPropertyListResource;
use Botble\RealEstate\Http\Resources\ActivityLogResource;
use Botble\RealEstate\Http\Resources\TransactionResource;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\AccountActivityLog;
use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Property;
use Botble\RealEstate\Models\Review;
use Botble\RealEstate\Models\Transaction;
use Illuminate\Http\Request;

/**
 * Agent dashboard aggregation.
 *
 * The web dashboard (PublicAccountController@getDashboard) computes stats client-side via
 * ajax, so there is no server aggregation to mirror — this builds it, analogous to
 * car-manager DashboardController@index.
 */
class DashboardController extends BaseController
{
    /**
     * Get dashboard summary
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function index(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        $base = Property::query()
            ->where('author_id', $account->getKey())
            ->where('author_type', Account::class);

        $counts = [
            'total' => (clone $base)->count(),
            'pending' => (clone $base)->where('moderation_status', ModerationStatusEnum::PENDING)->count(),
            'approved' => (clone $base)->where('moderation_status', ModerationStatusEnum::APPROVED)->count(),
            'rejected' => (clone $base)->where('moderation_status', ModerationStatusEnum::REJECTED)->count(),
            'expired' => (clone $base)
                ->where('never_expired', false)
                ->whereNotNull('expire_date')
                ->where('expire_date', '<', now())
                ->count(),
        ];

        $reviewsQuery = Review::query()->whereHasMorph(
            'reviewable',
            [Property::class, Project::class],
            function ($query) use ($account): void {
                $query
                    ->where('author_id', $account->getKey())
                    ->where('author_type', Account::class);
            }
        );

        // Serialize with the same resource as GET account/properties — the app renders
        // these rows with the same ListingRow component, and toWebhookData()'s shape
        // ({value,text} enums, `moderation_status` key, no expire_date) broke the status/
        // moderation badges and expiry line on the dashboard.
        $recentProperties = (clone $base)
            ->with(RealEstateHelper::getPropertyRelationsQuery())
            ->latest()
            ->limit(5)
            ->get();

        $recentActivity = AccountActivityLog::query()
            ->where('account_id', $account->getKey())
            ->latest()
            ->limit(5)
            ->get();

        $recentTransactions = Transaction::query()
            ->where('account_id', $account->getKey())
            ->with(['payment', 'user'])
            ->latest()
            ->limit(5)
            ->get();

        return $this
            ->httpResponse()
            ->setData([
                'properties' => $counts,
                'credits' => $account->credits,
                'credits_enabled' => RealEstateHelper::isEnabledCreditsSystem(),
                'can_post' => $account->canPost(),
                'reviews' => [
                    'count' => (clone $reviewsQuery)->count(),
                    'average' => round((float) (clone $reviewsQuery)->avg('star'), 1),
                ],
                'recent_properties' => AccountPropertyListResource::collection($recentProperties),
                'recent_activity' => ActivityLogResource::collection($recentActivity),
                'recent_transactions' => TransactionResource::collection($recentTransactions),
            ])
            ->toApiResponse();
    }
}
