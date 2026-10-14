<?php

namespace Botble\RealEstate\Http\Controllers\Fronts;

use Botble\Base\Facades\Assets;
use Botble\Base\Facades\EmailHandler;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Language\Facades\Language;
use Botble\LanguageAdvanced\Supports\LanguageAdvancedManager;
use Botble\Media\Chunks\Exceptions\UploadMissingFileException;
use Botble\Media\Chunks\Handler\DropZoneUploadHandler;
use Botble\Media\Chunks\Receiver\FileReceiver;
use Botble\Media\Facades\RvMedia;
use Botble\Media\Models\MediaFile;
use Botble\Optimize\Facades\OptimizerHelper;
use Botble\Payment\Enums\PaymentStatusEnum;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Forms\AccountForm;
use Botble\RealEstate\Forms\Fronts\ChangePasswordForm;
use Botble\RealEstate\Forms\Fronts\ProfileForm;
use Botble\RealEstate\Http\Requests\AvatarRequest;
use Botble\RealEstate\Http\Requests\SettingRequest;
use Botble\RealEstate\Http\Requests\UpdatePasswordRequest;
use Botble\RealEstate\Http\Resources\AccountResource;
use Botble\RealEstate\Http\Resources\ActivityLogResource;
use Botble\RealEstate\Http\Resources\PackageResource;
use Botble\RealEstate\Http\Resources\TransactionResource;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\AccountActivityLog;
use Botble\RealEstate\Models\Package;
use Botble\RealEstate\Models\Transaction;
use Botble\RealEstate\Services\CouponService;
use Botble\RealEstate\Services\PackageCreditService;
use Botble\RealEstate\Services\PackagePaymentFeeService;
use Botble\Theme\Facades\Theme;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class PublicAccountController extends BaseController
{
    protected const PAYMENT_CREDITED = 'credited';

    protected const PAYMENT_PENDING = 'pending';

    protected const PAYMENT_REJECTED = 'rejected';

    public function __construct()
    {
        OptimizerHelper::disable();
    }

    public function getDashboard()
    {
        $user = auth('account')->user();

        $this->pageTitle($user->name);

        Theme::addBodyAttributes(['id' => 'page-account-dashboard']);

        Assets::usingVueJS()
            ->addScriptsDirectly('vendor/core/plugins/real-estate/js/components.js');

        return view('plugins/real-estate::themes.dashboard.index', compact('user'));
    }

    public function getSettings()
    {
        $this->pageTitle(trans('plugins/real-estate::account.account_settings'));

        Theme::addBodyAttributes(['id' => 'page-account-settings']);

        $user = auth('account')->user();

        Assets::addScriptsDirectly('vendor/core/plugins/location/js/location.js');

        $profileForm = ProfileForm::createFromModel($user)
            ->renderForm();

        $changePasswordForm = ChangePasswordForm::create()
            ->renderForm();

        return view(
            $this->getViewFileName('dashboard.settings.index'),
            compact('user', 'profileForm', 'changePasswordForm')
        );
    }

    protected function getViewFileName(string $view): string
    {
        if (view()->exists($themeView = Theme::getThemeNamespace('views.real-estate.' . $view))) {
            return $themeView;
        }

        return 'plugins/real-estate::themes.' . $view;
    }

    public function postSettings(SettingRequest $request)
    {
        /**
         * @var Account $account
         */
        $account = auth('account')->user();

        $form = ProfileForm::createFromModel($account)->setRequest($request);

        $form
            ->saving(function (AccountForm $form) use ($request): void {
                $account = $form->getModel();

                // Whitelist: Account::$fillable also holds admin-only flags (is_featured, is_verified,
                // blocked_at, referral_code...) that the front-end profile must never set.
                $account->fill($request->only([
                    'first_name',
                    'last_name',
                    'username',
                    'phone',
                    'whatsapp',
                    'description',
                    'gender',
                    'company',
                    'country_id',
                    'state_id',
                    'city_id',
                    'is_public_profile',
                    'hide_phone',
                    'hide_email',
                ]));

                $account->dob = Carbon::parse($request->input('dob'))->toDateString();
                $account->save();

                do_action('update_account_settings', $account);

                AccountActivityLog::query()->create(['action' => 'update_setting']);
            });

        return $this
            ->httpResponse()
            ->setNextUrl(route('public.account.settings'))
            ->setMessage(trans('plugins/real-estate::account.update_profile_success'));
    }

    public function getPackages()
    {
        abort_unless(RealEstateHelper::isEnabledCreditsSystem(), 404);

        $this->pageTitle(trans('plugins/real-estate::account.packages'));

        Assets::addScriptsDirectly('vendor/core/plugins/real-estate/js/components.js');

        Assets::usingVueJS();

        return view($this->getViewFileName('dashboard.settings.package'));
    }

    public function getTransactions()
    {
        abort_unless(RealEstateHelper::isEnabledCreditsSystem(), 404);

        $this->pageTitle(trans('plugins/real-estate::account.transactions'));

        Assets::addScriptsDirectly('vendor/core/plugins/real-estate/js/components.js');

        Assets::usingVueJS();

        return view($this->getViewFileName('dashboard.settings.transactions'));
    }

    public function ajaxGetPackages()
    {
        abort_unless(RealEstateHelper::isEnabledCreditsSystem(), 404);

        $account = Account::query()->with(['packages'])->findOrFail(auth('account')->id());

        $packages = Package::query()
            ->wherePublished()
            ->get();

        if (is_plugin_active('language') && is_plugin_active('language-advanced')) {
            Language::setCurrentAdminLocale(App::getLocale());
            LanguageAdvancedManager::initModelRelations();

            $packages->load('translations');
        }

        $packages = $packages->filter(function ($package) use ($account) {
            return empty($package->account_limit)
                || $account->packages->where('id', $package->id)->count() < $package->account_limit;
        });

        return $this
            ->httpResponse()
            ->setData([
                'packages' => PackageResource::collection($packages),
                'account' => new AccountResource($account),
            ]);
    }

    public function ajaxSubscribePackage(Request $request)
    {
        abort_unless(RealEstateHelper::isEnabledCreditsSystem(), 404);

        /**
         * @var Package $package
         */
        $package = Package::query()->findOrFail($request->input('id'));

        /**
         * @var Account $account
         */
        $account = Account::query()->findOrFail(auth('account')->id());

        abort_if($package->account_limit
        && $account->packages()->where('package_id', $package->getKey())->count() >= $package->account_limit, 403);

        session(['subscribed_packaged_id' => $package->id]);

        if ((float) $package->price) {
            return $this
                ->httpResponse()
                ->setData(['next_page' => route('public.account.package.subscribe', $package->id)]);
        }

        if ($this->savePayment($package, null, true) !== self::PAYMENT_CREDITED) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(403)
                ->setMessage(trans('plugins/real-estate::package.account_limit_reached'));
        }

        return $this
            ->httpResponse()
            ->setData(new AccountResource($account->refresh()))
            ->setMessage(trans('plugins/real-estate::package.add_credit_success'));
    }

    /**
     * Settle a package purchase for the signed-in account.
     *
     * The callback URL (package id + charge_id) is user-controlled, so the payment itself must
     * prove it was made by this account for this package. Crediting goes through
     * PackageCreditService, which redeems each charge once across every path (callback replay,
     * webhook, admin completion) and enforces the free-package purchase limit under a lock.
     *
     * @return string one of the self::PAYMENT_* constants
     */
    protected function savePayment(Package $package, ?string $chargeId, bool $force = false): string
    {
        abort_unless(RealEstateHelper::isEnabledCreditsSystem(), 404);

        $payment = null;

        if ($chargeId && is_plugin_active('payment')) {
            $paymentModel = 'Botble\\Payment\\Models\\Payment';
            $payment = $paymentModel::query()
                ->where('charge_id', $chargeId)
                ->first();
        }

        if (! $payment && ! $force) {
            return self::PAYMENT_REJECTED;
        }

        /**
         * @var Account $account
         */
        $account = auth('account')->user();

        if ($payment) {
            if ($payment->customer_id != $account->getKey()
                || ($payment->customer_type && $payment->customer_type !== Account::class)
                || $payment->order_id != $package->getKey()
            ) {
                return self::PAYMENT_REJECTED;
            }

            if ($payment->status != PaymentStatusEnum::COMPLETED) {
                // COD / bank transfer / async gateways: credited later by the admin or webhook.
                return $payment->status == PaymentStatusEnum::PENDING
                    ? self::PAYMENT_PENDING
                    : self::PAYMENT_REJECTED;
            }
        }

        $packageCreditService = app(PackageCreditService::class);

        if (! $packageCreditService->grant($account, $package, $payment)) {
            // Paid: already redeemed (webhook or an earlier callback) - the buyer got the credits.
            // Free: the account reached the package's purchase limit.
            return $payment ? self::PAYMENT_CREDITED : self::PAYMENT_REJECTED;
        }

        $emailHandler = EmailHandler::setModule(REAL_ESTATE_MODULE_SCREEN_NAME)
            ->setVariableValues([
                'account_name' => $account->name,
                'account_email' => $account->email,
                'package_name' => $package->name,
                'package_price' => $package->price,
                'package_percent_discount' => $package->percent_save,
                'package_number_of_listings' => $package->number_of_listings,
                'package_price_per_credit' => $package->price ? $package->price / ($package->number_of_listings ?: 1) : 0,
            ]);

        if (! $package->price) {
            $emailHandler->sendUsingTemplate('free-credit-claimed');
        } else {
            $emailHandler->sendUsingTemplate('payment-received');
        }

        $emailHandler->sendUsingTemplate('payment-receipt', $account->email);

        return self::PAYMENT_CREDITED;
    }

    public function getSubscribePackage(int|string $id, CouponService $service)
    {
        abort_unless(RealEstateHelper::isEnabledCreditsSystem() && is_plugin_active('payment'), 404);

        Assets::addScripts('form-validation');

        $package = Package::query()->findOrFail($id);

        Session::put('cart_total', $package->price);

        $this->pageTitle(trans('plugins/real-estate::package.subscribe_package', ['name' => $package->name]));

        // The payment method list quotes each method's fee off this filter. Without it the amount
        // defaults to 0, which is why a percentage surcharge always rendered as nothing.
        add_filter('payment_order_total_amount', fn () => $service->getAmountAfterDiscount(
            Session::get('coupon_discount_amount', 0),
            $package->price
        ), 120);

        if (defined('PAYMENT_FILTER_AFTER_PAYMENT_METHOD')) {
            add_filter(PAYMENT_FILTER_AFTER_PAYMENT_METHOD, function () use ($service, $package) {
                $totalAmount = $service->getAmountAfterDiscount(
                    Session::get('coupon_discount_amount', 0),
                    $package->price
                );

                $paymentFee = app(PackagePaymentFeeService::class)->calculate($totalAmount);

                return view(
                    'plugins/real-estate::coupons.partials.form',
                    compact('package', 'totalAmount', 'paymentFee')
                );
            });
        }

        return view('plugins/real-estate::account.checkout', compact('package'));
    }

    public function getPackageSubscribeCallback($packageId, Request $request)
    {
        abort_unless(RealEstateHelper::isEnabledCreditsSystem() && is_plugin_active('payment'), 404);

        /**
         * @var Package $package
         */
        $package = Package::query()->findOrFail($packageId);

        if (is_plugin_active('paypal') && $request->input('type') == PAYPAL_PAYMENT_METHOD_NAME) {
            // The PayPal order was created for the package held in session (server-side price).
            // The return URL is user-editable, so it must point at that same package.
            if ((string) $package->getKey() !== (string) session('subscribed_packaged_id')) {
                return $this
                    ->httpResponse()
                    ->setError()
                    ->setNextUrl(route('public.account.packages'))
                    ->setMessage(trans('plugins/real-estate::account.payment_failed'));
            }

            $payPalService = app('Botble\\PayPal\\Services\\Gateways\\PayPalPaymentService');

            $paymentStatus = $payPalService->getPaymentStatus($request);

            if ($paymentStatus) {
                $chargeId = session('paypal_payment_id');

                // Record the payment entirely from server-side values: the package/account bound
                // to this session and the amount the PayPal order was created for at checkout.
                // Read before afterMakePayment(), whose processed hook clears the checkout session.
                $payPalService->afterMakePayment([
                    'amount' => Session::get('package_payment_amount', $package->price),
                    'currency' => Session::get('package_payment_currency', strtoupper(get_application_currency()->title)),
                    'order_id' => [$package->getKey()],
                    'customer_id' => auth('account')->id(),
                    'customer_type' => Account::class,
                ]);

                return $this->subscribeCallbackResponse($this->savePayment($package, $chargeId));
            }

            return $this
                ->httpResponse()
                ->setError()
                ->setNextUrl(route('public.account.packages'))
                ->setMessage($payPalService->getErrorMessage());
        }

        $result = $this->savePayment($package, $request->input('charge_id'));

        // A gateway reporting failure wins over a stale completed charge.
        if ($request->has('success') && ! $request->input('success')) {
            $result = self::PAYMENT_REJECTED;
        }

        return $this->subscribeCallbackResponse($result);
    }

    protected function subscribeCallbackResponse(string $result)
    {
        $response = $this
            ->httpResponse()
            ->setNextUrl(route('public.account.packages'));

        return match ($result) {
            self::PAYMENT_CREDITED => $response
                ->setMessage(session()->get('success_msg') ?: trans('plugins/real-estate::package.add_credit_success')),
            self::PAYMENT_PENDING => $response
                ->setMessage(trans('plugins/payment::payment.payment_pending')),
            default => $response
                ->setError()
                ->setMessage(trans('plugins/real-estate::account.payment_failed')),
        };
    }

    public function postSecurity(UpdatePasswordRequest $request)
    {
        $request->user('account')->update([
            'password' => $request->input('password'),
        ]);

        AccountActivityLog::query()->create(['action' => 'update_security']);

        return $this
            ->httpResponse()
            ->setNextUrl(route('public.account.settings'))
            ->setMessage(trans('plugins/real-estate::dashboard.password_update_success'));
    }

    public function postAvatar(AvatarRequest $request)
    {
        try {
            $account = auth('account')->user();

            $result = RvMedia::uploadFromBlob($request->file('avatar_file'), folderSlug: auth('account')->user()->upload_folder);

            if ($result['error']) {
                return $this
                    ->httpResponse()
                    ->setError()
                    ->setMessage($result['message']);
            }

            $file = $result['data'];

            $avatar = MediaFile::query()->find($account->avatar_id);

            $avatar?->forceDelete();

            $account->avatar_id = $file->id;

            $account->save();

            AccountActivityLog::query()->create([
                'action' => 'changed_avatar',
            ]);

            return $this
                ->httpResponse()
                ->setMessage(trans('plugins/real-estate::dashboard.update_avatar_success'))
                ->setData(['url' => Storage::url($file->url)]);
        } catch (Exception $ex) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage($ex->getMessage());
        }
    }

    public function getActivityLogs()
    {
        $activities = AccountActivityLog::query()
            ->where('account_id', auth('account')->id())
            ->latest()
            ->paginate();

        Assets::addScriptsDirectly('vendor/core/plugins/real-estate/js/components.js');

        Assets::usingVueJS();

        return $this
            ->httpResponse()
            ->setData(ActivityLogResource::collection($activities))->toApiResponse();
    }

    public function postUpload(Request $request)
    {
        if (setting('media_chunk_enabled') != '1') {
            $validator = Validator::make($request->all(), [
                'file.0' => ['required', 'image', 'mimes:jpg,jpeg,png,webp'],
            ]);

            if ($validator->fails()) {
                return $this
                    ->httpResponse()
                    ->setError()
                    ->setMessage($validator->getMessageBag()->first());
            }

            $result = RvMedia::handleUpload(Arr::first($request->file('file')), 0, auth('account')->user()->upload_folder);

            if ($result['error']) {
                return $this
                    ->httpResponse()
                    ->setError()
                    ->setMessage($result['message']);
            }

            return $this
                ->httpResponse()
                ->setData($result['data']);
        }

        try {
            // Create the file receiver
            $receiver = new FileReceiver('file', $request, DropZoneUploadHandler::class);
            // Check if the upload is success, throw exception or return response you need
            if ($receiver->isUploaded() === false) {
                throw new UploadMissingFileException();
            }
            // Receive the file
            $save = $receiver->receive();
            // Check if the upload has finished (in chunk mode it will send smaller files)
            if ($save->isFinished()) {
                $result = RvMedia::handleUpload($save->getFile(), 0, auth('account')->user()->upload_folder);

                if (! $result['error']) {
                    return $this
                        ->httpResponse()
                        ->setData($result['data']);
                }

                return $this
                    ->httpResponse()
                    ->setError()->setMessage($result['message']);
            }
            // We are in chunk mode, lets send the current progress
            $handler = $save->handler();

            return response()->json([
                'done' => $handler->getPercentageDone(),
                'status' => true,
            ]);
        } catch (Exception $exception) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage($exception->getMessage());
        }
    }

    public function postUploadFromEditor(Request $request)
    {
        return RvMedia::uploadFromEditor($request, 0, auth('account')->user()->upload_folder);
    }

    public function ajaxGetTransactions()
    {
        abort_unless(RealEstateHelper::isEnabledCreditsSystem(), 404);

        $transactions = Transaction::query()
            ->where('account_id', auth('account')->id())
            ->latest()
            ->with(['payment', 'user'])
            ->paginate();

        return $this
            ->httpResponse()
            ->setData(TransactionResource::collection($transactions))->toApiResponse();
    }

    public function getPendingApproval()
    {
        $this->pageTitle(trans('plugins/real-estate::account.pending_approval.title'));

        return view($this->getViewFileName('dashboard.pending-approval'));
    }
}
