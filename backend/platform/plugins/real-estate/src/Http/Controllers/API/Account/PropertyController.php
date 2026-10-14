<?php

namespace Botble\RealEstate\Http\Controllers\API\Account;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Enums\ModerationStatusEnum;
use Botble\RealEstate\Enums\PropertyStatusEnum;
use Botble\RealEstate\Events\PropertyCreated;
use Botble\RealEstate\Events\PropertyDeleted;
use Botble\RealEstate\Events\PropertyUpdated;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Controllers\API\Account\Concerns\InteractsWithAccountProperty;
use Botble\RealEstate\Http\Requests\AccountPropertyRequest;
use Botble\RealEstate\Http\Resources\AccountPropertyListResource;
use Botble\RealEstate\Http\Resources\AccountPropertyResource;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\AccountActivityLog;
use Botble\RealEstate\Models\Property;
use Botble\RealEstate\Services\SaveFacilitiesService;
use Botble\RealEstate\Services\SavePropertyCustomFieldService;
use Botble\RealEstate\Services\StorePropertyCategoryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Agent-owned property CRUD for the mobile portal.
 *
 * Mirrors Fronts\AccountPropertyController but drives the model directly instead of the web
 * Form Builder. Reuses the same services, credit/moderation rules and domain events, so
 * there is no business-logic fork. Every query is scoped to the authenticated account; a
 * non-owned id resolves to 404. Media upload + metadata live in sibling controllers.
 */
class PropertyController extends BaseController
{
    use InteractsWithAccountProperty;

    /**
     * List the agent's properties
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function index(Request $request)
    {
        $properties = $this->ownedQuery($request)
            ->with(RealEstateHelper::getPropertyRelationsQuery())
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->filled('moderation_status'), fn ($query) => $query->where('moderation_status', $request->input('moderation_status')))
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->input('type')))
            ->when($request->filled('keyword'), fn ($query) => $query->where('name', 'like', '%' . $request->input('keyword') . '%'))
            ->latest()
            ->paginate(min($request->integer('per_page', 10), 50));

        return $this
            ->httpResponse()
            ->setData(AccountPropertyListResource::collection($properties))
            ->toApiResponse();
    }

    /**
     * Create a property
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function store(
        AccountPropertyRequest $request,
        StorePropertyCategoryService $categoryService,
        SaveFacilitiesService $facilitiesService,
        SavePropertyCustomFieldService $customFieldService
    ) {
        /** @var Account $account */
        $account = $request->user();

        if (! $account->canPost()) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(402)
                ->setMessage(trans('plugins/real-estate::package.add_credit_alert'))
                ->toApiResponse();
        }

        try {
            $property = DB::transaction(function () use ($request, $account, $categoryService, $facilitiesService, $customFieldService) {
                $property = new Property();
                $property->fill($request->only($this->fillable));
                $property->content = $this->stripShortcodes($request->input('content'));
                $property->type = $request->input('type');
                $property->author_id = $account->getKey();
                $property->author_type = Account::class;
                $property->expire_date = RealEstateHelper::calculatePropertyExpireDate();
                $property->moderation_status = ModerationStatusEnum::PENDING;

                $enabledPostApproval = (bool) setting('enable_post_approval', 1);

                if (! $enabledPostApproval && $property->status != PropertyStatusEnum::DRAFT) {
                    $property->moderation_status = ModerationStatusEnum::APPROVED;
                }

                $property->save();

                $this->syncRelations($request, $property, $categoryService, $facilitiesService, $customFieldService);

                AccountActivityLog::query()->create([
                    'account_id' => $account->getKey(),
                    'action' => 'create_property',
                    'reference_name' => $property->name,
                ]);

                if (RealEstateHelper::isEnabledCreditsSystem()) {
                    $account->credits--;
                    $account->save();
                }

                if ($enabledPostApproval && $property->status != PropertyStatusEnum::DRAFT) {
                    $this->notifyAdminPendingProperty($property);
                }

                event(new PropertyCreated($property));

                return $property;
            });
        } catch (Throwable $exception) {
            return $this->httpResponse()->setError()->setMessage($exception->getMessage())->toApiResponse();
        }

        return $this
            ->httpResponse()
            ->setData(new AccountPropertyResource($this->loadDetail($property)))
            ->setMessage(trans('core/base::notices.create_success_message'))
            ->toApiResponse();
    }

    /**
     * Get a property owned by the agent
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function show(int|string $id, Request $request)
    {
        $property = $this->ownedQuery($request)->findOrFail($id);

        return $this
            ->httpResponse()
            ->setData(new AccountPropertyResource($this->loadDetail($property)))
            ->toApiResponse();
    }

    /**
     * Update a property
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function update(
        int|string $id,
        AccountPropertyRequest $request,
        StorePropertyCategoryService $categoryService,
        SaveFacilitiesService $facilitiesService,
        SavePropertyCustomFieldService $customFieldService
    ) {
        $property = $this->ownedQuery($request)->findOrFail($id);
        $originalImages = $property->images ?? [];

        try {
            DB::transaction(function () use ($request, $property, $originalImages, $categoryService, $facilitiesService, $customFieldService): void {
                $property->fill($request->only($this->fillable));
                $property->content = $this->stripShortcodes($request->input('content'));
                $property->type = $request->input('type');

                $enabledPostApproval = (bool) setting('enable_post_approval', 1);

                if (! $enabledPostApproval && $property->status != PropertyStatusEnum::DRAFT) {
                    $property->moderation_status = ModerationStatusEnum::APPROVED;
                }

                $property->save();

                $this->syncRelations($request, $property, $categoryService, $facilitiesService, $customFieldService);

                AccountActivityLog::query()->create([
                    'account_id' => $property->author_id,
                    'action' => 'update_property',
                    'reference_name' => $property->name,
                ]);

                if ($enabledPostApproval && $property->status != PropertyStatusEnum::DRAFT) {
                    $this->notifyAdminPendingProperty($property);
                }

                event(new PropertyUpdated($property, $originalImages));
            });
        } catch (Throwable $exception) {
            return $this->httpResponse()->setError()->setMessage($exception->getMessage())->toApiResponse();
        }

        return $this
            ->httpResponse()
            ->setData(new AccountPropertyResource($this->loadDetail($property->refresh())))
            ->setMessage(trans('core/base::notices.update_success_message'))
            ->toApiResponse();
    }

    /**
     * Delete a property (soft delete)
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function destroy(int|string $id, Request $request)
    {
        $property = $this->ownedQuery($request)->findOrFail($id);

        $propertyData = [
            'id' => $property->getKey(),
            'unique_id' => $property->unique_id,
            'name' => $property->name,
            'deleted_at' => now()->toIso8601String(),
        ];

        AccountActivityLog::query()->create([
            'account_id' => $property->author_id,
            'action' => 'delete_property',
            'reference_name' => $property->name,
        ]);

        $property->delete();

        event(new PropertyDeleted($propertyData));

        return $this
            ->httpResponse()
            ->setMessage(trans('core/base::notices.delete_success_message'))
            ->toApiResponse();
    }

    /**
     * Renew a property (extend expiry, consume 1 credit)
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function renew(int|string $id, Request $request)
    {
        $property = $this->ownedQuery($request)->findOrFail($id);

        /** @var Account $account */
        $account = $request->user();

        if (RealEstateHelper::isEnabledCreditsSystem() && $account->credits < 1) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(402)
                ->setMessage(trans('plugins/real-estate::account-property.not_enough_credit_renew'))
                ->toApiResponse();
        }

        $expireDate = $property->expire_date;
        if (! $expireDate || $expireDate->isPast()) {
            $expireDate = Carbon::now();
        }

        try {
            DB::transaction(function () use ($property, $account, $expireDate): void {
                $property->expire_date = RealEstateHelper::calculatePropertyExpireDate($expireDate);
                $property->save();

                if (RealEstateHelper::isEnabledCreditsSystem()) {
                    $account->credits--;
                    $account->save();
                }

                AccountActivityLog::query()->create([
                    'account_id' => $account->getKey(),
                    'action' => 'renew_property',
                    'reference_name' => $property->name,
                ]);
            });
        } catch (Throwable $exception) {
            return $this->httpResponse()->setError()->setMessage($exception->getMessage())->toApiResponse();
        }

        return $this
            ->httpResponse()
            ->setData(new AccountPropertyResource($this->loadDetail($property->refresh())))
            ->setMessage(trans('plugins/real-estate::account-property.renew_success'))
            ->toApiResponse();
    }
}
