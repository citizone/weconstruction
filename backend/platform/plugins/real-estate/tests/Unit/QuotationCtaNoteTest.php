<?php

namespace Botble\RealEstate\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Regression tests for the admin-editable text under the estimate CTA.
 *
 * Requirement: in the quote component, under the "Liên hệ tư vấn & Nhận báo
 * giá" button, show a prominent gold text that the admin writes in the
 * Quotation Settings (cta_note). Empty means hidden — no invented default.
 *
 * Source-inspection style, like the blog plugin's FeaturedPostsApiTest: the
 * suite also runs with plugins deactivated / without a seeded database, so
 * booting models or routes here would fail that run. Reading the source
 * keeps it valid in both.
 *
 * @see ../../src/Http/Controllers/Settings/QuotationSettingController.php
 * @see ../../resources/views/settings/quotation.blade.php
 * @see ../../../../../../frontend/app/components/pricing/DirectEstimateCalculator.vue
 */
class QuotationCtaNoteTest extends TestCase
{
    private const CONTROLLER_PATH = __DIR__ . '/../../src/Http/Controllers/Settings/QuotationSettingController.php';

    private const INTERIOR_CONTROLLER_PATH = __DIR__ . '/../../src/Http/Controllers/Settings/QuotationInteriorSettingController.php';

    private const BASE_CONTROLLER_PATH = __DIR__ . '/../../src/Http/Controllers/Settings/BaseSettingController.php';

    private const REQUEST_PATH = __DIR__ . '/../../src/Http/Requests/Settings/QuotationSettingRequest.php';

    private const BLADE_PATH = __DIR__ . '/../../resources/views/settings/quotation.blade.php';

    private const COMPONENT_PATH = __DIR__ . '/../../../../../../frontend/app/components/pricing/DirectEstimateCalculator.vue';

    private function source(string $path): string
    {
        $source = file_get_contents($path);

        $this->assertNotFalse($source, $path . ' must be readable.');

        return $source;
    }

    public function test_admin_can_write_cta_note_in_quotation_settings(): void
    {
        $blade = $this->source(self::BLADE_PATH);

        $this->assertStringContainsString(
            'name="cta_note" id="inp-cta-note"',
            $blade,
            'Quotation Settings must expose a cta_note field for the admin.'
        );

        $this->assertStringContainsString(
            "{ cta_note: document.getElementById('inp-cta-note').value || '' }",
            $blade,
            'The admin form JS must collect cta_note into the settings JSON, '
            . 'otherwise saving the form silently drops the text.'
        );

        $this->assertStringContainsString(
            "'cta_note' => ['nullable', 'string', 'max:500']",
            $this->source(self::REQUEST_PATH),
            'The settings request must validate cta_note.'
        );
    }

    public function test_cta_note_is_stored_and_exposed_with_empty_default(): void
    {
        $controller = $this->source(self::CONTROLLER_PATH);

        $this->assertStringContainsString(
            "'cta_note' => '',",
            $controller,
            'Default must be empty so nothing invented shows before the admin writes text.'
        );

        $this->assertStringContainsString(
            "\$extraConfig['cta_note'] = \$ctaNote;",
            $controller,
            'cta_note must persist (extra_config, like the interior VAT fields).'
        );

        $this->assertStringContainsString(
            "'cta_note' => isset(\$extra['cta_note']) ? (string) \$extra['cta_note'] : '',",
            $controller,
            'getSettings() must expose cta_note — the public settings/quotation '
            . 'API returns getSettings() whole, so this is what reaches Nuxt.'
        );

        $this->assertStringContainsString(
            "\$cleaned['cta_note'] = \$ctaNote;",
            $controller,
            'The parallel JSON settings sync must carry cta_note too.'
        );
    }

    public function test_component_renders_gold_note_under_cta_and_hides_when_empty(): void
    {
        $component = $this->source(self::COMPONENT_PATH);

        $ctaPosition = strpos($component, 'class="quote-calc-cta quote-summary-cta"');
        $notePosition = strpos($component, '<p v-if="ctaNote" class="quote-summary-cta-note">{{ ctaNote }}</p>');

        $this->assertNotFalse($ctaPosition);
        $this->assertNotFalse($notePosition, 'Note must render escaped (no v-html) and only when non-empty.');
        $this->assertGreaterThan($ctaPosition, $notePosition, 'Note must sit under the CTA button.');

        $this->assertStringContainsString(
            "(props.quotationConfig?.cta_note ?? fetchedCtaNote.value ?? '').trim()",
            $component,
            'Whitespace-only admin text must hide the element.'
        );

        $this->assertStringContainsString(
            'props.quotationConfig?.cta_note === undefined',
            $component,
            'Pages that do not pass quotationConfig must self-fetch settings/quotation '
            . 'so the note shows wherever the shared component is used.'
        );

        $this->assertMatchesRegularExpression(
            '/\.quote-summary-cta-note \{[^}]*color: #d6b36a;[^}]*font-size: clamp\(18px, 2vw, 20px\);[^}]*font-weight: 700;[^}]*white-space: pre-line;/s',
            $component,
            'Note must be prominent gold (theme #d6b36a), larger than body text, '
            . 'and preserve admin line breaks.'
        );
    }

    public function test_saving_quotation_settings_purges_frontend_proxy_cache(): void
    {
        // The Nuxt API proxy caches GET settings/quotation for 5 minutes;
        // without a purge on save, a freshly edited cta_note only shows
        // after the TTL expires. Both quotation settings screens share
        // that cache path, so both must purge after a successful save.
        foreach ([self::CONTROLLER_PATH, self::INTERIOR_CONTROLLER_PATH] as $path) {
            $controller = $this->source($path);

            $savePosition = strrpos($controller, '$response = $this->performUpdate([');
            $purgePosition = strpos($controller, '$this->purgeFrontendCacheAfterSettingsSave();');
            $returnPosition = strrpos($controller, 'return $response;');

            $this->assertNotFalse($savePosition, $path . ' must capture the performUpdate response.');
            $this->assertNotFalse(
                $purgePosition,
                $path . ' must purge the frontend proxy cache after saving, '
                . 'otherwise admin edits wait out the 5-minute proxy TTL.'
            );
            $this->assertNotFalse($returnPosition);
            $this->assertGreaterThan($savePosition, $purgePosition, 'Purge must run after the save.');
            $this->assertGreaterThan($purgePosition, $returnPosition, 'Purge must run before responding.');
        }

        $base = $this->source(self::BASE_CONTROLLER_PATH);

        $this->assertStringContainsString(
            'FrontendCacheService::purgeFrontendCache();',
            $base,
            'The shared helper must purge via the existing FrontendCacheService.'
        );

        $this->assertStringContainsString(
            "setting('weconstruction_auto_cache_refresh', 1)",
            $base,
            'Purge must respect the admin auto-cache-refresh toggle (default on), '
            . 'like FrontendSettingController and the content listener.'
        );

        $this->assertMatchesRegularExpression(
            '/try \{\s*FrontendCacheService::purgeFrontendCache\(\);\s*\} catch \(\\\\Throwable\) \{\s*\}/s',
            $base,
            'A purge failure must never break the admin save.'
        );
    }
}
