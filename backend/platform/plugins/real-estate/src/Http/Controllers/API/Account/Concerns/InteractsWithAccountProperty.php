<?php

namespace Botble\RealEstate\Http\Controllers\API\Account\Concerns;

use Botble\Base\Facades\EmailHandler;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\Property;
use Botble\RealEstate\Services\SaveFacilitiesService;
use Botble\RealEstate\Services\SavePropertyCustomFieldService;
use Botble\RealEstate\Services\StorePropertyCategoryService;
use Illuminate\Http\Request;

/**
 * Shared agent-property helpers, factored out of PropertyController to keep both files
 * focused (ownership scoping, relation sync, shortcode stripping, admin notification).
 */
trait InteractsWithAccountProperty
{
    /**
     * Editable columns accepted from the agent. Protected columns (is_featured, author_*,
     * expire_date, never_expired, moderation_status) are deliberately absent — the API can
     * never mass-assign them, mirroring Fronts\AccountPropertyController::processRequestData().
     */
    protected array $fillable = [
        'name', 'description', 'content', 'location', 'images', 'project_id',
        'number_bedroom', 'number_bathroom', 'number_floor', 'square', 'price',
        'status', 'currency_id', 'city_id', 'state_id', 'country_id', 'period',
        'latitude', 'longitude', 'zip_code', 'unique_id', 'private_notes',
    ];

    protected function ownedQuery(Request $request)
    {
        return Property::query()
            ->where('author_id', $request->user()->getKey())
            ->where('author_type', Account::class);
    }

    protected function loadDetail(Property $property): Property
    {
        return $property->loadMissing(['features', 'facilities', 'categories', 'customFields', 'currency']);
    }

    protected function stripShortcodes(?string $content): ?string
    {
        $compiler = shortcode()->getCompiler();

        return $compiler->strip((string) $content, $compiler->whitelistShortcodes());
    }

    protected function syncRelations(
        Request $request,
        Property $property,
        StorePropertyCategoryService $categoryService,
        SaveFacilitiesService $facilitiesService,
        SavePropertyCustomFieldService $customFieldService
    ): void {
        if (RealEstateHelper::isEnabledCustomFields()) {
            $customFieldService->execute($property, $request->input('custom_fields', []));
        }

        $property->features()->sync($request->input('features', []));
        $facilitiesService->execute($property, $request->input('facilities', []));
        $categoryService->execute($request, $property);
    }

    protected function notifyAdminPendingProperty(Property $property): void
    {
        EmailHandler::setModule(REAL_ESTATE_MODULE_SCREEN_NAME)
            ->setVariableValues([
                'post_name' => $property->name,
                'post_url' => route('property.edit', $property->getKey()),
                'post_author' => $property->author->name,
            ])
            ->sendUsingTemplate('new-pending-property');
    }
}
