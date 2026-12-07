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

        // Hero sections always expose a mobile image field in the editor,
        // even when the stored content predates the "image_mobile" key,
        // and every item of the completed projects section always carries
        // a "project_id" key so the project picker can render for it.
        // This only adjusts the in-memory copy used to build the form;
        // nothing is written until the section itself is saved.
        foreach ($page->sections as $section) {
            $section->content = FrontendPageHelper::ensureHeroEditorContent(
                $section->content,
                $section->section_key,
                $section->section_type
            );
            $section->content = FrontendPageHelper::ensureCompletedProjectEditorContent(
                $section->content,
                $section->section_key,
                $section->section_type
            );
        }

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

        $reProjects = collect();
        try {
            $reProjects = \Botble\RealEstate\Models\Project::query()->orderBy('name')->get(['id', 'name']);
        } catch (\Throwable) {
        }

        return view('plugins/real-estate::settings.frontend-pages.edit', compact('page', 'pages', 'reCategories', 'blogCategories', 'reProjects'));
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
            'settings.estimate_barem' => ['nullable', 'array'],
        ]);

        $listingSettings = array_filter(
            $validated['settings']['listing'] ?? [],
            fn ($value) => $value !== null && $value !== ''
        );

        $settings = array_merge($page->settings ?? [], [
            'listing' => array_merge($page->settings['listing'] ?? [], $listingSettings),
        ]);

        if ($request->has('settings.estimate_barem')) {
            $settings['estimate_barem'] = $this->sanitizeEstimateBarem($request->input('settings.estimate_barem'));
        }

        $page->update([
            'name' => $validated['name'],
            'status' => $validated['status'],
            'seo' => array_merge($page->seo ?? [], $validated['seo']),
            'settings' => $settings,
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

    /**
     * Sanitize the estimate barem submitted from the pricing page editor:
     * keep only well-formed rows, slug-like keys and non-negative numbers.
     * The frontend merges the result over its static defaults, so partial
     * data is safe.
     */
    private function sanitizeEstimateBarem(mixed $input): array
    {
        if (! is_array($input)) {
            return [];
        }

        $key = fn (mixed $value): string => trim((string) preg_replace('/[^a-z0-9_]+/i', '_', (string) $value), '_');
        $text = fn (mixed $value): string => is_string($value) ? trim($value) : '';
        $number = fn (mixed $value): float => is_numeric($value) ? (float) $value : 0;

        $namedList = function (mixed $rows, bool $withPercent = false, bool $withExclusive = false) use ($key, $text, $number): array {
            $result = [];

            foreach (is_array($rows) ? $rows : [] as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $value = $key($row['value'] ?? '');

                if ($value === '') {
                    continue;
                }

                $item = [
                    'value' => $value,
                    'label' => $text($row['label'] ?? '') ?: $value,
                    'description' => $text($row['description'] ?? ''),
                ];

                if ($withPercent) {
                    $item['percent'] = $number($row['percent'] ?? 0);
                }

                if ($withExclusive) {
                    $item['exclusive'] = ! empty($row['exclusive']);
                }

                $result[] = $item;
            }

            return $result;
        };

        $prices = [];

        foreach (is_array($input['price_matrix'] ?? null) ? $input['price_matrix'] : [] as $type => $byOption) {
            $typeKey = $key($type);

            if ($typeKey === '' || ! is_array($byOption)) {
                continue;
            }

            foreach ($byOption as $option => $byPackage) {
                $optionKey = $key($option);

                if ($optionKey === '' || ! is_array($byPackage)) {
                    continue;
                }

                foreach ($byPackage as $package => $price) {
                    $packageKey = $key($package);

                    if ($packageKey !== '') {
                        $prices[$typeKey][$optionKey][$packageKey] = max(0, $number($price));
                    }
                }
            }
        }

        $rules = [];

        foreach (is_array($input['floor_surcharge_rules'] ?? null) ? $input['floor_surcharge_rules'] : [] as $rule) {
            if (! is_array($rule)) {
                continue;
            }

            $types = $rule['building_types'] ?? [];

            if (is_string($types)) {
                $types = explode(',', $types);
            }

            $types = array_values(array_filter(array_map(fn ($type) => $key($type), is_array($types) ? $types : [])));

            if ($types) {
                $rules[] = [
                    'building_types' => $types,
                    'min_floors' => max(0, (int) $number($rule['min_floors'] ?? 0)),
                    'max_floors' => max(0, (int) $number($rule['max_floors'] ?? 0)),
                    'percent' => $number($rule['percent'] ?? 0),
                ];
            }
        }

        return [
            'building_types' => $namedList($input['building_types'] ?? []),
            'construction_options' => $namedList($input['construction_options'] ?? [], false, true),
            'packages' => $namedList($input['packages'] ?? []),
            'basement_depths' => $namedList($input['basement_depths'] ?? [], true),
            'price_matrix' => $prices,
            'floor_surcharge_rules' => $rules,
            'max_floors' => min(100, max(1, (int) $number($input['max_floors'] ?? 18))),
            'max_basements' => min(20, max(0, (int) $number($input['max_basements'] ?? 3))),
            'mezzanine_percent' => min(100, max(0, $number($input['mezzanine_percent'] ?? 50))),
        ];
    }

    private function decodeContent(string $content): array
    {
        return FrontendPageHelper::decodeJsonString($content);
    }
}
