<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Supports\Enum;
use Botble\RealEstate\Enums\PropertyPeriodEnum;
use Botble\RealEstate\Enums\PropertyStatusEnum;
use Botble\RealEstate\Enums\PropertyTypeEnum;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Resources\CurrencyResource;
use Botble\RealEstate\Models\Currency;
use FriendsOfBotble\MortgageCalculator\Supports\MortgageCalculatorConfig;

/**
 * Single boot-time config endpoint for the mobile app: feature flags, enum option lists,
 * currency catalogue + default, mortgage defaults, and contact info. Public, read-only.
 */
class SettingController extends BaseController
{
    /**
     * Get app settings
     *
     * @group Real Estate
     */
    public function index()
    {
        $currencies = Currency::query()
            ->orderBy('order')
            ->orderByDesc('is_default')
            ->get();

        $defaultCurrency = $currencies->firstWhere('is_default', true) ?: $currencies->first();

        $data = [
            'features' => [
                'register' => RealEstateHelper::isRegisterEnabled(),
                'login' => RealEstateHelper::isLoginEnabled(),
                'wishlist' => RealEstateHelper::isEnabledWishlist(),
                'review' => RealEstateHelper::isEnabledReview(),
                'consult' => RealEstateHelper::isEnabledConsultForm(),
                'custom_fields' => RealEstateHelper::isEnabledCustomFields(),
                'credits_system' => RealEstateHelper::isEnabledCreditsSystem(),
                'projects' => RealEstateHelper::isEnabledProjects(),
                'zip_code' => RealEstateHelper::isEnabledZipCode(),
                'mortgage_calculator' => is_plugin_active('fob-mortgage-calculator'),
                'location' => is_plugin_active('location'),
            ],
            'enums' => [
                'property_types' => $this->enumOptions(PropertyTypeEnum::class),
                'property_statuses' => $this->enumOptions(PropertyStatusEnum::class),
                'property_periods' => $this->enumOptions(PropertyPeriodEnum::class),
            ],
            'enabled_property_types' => RealEstateHelper::enabledPropertyTypes(),
            'sort_by_options' => collect(RealEstateHelper::getSortByList())
                ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
                ->values(),
            'square_units' => collect(RealEstateHelper::getSquareUnits())
                ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
                ->values(),
            // Refer & Earn card figures. The app must read these rather than hardcode them: a
            // card advertising "5 credits" while the backend awards 3 is a promise the account
            // finds broken only after they have already invited someone.
            'referral' => [
                'enabled' => RealEstateHelper::isEnabledReferral(),
                'referrer_reward' => RealEstateHelper::getReferralReferrerReward(),
                'referred_reward' => RealEstateHelper::getReferralReferredReward(),
            ],
            'square_unit' => setting('real_estate_square_unit', 'm²'),
            'currencies' => CurrencyResource::collection($currencies),
            'default_currency' => $defaultCurrency ? new CurrencyResource($defaultCurrency) : null,
            'mortgage' => $this->mortgageDefaults(),
            'contact' => [
                'phone' => theme_option('hotline', theme_option('phone')),
                'email' => theme_option('email', setting('admin_email')),
                'address' => theme_option('address'),
                'company_name' => theme_option('company_name', setting('admin_title')),
            ],
        ];

        return $this
            ->httpResponse()
            ->setData($data)
            ->toApiResponse();
    }

    /**
     * Serialize an enum class to a [{value,label}] option list.
     *
     * @param  class-string<Enum>  $enum
     */
    protected function enumOptions(string $enum): array
    {
        return collect($enum::labels())
            ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
    }

    /**
     * Mortgage defaults from the fob-mortgage-calculator plugin settings (empty when inactive).
     */
    protected function mortgageDefaults(): array
    {
        if (! is_plugin_active('fob-mortgage-calculator') || ! class_exists(MortgageCalculatorConfig::class)) {
            return [];
        }

        return [
            'default_interest_rate' => (float) setting(
                'mortgage_calculator_default_interest_rate',
                MortgageCalculatorConfig::DEFAULT_INTEREST_RATE
            ),
            'default_term_years' => (int) setting(
                'mortgage_calculator_default_term_years',
                MortgageCalculatorConfig::DEFAULT_TERM_YEARS
            ),
            'default_down_payment_type' => setting(
                'mortgage_calculator_default_down_payment_type',
                MortgageCalculatorConfig::DEFAULT_DOWN_PAYMENT_TYPE
            ),
            'default_down_payment_value' => (float) setting(
                'mortgage_calculator_default_down_payment_value',
                MortgageCalculatorConfig::DEFAULT_DOWN_PAYMENT_VALUE
            ),
            'term_options' => array_values(array_map(
                'intval',
                array_filter(explode(',', MortgageCalculatorConfig::DEFAULT_TERM_OPTIONS))
            )),
        ];
    }
}
