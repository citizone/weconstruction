<?php

namespace Botble\RealEstate\Http\Controllers\Settings;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Models\FrontendPage;
use Botble\RealEstate\Models\FrontendPageSection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use JsonException;

class FrontendPageController extends BaseController
{
    public function index(): View
    {
        return view('plugins/real-estate::settings.frontend-pages.index', [
            'pages' => FrontendPage::query()->withCount('sections')->orderBy('name')->get(),
        ]);
    }

    public function edit(string $slug): View
    {
        $page = FrontendPage::query()->where('slug', $slug)->with('sections')->firstOrFail();

        return view('plugins/real-estate::settings.frontend-pages.edit', compact('page'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:frontend_pages,slug'],
            'name' => ['required', 'string', 'max:120'],
        ]);

        $page = FrontendPage::query()->create([
            ...$data,
            'status' => 'draft',
            'seo' => $this->emptySeo(),
        ]);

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
        ]);

        $page->update([
            'name' => $validated['name'],
            'status' => $validated['status'],
            'seo' => array_merge($page->seo ?? [], $validated['seo']),
        ]);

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
            'content' => ['required', 'string', 'max:50000'],
        ]);

        $content = $this->decodeContent($validated['content']);

        $page->sections()->create([
            ...$validated,
            'content' => $content,
            'status' => 'published',
        ]);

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
            'content' => ['required', 'string', 'max:50000'],
        ]);

        $sectionRecord->update([
            ...$validated,
            'content' => $this->decodeContent($validated['content']),
        ]);

        return redirect()
            ->route('real-estate.settings.frontend-pages.edit', $page->slug)
            ->with('success_msg', trans('plugins/real-estate::real-estate.frontend_pages.section_saved'));
    }

    public function destroySection(string $slug, int $section): RedirectResponse
    {
        $page = FrontendPage::query()->where('slug', $slug)->firstOrFail();
        $page->sections()->findOrFail($section)->delete();

        return redirect()
            ->route('real-estate.settings.frontend-pages.edit', $page->slug)
            ->with('success_msg', trans('plugins/real-estate::real-estate.frontend_pages.section_deleted'));
    }

    public function destroy(string $slug): RedirectResponse
    {
        $page = FrontendPage::query()->where('slug', $slug)->firstOrFail();

        abort_if($page->slug === 'home', 422, trans('plugins/real-estate::real-estate.frontend_pages.home_cannot_delete'));

        $page->delete();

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
        $trimmedContent = trim($content);
        if (! str_starts_with($trimmedContent, '{')) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'content' => trans('plugins/real-estate::real-estate.frontend_pages.content_must_be_object'),
            ]);
        }

        try {
            $decoded = json_decode($trimmedContent, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'content' => trans('plugins/real-estate::real-estate.frontend_pages.content_must_be_object'),
            ]);
        }

        if (! is_array($decoded)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'content' => trans('plugins/real-estate::real-estate.frontend_pages.content_must_be_object'),
            ]);
        }

        return $decoded;
    }
}
