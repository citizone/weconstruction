<?php

namespace Botble\RealEstate\Http\Controllers\Settings;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Models\FrontendPage;
use Botble\RealEstate\Models\FrontendPageSection;
use Botble\RealEstate\Services\FrontendCacheService;
use Botble\RealEstate\Supports\FrontendPageDefaults;
use Botble\RealEstate\Supports\FrontendPageHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FrontendPageController extends BaseController
{
    public function index(): View
    {
        return $this->pagesIndex('general');
    }

    public function servicePages(): View
    {
        return $this->pagesIndex('service');
    }

    private function pagesIndex(string $pageType): View
    {
        return view('plugins/real-estate::settings.frontend-pages.index', [
            'pages' => FrontendPage::query()
                ->where('page_type', $pageType)
                ->withCount('sections')
                ->orderBy('name')
                ->get(),
            'pageType' => $pageType,
        ]);
    }

    public function edit(string $slug): View
    {
        $page = FrontendPage::query()->where('slug', $slug)->with('sections')->firstOrFail();
        $pages = FrontendPage::query()
            ->where('page_type', $page->page_type)
            ->orderBy('name')
            ->get(['slug', 'name']);

        $reCategories = collect();
        try {
            $reCategories = \Botble\RealEstate\Models\Category::query()->orderBy('name')->get(['id', 'name']);
        } catch (\Throwable) {
        }

        $blogCategories = collect();
        if (class_exists(\Botble\Blog\Models\Category::class)) {
            try {
                $blogCategories = \Botble\Blog\Models\Category::query()->orderBy('name')->get(['id', 'name']);
            } catch (\Throwable) {
            }
        }

        return view('plugins/real-estate::settings.frontend-pages.edit', compact('page', 'pages', 'reCategories', 'blogCategories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:frontend_pages,slug'],
            'name' => ['required', 'string', 'max:120'],
        ]);

        $page = FrontendPage::query()->create([
            ...$data,
            'page_type' => 'general',
            'status' => 'draft',
            'seo' => $this->emptySeo(),
        ]);

        return redirect()
            ->route('real-estate.settings.frontend-pages.edit', $page->slug)
            ->with('success_msg', trans('plugins/real-estate::real-estate.frontend_pages.created'));
    }

    public function storeService(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'route_slug' => ['required', 'string', 'max:110', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'name' => ['required', 'string', 'max:120'],
        ]);

        $slug = 'service-' . $validated['route_slug'];
        if (FrontendPage::query()->where('slug', $slug)->exists()) {
            return back()
                ->withErrors(['route_slug' => trans('plugins/real-estate::real-estate.frontend_pages.service_slug_exists')])
                ->withInput();
        }

        $page = FrontendPage::query()->create([
            'slug' => $slug,
            'name' => $validated['name'],
            'page_type' => 'service',
            'status' => 'draft',
            'seo' => array_merge($this->emptySeo(), [
                'title' => $validated['name'] . ' | WECONS',
                'canonical_url' => '/dich-vu/' . $validated['route_slug'],
            ]),
        ]);

        foreach (FrontendPageDefaults::serviceDetailSections([
            'title' => $validated['name'],
            'slug' => $validated['route_slug'],
        ]) as $section) {
            $page->sections()->create($section);
        }

        return redirect()
            ->route('real-estate.settings.frontend-pages.edit', $page->slug)
            ->with('success_msg', trans('plugins/real-estate::real-estate.frontend_pages.created'));
    }

    public function update(Request $request, string $slug): RedirectResponse
    {
        $page = FrontendPage::query()->where('slug', $slug)->firstOrFail();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'seo.title' => ['nullable', 'string', 'max:500'],
            'seo.description' => ['nullable', 'string', 'max:2000'],
            'seo.keywords' => ['nullable', 'string', 'max:2000'],
            'seo.canonical_url' => ['nullable', 'string', 'max:1000'],
            'seo.robots' => ['required', Rule::in(['index,follow', 'index,nofollow', 'noindex,follow', 'noindex,nofollow'])],
            'seo.og_title' => ['nullable', 'string', 'max:500'],
            'seo.og_description' => ['nullable', 'string', 'max:2000'],
            'seo.og_image' => ['nullable', 'string', 'max:1000'],
            'seo.twitter_card' => ['required', Rule::in(['summary', 'summary_large_image'])],
            'seo.twitter_title' => ['nullable', 'string', 'max:500'],
            'seo.twitter_description' => ['nullable', 'string', 'max:2000'],
            'seo.twitter_image' => ['nullable', 'string', 'max:1000'],
            'settings.listing.design_samples_per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'settings.listing.design_samples_sort' => ['nullable', Rule::in(['newest', 'oldest', 'name_asc', 'name_desc', 'featured'])],
        ]);

        $listingSettings = array_filter(
            $validated['settings']['listing'] ?? [],
            fn ($value) => $value !== null && $value !== ''
        );

        $page->update([
            'name' => $validated['name'],
            'status' => $validated['status'],
            'seo' => array_merge($page->seo ?? [], $validated['seo']),
            'settings' => array_merge($page->settings ?? [], [
                'listing' => array_merge($page->settings['listing'] ?? [], $listingSettings),
            ]),
        ]);

        try {
            FrontendCacheService::purgeBackendCache();
            FrontendCacheService::purgeFrontendCache();
        } catch (\Throwable) {
        }

        return redirect()
            ->route('real-estate.settings.frontend-pages.edit', $page->slug)
            ->with('success_msg', trans('plugins/real-estate::real-estate.frontend_pages.saved'));
    }

    public function storeSection(Request $request, string $slug): RedirectResponse
    {
        $page = FrontendPage::query()->where('slug', $slug)->firstOrFail();
        $validated = $request->validate([
            'section_key' => [
                'required',
                'string',
                'max:120',
                'regex:/^[a-z0-9_-]+$/',
                Rule::unique('frontend_page_sections', 'section_key')->where('page_id', $page->id),
            ],
            'section_type' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9_-]+$/'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
            'content' => ['nullable', 'string', 'max:50000'],
            'fields' => ['nullable', 'array'],
        ]);

        $content = FrontendPageHelper::normalizeContentInput($request, []);

        $page->sections()->create([
            'section_key' => $validated['section_key'],
            'section_type' => $validated['section_type'],
            'sort_order' => $validated['sort_order'],
            'content' => $content,
            'status' => 'published',
        ]);

        try {
            FrontendCacheService::purgeBackendCache();
            FrontendCacheService::purgeFrontendCache();
        } catch (\Throwable) {
        }

        return redirect()
            ->route('real-estate.settings.frontend-pages.edit', $page->slug)
            ->with('success_msg', trans('plugins/real-estate::real-estate.frontend_pages.section_created'));
    }

    public function updateSection(Request $request, string $slug, int $section): RedirectResponse
    {
        $page = FrontendPage::query()->where('slug', $slug)->firstOrFail();
        $sectionRecord = $page->sections()->findOrFail($section);
        $validated = $request->validate([
            'section_key' => [
                'required',
                'string',
                'max:120',
                'regex:/^[a-z0-9_-]+$/',
                Rule::unique('frontend_page_sections', 'section_key')
                    ->where('page_id', $page->id)
                    ->ignore($sectionRecord->id),
            ],
            'section_type' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9_-]+$/'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'content' => ['nullable', 'string', 'max:50000'],
            'fields' => ['nullable', 'array'],
        ]);

        $content = FrontendPageHelper::normalizeContentInput($request, $sectionRecord->content ?? []);

        $sectionRecord->update([
            'section_key' => $validated['section_key'],
            'section_type' => $validated['section_type'],
            'sort_order' => $validated['sort_order'],
            'status' => $validated['status'],
            'content' => $content,
        ]);

        try {
            FrontendCacheService::purgeBackendCache();
            FrontendCacheService::purgeFrontendCache();
        } catch (\Throwable) {
        }

        return redirect()
            ->route('real-estate.settings.frontend-pages.edit', $page->slug)
            ->with('success_msg', trans('plugins/real-estate::real-estate.frontend_pages.section_saved'));
    }

    public function destroySection(string $slug, int $section): RedirectResponse
    {
        $page = FrontendPage::query()->where('slug', $slug)->firstOrFail();
        $page->sections()->findOrFail($section)->delete();

        try {
            FrontendCacheService::purgeBackendCache();
            FrontendCacheService::purgeFrontendCache();
        } catch (\Throwable) {
        }

        return redirect()
            ->route('real-estate.settings.frontend-pages.edit', $page->slug)
            ->with('success_msg', trans('plugins/real-estate::real-estate.frontend_pages.section_deleted'));
    }

    public function destroy(string $slug): RedirectResponse
    {
        $page = FrontendPage::query()->where('slug', $slug)->firstOrFail();

        abort_if($page->slug === 'home', 422, trans('plugins/real-estate::real-estate.frontend_pages.home_cannot_delete'));

        $page->delete();

        try {
            FrontendCacheService::purgeBackendCache();
            FrontendCacheService::purgeFrontendCache();
        } catch (\Throwable) {
        }

        return redirect()
            ->route('real-estate.settings.frontend-pages')
            ->with('success_msg', trans('plugins/real-estate::real-estate.frontend_pages.deleted'));
    }

    private function emptySeo(): array
    {
        return [
            'title' => '',
            'description' => '',
            'keywords' => '',
            'canonical_url' => '',
            'robots' => 'index,follow',
            'og_title' => '',
            'og_description' => '',
            'og_image' => '',
            'twitter_card' => 'summary_large_image',
            'twitter_title' => '',
            'twitter_description' => '',
            'twitter_image' => '',
        ];
    }

    private function decodeContent(string $content): array
    {
        return FrontendPageHelper::decodeJsonString($content);
    }
}
