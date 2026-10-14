<?php

use Botble\RealEstate\Tests\Unit\PackagePaymentFeeServiceTest;

// Namespace-less on purpose, same reason as the payment plugin's own fee bootstrap:
// PackagePaymentFeeService calls is_plugin_active() unqualified and relies on PHP's
// global-function fallback. Declaring the stub inside the namespaced test file would define it
// under the test's namespace instead.

// get_payment_setting() can only be declared once per process, so this reuses the payment
// plugin's stub rather than shipping a rival definition - two competing definitions made
// whichever suite loaded second read the other's settings, and the payment tests failed when
// both were run together. The test class file is pulled in explicitly because that stub reads
// its static, and PHPUnit only autoloads the test files in the path being run.
require_once __DIR__ . '/../../../payment/tests/Unit/PaymentFeeHelperTest.php';

require_once __DIR__ . '/../../src/Services/PackagePaymentFeeService.php';

if (! function_exists('is_plugin_active')) {
    /**
     * Once Laravel is up - a Feature test sharing this process - plugin-management declares
     * get_active_plugins() but skips its own is_plugin_active(), because this one already holds
     * the name. Delegating there keeps the behaviour identical to core for application code; the
     * static list is only ever consulted in the bare-PHPUnit unit context.
     */
    function is_plugin_active(string $alias): bool
    {
        if (function_exists('get_active_plugins')) {
            return in_array($alias, get_active_plugins(), true);
        }

        return in_array($alias, PackagePaymentFeeServiceTest::$activePlugins, true);
    }
}
