<?php

namespace Botble\RealEstate\Tests\Unit;

use Botble\RealEstate\Models\WeconstructionRedirect;
use Botble\RealEstate\Supports\FrontendPermalink;
use PHPUnit\Framework\TestCase;

/**
 * SEO audit 2026-12-16: CMS-managed redirects validation/normalization
 * and frontend permalink mapping (admin.wecons.vn vs wecons.vn).
 */
class SeoAuditRedirectPermalinkTest extends TestCase
{
    public function test_source_path_normalization(): void
    {
        $this->assertSame('/danh-muc-san-pham', WeconstructionRedirect::normalizeSourcePath('danh-muc-san-pham'));
        $this->assertSame('/danh-muc-san-pham', WeconstructionRedirect::normalizeSourcePath('/danh-muc-san-pham/'));
        $this->assertSame('/a/b', WeconstructionRedirect::normalizeSourcePath('/a//b/'));
        $this->assertNull(WeconstructionRedirect::normalizeSourcePath('https://wecons.vn/x'));
        $this->assertNull(WeconstructionRedirect::normalizeSourcePath('//evil.example/x'));
        $this->assertNull(WeconstructionRedirect::normalizeSourcePath('/x?y=1'));
        $this->assertNull(WeconstructionRedirect::normalizeSourcePath('/x#frag'));
        $this->assertNull(WeconstructionRedirect::normalizeSourcePath(''));
    }

    public function test_target_url_normalization(): void
    {
        $this->assertSame('/mau-nha-dep', WeconstructionRedirect::normalizeTargetUrl('/mau-nha-dep/'));
        $this->assertSame('/lien-he#consultation-form', WeconstructionRedirect::normalizeTargetUrl('/lien-he#consultation-form'));
        $this->assertSame('https://wecons.vn/mau-nha-dep', WeconstructionRedirect::normalizeTargetUrl('https://wecons.vn/mau-nha-dep'));
        $this->assertNull(WeconstructionRedirect::normalizeTargetUrl('http://wecons.vn/x'));
        $this->assertNull(WeconstructionRedirect::normalizeTargetUrl('javascript:alert(1)'));
        $this->assertNull(WeconstructionRedirect::normalizeTargetUrl('//evil.example/x'));
    }

    public function test_validation_rejects_loops_and_bad_status_codes(): void
    {
        $this->assertTrue(WeconstructionRedirect::isValid('/danh-muc-san-pham', '/mau-nha-dep', 301));
        $this->assertTrue(WeconstructionRedirect::isValid('/san-pham', '/mau-nha-dep', 308));
        $this->assertContains('loop', WeconstructionRedirect::validationErrors('/mau-nha-dep', '/mau-nha-dep/', 301));
        $this->assertContains('status_code', WeconstructionRedirect::validationErrors('/a', '/b', 200));
        $this->assertContains('source_path', WeconstructionRedirect::validationErrors('https://x.vn/a', '/b', 301));
        $this->assertContains('target_url', WeconstructionRedirect::validationErrors('/a', 'http://x.vn/b', 301));
    }

    public function test_frontend_permalink_mapping(): void
    {
        $postUrl = FrontendPermalink::urlFor('Botble\Blog\Models\Post', 'chi-phi-xay-nha-tron-goi');
        $this->assertNotNull($postUrl);
        $this->assertStringEndsWith('/tin-tuc/chi-phi-xay-nha-tron-goi', $postUrl);
        $this->assertStringNotContainsString('admin.wecons.vn', $postUrl);
        $this->assertStringNotContainsString('/news/', $postUrl);

        $this->assertStringEndsWith(
            '/du-an/biet-thu-hien-dai',
            (string) FrontendPermalink::urlFor('Botble\RealEstate\Models\Project', 'biet-thu-hien-dai')
        );
        $this->assertStringEndsWith(
            '/mau-nha-dep/mau-nha-pho',
            (string) FrontendPermalink::urlFor('Botble\RealEstate\Models\Property', 'mau-nha-pho')
        );
        $this->assertNull(FrontendPermalink::urlFor('Botble\Page\Models\Page', 'gioi-thieu'));
    }

    public function test_rewrite_only_mapped_models(): void
    {
        $post = new class () {
        };
        // Anonymous class is unmapped: URL stays untouched.
        $this->assertSame(
            'https://admin.wecons.vn/news/chi-phi-xay-nha-tron-goi',
            FrontendPermalink::rewrite('https://admin.wecons.vn/news/chi-phi-xay-nha-tron-goi', $post)
        );

        $rewritten = FrontendPermalink::rewrite(
            'https://admin.wecons.vn/news/chi-phi-xay-nha-tron-goi',
            'Botble\Blog\Models\Post'
        );
        $this->assertStringEndsWith('/tin-tuc/chi-phi-xay-nha-tron-goi', $rewritten);
        $this->assertStringNotContainsString('admin.wecons.vn', $rewritten);
    }

    public function test_migration_and_routes_are_wired(): void
    {
        $migration = file_get_contents(__DIR__ . '/../../database/migrations/2026_12_16_000001_seo_audit_entity_service_redirects.php');
        $this->assertStringContainsString("Schema::create('weconstruction_redirects'", $migration);
        $this->assertStringContainsString("'/dich-vu/thi-cong-xay-dung', '/dich-vu/xay-nha-tron-goi'", $migration);
        $this->assertStringContainsString("'/danh-muc-san-pham', '/mau-nha-dep'", $migration);
        $this->assertStringContainsString("'service-xay-nha-tron-goi'", $migration);
        // Owner adds Facebook/TikTok later: migration must not set them.
        $this->assertStringNotContainsString('61596987098819', $migration);
        $this->assertStringNotContainsString('@wecons26', $migration);

        $adminRoutes = file_get_contents(__DIR__ . '/../../routes/admin/settings.php');
        $this->assertStringContainsString("'as' => 'redirects.index'", $adminRoutes);
        $this->assertStringContainsString("'permission' => 'real-estate.settings'", $adminRoutes);

        $apiRoutes = file_get_contents(__DIR__ . '/../../routes/api/public.php');
        $this->assertStringContainsString("Route::get('redirects', 'RedirectController@index')", $apiRoutes);
    }
}
