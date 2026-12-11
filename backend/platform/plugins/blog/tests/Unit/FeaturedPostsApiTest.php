<?php

namespace Botble\Blog\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Regression tests for the news page "Bài viết nổi bật" (featured posts) section.
 *
 * Requirement: checking "Is featured?" on a published post in admin must put
 * that post into the featured section of /tin-tuc, and that section paginates
 * (its own ?featured_page= param, separate from the archive's ?page=).
 *
 * Source-inspection style, like PostSchemaTest: CI runs the suite once with
 * all plugins activated and once with all deactivated, so a test that boots
 * blog models/routes or needs a seeded database would fail the second run.
 * Reading the source keeps it valid in both.
 *
 * @see ../../src/Http/Controllers/API/PostController.php
 * @see ../../../../../../frontend/app/pages/tin-tuc/index.vue
 */
class FeaturedPostsApiTest extends TestCase
{
    private const CONTROLLER_PATH = __DIR__ . '/../../src/Http/Controllers/API/PostController.php';

    private const NEWS_PAGE_PATH = __DIR__ . '/../../../../../../frontend/app/pages/tin-tuc/index.vue';

    private function source(string $path): string
    {
        $source = file_get_contents($path);

        $this->assertNotFalse($source, $path . ' must be readable.');

        return $source;
    }

    public function test_posts_api_filters_featured_published_posts_server_side(): void
    {
        $source = $this->source(self::CONTROLLER_PATH);

        $this->assertStringContainsString(
            "->where('status', BaseStatusEnum::PUBLISHED)",
            $source,
            'The public posts API must only return published posts.'
        );

        $this->assertStringContainsString(
            "if (\$request->boolean('is_featured')) {\n            \$query->where('is_featured', true);",
            $source,
            'is_featured=1 must filter to admin-flagged featured posts server-side, '
            . 'otherwise the featured section only sees flagged posts that happen '
            . 'to be among the newest page of all posts.'
        );
    }

    public function test_posts_api_pagination_inputs_are_clamped(): void
    {
        $source = $this->source(self::CONTROLLER_PATH);

        $this->assertStringContainsString(
            "max(1, min(\$request->integer('per_page', 10), 50))",
            $source,
            'per_page must be clamped so featured pagination meta stays sane.'
        );

        $this->assertStringContainsString(
            "max(1, \$request->integer('page', 1))",
            $source,
            'page must be clamped to at least 1.'
        );

        $this->assertStringContainsString(
            "\$query->orderBy('id', \$order);",
            $source,
            'Pagination needs the id tie-breaker so featured posts do not fall between pages.'
        );
    }

    public function test_news_page_featured_section_paginates_with_its_own_query_param(): void
    {
        if (! file_exists(self::NEWS_PAGE_PATH)) {
            $this->markTestSkipped('Frontend news page is not present in this checkout.');
        }

        $source = $this->source(self::NEWS_PAGE_PATH);

        $this->assertStringContainsString(
            'is_featured: 1',
            $source,
            'The featured section must request only is_featured posts from the API.'
        );

        $this->assertStringContainsString(
            'route.query.featured_page',
            $source,
            'Featured pagination must read ?featured_page= so it does not clash with the archive ?page=.'
        );

        $this->assertStringContainsString(
            'handleFeaturedPageChange',
            $source,
            'The featured section must render a pager wired to its own page state.'
        );

        $this->assertStringContainsString(
            ':page-count="featuredPageCount"',
            $source,
            'The featured pager page count must come from the featured API pagination meta.'
        );
    }
}
