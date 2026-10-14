<?php

namespace Botble\RealEstate\Http\Controllers\API\Account;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Resources\ReviewResource;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Property;
use Botble\RealEstate\Models\Review;
use Illuminate\Http\Request;

/**
 * Reviews RECEIVED on the agent's own listings (their properties and projects) — the leads
 * feedback view, distinct from the buyer-side reviews the account authored. Gated by the
 * review feature setting.
 */
class ReviewController extends BaseController
{
    /**
     * List reviews received on the agent's listings
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function index(Request $request)
    {
        abort_unless(RealEstateHelper::isEnabledReview(), 404);

        /** @var Account $account */
        $account = $request->user();

        $reviews = Review::query()
            ->whereHasMorph(
                'reviewable',
                [Property::class, Project::class],
                function ($query) use ($account): void {
                    $query
                        ->where('author_id', $account->getKey())
                        ->where('author_type', Account::class);
                }
            )
            ->with(['author', 'reviewable'])
            ->latest()
            ->paginate(min($request->integer('per_page', 15), 50));

        return $this
            ->httpResponse()
            ->setData(ReviewResource::collection($reviews))
            ->toApiResponse();
    }
}
