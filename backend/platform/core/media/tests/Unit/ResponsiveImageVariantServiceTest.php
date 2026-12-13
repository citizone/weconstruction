<?php

namespace Botble\Media\Tests\Unit;

use Botble\Media\Services\ResponsiveImageVariantService;
use Tests\TestCase;

class ResponsiveImageVariantServiceTest extends TestCase
{
    public function test_variant_path_sits_next_to_the_master_as_webp(): void
    {
        $this->assertSame(
            'projects-1/villa/hero-1920xauto.webp',
            ResponsiveImageVariantService::variantPath('projects-1/villa/hero.jpg', 1920)
        );
        $this->assertSame(
            'hero-480xauto.webp',
            ResponsiveImageVariantService::variantPath('hero.png', 480)
        );
    }

    public function test_derivatives_are_never_treated_as_masters(): void
    {
        $this->assertTrue(ResponsiveImageVariantService::isSupportedMaster('anh-website-wecons/5.jpg'));
        $this->assertTrue(ResponsiveImageVariantService::isSupportedMaster('projects-1/villa/hero.webp'));

        $this->assertFalse(ResponsiveImageVariantService::isSupportedMaster('anh-website-wecons/5-640xauto.webp'));
        $this->assertFalse(ResponsiveImageVariantService::isSupportedMaster('anh-website-wecons/5-150x150.jpg'));
        $this->assertFalse(ResponsiveImageVariantService::isSupportedMaster('anh-website-wecons/5-autox610.jpg'));
        $this->assertFalse(ResponsiveImageVariantService::isSupportedMaster('frontend-images/news/18-150x150-1.webp'));
        $this->assertFalse(ResponsiveImageVariantService::isSupportedMaster('frontend-images/news/19-1024xauto-1.webp'));
        $this->assertFalse(ResponsiveImageVariantService::isSupportedMaster('logo/logo.svg'));
        $this->assertFalse(ResponsiveImageVariantService::isSupportedMaster('video/intro.mp4'));
    }

    public function test_quality_rises_with_the_rung(): void
    {
        $this->assertSame(78, ResponsiveImageVariantService::qualityForWidth(480));
        $this->assertSame(80, ResponsiveImageVariantService::qualityForWidth(1024));
        $this->assertSame(82, ResponsiveImageVariantService::qualityForWidth(2560));
    }

    public function test_ladder_covers_phone_to_4k_hero(): void
    {
        $widths = app(ResponsiveImageVariantService::class)->widths();

        $this->assertSame([320, 480, 768, 1024, 1366, 1600, 1920, 2560], $widths);
    }
}
