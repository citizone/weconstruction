<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Enums\ModerationStatusEnum;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Resources\ListPropertyResource;
use Botble\RealEstate\Models\Property;
use Illuminate\Http\Request;

/**
 * Account-scoped saved properties (wishlist) for the mobile app.
 *
 * Complements — does not replace — the theme's cookie-based web wishlist: the mobile client has
 * no shared cookie, so this persists the wishlist against the authenticated account instead.
 * Every query is scoped to $request->user(), so one account can never see or touch another's list.
 * Gated by the same `real_estate_enable_wishlist` setting as the web feature.
 */
class FavoriteController extends BaseController
{
    /**
     * List saved properties
     *
     * @group Real Estate - Saved Properties
     * @authenticated
     */
    public function index(Request $request)
    {
        abort_unless(RealEstateHelper::isEnabledWishlist(), 404);

        // Reuse the standard property eager-load set so ListPropertyResource never triggers an
        // N+1 (currency, categories, location, slug…), matching PropertyController@index.
        $properties = $request->user()
            ->savedProperties()
            ->with(RealEstateHelper::getPropertyRelationsQuery())
            ->latest('re_account_saved_properties.created_at')
            ->paginate(min($request->integer('per_page', 10), 50));

        return $this
            ->httpResponse()
            ->setData(ListPropertyResource::collection($properties))
            ->toApiResponse();
    }

    /**
     * Save a property
     *
     * @group Real Estate - Saved Properties
     * @authenticated
     */
    public function store(int|string $propertyId, Request $request)
    {
        abort_unless(RealEstateHelper::isEnabledWishlist(), 404);

        $account = $request->user();

        // A property is publicly visible once approved (see PropertySeeder / PropertyController);
        // only an approved listing can be saved.
        $property = Property::query()
            ->where('moderation_status', ModerationStatusEnum::APPROVED)
            ->find($propertyId);

        if (! $property) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(404)
                ->setMessage(trans('plugins/real-estate::account.property_not_found'))
                ->toApiResponse();
        }

        if ($account->savedProperties()->where('property_id', $propertyId)->exists()) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(409)
                ->setMessage(trans('plugins/real-estate::account.property_already_saved'))
                ->setData(['is_favorite' => true])
                ->toApiResponse();
        }

        $account->savedProperties()->attach($propertyId);

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::account.property_saved'))
            ->setData(['is_favorite' => true])
            ->toApiResponse();
    }

    /**
     * Remove a saved property
     *
     * @group Real Estate - Saved Properties
     * @authenticated
     */
    public function destroy(int|string $propertyId, Request $request)
    {
        abort_unless(RealEstateHelper::isEnabledWishlist(), 404);

        $request->user()->savedProperties()->detach($propertyId);

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::account.property_unsaved'))
            ->setData(['is_favorite' => false])
            ->toApiResponse();
    }
}
