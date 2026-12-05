<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Models\FrontendPage;
use Botble\RealEstate\Supports\FrontendPageHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FrontendPageApiController extends BaseController
{
    /**
     * Get list of published frontend pages
     */
    public function index(Request $request): JsonResponse
    {
        $pages = FrontendPage::query()
            ->where('status', 'published')
            ->withCount(['sections' => fn ($query) => $query->where('status', 'published')])
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => FrontendPageHelper::formatPagesListForApi($pages),
            'message' => trans('plugins/real-estate::real-estate.frontend_pages.pages_retrieved_successfully'),
        ]);
    }

    /**
     * Get detail of a published frontend page with its sections
     */
    public function show(string $slug): JsonResponse
    {
        $page = FrontendPage::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->with(['sections' => fn ($query) => $query->where('status', 'published')->orderBy('sort_order')])
            ->first();

        if (! $page) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => trans('plugins/real-estate::real-estate.frontend_pages.page_not_found'),
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'slug' => $page->slug,
                'name' => $page->name,
                'seo' => $page->seo ?? [],
                'sections' => $page->sections->map(fn ($section) => [
                    'key' => $section->section_key,
                    'type' => $section->section_type,
                    'content' => FrontendPageHelper::resolveMedia($section->content ?? []),
                ])->values(),
            ],
            'message' => trans('plugins/real-estate::real-estate.frontend_pages.page_retrieved_successfully'),
        ]);
    }

    /**
     * Get the detailed construction estimate barem configured on the pricing page.
     */
    public function estimateBarem(): JsonResponse
    {
        $page = FrontendPage::query()
            ->where('slug', 'pricing')
            ->where('status', 'published')
            ->first();

        if (! $page) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => trans('plugins/real-estate::real-estate.frontend_pages.page_not_found'),
            ], 404);
        }

        $barem = $page->settings['estimate_barem'] ?? null;
        if (! is_array($barem) || $barem === []) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => trans('plugins/real-estate::real-estate.frontend_pages.estimate_barem_not_configured'),
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $barem,
            'message' => trans('plugins/real-estate::real-estate.frontend_pages.estimate_barem_retrieved_successfully'),
        ]);
    }

    /**
     * Get a specific section of a frontend page
     */
    public function getSection(string $slug, string $key): JsonResponse
    {
        $page = FrontendPage::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->first();

        if (! $page) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => trans('plugins/real-estate::real-estate.frontend_pages.page_not_found'),
            ], 404);
        }

        $section = $page->sections()
            ->where('section_key', $key)
            ->where('status', 'published')
            ->first();

        if (! $section) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => trans('plugins/real-estate::real-estate.frontend_pages.section_not_found'),
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'key' => $section->section_key,
                'type' => $section->section_type,
                'content' => FrontendPageHelper::resolveMedia($section->content ?? []),
            ],
            'message' => trans('plugins/real-estate::real-estate.frontend_pages.section_retrieved_successfully'),
        ]);
    }
}
