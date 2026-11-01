<?php

namespace Botble\RealEstate\Http\Controllers\API\Account;

use Botble\Base\Facades\EmailHandler;
use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Resources\AccountResource;
use Botble\RealEstate\Http\Resources\PackageResource;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\Package;
use Botble\RealEstate\Services\PackageCreditService;
use Illuminate\Http\Request;

/**
 * Credit packages for the agent portal.
 *
 * Mirrors PublicAccountController@ajaxGetPackages / ajaxSubscribePackage. FREE packages
 * settle instantly here (same effect as the web savePayment(force) path); PAID packages
 * return a WebView checkout_url that drives the untouched web payment flow
 * (Account\CheckoutController@process → getSubscribePackage → getPackageSubscribeCallback).
 */
class PackageController extends BaseController
{
    /**
     * List available packages
     *
     Agent Portal
     * @authenticated
     */
    public function index(Request $request)
    {
        abort_unless(RealEstateHelper::isEnabledCreditsSystem(), 404);

        /** @var Account|null $account */
        $account = $request->user()?->loadMissing('packages');

        $packages = Package::query()
            ->wherePublished()
            ->get()
            ->filter(fn (Package $package) => ! $account || empty($package->account_limit)
                || $account->packages->where('id', $package->id)->count() < $package->account_limit)
            ->values();

        return $this
            ->httpResponse()
            ->setData(PackageResource::collection($packages))
            ->toApiResponse();
    }

    /**
     * Subscribe to a package
     *
     Agent Portal
     * @authenticated
     */
    public function subscribe(int|string $id, Request $request)
    {
        abort_unless(RealEstateHelper::isEnabledCreditsSystem(), 404);

        /** @var Package $package */
        $package = Package::query()->findOrFail($id);

        /** @var Account $account */
        $account = $request->user();

        if ($package->account_limit
            && $account->packages()->where('package_id', $package->getKey())->count() >= $package->account_limit) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(403)
                ->setMessage(trans('plugins/real-estate::package.add_credit_alert'))
                ->toApiResponse();
        }

        if ((float) $package->price) {
            abort_unless(is_plugin_active('payment'), 404);

            return $this
                ->httpResponse()
                ->setData([
                    'checkout_url' => url('api/v1/checkout/package/' . $package->getKey()),
                    'requires_payment' => true,
                ])
                ->setMessage(trans('plugins/real-estate::package.subscribe_package', ['name' => $package->name]))
                ->toApiResponse();
        }

        if (! $this->grantCredits($account, $package)) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(403)
                ->setMessage(trans('plugins/real-estate::package.account_limit_reached'))
                ->toApiResponse();
        }

        return $this
            ->httpResponse()
            ->setData([
                'account' => new AccountResource($account->refresh()),
                'requires_payment' => false,
            ])
            ->setMessage(trans('plugins/real-estate::package.add_credit_success'))
            ->toApiResponse();
    }

    /**
     * Grant a FREE package's credits immediately.
     *
     * Same effect as PublicAccountController::savePayment($package, null, force: true) but
     * scoped to the Sanctum account (there is no `account` session guard here). Paid packages
     * never reach this — they settle through the web savePayment path.
     *
     * Returns false when a concurrent request already used up the package's purchase limit;
     * PackageCreditService re-checks it under a row lock.
     */
    protected function grantCredits(Account $account, Package $package): bool
    {
        if (! app(PackageCreditService::class)->grant($account, $package)) {
            return false;
        }

        EmailHandler::setModule(REAL_ESTATE_MODULE_SCREEN_NAME)
            ->setVariableValues([
                'account_name' => $account->name,
                'account_email' => $account->email,
                'package_name' => $package->name,
                'package_price' => $package->price,
                'package_percent_discount' => $package->percent_save,
                'package_number_of_listings' => $package->number_of_listings,
                'package_price_per_credit' => 0,
            ])
            ->sendUsingTemplate('free-credit-claimed');

        return true;
    }

    /**
     * Get single package detail
     */
    public function show(int|string $id)
    {
        $package = Package::query()->findOrFail($id);

        return $this
            ->httpResponse()
            ->setData(new PackageResource($package))
            ->toApiResponse();
    }

    /**
     * Create package (Management)
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'number_of_listings' => ['required', 'integer', 'min:1'],
        ]);

        $package = new Package();
        $package->fill($request->all());
        $package->save();

        return $this
            ->httpResponse()
            ->setData(new PackageResource($package))
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.package_created_success'))
            ->setCode(201);
    }

    /**
     * Update package (Management)
     */
    public function update(Request $request, int|string $id)
    {
        $package = Package::query()->findOrFail($id);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'number_of_listings' => ['required', 'integer', 'min:1'],
        ]);

        $package->fill($request->all());
        $package->save();

        return $this
            ->httpResponse()
            ->setData(new PackageResource($package))
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.package_updated_success'));
    }

    /**
     * Delete package
     */
    public function destroy(int|string $id)
    {
        $package = Package::query()->findOrFail($id);
        $package->delete();

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::real-estate.api_messages.package_deleted_success'));
    }
}
