<?php

namespace Botble\RealEstate\Supports;

use Botble\Media\Facades\RvMedia;
use Botble\RealEstate\Models\FrontendPage;
use Botble\RealEstate\Models\FrontendPageSection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use JsonException;

class FrontendPageHelper
{
    /**
     * Recursively resolve media paths into full URLs.
     */
    public static function resolveMedia(mixed $content): mixed
    {
        if (! is_array($content)) {
            return $content;
        }

        foreach ($content as $key => $value) {
            if (is_array($value)) {
                $content[$key] = self::resolveMedia($value);
                continue;
            }

            if (! is_string($value) || str_starts_with($value, '/') || preg_match('#^(?:https?:)?//#i', $value)) {
                continue;
            }

            if (self::isImageKey((string) $key)) {
                $content[$key] = RvMedia::getImageUrl($value, null, false);
            } elseif (self::isVideoKey((string) $key)) {
                $content[$key] = RvMedia::url($value);
            }
        }

        return $content;
    }

    /**
     * Check if a field key represents a category identifier or classification.
     */
    public static function isCategoryKey(string $key): bool
    {
        return (bool) preg_match('/(?:^|_)(?:category|category_id|cat_id|re_category_id)$/i', $key);
    }

    /**
     * Check if a field key represents an image.
     */
    public static function isImageKey(string $key): bool
    {
        // 'image' (or a synonym) as a word segment anywhere in the key, so
        // keys like image_mobile, mobile_image or hero_image_2x are images
        // too, not only keys ending exactly in _image/_url/_src/_path.
        return (bool) preg_match('/(?:^|_)(?:image|img|poster|thumbnail|thumb|banner|background|cover|photo|logo|icon)(?:_|$|[A-Z])/i', $key);
    }

    /**
     * Check if a string value itself looks like an image path/URL,
     * regardless of the key it is stored under.
     */
    public static function looksLikeImageValue(mixed $value): bool
    {
        return is_string($value)
            && (bool) preg_match('/\.(?:jpe?g|png|webp|gif|svg|avif)(?:\?.*)?$/i', trim($value));
    }

    /**
     * Check if a field key represents a video.
     */
    public static function isVideoKey(string $key): bool
    {
        return (bool) preg_match('/(?:^|_)video(?:_url|_src|_path)?$/i', $key);
    }

    /**
     * Check if a field key represents a multiline text area.
     */
    public static function isTextareaKey(string $key, mixed $value = null): bool
    {
        if (preg_match('/(?:^|_)(?:description|intro|text|quote|note|content|summary|body|address|keywords|license_note|map_iframe)(?:_.*)?$/i', $key)) {
            return true;
        }

        if (is_string($value) && (strlen($value) > 80 || str_contains($value, "\n"))) {
            return true;
        }

        return false;
    }

    /**
     * Get human-readable field label via localization.
     */
    public static function getFieldLabel(string $key): string
    {
        $langKey = 'plugins/real-estate::real-estate.fields.' . $key;
        $translated = trans($langKey);

        if ($translated !== $langKey && ! empty($translated)) {
            return $translated;
        }

        return ucwords(str_replace(['_', '-'], ' ', $key));
    }

    /**
     * Categorize section content fields into structured types for UI form generation.
     */
    public static function categorizeContentFields(mixed $content): array
    {
        if (is_string($content)) {
            $decoded = json_decode($content, true);
            $content = is_array($decoded) ? $decoded : [];
        } elseif (! is_array($content)) {
            $content = (array) $content;
        }

        $scalars = [];
        $stringArrays = [];
        $objectArrays = [];

        foreach ($content as $key => $value) {
            $strKey = (string) $key;
            $label = self::getFieldLabel($strKey);

            if (is_array($value)) {
                if (empty($value)) {
                    $stringArrays[$strKey] = [
                        'key' => $strKey,
                        'label' => $label,
                        'items' => [],
                    ];
                    continue;
                }

                $isAssoc = array_keys($value) !== range(0, count($value) - 1);
                if ($isAssoc) {
                    $objectArrays[$strKey] = [
                        'key' => $strKey,
                        'label' => $label,
                        'items' => [$value],
                        'is_object' => true,
                    ];
                    continue;
                }

                $isObjectArray = false;
                foreach ($value as $item) {
                    if (is_array($item)) {
                        $isObjectArray = true;
                        break;
                    }
                }

                if ($isObjectArray) {
                    $objectArrays[$strKey] = [
                        'key' => $strKey,
                        'label' => $label,
                        'items' => $value,
                        'is_object' => false,
                    ];
                } else {
                    $stringArrays[$strKey] = [
                        'key' => $strKey,
                        'label' => $label,
                        'items' => array_values($value),
                    ];
                }
            } else {
                $type = 'text';
                if (self::isCategoryKey($strKey)) {
                    $type = 'category';
                } elseif (self::isImageKey($strKey) || self::looksLikeImageValue($value)) {
                    $type = 'image';
                } elseif (self::isVideoKey($strKey)) {
                    $type = 'video';
                } elseif (self::isTextareaKey($strKey, $value)) {
                    $type = 'textarea';
                }

                $scalars[$strKey] = [
                    'key' => $strKey,
                    'label' => $label,
                    'type' => $type,
                    'value' => $value ?? '',
                ];
            }
        }

        return [
            'scalars' => $scalars,
            'string_arrays' => $stringArrays,
            'object_arrays' => $objectArrays,
        ];
    }

    /**
     * Whether a frontend page section is a hero/banner section.
     *
     * Every hero across the site uses the section key "hero"; its section
     * type is "hero" on general pages and "service_hero" on service
     * detail pages.
     */
    public static function isHeroSection(?string $sectionKey, ?string $sectionType): bool
    {
        if ($sectionKey === 'hero') {
            return true;
        }

        $type = (string) $sectionType;

        return $type === 'hero' || str_ends_with($type, '_hero');
    }

    /**
     * Guarantee the fields the section editor must always offer, even when
     * the stored content predates them.
     *
     * Hero sections always expose an "image_mobile" field: the visual
     * editor only renders controls for keys already present in the stored
     * content, so content saved before the unified mobile-image key
     * existed would otherwise show no mobile image upload at all. The
     * adjusted content is only used to build the edit form — nothing is
     * persisted until the admin actually saves the section.
     */
    public static function ensureHeroEditorContent(mixed $content, ?string $sectionKey, ?string $sectionType): mixed
    {
        if (! self::isHeroSection($sectionKey, $sectionType)) {
            return $content;
        }

        if (is_string($content)) {
            $decoded = json_decode($content, true);
            $content = is_array($decoded) ? $decoded : [];
        } elseif (! is_array($content)) {
            return $content;
        }

        if (array_key_exists('image_mobile', $content)) {
            return $content;
        }

        // Keep the mobile image next to the other hero images in the form.
        $afterKey = array_key_exists('poster', $content)
            ? 'poster'
            : (array_key_exists('image', $content) ? 'image' : null);

        $result = [];

        foreach ($content as $key => $value) {
            $result[$key] = $value;

            if ($key === $afterKey) {
                $result['image_mobile'] = '';
            }
        }

        if ($afterKey === null) {
            $result['image_mobile'] = '';
        }

        return $result;
    }

    /**
     * Whether a frontend page section is the home page's completed
     * projects section, whose items can be linked to a RealEstate project.
     */
    public static function isCompletedProjectSection(?string $sectionKey, ?string $sectionType): bool
    {
        return $sectionType === 'completed-project-section' || $sectionKey === 'completed-project-section';
    }

    /**
     * Guarantee every item of the completed projects section carries a
     * "project_id" key, so the visual editor can render the project
     * picker for it. Items saved before the picker existed have no such
     * key and would otherwise show no project control at all. As with the
     * hero content above, the adjusted content is only used to build the
     * edit form — nothing is persisted until the admin actually saves
     * the section.
     */
    public static function ensureCompletedProjectEditorContent(mixed $content, ?string $sectionKey, ?string $sectionType): mixed
    {
        if (! self::isCompletedProjectSection($sectionKey, $sectionType)) {
            return $content;
        }

        if (is_string($content)) {
            $decoded = json_decode($content, true);
            $content = is_array($decoded) ? $decoded : [];
        } elseif (! is_array($content)) {
            return $content;
        }

        $items = $content['items'] ?? null;

        if (! is_array($items) || $items === []) {
            return $content;
        }

        $isList = array_keys($items) === range(0, count($items) - 1);

        if ($isList) {
            foreach ($items as $index => $item) {
                if (is_array($item) && ! array_key_exists('project_id', $item)) {
                    // The picker goes first in the item form so it is the
                    // first thing the admin sees for each item.
                    $items[$index] = ['project_id' => ''] + $item;
                }
            }
        } elseif (! array_key_exists('project_id', $items)) {
            $items = ['project_id' => ''] + $items;
        }

        $content['items'] = $items;

        return $content;
    }

    /**
     * Normalize content input from either visual form fields or raw JSON string.
     */
    public static function normalizeContentInput(Request $request, array $originalContent = []): array
    {
        $rawJson = $request->input('content');
        if (is_string($rawJson) && trim($rawJson) !== '') {
            return self::decodeJsonString($rawJson);
        }

        if ($request->has('fields') && is_array($request->input('fields'))) {
            return self::sanitizeFields($request->input('fields'), $originalContent);
        }

        return $originalContent;
    }

    /**
     * Safely decode JSON string or throw friendly validation exception.
     */
    public static function decodeJsonString(string $content): array
    {
        $trimmed = trim($content);
        if (! str_starts_with($trimmed, '{') && ! str_starts_with($trimmed, '[')) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'content' => trans('plugins/real-estate::real-estate.frontend_pages.content_must_be_object'),
            ]);
        }

        try {
            $decoded = json_decode($trimmed, true, 512, JSON_THROW_ON_ERROR);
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

    /**
     * Format page data for RESTful API responses.
     */
    public static function formatPageForApi(FrontendPage $page): array
    {
        return [
            'id' => $page->id,
            'slug' => $page->slug,
            'name' => $page->name,
            'status' => $page->status,
            'seo' => self::resolveMedia($page->seo ?? []),
            'settings' => $page->settings ?? [],
            'sections_count' => $page->sections->count(),
            'sections' => $page->sections->map(fn ($section) => self::formatSectionForApi($section))->values()->all(),
            'updated_at' => $page->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Format section data for RESTful API responses.
     */
    public static function formatSectionForApi(FrontendPageSection $section): array
    {
        return [
            'id' => $section->id,
            'key' => $section->section_key,
            'type' => $section->section_type,
            'sort_order' => $section->sort_order,
            'status' => $section->status,
            'content' => self::resolveMedia($section->content ?? []),
            'updated_at' => $section->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Format collection of pages for RESTful API index endpoint.
     */
    public static function formatPagesListForApi(Collection $pages): array
    {
        return $pages->map(fn (FrontendPage $page) => [
            'id' => $page->id,
            'slug' => $page->slug,
            'name' => $page->name,
            'status' => $page->status,
            'seo_title' => $page->seo['title'] ?? $page->name,
            'seo_description' => $page->seo['description'] ?? '',
            'sections_count' => $page->sections_count ?? 0,
            'updated_at' => $page->updated_at?->toIso8601String(),
        ])->values()->all();
    }

    /**
     * Clean and merge structured fields.
     */
    protected static function sanitizeFields(array $fields, array $original = []): array
    {
        $result = $original;

        foreach ($fields as $key => $value) {
            if (is_array($value)) {
                $result[$key] = self::sanitizeFields($value, $original[$key] ?? []);
            } else {
                $result[$key] = is_string($value) ? trim($value) : $value;
            }
        }

        return $result;
    }

    /**
     * Friendly Vietnamese labels for section keys, shown in the admin page
     * editor so non-technical admins can find the right block to update.
     */
    public static function sectionLabel(string $key): string
    {
        $labels = [
            'hero' => 'Banner đầu trang',
            'metrics' => 'Số liệu nổi bật',
            'trust_intro' => 'Giới thiệu / Niềm tin',
            'services' => 'Danh sách dịch vụ',
            'benefits' => 'Lợi ích / Vì sao chọn WECONS',
            'featured_projects' => 'Dự án nổi bật',
            'journal' => 'Bài viết / Tạp chí',
            'knowledge' => 'Kiến thức / Nội dung giới thiệu',
            'estimate' => 'Dự toán / Báo giá',
            'process' => 'Quy trình làm việc',
            'gallery' => 'Thư viện hình ảnh / Mẫu thiết kế',
            'reasons' => 'Lý do lựa chọn',
            'cta' => 'Kêu gọi liên hệ (CTA)',
            'faq' => 'Câu hỏi thường gặp',
            'testimonials' => 'Đánh giá khách hàng',
            'contact' => 'Thông tin liên hệ',
            'intro' => 'Phần giới thiệu',
            'content' => 'Nội dung chính',
            'construction_content' => 'Nội dung trang Thi công (toàn bộ khối)',
        ];

        if (isset($labels[$key])) {
            return $labels[$key];
        }

        return ucfirst(str_replace(['_', '-'], ' ', $key));
    }
}
