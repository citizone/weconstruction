<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Enums\ReviewStatusEnum;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Requests\ReviewRequest;
use Botble\RealEstate\Http\Resources\ReviewResource;
use Botble\RealEstate\Models\Property;
use Botble\RealEstate\Models\Review;
use Botble\RealEstate\Repositories\Interfaces\ReviewInterface;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Reviews on properties.
 *
 * Mirrors the canonical web write/read path (Fronts\ReviewController): reviews live on
 * `re_reviews` keyed by `account_id` + `content` + `star`, and are displayed once `status` is
 * `approved` (the column default). The previous version of this controller wrote `author_id`/
 * `author_type`/`comment` and filtered `status = 'published'` — none of which exist on the table,
 * so every write 500'd and every read returned empty.
 */
class ReviewController extends BaseController
{
    public function __construct(protected ReviewInterface $reviewRepository)
    {
    }

    /**
     * List reviews for a property
     *
     * @group Real Estate
     * @urlParam property_id integer required The ID of the property.
     * @queryParam page                 Current page of the collection. Default: 1
     * @queryParam per_page             Maximum number of items to be returned in result set. Default: 10
     * @queryParam order                Order sort attribute ascending or descending. Default: desc. One of: asc, desc
     * @queryParam order_by             Sort collection by object attribute. Default: created_at. One of: created_at, updated_at, star
     */
    public function index(int|string $property_id, Request $request)
    {
        $property = $this->findVisibleProperty($property_id);
        if (! $property) {
            return $this->propertyNotFound();
        }

        $data = $this->reviewRepository->advancedGet([
            'condition' => [
                'reviewable_id' => $property->id,
                'reviewable_type' => Property::class,
                'status' => ReviewStatusEnum::APPROVED,
            ],
            'order_by' => [
                $request->input('order_by', 'created_at') => $request->input('order', 'desc'),
            ],
            'paginate' => [
                'per_page' => min($request->integer('per_page', 10), 100),
                'current_paged' => $request->integer('page', 1),
            ],
            'with' => ['author'],
        ]);

        return $this
            ->httpResponse()
            ->setData(ReviewResource::collection($data))
            ->toApiResponse();
    }

    /**
     * Create a review for a property
     *
     * @group Real Estate
     * @authenticated
     * @urlParam property_id integer optional The ID of the property.
     * @bodyParam star integer required The rating (1-5). Example: 5
     * @bodyParam content string required The review content. Example: Great property!
     */
    public function store(ReviewRequest $request, int|string|null $property_id = null)
    {
        $propertyId = $property_id ?: $request->input('property_id');
        $property = $this->findVisibleProperty($propertyId);

        if (! $property) {
            return $this->propertyNotFound();
        }

        $account = $request->user();

        // Same eligibility rule as Account::canReview (one review per account per property),
        // but checked against the Sanctum-authenticated account directly. canReview() itself
        // reads the `account` SESSION guard, which is never authenticated on a stateless API
        // request, so it would reject every caller — do not use it here.
        $alreadyReviewed = $property->reviews()
            ->whereNot('status', ReviewStatusEnum::REJECTED)
            ->where('account_id', $account->getKey())
            ->exists();

        if ($alreadyReviewed) {
            throw ValidationException::withMessages([
                'content' => [trans('plugins/real-estate::review.already_submitted')],
            ]);
        }

        // account_id + content are the real columns; status defaults to `approved`.
        $review = $property->reviews()->create([
            'account_id' => $account->getKey(),
            'star' => $request->integer('star'),
            'content' => $request->input('content'),
        ]);

        // Reload so the DB-default `status` (approved) is present on the returned resource.
        $review->refresh();

        return $this
            ->httpResponse()
            ->setData(new ReviewResource($review->load('author')))
            ->setMessage(trans('plugins/real-estate::review.review_submitted'))
            ->toApiResponse();
    }

    /**
     * Get review by ID
     *
     * @group Real Estate
     * @urlParam id integer required The ID of the review.
     */
    public function show(int $id)
    {
        $review = Review::query()
            ->where(['id' => $id, 'status' => ReviewStatusEnum::APPROVED])
            ->with(['author'])
            ->first();

        if (! $review) {
            return $this->reviewNotFound();
        }

        return $this
            ->httpResponse()
            ->setData(new ReviewResource($review))
            ->toApiResponse();
    }

    /**
     * Update a review
     *
     * @group Real Estate
     * @authenticated
     * @urlParam id integer required The ID of the review.
     * @bodyParam star integer required The rating (1-5). Example: 5
     * @bodyParam content string required The review content. Example: Updated review!
     */
    public function update(int $id, ReviewRequest $request)
    {
        $review = $this->findOwnedReview($id, $request);

        if (! $review) {
            return $this->reviewNotFound(trans('plugins/real-estate::review.not_authorized_update') ?: 'Review not found');
        }

        $review->update([
            'star' => $request->integer('star'),
            'content' => $request->input('content'),
        ]);

        return $this
            ->httpResponse()
            ->setData(new ReviewResource($review->load('author')))
            ->setMessage(trans('plugins/real-estate::review.review_submitted'))
            ->toApiResponse();
    }

    /**
     * Delete a review
     *
     * @group Real Estate
     * @authenticated
     * @urlParam id integer required The ID of the review.
     */
    public function destroy(int $id, Request $request)
    {
        $review = $this->findOwnedReview($id, $request);

        if (! $review) {
            return $this->reviewNotFound();
        }

        $review->delete();

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::review.review_deleted'))
            ->toApiResponse();
    }

    protected function findVisibleProperty(int|string|null $propertyId): ?Property
    {
        if (! $propertyId) {
            return null;
        }

        if (is_numeric($propertyId)) {
            return Property::query()
                ->where('id', (int) $propertyId)
                ->where(RealEstateHelper::getPropertyDisplayQueryConditions())
                ->first();
        }

        $slug = \Botble\Slug\Facades\SlugHelper::getSlug($propertyId, \Botble\Slug\Facades\SlugHelper::getPrefix(Property::class));
        if (! $slug) {
            $slug = \Botble\Slug\Models\Slug::query()
                ->where('key', $propertyId)
                ->where('reference_type', Property::class)
                ->first();
        }

        if (! $slug) {
            return null;
        }

        return Property::query()
            ->where('id', $slug->reference_id)
            ->where(RealEstateHelper::getPropertyDisplayQueryConditions())
            ->first();
    }

    /**
     * Review owned by the authenticated account. Scoped by `account_id`; a review that exists
     * but belongs to someone else resolves to null → 404 (never 403), so ids can't be probed.
     */
    protected function findOwnedReview(int $id, Request $request): ?Review
    {
        return Review::query()
            ->where(['id' => $id, 'account_id' => $request->user()->getKey()])
            ->first();
    }

    protected function propertyNotFound()
    {
        return $this
            ->httpResponse()
            ->setError()
            ->setCode(404)
            ->setMessage(trans('plugins/real-estate::property.not_found') ?: 'Property not found')
            ->toApiResponse();
    }

    protected function reviewNotFound(?string $message = null)
    {
        return $this
            ->httpResponse()
            ->setError()
            ->setCode(404)
            ->setMessage($message ?: (trans('plugins/real-estate::review.not_found') ?: trans('plugins/real-estate::review.name') . ' not found'))
            ->toApiResponse();
    }

    /**
     * List all reviews in system (Management)
     *
     * @group Real Estate - Reviews
     */
    public function all(Request $request)
    {
        $perPage = min($request->integer('per_page', 10), 100);

        $reviews = Review::query()
            ->with(['author', 'reviewable'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('star'), fn ($q) => $q->where('star', $request->input('star')))
            ->latest('id')
            ->paginate($perPage);

        return $this
            ->httpResponse()
            ->setData(ReviewResource::collection($reviews))
            ->toApiResponse();
    }
}
