<?php

namespace Botble\RealEstate\Providers;

use Botble\Base\Facades\AdminHelper;
use Botble\Base\Facades\BaseHelper;
use Botble\Base\Facades\Form;
use Botble\Base\Facades\Html;
use Botble\Base\Facades\MetaBox;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Base\Supports\TwigCompiler;
use Botble\Dashboard\Supports\DashboardWidgetInstance;
use Botble\Language\Facades\Language;
use Botble\LanguageAdvanced\Supports\LanguageAdvancedManager;
use Botble\Location\Models\City;
use Botble\Location\Models\State;
use Botble\Media\Facades\RvMedia;
use Botble\Menu\Facades\Menu;
use Botble\Page\Models\Page;
use Botble\Payment\Supports\PaymentHelper;
use Botble\RealEstate\Enums\ConsultStatusEnum;
use Botble\RealEstate\Enums\InvoiceStatusEnum;
use Botble\RealEstate\Enums\ModerationStatusEnum;
use Botble\RealEstate\Events\PaymentCompleted;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\Category;
use Botble\RealEstate\Models\Consult;
use Botble\RealEstate\Models\Invoice;
use Botble\RealEstate\Models\Package;
use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Property;
use Botble\RealEstate\Services\CouponService;
use Botble\RealEstate\Services\PackageCreditService;
use Botble\RealEstate\Services\HandleFrontPages;
use Botble\RealEstate\Services\PackagePaymentFeeService;
use Botble\RealEstate\Supports\FrontendPermalink;
use Botble\RealEstate\Supports\InvoiceHelper;
use Botble\RealEstate\Supports\TwigExtension;
use Botble\RealEstate\Tables\PropertyTable;
use Botble\SeoHelper\Facades\SeoHelper;
use Botble\Setting\Facades\Setting;
use Botble\Slug\Models\Slug;
use Botble\Theme\Events\RenderingThemeOptionSettings;
use Botble\Theme\Facades\Theme;
use Botble\Theme\Facades\ThemeOption;
use Botble\Theme\Http\Requests\UpdateOptionsRequest;
use Botble\Theme\Supports\ThemeSupport;
use Botble\Theme\ThemeOption\Fields\NumberField;
use Botble\Theme\ThemeOption\Fields\SelectField;
use Botble\Theme\ThemeOption\Fields\TextareaField;
use Botble\Theme\ThemeOption\Fields\TextField;
use Botble\Theme\ThemeOption\ThemeOptionSection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class HookServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Public site is the Nuxt frontend (wecons.vn), CMS is
        // admin.wecons.vn: show real frontend permalinks in admin
        // (blog /tin-tuc, project /du-an, property /mau-nha-dep)
        // without changing stored slug keys/prefixes.
        add_filter('slug_permalink_prefix', function ($prefix, $model = null) {
            $mapped = FrontendPermalink::prefixFor(is_object($model) ? $model::class : null);

            return $mapped ?? $prefix;
        }, 20, 2);

        add_filter('slug_permalink_base_url', function ($baseUrl, $model = null, $displayPrefix = null) {
            if (! FrontendPermalink::isMapped(is_object($model) ? $model::class : null)) {
                return $baseUrl;
            }

            return FrontendPermalink::baseUrl() . '/' . trim((string) $displayPrefix, '/');
        }, 20, 3);

        add_filter('slug_filter_url', function ($url, $model = null) {
            return is_string($url) ? FrontendPermalink::rewrite($url, $model) : $url;
        }, 20, 2);

        $this->app->booted(function (): void {
            add_filter(BASE_FILTER_TOP_HEADER_LAYOUT, [$this, 'registerTopHeaderNotification'], 130);
            add_filter('core_layout_before_content', function ($html) {
                $routeName = Route::currentRouteName() ?? '';
                $uri = request()->route() ? request()->route()->uri() : request()->path();

                $isRealEstate = str_starts_with($routeName, 'property.')
                    || str_starts_with($routeName, 'project.')
                    || str_starts_with($routeName, 'property_')
                    || str_starts_with($routeName, 'facility.')
                    || str_starts_with($routeName, 'investor.')
                    || str_starts_with($routeName, 'consult.')
                    || str_starts_with($routeName, 'real-estate.')
                    || str_contains($uri, 'interior-design')
                    || str_contains($uri, 'real-estate');

                if (! $isRealEstate) {
                    return $html;
                }

                $style = <<<CSS
<style id="re-fullwidth-optimize">
    /* Toàn màn hình tràn viền tối ưu, giữ chừa padding nhẹ 16px */
    .page-wrapper .page-body.page-content > div[class*="container"] {
        max-width: 100% !important;
        width: 100% !important;
        padding-left: 20px !important;
        padding-right: 20px !important;
    }
    .page-header .container-xl,
    .page-header .container-fluid {
        max-width: 100% !important;
        width: 100% !important;
        padding-left: 20px !important;
        padding-right: 20px !important;
    }
    /* Chuyển layout cài đặt form 2 cột (title bên trái 3 col / nội dung 9 col) thành xếp tầng 12 col */
    .page-body.page-content .row.mb-5.d-block.d-md-flex {
        display: block !important;
    }
    .page-body.page-content .row.mb-5.d-block.d-md-flex > .col-12.col-md-3 {
        width: 100% !important;
        max-width: 100% !important;
        margin-bottom: 1rem !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        padding-bottom: 0.75rem !important;
    }
    .page-body.page-content .row.mb-5.d-block.d-md-flex > .col-12.col-md-9 {
        width: 100% !important;
        max-width: 100% !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
    /* Tối ưu bảng dữ liệu và card */
    .card {
        width: 100% !important;
        border-radius: 8px !important;
    }
</style>
CSS;
                return $html . $style;
            }, 999);
            add_filter(BASE_FILTER_APPEND_MENU_NAME, [$this, 'getUnReadCount'], 130, 2);
            add_filter(BASE_FILTER_MENU_ITEMS_COUNT, [$this, 'getMenuItemCount'], 130);

            if (
                is_plugin_active('language') &&
                is_plugin_active('language-advanced')
            ) {
                LanguageAdvancedManager::registerTranslationImportExport(
                    Property::class,
                    trans('plugins/real-estate::real-estate.property_translations'),
                    [
                        'import' => 'property-translations.import',
                        'export' => 'property-translations.export',
                    ]
                );

                LanguageAdvancedManager::registerTranslationImportExport(
                    Project::class,
                    trans('plugins/real-estate::real-estate.project_translations'),
                    [
                        'import' => 'project-translations.import',
                        'export' => 'project-translations.export',
                    ]
                );
            }

            if (is_plugin_active('language')) {
                add_filter('language_switcher_get_url', [$this, 'translateSwitcherUrl'], 10, 4);
            }

            add_filter('cms_twig_compiler', function (TwigCompiler $twigCompiler) {
                if (! array_key_exists(TwigExtension::class, $twigCompiler->getExtensions())) {
                    $twigCompiler->addExtension(new TwigExtension());
                }

                return $twigCompiler;
            }, 130);

            Menu::addMenuOptionModel(Category::class);

            if (defined('MENU_ACTION_SIDEBAR_OPTIONS')) {
                add_action(MENU_ACTION_SIDEBAR_OPTIONS, [$this, 'registerMenuOptions'], 13);
            }

            if (defined('PAYMENT_FILTER_PAYMENT_PARAMETERS')) {
                add_filter(PAYMENT_FILTER_PAYMENT_PARAMETERS, function ($html) {
                    if (! auth('account')->check()) {
                        return $html;
                    }

                    return $html . Form::hidden('customer_id', auth('account')->id())->toHtml() .
                        Form::hidden('customer_type', Account::class)->toHtml();
                }, 123);
            }

            if (defined('PAYMENT_ACTION_PAYMENT_PROCESSED')) {
                add_action(PAYMENT_ACTION_PAYMENT_PROCESSED, function ($data): void {
                    // Gateways rebuild this payload from their own fields, so only Stripe carries the
                    // fee through. Restore the value quoted at checkout for everyone else, otherwise
                    // storeLocalPayment() re-derives it from an amount that already includes it.
                    // Only when the session actually holds one: a webhook arrives without it, and
                    // forcing a 0 there would suppress storeLocalPayment's own fallback.
                    if (! Arr::has($data, 'payment_fee') && Session::has('package_payment_fee')) {
                        $data['payment_fee'] = (float) Session::get('package_payment_fee');
                    }

                    $payment = PaymentHelper::storeLocalPayment($data);

                    InvoiceHelper::store([
                        ...$data,
                        'discount_amount' => Session::get('coupon_discount_amount', 0),
                        'coupon_code' => Session::get('applied_coupon_code'),
                    ]);

                    if ($payment instanceof Model) {
                        MetaBox::saveMetaBoxData($payment, 'subscribed_packaged_id', session('subscribed_packaged_id'));
                    }

                    $this->app->make(CouponService::class)->forgotCouponSession();
                }, 123);

                add_action(BASE_ACTION_META_BOXES, function ($context, $payment): void {
                    if (get_class($payment) == 'Botble\\Payment\\Models\\Payment' && $context == 'advanced' && Route::currentRouteName() == 'payments.show') {
                        MetaBox::addMetaBox('additional_payment_data', trans('plugins/real-estate::settings.theme_options.package_information'), function () use ($payment) {
                            $subscribedPackageId = MetaBox::getMetaData($payment, 'subscribed_packaged_id', true);

                            $package = Package::query()->find($subscribedPackageId);

                            if (! $package) {
                                return null;
                            }

                            return view('plugins/real-estate::partials.payment-extras', compact('package'));
                        }, get_class($payment), $context);
                    }
                }, 128, 2);
            }

            if (defined('PAYMENT_FILTER_REDIRECT_URL')) {
                add_filter(PAYMENT_FILTER_REDIRECT_URL, function ($checkoutToken) {
                    $checkoutToken = $checkoutToken ?: session('subscribed_packaged_id');

                    if (! $checkoutToken) {
                        return route('public.index');
                    }

                    if (str_contains($checkoutToken, url(''))) {
                        return $checkoutToken;
                    }

                    return route('public.account.package.subscribe.callback', $checkoutToken);
                }, 123);
            }

            if (defined('PAYMENT_FILTER_CANCEL_URL')) {
                add_filter(PAYMENT_FILTER_CANCEL_URL, function ($checkoutToken) {
                    $checkoutToken = $checkoutToken ?: session('subscribed_packaged_id');

                    if (! $checkoutToken) {
                        return route('public.index');
                    }

                    if (str_contains($checkoutToken, url(''))) {
                        return $checkoutToken;
                    }

                    return route('public.account.package.subscribe', $checkoutToken) . '?' . http_build_query(['error' => true, 'error_type' => 'payment']);
                }, 123);
            }

            if (defined('ACTION_AFTER_UPDATE_PAYMENT')) {
                add_action(ACTION_AFTER_UPDATE_PAYMENT, function ($request, $payment): void {
                    $paymentStatusEnum = 'Botble\\Payment\\Enums\\PaymentStatusEnum';
                    $paymentMethodEnum = 'Botble\\Payment\\Enums\\PaymentMethodEnum';

                    if ($request->input('status') == $paymentStatusEnum::COMPLETED) {
                        PaymentCompleted::dispatch($payment);
                    }

                    if (in_array($payment->payment_channel, [$paymentMethodEnum::COD, $paymentMethodEnum::BANK_TRANSFER])
                        && $request->input('status') == $paymentStatusEnum::COMPLETED
                    ) {
                        $subscribedPackageId = MetaBox::getMetaData($payment, 'subscribed_packaged_id', true);

                        if (! $subscribedPackageId) {
                            return;
                        }

                        $package = Package::query()->find($subscribedPackageId);

                        if (! $package) {
                            return;
                        }

                        /**
                         * @var Account $account
                         */
                        $account = Account::query()->find($payment->customer_id);

                        if (! $account) {
                            return;
                        }

                        // Idempotent: SubscribedPackageListener (via PaymentCompleted above) usually
                        // credits this payment first; the shared service redeems it only once.
                        $this->app->make(PackageCreditService::class)->grant($account, $package, $payment);

                        $payment->status = $paymentStatusEnum::COMPLETED;

                        Invoice::query()
                            ->where('reference_id', $package->getKey())
                            ->where('reference_type', Package::class)
                            ->update(['status' => InvoiceStatusEnum::COMPLETED]);
                    }
                }, 123, 2);
            }

            if (defined('PAYMENT_FILTER_PAYMENT_DATA')) {
                add_filter(PAYMENT_FILTER_PAYMENT_DATA, function (array $data, Request $request) {
                    $orderIds = [session('subscribed_packaged_id')];

                    $package = Package::query()->whereIn('id', $orderIds)->first();

                    if (! $package) {
                        return $data;
                    }

                    $discountAmount = 0;

                    $couponService = $this->app->make(CouponService::class);

                    if (Session::has('applied_coupon_code')) {
                        $coupon = $couponService->getCouponByCode(Session::get('applied_coupon_code'));

                        if ($coupon) {
                            $discountAmount = $couponService->getDiscountAmount(
                                $coupon->type->getValue(),
                                $coupon->value,
                                $package->price
                            );

                            $coupon->increment('total_used');
                        }
                    }

                    $price = $couponService->getAmountAfterDiscount($discountAmount, $package->price);

                    // Surcharge is calculated on the fee-exclusive payable and added to the amount,
                    // mirroring the ecommerce checkout contract: `products` stay at their own price
                    // and gateways that build line items (Stripe) add the fee as its own row.
                    $paymentFee = $this->convertOrderAmount(
                        $this->app->make(PackagePaymentFeeService::class)
                            ->calculate($price, $request->input('payment_method'))
                    );

                    // Stashed for the PAYMENT_ACTION_PAYMENT_PROCESSED listener: most gateways drop
                    // unknown keys from the payload they hand back, and recalculating there would
                    // compound a percentage fee because the amount already includes it by then.
                    // Stored already converted, so it stays in the same currency as the amount.
                    Session::put('package_payment_fee', $paymentFee);

                    $products = [
                        [
                            'id' => $package->id,
                            'name' => $package->name,
                            'price' => $this->convertOrderAmount($package->price - $discountAmount),
                            'price_per_order' => $this->convertOrderAmount($package->price - $discountAmount),
                            'qty' => 1,
                        ],
                    ];

                    /**
                     * @var Account $account
                     */
                    $account = auth('account')->user();

                    $address = [
                        'name' => $account->name,
                        'email' => $account->email,
                        'phone' => $account->phone,
                        'country' => null,
                        'state' => null,
                        'city' => null,
                        'address' => null,
                        'zip' => null,
                    ];

                    $amount = $this->convertOrderAmount($price) + $paymentFee;
                    $currency = strtoupper(get_application_currency()->title);

                    // Gateways that return through a user-editable URL (PayPal) record the payment
                    // from these server-side values instead of the query string.
                    Session::put('package_payment_amount', $amount);
                    Session::put('package_payment_currency', $currency);

                    return [
                        'amount' => $amount,
                        'payment_fee' => $paymentFee,
                        'email' => $account->email,
                        'shipping_amount' => 0,
                        'shipping_method' => null,
                        'tax_amount' => 0,
                        'currency' => $currency,
                        'order_id' => $orderIds,
                        'description' => trans('plugins/payment::payment.payment_description', ['order_id' => Arr::first($orderIds), 'site_url' => request()->getHost()]),
                        'customer_id' => $account->getKey(),
                        'customer_type' => Account::class,
                        'return_url' => $request->input('return_url'),
                        'callback_url' => $request->input('callback_url'),
                        'products' => $products,
                        'orders' => [$package],
                        'address' => $address,
                        'checkout_token' => session('subscribed_packaged_id'),
                    ];
                }, 120, 2);
            }

            add_filter(DASHBOARD_FILTER_ADMIN_LIST, function ($widgets) {
                foreach ($widgets as $key => $widget) {
                    if (in_array($key, [
                        'widget_total_themes',
                        'widget_total_users',
                        'widget_total_plugins',
                        'widget_total_pages',
                    ]) && $widget['type'] == 'stats') {
                        Arr::forget($widgets, $key);
                    }
                }

                return $widgets;
            }, 150);

            add_filter(DASHBOARD_FILTER_ADMIN_LIST, function ($widgets, $widgetSettings) {
                $items = Property::query()
                    ->active()
                    ->count();

                return (new DashboardWidgetInstance())
                    ->setType('stats')
                    ->setPermission('property.index')
                    ->setTitle(trans('plugins/real-estate::property.active_properties'))
                    ->setKey('widget_total_1')
                    ->setIcon('ti ti-briefcase')
                    ->setColor('#8e44ad')
                    ->setStatsTotal($items)
                    ->setRoute(route('property.index', [
                        'filter_table_id' => strtolower(Str::slug(Str::snake(PropertyTable::class))),
                        'class' => PropertyTable::class,
                        'filter_columns' => [
                            'status',
                        ],
                        'filter_operators' => [
                            '=',
                        ],
                        'filter_values' => [
                            'active',
                        ],
                    ]))
                    ->setColumn('col-12 col-md-6 col-lg-3')
                    ->init($widgets, $widgetSettings);
            }, 2, 2);

            add_filter(DASHBOARD_FILTER_ADMIN_LIST, function ($widgets, $widgetSettings) {
                $items = Property::query()
                    ->notExpired()
                    ->where('moderation_status', ModerationStatusEnum::PENDING)
                    ->count();

                return (new DashboardWidgetInstance())
                    ->setType('stats')
                    ->setPermission('property.index')
                    ->setTitle(trans('plugins/real-estate::property.pending_properties'))
                    ->setKey('widget_total_2')
                    ->setIcon('ti ti-briefcase')
                    ->setColor('#32c5d2')
                    ->setStatsTotal($items)
                    ->setRoute(route('property.index', [
                        'filter_table_id' => strtolower(Str::slug(Str::snake(PropertyTable::class))),
                        'class' => PropertyTable::class,
                        'filter_columns' => [
                            'moderation_status',
                        ],
                        'filter_operators' => [
                            '=',
                        ],
                        'filter_values' => [
                            ModerationStatusEnum::PENDING,
                        ],
                    ]))
                    ->setColumn('col-12 col-md-6 col-lg-3')
                    ->init($widgets, $widgetSettings);
            }, 3, 2);

            add_filter(DASHBOARD_FILTER_ADMIN_LIST, function ($widgets, $widgetSettings) {
                $items = Property::query()
                    ->expired()
                    ->count();

                return (new DashboardWidgetInstance())
                    ->setType('stats')
                    ->setPermission('property.index')
                    ->setTitle(trans('plugins/real-estate::property.expired_properties'))
                    ->setKey('widget_total_3')
                    ->setIcon('ti ti-briefcase')
                    ->setColor('#e7505a')
                    ->setStatsTotal($items)
                    ->setRoute(route('property.index', [
                        'filter_table_id' => strtolower(Str::slug(Str::snake(PropertyTable::class))),
                        'class' => PropertyTable::class,
                        'filter_columns' => [
                            'status',
                        ],
                        'filter_operators' => [
                            '=',
                        ],
                        'filter_values' => [
                            'expired',
                        ],
                    ]))
                    ->setColumn('col-12 col-md-6 col-lg-3')
                    ->init($widgets, $widgetSettings);
            }, 4, 2);

            add_filter(DASHBOARD_FILTER_ADMIN_LIST, function ($widgets, $widgetSettings) {
                $items = Account::query()->count();

                return (new DashboardWidgetInstance())
                    ->setType('stats')
                    ->setPermission('account.index')
                    ->setTitle(trans('plugins/real-estate::account.agents'))
                    ->setKey('widget_total_4')
                    ->setIcon('fas fa-users')
                    ->setColor('#3598dc')
                    ->setStatsTotal($items)
                    ->setRoute(route('account.index'))
                    ->setColumn('col-12 col-md-6 col-lg-3')
                    ->init($widgets, $widgetSettings);
            }, 5, 2);

            if (defined('LANGUAGE_MODULE_SCREEN_NAME')) {
                add_action(BASE_ACTION_META_BOXES, [$this, 'addLanguageChooser'], 55, 2);
            }

            add_filter('social_login_before_saving_account', function ($data, $oAuth, $providerData) {
                if (Arr::get($providerData, 'model') == Account::class && Arr::get($providerData, 'guard') == 'account') {
                    // The web flow passes a Socialite user object (getName()/getNickname()); the
                    // mobile API controllers pass a plain stdClass. Read both shapes safely so a
                    // first-time social sign-up of a NEW account never fatals on a missing method.
                    $fullName = trim((string) $this->readSocialAttribute($oAuth, 'name', Arr::get($data, 'name')));
                    $nickName = (string) $this->readSocialAttribute($oAuth, 'nickname', Arr::get($data, 'nickname', ''));

                    $firstName = $fullName !== '' ? implode(' ', explode(' ', $fullName, -1)) : '';
                    $lastName = $fullName !== '' ? trim(str_replace($firstName, '', $fullName)) : '';

                    if ($firstName === '' && $lastName === '') {
                        // No full name from the provider — fall back to the local part of the email.
                        $firstName = (string) Str::of((string) Arr::get($data, 'email'))->before('@')->whenEmpty(fn () => Str::of('user'));
                    }

                    Arr::forget($data, 'name');
                    $data = array_merge($data, [
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'username' => Account::generateUsername(
                            $nickName ?: $firstName,
                            $nickName ? '' : $lastName
                        ),
                    ]);
                }

                return $data;
            }, 49, 3);

            add_filter('social_login_before_creating_account', function ($data) {
                if (! RealEstateHelper::isRegisterEnabled()) {
                    return (new BaseHttpResponse())
                        ->setError()
                        ->setMessage(trans('auth.failed'));
                }

                return $data;
            }, 49);

            if (is_plugin_active('language') && is_plugin_active('language-advanced')) {
                add_filter(BASE_FILTER_BEFORE_RENDER_FORM, function ($form, $data) {
                    if (is_in_admin() &&
                        request()->segment(1) === 'account' &&
                        Auth::guard('account')->check() &&
                        Language::getCurrentAdminLocaleCode() != Language::getDefaultLocaleCode() &&
                        $data &&
                        $data->id &&
                        LanguageAdvancedManager::isSupported($data)
                    ) {
                        $refLang = null;

                        if (Language::getCurrentAdminLocaleCode() != Language::getDefaultLocaleCode()) {
                            $refLang = '?ref_lang=' . Language::getCurrentAdminLocaleCode();
                        }

                        $form->setFormOption(
                            'url',
                            route('public.account.language-advanced.save', $data->id) . $refLang
                        );
                    }

                    return $form;
                }, 9999, 2);
            }

            add_filter('account_dashboard_header', function ($html) {
                $customCSSFile = public_path(Theme::path() . '/css/style.integration.css');
                if (File::exists($customCSSFile)) {
                    $html .= Html::style(Theme::asset()
                        ->url('css/style.integration.css?v=' . filectime($customCSSFile)));
                }

                return $html . ThemeSupport::getCustomJS('header');
            }, 15);

            if (defined('PAGE_MODULE_SCREEN_NAME')) {
                add_filter(PAGE_FILTER_PAGE_NAME_IN_ADMIN_LIST, function (?string $name, Page $page) {
                    $subTitle = null;

                    switch ($page->getKey()) {
                        case theme_option('properties_list_page_id'):
                            $subTitle = trans('plugins/real-estate::settings.theme_options.properties_list');

                            break;
                        case theme_option('projects_list_page_id'):
                            if (RealEstateHelper::isEnabledProjects()) {
                                $subTitle = trans('plugins/real-estate::settings.theme_options.projects_list');
                            }

                            break;
                    }

                    if (! $subTitle) {
                        return $name;
                    }

                    $subTitle = Html::tag('span', $subTitle, ['class' => 'additional-page-name'])
                        ->toHtml();

                    if (Str::contains($name, ' —')) {
                        return $name . ', ' . $subTitle;
                    }

                    return $name . ' —' . $subTitle;
                }, 124, 2);
            }

            add_filter('core_request_rules', function (array $rules, Request $request): array {
                if (! $request instanceof UpdateOptionsRequest) {
                    return $rules;
                }

                $fields = $request->collect()->filter(function ($value, $key) {
                    return Str::startsWith($key, 'real_estate_') && Str::endsWith($key, '_page_slug');
                });

                if (empty($fields)) {
                    return $rules;
                }

                $locale = is_plugin_active('language') && Language::getRefLang() ? Language::getRefLang() : null;
                $themeName = Theme::getThemeName();

                $themeOptions = collect(ThemeOption::getOptions())
                    ->filter(
                        function ($value, $key) use ($themeName, $locale) {
                            $prefix = sprintf('theme-%s-real-estate', $themeName);

                            if ($locale) {
                                $prefix = sprintf('theme-%s-%s-real-estate', $themeName, $locale);
                            }

                            return Str::startsWith($key, $prefix) && Str::endsWith($key, '_page_slug');
                        }
                    );

                $rules = $fields->mapWithKeys(fn ($value, $key) => [$key => ['nullable', 'string']])->all();

                foreach ($fields as $key => $value) {
                    $rules[$key][] = function ($attribute, $value, $fail) use ($locale, $fields, $key, $themeOptions): void {
                        if (
                            collect($fields)->reject(fn ($v, $k) => $k === $key)->contains($value)
                            || $themeOptions
                                ->reject(fn ($value, $k) => $k === ThemeOption::getOptionKey($key, $locale))
                                ->contains($value)
                        ) {
                            $fail(trans('plugins/real-estate::real-estate.theme_options.page_slug_already_exists', [
                                'slug' => $value,
                            ]));
                        }
                    };
                }

                return $rules;
            }, 999, 2);

            add_filter('core_slug_can_be_reviewed', function (bool $canBeReviewed) {
                return $canBeReviewed || (auth('account')->check() && AdminHelper::isInAdmin());
            }, 999, 2);

            // Auto-generate SEO metadata for City and State pages
            if (is_plugin_active('location')) {
                add_action(BASE_ACTION_PUBLIC_RENDER_SINGLE, function ($screen, $model): void {
                    if (! $model instanceof City && ! $model instanceof State) {
                        return;
                    }

                    $this->setLocationSeoMeta($model);
                }, 25, 2);
            }

            if (defined('THEME_FRONT_HEADER')) {
                add_action(BASE_ACTION_PUBLIC_RENDER_SINGLE, function ($screen, $model): void {
                    add_filter(THEME_FRONT_HEADER, function ($html) use ($model) {
                        // Add schema.org structured data for City pages
                        if ($model instanceof City) {
                            $html .= $this->getCitySchemaMarkup($model);
                        }

                        // Add schema.org structured data for State pages
                        if ($model instanceof State) {
                            $html .= $this->getStateSchemaMarkup($model);
                        }

                        // Add Organization schema for property/project detail pages
                        if (get_class($model) == Property::class || get_class($model) == Project::class) {
                            $organizationSchema = [
                                '@context' => 'https://schema.org',
                                '@type' => 'Organization',
                                'name' => theme_option('site_title', config('app.name')),
                                'url' => url(''),
                                'logo' => [
                                    '@type' => 'ImageObject',
                                    'url' => RvMedia::getImageUrl(theme_option('logo')),
                                ],
                            ];

                            if ($description = theme_option('seo_description')) {
                                $organizationSchema['description'] = $description;
                            }

                            $html .= Html::tag('script', json_encode($organizationSchema), ['type' => 'application/ld+json'])
                                    ->toHtml();
                        }

                        // Add RealEstateListing schema for properties
                        if ($model instanceof Property) {
                            $mainEntity = [
                                '@type' => 'Accommodation',
                                'name' => $model->name,
                                'description' => strip_tags(BaseHelper::clean($model->content)),
                                'image' => collect($model->images)->map(fn ($image) => RvMedia::getImageUrl($image))->toArray(),
                                'address' => [
                                    '@type' => 'PostalAddress',
                                    'streetAddress' => $model->location,
                                    'addressLocality' => $model->city_name,
                                    'addressRegion' => $model->state_name,
                                    'addressCountry' => $model->country_name,
                                ],
                            ];

                            if ($model->square) {
                                $mainEntity['floorSize'] = [
                                    '@type' => 'QuantitativeValue',
                                    'value' => $model->square,
                                    'unitText' => setting('real_estate_square_unit', 'm²'),
                                ];
                            }

                            if ($model->number_bedroom) {
                                $mainEntity['numberOfRooms'] = $model->number_bedroom;
                            }

                            if ($model->number_bathroom) {
                                $mainEntity['numberOfBathroomsTotal'] = $model->number_bathroom;
                            }

                            if ($model->latitude && $model->longitude) {
                                $mainEntity['geo'] = [
                                    '@type' => 'GeoCoordinates',
                                    'latitude' => $model->latitude,
                                    'longitude' => $model->longitude,
                                ];
                            }

                            if ($model->project_id && $model->project) {
                                $mainEntity['containedInPlace'] = [
                                    '@type' => 'Place',
                                    'name' => $model->project->name,
                                    'url' => $model->project->url,
                                ];
                            }

                            if (RealEstateHelper::isEnabledZipCode() && $model->zip_code) {
                                $mainEntity['address']['postalCode'] = $model->zip_code;
                            }

                            $schema = [
                                '@context' => 'https://schema.org',
                                '@type' => 'RealEstateListing',
                                'name' => $model->name,
                                'url' => $model->url,
                                'datePosted' => $model->created_at->toIso8601String(),
                                'mainEntity' => $mainEntity,
                            ];

                            if ($model->price) {
                                $schema['offers'] = [
                                    '@type' => 'Offer',
                                    'price' => $model->price,
                                    'priceCurrency' => strtoupper(get_application_currency()->title),
                                ];
                            }

                            $html .= Html::tag('script', json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), ['type' => 'application/ld+json'])
                                    ->toHtml();
                        }

                        // Add Project schema
                        if ($model instanceof Project) {
                            $mainEntity = [
                                '@type' => 'Residence',
                                'name' => $model->name,
                                'description' => strip_tags(BaseHelper::clean($model->content)),
                                'image' => collect($model->images)->map(fn ($image) => RvMedia::getImageUrl($image))->toArray(),
                                'address' => [
                                    '@type' => 'PostalAddress',
                                    'streetAddress' => $model->location,
                                    'addressLocality' => $model->city_name,
                                    'addressRegion' => $model->state_name,
                                    'addressCountry' => $model->country_name,
                                ],
                            ];

                            if ($model->latitude && $model->longitude) {
                                $mainEntity['geo'] = [
                                    '@type' => 'GeoCoordinates',
                                    'latitude' => $model->latitude,
                                    'longitude' => $model->longitude,
                                ];
                            }

                            if (RealEstateHelper::isEnabledZipCode() && $model->zip_code) {
                                $mainEntity['address']['postalCode'] = $model->zip_code;
                            }

                            $schema = [
                                '@context' => 'https://schema.org',
                                '@type' => 'RealEstateListing',
                                'name' => $model->name,
                                'url' => $model->url,
                                'datePosted' => $model->created_at->toIso8601String(),
                                'mainEntity' => $mainEntity,
                            ];

                            if ($model->price_from || $model->price_to) {
                                $offer = [
                                    '@type' => 'AggregateOffer',
                                    'priceCurrency' => strtoupper(get_application_currency()->title),
                                ];
                                if ($model->price_from) {
                                    $offer['lowPrice'] = $model->price_from;
                                }
                                if ($model->price_to) {
                                    $offer['highPrice'] = $model->price_to;
                                }
                                $schema['offers'] = $offer;
                            }

                            $html .= Html::tag('script', json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), ['type' => 'application/ld+json'])
                                    ->toHtml();
                        }

                        return $html;
                    }, 30);
                }, 30, 2);
            }

            $this->app['events']->listen(RenderingThemeOptionSettings::class, function (): void {
                $pages = Page::query()->wherePublished()->pluck('name', 'id')->all();

                ThemeOption::setSection(
                    ThemeOptionSection::make('opt-text-subsection-real-estate')
                        ->icon('ti ti-briefcase')
                        ->title(trans('plugins/real-estate::settings.theme_options.real_estate'))
                        ->description(trans('plugins/real-estate::settings.theme_options.real_estate_description'))
                        ->fields([
                            SelectField::make()
                                ->sectionId('opt-text-subsection-real-estate')
                                ->name('projects_list_page_id')
                                ->options(['' => trans('plugins/real-estate::settings.theme_options.select_option')] + $pages)
                                ->label(trans('plugins/real-estate::settings.theme_options.projects_list_page')),
                            SelectField::make()
                                ->sectionId('opt-text-subsection-real-estate')
                                ->name('properties_list_page_id')
                                ->options(['' => trans('plugins/real-estate::settings.theme_options.select_option')] + $pages)
                                ->label(trans('plugins/real-estate::settings.theme_options.properties_list_page')),
                            NumberField::make()
                                ->sectionId('opt-text-subsection-real-estate')
                                ->name('number_of_projects_per_page')
                                ->defaultValue(12)
                                ->label(trans('plugins/real-estate::settings.theme_options.number_of_projects_per_page')),
                            NumberField::make()
                                ->sectionId('opt-text-subsection-real-estate')
                                ->name('number_of_properties_per_page')
                                ->defaultValue(15)
                                ->label(trans('plugins/real-estate::settings.theme_options.number_of_properties_per_page')),
                            NumberField::make()
                                ->sectionId('opt-text-subsection-real-estate')
                                ->name('number_of_related_projects')
                                ->defaultValue(8)
                                ->label(trans('plugins/real-estate::settings.theme_options.number_of_related_projects')),
                            NumberField::make()
                                ->sectionId('opt-text-subsection-real-estate')
                                ->name('number_of_related_properties')
                                ->defaultValue(8)
                                ->label(trans('plugins/real-estate::settings.theme_options.number_of_related_properties')),
                            TextField::make()
                                ->sectionId('opt-text-subsection-real-estate')
                                ->name('latitude_longitude_center_on_properties_page')
                                ->defaultValue('43.615134, -76.393186')
                                ->label(trans('plugins/real-estate::settings.theme_options.latitude_longitude_center')),
                            TextField::make()
                                ->sectionId('opt-text-subsection-real-estate')
                                ->name('term_and_privacy_policy_url')
                                ->label(trans('plugins/real-estate::settings.theme_options.term_privacy_policy_url'))
                                ->placeholder(trans('plugins/real-estate::settings.theme_options.term_privacy_policy_placeholder')),
                        ])
                )
                    ->setSection(
                        ThemeOptionSection::make('opt-text-subsection-real-estate-slug')
                            ->title(trans('plugins/real-estate::real-estate.theme_options.slug_name'))
                            ->description(trans('plugins/real-estate::real-estate.theme_options.slug_description'))
                            ->icon('ti ti-link')
                            ->fields(
                                collect(RealEstateHelper::getDefaultPageSlug())
                                    ->map(fn ($value, $key) => [
                                        'id' => sprintf('real_estate_%s_page_slug', $key),
                                        'type' => 'text',
                                        'label' => trans(
                                            'plugins/real-estate::real-estate.theme_options.page_slug_name',
                                            [
                                                'page' => trans(
                                                    "plugins/real-estate::real-estate.theme_options.page_slugs.$key"
                                                ),
                                            ]
                                        ),
                                        'attributes' => [
                                            'name' => sprintf('real_estate_%s_page_slug', $key),
                                            'value' => $value,
                                            'options' => [
                                                'class' => 'form-control',
                                            ],
                                        ],
                                        'helper' => trans(
                                            'plugins/real-estate::real-estate.theme_options.page_slug_description',
                                            [
                                                'slug' => Html::link(
                                                    url(
                                                        apply_filters(
                                                            FILTER_SLUG_PREFIX,
                                                            RealEstateHelper::getPageSlug($key)
                                                        )
                                                    ),
                                                    attributes: ['target' => '_blank']
                                                ),
                                                'default' => "<code>$value</code>",
                                            ]
                                        ),
                                    ])
                                    ->all()
                            )
                    );

                if (is_plugin_active('location')) {
                    ThemeOption::setSection(
                        ThemeOptionSection::make('opt-text-subsection-location-seo')
                            ->title(trans('plugins/real-estate::real-estate.theme_options.location_seo'))
                            ->description(trans('plugins/real-estate::real-estate.theme_options.location_seo_description'))
                            ->icon('ti ti-seo')
                            ->fields([
                                TextareaField::make()
                                    ->sectionId('opt-text-subsection-location-seo')
                                    ->name('real_estate_city_seo_title_template')
                                    ->label(trans('plugins/real-estate::real-estate.theme_options.city_seo_title'))
                                    ->helperText(trans('plugins/real-estate::real-estate.theme_options.seo_placeholders_help'))
                                    ->placeholder('Real Estate in {City}, {State} - Properties for Sale & Rent | {site_name}'),
                                TextareaField::make()
                                    ->sectionId('opt-text-subsection-location-seo')
                                    ->name('real_estate_city_seo_description_template')
                                    ->label(trans('plugins/real-estate::real-estate.theme_options.city_seo_description'))
                                    ->helperText(trans('plugins/real-estate::real-estate.theme_options.seo_placeholders_help'))
                                    ->placeholder('Find properties for sale and rent in {City} {ZIP}, {State}. Browse listings with photos, prices, and details.'),
                                TextareaField::make()
                                    ->sectionId('opt-text-subsection-location-seo')
                                    ->name('real_estate_state_seo_title_template')
                                    ->label(trans('plugins/real-estate::real-estate.theme_options.state_seo_title'))
                                    ->helperText(trans('plugins/real-estate::real-estate.theme_options.seo_placeholders_help'))
                                    ->placeholder('Real Estate in {State} - Properties for Sale & Rent | {site_name}'),
                                TextareaField::make()
                                    ->sectionId('opt-text-subsection-location-seo')
                                    ->name('real_estate_state_seo_description_template')
                                    ->label(trans('plugins/real-estate::real-estate.theme_options.state_seo_description'))
                                    ->helperText(trans('plugins/real-estate::real-estate.theme_options.seo_placeholders_help'))
                                    ->placeholder('Find properties for sale and rent in {State}. Browse listings with photos, prices, and details.'),
                            ])
                    );
                }
            });

            add_filter(BASE_FILTER_PUBLIC_SINGLE_DATA, [$this, 'handleSingleView'], 30);

            if (defined('PAGE_MODULE_SCREEN_NAME')) {
                add_filter(PAGE_FILTER_FRONT_PAGE_CONTENT, function (?string $content, Page $page) {
                    if ($content && (str_contains($content, '[properties-list ') || str_contains($content, '[projects-list '))) {
                        return $content;
                    }

                    if ($page->getKey() == theme_option('projects_list_page_id')) {
                        $projects = RealEstateHelper::getProjectsFilter((int) theme_option('number_of_projects_per_page') ?: 12, RealEstateHelper::getReviewExtraData());

                        $view = Theme::getThemeNamespace() . '::views.real-estate.projects';

                        if (! view()->exists($view)) {
                            $view = 'plugins/real-estate::themes.projects';
                        }

                        return view($view, compact('projects'))->render();
                    }

                    if ($page->getKey() == theme_option('properties_list_page_id')) {
                        $properties = RealEstateHelper::getPropertiesFilter((int) theme_option('number_of_properties_per_page') ?: 12, RealEstateHelper::getReviewExtraData());

                        $view = Theme::getThemeNamespace() . '::views.real-estate.properties';

                        if (! view()->exists($view)) {
                            $view = 'plugins/real-estate::themes.properties';
                        }

                        return view($view, compact('properties'))->render();
                    }

                    return $content;
                }, 2, 2);
            }

            add_action(
                BASE_ACTION_TOP_FORM_CONTENT_NOTIFICATION,
                function (Request $request, Model|string|null $data = null): void {
                    if (! setting('verify_account_email', false)) {
                        return;
                    }

                    if (! $data instanceof Account || Route::currentRouteName() !== 'account.edit') {
                        return;
                    }

                    if (Auth::user()->hasPermission('account.edit')) {
                        echo view(
                            'plugins/real-estate::account.admin.notification',
                            compact('data')
                        )->render();
                    }
                },
                45,
                2
            );
        });
    }

    /**
     * Read a social-provider attribute from either a Socialite user object (web) or the plain
     * stdClass the mobile API passes. Falls back to $default when neither shape has it, so the
     * `social_login_before_saving_account` filter works identically for both entry points.
     */
    protected function readSocialAttribute(mixed $oAuth, string $key, mixed $default = null): mixed
    {
        if (is_object($oAuth)) {
            $method = 'get' . ucfirst($key);

            if (method_exists($oAuth, $method)) {
                return $oAuth->{$method}();
            }

            if (isset($oAuth->{$key})) {
                return $oAuth->{$key};
            }
        }

        if (is_array($oAuth) && array_key_exists($key, $oAuth)) {
            return $oAuth[$key];
        }

        return $default;
    }

    protected function convertOrderAmount(float $amount): float
    {
        $currentCurrency = get_application_currency();

        if ($currentCurrency->is_default) {
            return $amount;
        }

        return (float) format_price($amount * $currentCurrency->exchange_rate, $currentCurrency, true);
    }

    public function registerTopHeaderNotification(?string $options): ?string
    {
        if (Auth::user()->hasPermission('consults.edit')) {
            $consults = Consult::query()
                ->where('status', ConsultStatusEnum::UNREAD)
                ->select(['id', 'name', 'email', 'phone', 'created_at'])->latest()
                ->paginate(10);

            if ($consults->count() == 0) {
                return $options;
            }

            return $options . view('plugins/real-estate::notification', compact('consults'))->render();
        }

        return $options;
    }

    public function getUnReadCount(?string $number, string $menuId): ?string
    {
        switch ($menuId) {
            case 'cms-plugins-consult':
                return view('core/base::partials.navbar.badge-count', ['class' => 'unread-consults'])->render();
            case 'cms-plugins-real-estate-unverified-accounts':
            case 'cms-plugins-real-estate-accounts':
                if (! Auth::user()->hasPermission('unverified-accounts.index')) {
                    return $number;
                }

                if (! setting('real_estate_enable_account_verification', false)) {
                    return $number;
                }

                return view('core/base::partials.navbar.badge-count', ['class' => 'unverified-accounts'])->render();
        }

        return $number;
    }

    public function getMenuItemCount(array $data = []): array
    {
        if (Auth::user()->hasPermission('consult.index')) {
            $data[] = [
                'key' => 'unread-consults',
                'value' => Consult::query()->where('status', ConsultStatusEnum::UNREAD)->count(),
            ];
        }

        if (Auth::user()->hasPermission('unverified-accounts.index')) {
            $data[] = [
                'key' => 'unverified-accounts',
                'value' => Account::query()->whereNull('approved_at')->count(),
            ];
        }

        return $data;
    }

    public function registerMenuOptions(): void
    {
        if (Auth::user()->hasPermission('property_category.index')) {
            Menu::registerMenuOptions(Category::class, trans('plugins/real-estate::category.menu'));
        }
    }

    public function addLanguageChooser(string $priority, ?Model $model): void
    {
        if ($priority == 'head' && $model instanceof Category) {
            $languages = Language::getActiveLanguage(['lang_id', 'lang_name', 'lang_code', 'lang_flag']);

            if ($languages->count() < 2) {
                return;
            }

            echo view('plugins/language::partials.admin-list-language-chooser', [
                'route' => 'property_category.index',
                'languages' => $languages,
            ])->render();
        }
    }

    public function handleSingleView(Slug|array $slug): Slug|array
    {
        return (new HandleFrontPages())->handle($slug);
    }

    public function translateSwitcherUrl(string $url, string $localeCode, string $languageCode, $languageManager): string
    {
        $routeMap = [
            'public.projects-by-city' => 'projects_city',
            'public.projects-by-state' => 'projects_state',
            'public.properties-by-city' => 'properties_city',
            'public.properties-by-state' => 'properties_state',
        ];

        $currentRoute = Route::currentRouteName();
        if (! isset($routeMap[$currentRoute])) {
            return $url;
        }

        $locationSlug = collect(request()->segments())
            ->reject(fn ($segment) => isset(Language::getSupportedLocales()[$segment]))
            ->last();

        if (! $locationSlug) {
            return $url;
        }

        $pageType = $routeMap[$currentRoute];
        $targetSlug = $this->getLocalizedPageSlug($pageType, $languageCode);

        if (! $targetSlug) {
            return $url;
        }

        $path = $targetSlug . '/' . $locationSlug;
        $newUrl = Language::getLocalizedURL($localeCode, '/' . $path, [], false);

        $parsedUrl = parse_url($url);

        return rtrim($newUrl, '/') . (isset($parsedUrl['query']) ? '?' . $parsedUrl['query'] : '');
    }

    protected function getLocalizedPageSlug(string $pageType, string $languageCode): ?string
    {
        $optionKey = sprintf('real_estate_%s_page_slug', $pageType);

        $langCode = Language::getLocaleByLocaleCode($languageCode) === Language::getDefaultLocale()
            ? ''
            : $languageCode;

        $key = ThemeOption::getOptionKey($optionKey, $langCode);
        $value = Setting::get($key);

        return $value ?: RealEstateHelper::getDefaultPageSlug($pageType);
    }

    protected function setLocationSeoMeta(City|State $model): void
    {
        $model->loadMissing(['metadata']);
        $meta = $model->getMetaData('seo_meta', true);

        if (! empty($meta['seo_title']) && ! empty($meta['seo_description'])) {
            return;
        }

        $replacements = $this->getLocationReplacements($model);

        if (empty($meta['seo_title'])) {
            $titleTemplate = $this->getLocationSeoTemplate($model, 'title');
            $title = $this->replaceLocationPlaceholders($titleTemplate, $replacements);
            SeoHelper::setTitle($title);
        }

        if (empty($meta['seo_description'])) {
            $descriptionTemplate = $this->getLocationSeoTemplate($model, 'description');
            $description = $this->replaceLocationPlaceholders($descriptionTemplate, $replacements);
            SeoHelper::setDescription($description);
        }
    }

    protected function getLocationReplacements(City|State $model): array
    {
        $siteName = theme_option('site_title', config('app.name'));

        if ($model instanceof City) {
            $model->loadMissing(['state', 'country']);

            return [
                '{city}' => $model->name,
                '{City}' => $model->name,
                '{zip}' => $model->zip_code ?: '',
                '{ZIP}' => $model->zip_code ?: '',
                '{state}' => $model->state?->name ?: '',
                '{State}' => $model->state?->name ?: '',
                '{state_abbr}' => $model->state?->abbreviation ?: '',
                '{county}' => $model->state?->name ?: '',
                '{County}' => $model->state?->name ?: '',
                '{country}' => $model->country?->name ?: '',
                '{Country}' => $model->country?->name ?: '',
                '{site_name}' => $siteName,
                '{Site_Name}' => $siteName,
            ];
        }

        $model->loadMissing(['country']);

        return [
            '{city}' => '',
            '{City}' => '',
            '{zip}' => '',
            '{ZIP}' => '',
            '{state}' => $model->name,
            '{State}' => $model->name,
            '{state_abbr}' => $model->abbreviation ?: '',
            '{county}' => '',
            '{County}' => '',
            '{country}' => $model->country?->name ?: '',
            '{Country}' => $model->country?->name ?: '',
            '{site_name}' => $siteName,
            '{Site_Name}' => $siteName,
        ];
    }

    protected function getLocationSeoTemplate(City|State $model, string $type): string
    {
        $key = $model instanceof City ? 'city' : 'state';

        $optionKey = sprintf('real_estate_%s_seo_%s_template', $key, $type);
        $template = theme_option($optionKey);

        if ($template) {
            return $template;
        }

        if ($type === 'title') {
            return $model instanceof City
                ? __('Real Estate in {City}, {State} - Properties for Sale & Rent | {site_name}')
                : __('Real Estate in {State} - Properties for Sale & Rent | {site_name}');
        }

        return $model instanceof City
            ? __('Find properties for sale and rent in {City} {ZIP}, {State}. Browse listings with photos, prices, and details. Contact agents today.')
            : __('Find properties for sale and rent in {State}. Browse listings with photos, prices, and details. Contact agents today.');
    }

    protected function replaceLocationPlaceholders(string $template, array $replacements): string
    {
        $result = str_replace(array_keys($replacements), array_values($replacements), $template);

        $result = preg_replace('/\s+,/', ',', $result);
        $result = preg_replace('/,\s*,/', ',', $result);
        $result = preg_replace('/\s+/', ' ', $result);

        return trim($result, ' ,');
    }

    protected function getCitySchemaMarkup(City $city): string
    {
        $city->loadMissing(['state', 'country']);

        $propertyCount = Property::query()
            ->where('city_id', $city->getKey())
            ->active()
            ->count();

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Place',
            'name' => $city->name,
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => $city->name,
                'addressRegion' => $city->state?->name,
                'addressCountry' => $city->country?->name,
            ],
        ];

        if ($city->zip_code) {
            $schema['address']['postalCode'] = $city->zip_code;
        }

        if ($city->image) {
            $schema['image'] = RvMedia::getImageUrl($city->image);
        }

        if ($propertyCount > 0) {
            $schema['additionalProperty'] = [
                '@type' => 'PropertyValue',
                'name' => 'Available Properties',
                'value' => $propertyCount,
            ];
        }

        return Html::tag('script', json_encode($schema), ['type' => 'application/ld+json'])->toHtml();
    }

    protected function getStateSchemaMarkup(State $state): string
    {
        $state->loadMissing(['country']);

        $propertyCount = Property::query()
            ->where('state_id', $state->getKey())
            ->active()
            ->count();

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Place',
            'name' => $state->name,
            'address' => [
                '@type' => 'PostalAddress',
                'addressRegion' => $state->name,
                'addressCountry' => $state->country?->name,
            ],
        ];

        if ($state->image) {
            $schema['image'] = RvMedia::getImageUrl($state->image);
        }

        if ($propertyCount > 0) {
            $schema['additionalProperty'] = [
                '@type' => 'PropertyValue',
                'name' => 'Available Properties',
                'value' => $propertyCount,
            ];
        }

        return Html::tag('script', json_encode($schema), ['type' => 'application/ld+json'])->toHtml();
    }
}
