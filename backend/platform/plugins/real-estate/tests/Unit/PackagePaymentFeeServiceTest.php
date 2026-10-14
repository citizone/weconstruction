<?php

namespace Botble\RealEstate\Tests\Unit;

use PHPUnit\Framework\TestCase;

// Run alone with: vendor/bin/phpunit platform/plugins/real-estate/tests/Unit/
// The bootstrap pulls in the classes under test plus stand-ins for the two global helpers they
// call; see that file for why it cannot be inlined here.
require_once __DIR__ . '/package-payment-fee-stub-bootstrap.php';

use Botble\Payment\Enums\PaymentFeeTypeEnum;
use Botble\Payment\Tests\Unit\PaymentFeeHelperTest;
use Botble\RealEstate\Services\PackagePaymentFeeService;

class PackagePaymentFeeServiceTest extends TestCase
{
    public static array $activePlugins = ['payment'];

    protected function setUp(): void
    {
        parent::setUp();

        // Settings live on the payment test class because its stub is the one declaring
        // get_payment_setting() - see the bootstrap for why there is only one.
        PaymentFeeHelperTest::$settings = [];
        self::$activePlugins = ['payment'];
    }

    protected function service(): PackagePaymentFeeService
    {
        return new PackagePaymentFeeService();
    }

    public function testPercentageFeeIsCalculatedOnThePayableAmount(): void
    {
        PaymentFeeHelperTest::$settings['bank_transfer'] = [
            'fee' => 5,
            'fee_type' => PaymentFeeTypeEnum::PERCENTAGE,
        ];

        $this->assertEqualsWithDelta(10.0, $this->service()->calculate(200, 'bank_transfer'), 0.0001);
    }

    public function testFixedFeeIgnoresTheAmount(): void
    {
        PaymentFeeHelperTest::$settings['cod'] = [
            'fee' => 3,
            'fee_type' => PaymentFeeTypeEnum::FIXED,
        ];

        $this->assertEqualsWithDelta(3.0, $this->service()->calculate(1000, 'cod'), 0.0001);
        $this->assertEqualsWithDelta(3.0, $this->service()->calculate(10, 'cod'), 0.0001);
    }

    public function testPercentagePlusFixedFeeAreCombined(): void
    {
        PaymentFeeHelperTest::$settings['cod'] = [
            'fee' => 2.9,
            'fee_type' => PaymentFeeTypeEnum::PERCENTAGE,
            'fee_fixed' => 0.3,
        ];

        $this->assertEqualsWithDelta(3.2, $this->service()->calculate(100, 'cod'), 0.0001);
    }

    public function testNoFeeConfiguredMeansNoSurcharge(): void
    {
        $this->assertSame(0.0, $this->service()->calculate(500, 'bank_transfer'));
    }

    // The checkout summary renders through this service even on installs without the payment
    // plugin, so it must answer 0 rather than touch PaymentFeeHelper.
    public function testNoFeeWhenPaymentPluginIsInactive(): void
    {
        // When a Feature test boots Laravel earlier in the same process, is_plugin_active() answers
        // from the real get_active_plugins() (see the bootstrap), so the plugin list can no longer
        // be faked here. Covered when this directory is run on its own.
        if (function_exists('get_active_plugins')) {
            $this->markTestSkipped('Laravel is booted in this process; active plugins cannot be faked.');
        }

        self::$activePlugins = [];
        PaymentFeeHelperTest::$settings['cod'] = [
            'fee' => 10,
            'fee_type' => PaymentFeeTypeEnum::PERCENTAGE,
        ];

        $this->assertSame(0.0, $this->service()->calculate(200, 'cod'));
    }

    public function testExplicitMethodWins(): void
    {
        $this->assertSame('cod', $this->service()->resolveMethod('cod'));
    }
}
