<?php

namespace Botble\RealEstate\Tests\Feature;

use Botble\RealEstate\Http\Requests\AccountPropertyRequest;
use Botble\RealEstate\Http\Requests\PropertyRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The theme registers the virtual_tour_url rule through the core_request_rules filter. This asserts
 * the filter actually reaches the agent-facing request (AccountPropertyRequest extends PropertyRequest),
 * because that is the untrusted path, and that the rule set rejects the schemes that would become
 * stored XSS once the value is rendered as an iframe src.
 */
class VirtualTourValidationTest extends TestCase
{
    protected array $rule;

    /**
     * Loads the rule the theme actually ships rather than a copy of it, so editing or deleting the
     * registration in functions/virtual-tour.php fails this suite instead of passing silently.
     * Theme functions/ files are not autoloaded in the test environment, hence the require.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // This plugin ships in several products (Flex Home, Homzen, Hously), each with its own theme,
        // so locate whichever theme registers the field instead of hardcoding one theme name.
        $themeFunctions = glob(base_path('platform/themes/*/functions/virtual-tour.php'))[0] ?? null;

        // Not every product's theme offers the field (Resido does not), so there is nothing to test.
        if (! $themeFunctions) {
            $this->markTestSkipped('No theme in this product registers the virtual tour field.');
        }

        require_once $themeFunctions;

        // require_once only fires once per process, and the app (and with it the hook registry) is
        // rebuilt between tests - so invoke the theme's own registration explicitly each time.
        // Themes prefix it with their folder name, e.g. flex_home_register_virtual_tour_field().
        $theme = basename(dirname($themeFunctions, 2));
        $register = str_replace('-', '_', $theme) . '_register_virtual_tour_field';

        $this->assertTrue(function_exists($register), sprintf('%s() is not defined.', $register));

        $register();

        $rules = $this->resolvedRules(new PropertyRequest());

        $this->assertArrayHasKey(
            'virtual_tour_url',
            $rules,
            'functions/virtual-tour.php must register a virtual_tour_url rule via core_request_rules.'
        );

        $this->rule = (array) $rules['virtual_tour_url'];
    }

    /**
     * Core merges the filter inside createDefaultValidator(), not inside rules(), so resolve it the
     * same way core does.
     */
    protected function resolvedRules(PropertyRequest $request): array
    {
        return apply_filters('core_request_rules', $request->rules(), $request);
    }

    public function testFilterAppliesToTheAgentFacingRequest(): void
    {
        $rules = $this->resolvedRules(new AccountPropertyRequest());

        $this->assertArrayHasKey(
            'virtual_tour_url',
            $rules,
            'core_request_rules must reach AccountPropertyRequest - that is the untrusted agent path.'
        );
        $this->assertSame($this->rule, $rules['virtual_tour_url']);
    }

    public function testTheShippedRulePinsTheHttpsScheme(): void
    {
        $this->assertContains(
            'starts_with:https://',
            $this->rule,
            'The https:// pin is the scheme guard in front of the iframe src - do not drop it.'
        );
    }

    public static function invalidUrlProvider(): array
    {
        return [
            'javascript scheme' => ['javascript:alert(1)'],
            'data scheme' => ['data:text/html,<script>alert(1)</script>'],
            'plain http' => ['http://my.matterport.com/show/?m=abc'],
            'not a url' => ['definitely not a url'],
            'too long' => ['https://my.matterport.com/show/?m=' . str_repeat('a', 400)],
        ];
    }

    /** @param string $url */
    #[DataProvider('invalidUrlProvider')]
    public function testRejectsUnsafeValues(string $url): void
    {
        $this->assertTrue(
            Validator::make(['virtual_tour_url' => $url], ['virtual_tour_url' => $this->rule])->fails(),
            sprintf('Expected "%s" to be rejected.', $url)
        );
    }

    public static function validUrlProvider(): array
    {
        return [
            'matterport' => ['https://my.matterport.com/show/?m=abc'],
            'kuula' => ['https://kuula.co/share/xyz'],
            // Passes validation but is not allowlisted for embedding - it degrades to a link.
            'unknown https provider' => ['https://tours.example.com/x'],
        ];
    }

    #[DataProvider('validUrlProvider')]
    public function testAcceptsHttpsUrls(string $url): void
    {
        $this->assertFalse(
            Validator::make(['virtual_tour_url' => $url], ['virtual_tour_url' => $this->rule])->fails()
        );
    }

    public function testAcceptsEmptyValue(): void
    {
        $this->assertFalse(
            Validator::make(['virtual_tour_url' => ''], ['virtual_tour_url' => $this->rule])->fails()
        );
    }
}
