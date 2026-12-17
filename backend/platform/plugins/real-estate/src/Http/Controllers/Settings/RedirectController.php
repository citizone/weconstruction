<?php

namespace Botble\RealEstate\Http\Controllers\Settings;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Models\WeconstructionRedirect;
use Botble\RealEstate\Services\FrontendCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class RedirectController extends BaseController
{
    public function index(Request $request): View
    {
        $this->pageTitle(trans('plugins/real-estate::real-estate.redirects.title'));

        // Migration chưa chạy/chạy dở trên production thì menu này vẫn
        // mở được kèm cảnh báo, thay vì 500 QueryException bảng không tồn tại.
        $tableMissing = ! Schema::hasTable('weconstruction_redirects');
        $editing = null;

        if (! $tableMissing && $request->filled('edit')) {
            $editing = WeconstructionRedirect::query()->find($request->integer('edit'));
        }

        return view('plugins/real-estate::settings.redirects.index', [
            'redirects' => $tableMissing
                ? collect()
                : WeconstructionRedirect::query()
                    ->orderByDesc('is_active')
                    ->orderBy('source_path')
                    ->get(),
            'editing' => $editing,
            'statusCodes' => WeconstructionRedirect::STATUS_CODES,
            'tableMissing' => $tableMissing,
        ]);
    }

    private function tableMissingResponse(): ?RedirectResponse
    {
        if (Schema::hasTable('weconstruction_redirects')) {
            return null;
        }

        return redirect()
            ->route('real-estate.settings.redirects.index')
            ->with('error_msg', trans('plugins/real-estate::real-estate.redirects.table_missing'));
    }

    public function store(Request $request): RedirectResponse
    {
        if ($response = $this->tableMissingResponse()) {
            return $response;
        }

        $data = $this->validatedData($request);

        WeconstructionRedirect::query()->create($data);

        $this->purgeFrontendCache();

        return redirect()
            ->route('real-estate.settings.redirects.index')
            ->with('success_msg', trans('plugins/real-estate::real-estate.redirects.created'));
    }

    public function update(Request $request, int $redirect): RedirectResponse
    {
        if ($response = $this->tableMissingResponse()) {
            return $response;
        }

        $model = WeconstructionRedirect::query()->findOrFail($redirect);

        $model->update($this->validatedData($request, $model));

        $this->purgeFrontendCache();

        return redirect()
            ->route('real-estate.settings.redirects.index')
            ->with('success_msg', trans('plugins/real-estate::real-estate.redirects.updated'));
    }

    public function toggle(int $redirect): RedirectResponse
    {
        if ($response = $this->tableMissingResponse()) {
            return $response;
        }

        $model = WeconstructionRedirect::query()->findOrFail($redirect);

        $model->update(['is_active' => ! $model->is_active]);

        $this->purgeFrontendCache();

        return redirect()
            ->route('real-estate.settings.redirects.index')
            ->with('success_msg', trans('plugins/real-estate::real-estate.redirects.updated'));
    }

    public function destroy(int $redirect): RedirectResponse
    {
        if ($response = $this->tableMissingResponse()) {
            return $response;
        }

        WeconstructionRedirect::query()->findOrFail($redirect)->delete();

        $this->purgeFrontendCache();

        return redirect()
            ->route('real-estate.settings.redirects.index')
            ->with('success_msg', trans('plugins/real-estate::real-estate.redirects.deleted'));
    }

    private function validatedData(Request $request, ?WeconstructionRedirect $existing = null): array
    {
        $validated = $request->validate([
            'source_path' => ['required', 'string', 'max:500'],
            'target_url' => ['required', 'string', 'max:1000'],
            'status_code' => ['required', 'integer', Rule::in(WeconstructionRedirect::STATUS_CODES)],
            'is_active' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $source = WeconstructionRedirect::normalizeSourcePath($validated['source_path']);
        $target = WeconstructionRedirect::normalizeTargetUrl($validated['target_url']);

        $errors = WeconstructionRedirect::validationErrors(
            $validated['source_path'],
            $validated['target_url'],
            $validated['status_code']
        );

        $messages = [];

        foreach ($errors as $error) {
            $messages[$error === 'loop' ? 'target_url' : $error][] =
                trans('plugins/real-estate::real-estate.redirects.errors.' . $error);
        }

        if ($source !== null) {
            $duplicate = WeconstructionRedirect::query()
                ->where('source_path', $source)
                ->when($existing, fn ($query) => $query->whereKeyNot($existing->getKey()))
                ->exists();

            if ($duplicate) {
                $messages['source_path'][] = trans('plugins/real-estate::real-estate.redirects.errors.duplicate');
            }
        }

        if ($messages !== []) {
            throw ValidationException::withMessages($messages);
        }

        return [
            'source_path' => $source,
            'target_url' => $target,
            'status_code' => (int) $validated['status_code'],
            'is_active' => $request->boolean('is_active', true),
            'note' => $validated['note'] ?? null,
        ];
    }

    private function purgeFrontendCache(): void
    {
        if (! (bool) setting('weconstruction_auto_cache_refresh', 1)) {
            return;
        }

        try {
            FrontendCacheService::purgeAndWarmCoreDeferred();
        } catch (\Throwable) {
            // A cache purge failure must never break saving a redirect.
        }
    }
}
