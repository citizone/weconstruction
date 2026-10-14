<?php

namespace Botble\RealEstate\Http\Resources\Concerns;

use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Models\Account;
use Illuminate\Http\Request;

/**
 * Adds the token-aware `is_favorite` flag to property resources.
 *
 * The set of saved property ids is resolved ONCE per request (memoized on the request attribute
 * bag) so a paginated list of N properties never triggers N wishlist queries. Guests — and any
 * request without a valid Sanctum token — always resolve to an empty set, i.e. `is_favorite=false`.
 */
trait InteractsWithSavedProperties
{
    protected function isFavorite(Request $request): bool
    {
        return in_array($this->getKey(), $this->resolveSavedPropertyIds($request));
    }

    protected function resolveSavedPropertyIds(Request $request): array
    {
        $cacheKey = '__re_saved_property_ids';

        if ($request->attributes->has($cacheKey)) {
            return $request->attributes->get($cacheKey);
        }

        $ids = [];

        if (RealEstateHelper::isEnabledWishlist()) {
            // Public property routes carry no auth:sanctum middleware, so resolve the optional
            // bearer token through the sanctum guard explicitly; falls back to the default guard
            // when the request already ran through the authenticated group.
            $account = $request->user();

            if (! $account instanceof Account) {
                $account = auth('sanctum')->user();
            }

            if ($account instanceof Account) {
                $ids = $account->savedProperties()->allRelatedIds()->all();
            }
        }

        $request->attributes->set($cacheKey, $ids);

        return $ids;
    }
}
