<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Supports\RepositoryHelper;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Resources\AccountResource;
use Botble\RealEstate\Http\Resources\ListAccountResource;
use Botble\RealEstate\Http\Resources\ListProjectResource;
use Botble\RealEstate\Http\Resources\ListPropertyResource;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Repositories\Interfaces\AccountInterface;
use Illuminate\Http\Request;

class AccountController extends BaseController
{
    public function __construct(protected AccountInterface $accountRepository)
    {
    }

    /**
     * List agents/accounts
     *
      Construction
     * @queryParam page                 Current page of the collection. Default: 1
     * @queryParam per_page             Maximum number of items to be returned in result set. Default: 10
     * @queryParam search               Limit results to those matching a string.
     * @queryParam is_featured          Filter by featured agents (1 or 0).
     * @queryParam order                Order sort attribute ascending or descending. Default: desc. One of: asc, desc
     * @queryParam order_by             Sort collection by object attribute. Default: created_at. One of: created_at, updated_at, first_name, last_name
     */
    public function index(Request $request)
    {
        $conditions = [
            'is_public_profile' => true,
        ];

        if ($request->has('is_featured')) {
            $conditions['is_featured'] = (bool) $request->input('is_featured');
        }

        $data = $this->accountRepository->advancedGet([
            'condition' => $conditions,
            'order_by' => [
                $request->input('order_by', 'created_at') => $request->input('order', 'desc'),
            ],
            'paginate' => [
                'per_page' => min($request->integer('per_page', 10), 100),
                'current_paged' => $request->integer('page', 1),
            ],
            'with' => ['avatar'],
            'withCount' => [
                'properties' => function ($query) {
                    return RepositoryHelper::applyBeforeExecuteQuery($query, $query->getModel());
                },
                'projects' => function ($query) {
                    return RepositoryHelper::applyBeforeExecuteQuery($query, $query->getModel());
                },
            ],
        ]);

        return $this
            ->httpResponse()
            ->setData(ListAccountResource::collection($data))
            ->toApiResponse();
    }

    /**
     * Get account profile
     *
      Construction
     * @authenticated
     */
    public function profile(Request $request)
    {
        $account = $request->user();

        if (! $account instanceof Account) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(401)
                ->setMessage('Unauthorized');
        }

        return $this
            ->httpResponse()
            ->setData(new AccountResource($account))
            ->toApiResponse();
    }

    /**
     * Get account by ID
     *
      Construction
     * @urlParam id integer required The ID of the account.
     */
    public function show(int $id)
    {
        $account = Account::query()
            ->where([
                'id' => $id,
                'is_public_profile' => true,
            ])
            ->with(['avatar'])
            ->withCount([
                'properties' => function ($query) {
                    return RepositoryHelper::applyBeforeExecuteQuery($query, $query->getModel());
                },
                'projects' => function ($query) {
                    return RepositoryHelper::applyBeforeExecuteQuery($query, $query->getModel());
                },
            ])
            ->first();

        if (! $account) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(404)
                ->setMessage('Account not found');
        }

        return $this
            ->httpResponse()
            ->setData(new AccountResource($account))
            ->toApiResponse();
    }

    /**
     * Get properties of an account
     *
      Construction
     * @urlParam id integer required The ID of the account.
     * @queryParam page                 Current page of the collection. Default: 1
     * @queryParam per_page             Maximum number of items to be returned in result set. Default: 10
     */
    public function getProperties(int $id, Request $request)
    {
        $account = Account::query()
            ->where([
                'id' => $id,
                'is_public_profile' => true,
            ])
            ->first();

        if (! $account) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(404)
                ->setMessage('Account not found');
        }

        $perPage = $request->integer('per_page', 10);
        $perPage = min($perPage, 100);

        // Canonical visibility filter (moderation approved + not a hidden status). The previous
        // `status = 'published'` matched no property — 'published' is not a PropertyStatusEnum
        // value — so this endpoint always returned empty. Eager-load via the shared helper (N+1).
        $properties = $account->properties()
            ->where(RealEstateHelper::getPropertyDisplayQueryConditions())
            ->with(RealEstateHelper::getPropertyRelationsQuery())
            ->paginate($perPage);

        return $this
            ->httpResponse()
            ->setData(ListPropertyResource::collection($properties))
            ->toApiResponse();
    }

    /**
     * Get projects of an account
     *
      Construction
     * @urlParam id integer required The ID of the account.
     * @queryParam page                 Current page of the collection. Default: 1
     * @queryParam per_page             Maximum number of items to be returned in result set. Default: 10
     */
    public function getProjects(int $id, Request $request)
    {
        $account = Account::query()
            ->where([
                'id' => $id,
                'is_public_profile' => true,
            ])
            ->first();

        if (! $account) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(404)
                ->setMessage('Account not found');
        }

        $perPage = $request->integer('per_page', 10);
        $perPage = min($perPage, 100);

        // Same fix as getProperties: 'published' is not a ProjectStatusEnum value, so the old
        // filter returned empty. Use the canonical project display conditions + relation helper.
        $projects = $account->projects()
            ->where(RealEstateHelper::getProjectDisplayQueryConditions())
            ->with(RealEstateHelper::getProjectRelationsQuery())
            ->paginate($perPage);

        return $this
            ->httpResponse()
            ->setData(ListProjectResource::collection($projects))
            ->toApiResponse();
    }

    /**
     * Create account (Admin)
     */
    public function store(Request $request)
    {
        $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:re_accounts,email'],
            'password' => ['required', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $account = new Account();
        $account->fill($request->except(['password']));
        $account->password = bcrypt($request->input('password'));
        $account->confirmed_at = now();
        $account->approved_at = now();
        $account->save();

        return $this
            ->httpResponse()
            ->setData(new AccountResource($account))
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.account_created_success'))
            ->setCode(201);
    }

    /**
     * Update account (Admin)
     */
    public function update(Request $request, int $id)
    {
        $account = Account::query()->findOrFail($id);

        $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:re_accounts,email,' . $account->id],
        ]);

        $account->fill($request->except(['password']));
        if ($request->filled('password')) {
            $account->password = bcrypt($request->input('password'));
        }
        $account->save();

        return $this
            ->httpResponse()
            ->setData(new AccountResource($account))
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.account_updated_success'));
    }

    /**
     * Delete account (Admin)
     */
    public function destroy(int $id)
    {
        $account = Account::query()->findOrFail($id);
        $account->delete();

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.account_deleted_success'));
    }

    /**
     * Add/deduct credits for account
     */
    public function addCredits(Request $request, int $id)
    {
        $account = Account::query()->findOrFail($id);

        $request->validate([
            'credits' => ['required', 'numeric', 'min:1'],
            'type' => ['required', 'string', 'in:add,remove'],
            'description' => ['nullable', 'string'],
        ]);

        $credits = (float) $request->input('credits');
        if ($request->input('type') === 'add') {
            $account->credits += $credits;
        } else {
            $account->credits = max(0, $account->credits - $credits);
        }
        $account->save();

        \Botble\RealEstate\Models\Transaction::query()->create([
            'user_id' => auth()->id() ?: 1,
            'account_id' => $account->id,
            'credits' => $credits,
            'type' => $request->input('type'),
            'description' => $request->input('description', trans('plugins/real-estate::real-estate.api_messages.credit_updated_by_admin')),
        ]);

        return $this
            ->httpResponse()
            ->setData(new AccountResource($account))
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.credit_updated_success'));
    }

    /**
     * Verify email
     */
    public function verifyEmail(int $id)
    {
        $account = Account::query()->findOrFail($id);
        $account->confirmed_at = now();
        $account->save();

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.account_email_verified_success'));
    }

    /**
     * Verify account
     */
    public function verify(int $id)
    {
        $account = Account::query()->findOrFail($id);
        $account->approved_at = now();
        $account->save();

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.account_verified_success'));
    }

    /**
     * Unverify account
     */
    public function unverify(int $id)
    {
        $account = Account::query()->findOrFail($id);
        $account->approved_at = null;
        $account->save();

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.account_unverified_success'));
    }
}
