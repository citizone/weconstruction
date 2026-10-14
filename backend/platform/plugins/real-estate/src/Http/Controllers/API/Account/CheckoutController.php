<?php

namespace Botble\RealEstate\Http\Controllers\API\Account;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * WebView entry point for PAID package checkout.
 *
 * Registered inside the `web` middleware group ON PURPOSE — Laravel starts a session and
 * returns a cookie on this response, so the gateway redirect, any 3-D Secure hop and the
 * callback all run in one browser context that HAS a session (PayPal stores
 * paypal_payment_id there). It authenticates the agent from the Sanctum token supplied as a
 * query param, logs them into the `account` session guard, then redirects into the untouched
 * web subscribe flow — no payment/credit logic is forked here.
 */
class CheckoutController extends BaseController
{
    /**
     * Open hosted-gateway checkout for a package (WebView)
     *
     * @group Real Estate - Agent Portal
     */
    public function process(int|string $id, Request $request)
    {
        abort_unless(RealEstateHelper::isEnabledCreditsSystem() && is_plugin_active('payment'), 404);

        $accessToken = PersonalAccessToken::findToken((string) $request->query('token'));

        abort_unless($accessToken && ($account = $accessToken->tokenable) instanceof Account, 401);

        /** @var Package $package */
        $package = Package::query()->findOrFail($id);

        abort_if(
            $package->account_limit
            && $account->packages()->where('package_id', $package->getKey())->count() >= $package->account_limit,
            403
        );

        Auth::guard('account')->login($account);

        session(['subscribed_packaged_id' => $package->getKey()]);

        return redirect()->route('public.account.package.subscribe', $package->getKey());
    }
}
