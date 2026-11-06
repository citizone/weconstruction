<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Media\Facades\RvMedia;
use Botble\RealEstate\Models\FrontendPage;
use Illuminate\Http\JsonResponse;

class FrontendPageApiController extends BaseController
{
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
                'message' => 'Frontend page not found.',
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
                    'content' => $this->resolveMedia($section->content ?? []),
                ])->values(),
            ],
            'message' => 'Frontend page retrieved successfully.',
        ]);
    }

    private function resolveMedia(array $content): array
    {
        foreach ($content as $key => $value) {
            if (is_array($value)) {
                $content[$key] = $this->resolveMedia($value);
                continue;
            }

            if (! is_string($value) || str_starts_with($value, '/') || preg_match('#^(?:https?:)?//#i', $value)) {
                continue;
            }

            if (preg_match('/(?:^|_)(?:image|poster|thumbnail)(?:_url|_src|_path)?$/i', (string) $key)) {
                $content[$key] = RvMedia::getImageUrl($value, null, false);
            } elseif (preg_match('/(?:^|_)video(?:_url|_src|_path)?$/i', (string) $key)) {
                $content[$key] = RvMedia::url($value);
            }
        }

        return $content;
    }
}
