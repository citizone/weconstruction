<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Blog\Models\Post;
use Botble\Blog\Models\Category as BlogCategory;
use Botble\Contact\Models\Contact;
use Botble\Media\Facades\RvMedia;
use Botble\RealEstate\Http\Controllers\Settings\CostEstimationSettingController;
use Botble\RealEstate\Models\Category as PropertyCategory;
use Botble\RealEstate\Models\Consult;
use Botble\RealEstate\Models\FrontendPage;
use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Property;
use Botble\RealEstate\Models\WeconstructionGeneralSetting;
use Botble\RealEstate\Supports\FrontendPageHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PageApiController extends BaseController
{
    /**
     * Resolve media relative path to public absolute URL
     */
    protected function resolveMediaUrl(?string $path, ?string $fallback = null): ?string
    {
        if (empty($path)) {
            return $fallback;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//')) {
            return $path;
        }

        if (class_exists(RvMedia::class)) {
            return RvMedia::getImageUrl($path, $fallback, false);
        }

        return $path;
    }

    /**
     * Helper to decode JSON settings with fallback
     */
    protected function getDecodedSetting(string $key, array $fallback = []): array
    {
        $raw = setting($key);
        if (is_array($raw)) {
            return $raw;
        }
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && ! empty($decoded)) {
                return $decoded;
            }
        }
        return $fallback;
    }

    /**
     * 1. Home Page RESTful API
     */
    public function home(): JsonResponse
    {
        $defaultMetrics = (array) trans('plugins/real-estate::real-estate.defaults.metrics');
        $defaultHomeValues = (array) trans('plugins/real-estate::real-estate.defaults.home_values');
        $defaultServices = (array) trans('plugins/real-estate::real-estate.defaults.services');

        $featuredProperties = Property::query()
            ->where('status', 'selling')
            ->latest('id')
            ->limit(6)
            ->get(['id', 'name', 'images', 'price', 'number_bedroom', 'number_bathroom', 'number_floor', 'square']);

        $featuredProjects = Project::query()
            ->where('status', 'selling')
            ->latest('id')
            ->limit(4)
            ->get(['id', 'name', 'images', 'price_from', 'price_to']);

        $latestPosts = class_exists(Post::class)
            ? Post::query()->where('status', 'published')->latest('id')->limit(3)->get(['id', 'name', 'image', 'description', 'created_at'])
            : [];

        $data = [
            'hero' => [
                'title' => setting('weconstruction_hero_title', trans('plugins/real-estate::real-estate.defaults.hero_title')),
                'subtitle' => setting('weconstruction_hero_subtitle', trans('plugins/real-estate::real-estate.defaults.hero_subtitle')),
                'banner_image' => $this->resolveMediaUrl(setting('weconstruction_hero_banner_image'), $this->resolveMediaUrl('banners/bg-3.webp')),
                'video_url' => setting('weconstruction_hero_video_url', trans('plugins/real-estate::real-estate.defaults.hero_video_url')),
                'cta_text' => setting('weconstruction_header_cta_text', trans('plugins/real-estate::real-estate.defaults.header_cta_text')),
                'cta_link' => setting('weconstruction_header_cta_link', trans('plugins/real-estate::real-estate.defaults.header_cta_link')),
            ],
            'metrics' => $this->getDecodedSetting('weconstruction_metrics_json', $defaultMetrics),
            'trust_intro' => [
                'image' => $this->resolveMediaUrl(setting('weconstruction_trust_intro_image'), $this->resolveMediaUrl('banners/bg-3.webp')),
                'values' => $this->getDecodedSetting('weconstruction_home_values_json', $defaultHomeValues),
            ],
            'services' => $this->getDecodedSetting('weconstruction_service_highlights_json', $defaultServices),
            'featured_models' => $featuredProperties,
            'featured_projects' => $featuredProjects,
            'latest_posts' => $latestPosts,
            'cost_estimation_preview' => CostEstimationSettingController::getSettings(),
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => trans('plugins/real-estate::real-estate.api_messages.home_retrieved'),
        ]);
    }

    /**
     * 2. About Us Page RESTful API
     */
    public function about(): JsonResponse
    {
        $defaultCompanyValues = (array) trans('plugins/real-estate::real-estate.defaults.company_values');

        $defaultStory = [
            'history_title' => trans('plugins/real-estate::real-estate.defaults.about_history_title'),
            'history_badge' => trans('plugins/real-estate::real-estate.defaults.about_history_badge'),
            'history_description' => trans('plugins/real-estate::real-estate.defaults.about_history_description'),
            'history_image' => $this->resolveMediaUrl(setting('weconstruction_about_vision_image'), $this->resolveMediaUrl('about/imae-home-1.webp')),
            'milestones' => (array) trans('plugins/real-estate::real-estate.defaults.about_milestones'),
            'vision_title' => trans('plugins/real-estate::real-estate.defaults.about_vision_title'),
            'vision_description' => trans('plugins/real-estate::real-estate.defaults.about_vision_description'),
            'vision_image' => $this->resolveMediaUrl(setting('weconstruction_about_vision_image'), $this->resolveMediaUrl('about/imae-home-1.webp')),
            'mission_title' => trans('plugins/real-estate::real-estate.defaults.about_mission_title'),
            'mission_description' => trans('plugins/real-estate::real-estate.defaults.about_mission_description'),
            'mission_image' => $this->resolveMediaUrl(setting('weconstruction_about_mission_image'), $this->resolveMediaUrl('about/image-1.webp')),
        ];

        $data = [
            'banner' => $this->resolveMediaUrl(setting('weconstruction_about_banner'), $this->resolveMediaUrl('banners/bg-3.webp')),
            'overview' => [
                'title' => trans('plugins/real-estate::real-estate.defaults.about_overview_title'),
                'subtitle' => trans('plugins/real-estate::real-estate.defaults.about_overview_subtitle'),
                'description' => trans('plugins/real-estate::real-estate.defaults.about_overview_description'),
                'image' => $this->resolveMediaUrl(setting('weconstruction_about_overview_image'), $this->resolveMediaUrl('banners/bg-3.webp')),
            ],
            'story' => $this->getDecodedSetting('weconstruction_about_story_json', $defaultStory),
            'portfolio' => [
                'title' => trans('plugins/real-estate::real-estate.defaults.about_portfolio_title'),
                'description' => trans('plugins/real-estate::real-estate.defaults.about_portfolio_description'),
                'image' => $this->resolveMediaUrl(setting('weconstruction_about_portfolio_image'), $this->resolveMediaUrl('about/image-2.webp')),
            ],
            'company_values' => $this->getDecodedSetting('weconstruction_company_values_json', $defaultCompanyValues),
            'metrics' => $this->getDecodedSetting('weconstruction_metrics_json', []),
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => trans('plugins/real-estate::real-estate.api_messages.about_retrieved'),
        ]);
    }

    /**
     * 3. Services Page RESTful API
     */
    public function services(): JsonResponse
    {
        $defaultServices = (array) trans('plugins/real-estate::real-estate.defaults.services');
        $defaultProcess = (array) trans('plugins/real-estate::real-estate.defaults.process');

        $data = [
            'banner' => $this->resolveMediaUrl(setting('weconstruction_services_banner'), $this->resolveMediaUrl('banners/pg.webp')),
            'title' => setting('weconstruction_services_title', trans('plugins/real-estate::real-estate.defaults.services_title')),
            'subtitle' => trans('plugins/real-estate::real-estate.defaults.services_subtitle'),
            'services' => $this->getDecodedSetting('weconstruction_service_highlights_json', $defaultServices),
            'process_steps' => $this->getDecodedSetting('weconstruction_process_steps_json', $defaultProcess),
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => trans('plugins/real-estate::real-estate.api_messages.services_retrieved'),
        ]);
    }

    /**
     * 4. Single Service Details RESTful API
     */
    public function serviceDetail(string $slug): JsonResponse
    {
        $services = $this->services()->getData(true)['data']['services'] ?? [];
        $found = null;
        foreach ($services as $srv) {
            $srvSlug = $srv['slug'] ?? Str::slug($srv['title'] ?? '');
            if ($srvSlug === $slug || ($srv['title'] ?? '') === $slug) {
                $found = $srv;
                break;
            }
        }

        if (! $found) {
            return response()->json([
                'success' => false,
                'message' => trans('plugins/real-estate::real-estate.defaults.service_not_found'),
            ], 404);
        }

        $relatedProjects = Project::query()
            ->where('status', 'selling')
            ->latest('id')
            ->limit(4)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'service' => $found,
                'banner' => $this->resolveMediaUrl(setting('weconstruction_services_banner'), $this->resolveMediaUrl('banners/pg.webp')),
                'related_projects' => $relatedProjects,
            ],
            'message' => trans('plugins/real-estate::real-estate.api_messages.service_detail_retrieved'),
        ]);
    }

    /**
     * 5. Architecture & Construction Projects Page RESTful API
     */
    public function projects(Request $request): JsonResponse
    {
        $query = Project::query()->where('status', 'selling');

        if ($request->has('category_id') && is_numeric($request->input('category_id'))) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('re_categories.id', $request->input('category_id'));
            });
        }

        if ($request->has('search')) {
            $search = trim((string) $request->input('search'));
            $query->where('name', 'LIKE', "%{$search}%");
        }

        $perPage = (int) $request->input('per_page', 9);
        $projects = $query->with(['investor', 'categories'])
            ->withCount('properties')
            ->latest('id')
            ->paginate($perPage);

        $categories = PropertyCategory::query()->where('status', 'published')->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'data' => [
                'banner' => $this->resolveMediaUrl(setting('weconstruction_projects_banner'), $this->resolveMediaUrl('banners/pg.webp')),
                'title' => setting('weconstruction_projects_title', trans('plugins/real-estate::real-estate.defaults.projects_title')),
                'subtitle' => setting('weconstruction_projects_subtitle', trans('plugins/real-estate::real-estate.defaults.projects_subtitle')),
                'categories' => $categories,
                'projects' => $projects,
            ],
            'message' => trans('plugins/real-estate::real-estate.api_messages.projects_retrieved'),
        ]);
    }

    /**
     * 6. Single Project Detail RESTful API
     */
    public function projectDetail(string $slugOrId): JsonResponse
    {
        $project = Project::query()
            ->when(is_numeric($slugOrId), function ($q) use ($slugOrId) {
                $q->where('id', $slugOrId);
            }, function ($q) use ($slugOrId) {
                $q->whereHas('slugable', function ($sub) use ($slugOrId) {
                    $sub->where('key', $slugOrId);
                });
            })
            ->with(['investor', 'features', 'facilities', 'categories', 'styles', 'customFields.customField'])
            ->first();

        if (! $project) {
            return response()->json([
                'success' => false,
                'message' => trans('plugins/real-estate::real-estate.defaults.project_not_found'),
            ], 404);
        }

        // Expose custom fields in the same {id, name, value} shape as ProjectResource
        // (the raw relation would serialize extra columns and override this key).
        $project->setAttribute('custom_fields', $project->customFields
            ->map(fn ($field) => [
                'id' => $field->id,
                'name' => $field->customField?->name ?: $field->name,
                'value' => $field->value,
            ])
            ->values()
            ->all());
        $project->unsetRelation('customFields');

        $properties = Property::query()
            ->where('project_id', $project->id)
            ->where('status', 'selling')
            ->latest('id')
            ->get();

        $relatedProjects = Project::query()
            ->where('id', '!=', $project->id)
            ->where('status', 'selling')
            ->latest('id')
            ->limit(3)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'project' => $project,
                'properties' => $properties,
                'related_projects' => $relatedProjects,
            ],
            'message' => trans('plugins/real-estate::real-estate.api_messages.project_detail_retrieved'),
        ]);
    }

    /**
     * 7. House Models / Mẫu Nhà Page RESTful API
     */
    public function models(Request $request): JsonResponse
    {
        $query = Property::query()->where('status', 'selling');

        if ($request->has('category_id') && is_numeric($request->input('category_id'))) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('re_categories.id', $request->input('category_id'));
            });
        }

        if ($request->has('bedroom') && is_numeric($request->input('bedroom'))) {
            $query->where('number_bedroom', '>=', $request->input('bedroom'));
        }

        if ($request->has('floor') && is_numeric($request->input('floor'))) {
            $query->where('number_floor', $request->input('floor'));
        }

        $perPage = (int) $request->input('per_page', 9);
        $models = $query->latest('id')->paginate($perPage);

        $categories = PropertyCategory::query()->where('status', 'published')->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'data' => [
                'banner' => $this->resolveMediaUrl(setting('weconstruction_models_banner'), $this->resolveMediaUrl('banners/pg.webp')),
                'title' => setting('weconstruction_models_title', trans('plugins/real-estate::real-estate.defaults.models_title')),
                'subtitle' => setting('weconstruction_models_subtitle', trans('plugins/real-estate::real-estate.defaults.models_subtitle')),
                'categories' => $categories,
                'models' => $models,
            ],
            'message' => trans('plugins/real-estate::real-estate.api_messages.models_retrieved'),
        ]);
    }

    /**
     * 6. Single House Model Detail RESTful API
     */
    public function modelDetail(string $slugOrId): JsonResponse
    {
        $model = Property::query()
            ->when(is_numeric($slugOrId), function ($q) use ($slugOrId) {
                $q->where('id', $slugOrId);
            }, function ($q) use ($slugOrId) {
                $q->whereHas('slugable', function ($sub) use ($slugOrId) {
                    $sub->where('key', $slugOrId);
                });
            })
            ->with(['features', 'facilities', 'categories'])
            ->first();

        if (! $model) {
            return response()->json([
                'success' => false,
                'message' => trans('plugins/real-estate::real-estate.defaults.model_not_found'),
            ], 404);
        }

        $relatedModels = Property::query()
            ->where('id', '!=', $model->id)
            ->where('status', 'selling')
            ->latest('id')
            ->limit(3)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'model' => $model,
                'related_models' => $relatedModels,
            ],
            'message' => trans('plugins/real-estate::real-estate.api_messages.model_detail_retrieved'),
        ]);
    }

    /**
     * 7. Pricing & Cost Estimation Page RESTful API
     */
    public function pricing(): JsonResponse
    {
        $config = CostEstimationSettingController::getSettings();

        $data = [
            'banner' => $this->resolveMediaUrl(setting('weconstruction_pricing_banner'), $this->resolveMediaUrl('banners/pg.webp')),
            'title' => trans('plugins/real-estate::real-estate.defaults.pricing_title'),
            'subtitle' => trans('plugins/real-estate::real-estate.defaults.pricing_subtitle'),
            'estimation_config' => $config,
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => trans('plugins/real-estate::real-estate.api_messages.pricing_retrieved'),
        ]);
    }

    /**
     * 9. Process / Quy Trình Page RESTful API
     */
    public function process(): JsonResponse
    {
        $defaultProcess = (array) trans('plugins/real-estate::real-estate.defaults.process');

        $data = [
            'banner' => $this->resolveMediaUrl(setting('weconstruction_process_banner'), $this->resolveMediaUrl('banners/pg.webp')),
            'eyebrow' => trans('plugins/real-estate::real-estate.process_page.section_eyebrow'),
            'title' => trans('plugins/real-estate::real-estate.process_page.hero_title'),
            'title_accent' => trans('plugins/real-estate::real-estate.process_page.hero_title_accent'),
            'description' => trans('plugins/real-estate::real-estate.process_page.hero_desc'),
            'steps' => $this->getDecodedSetting('weconstruction_process_steps_json', $defaultProcess),
            'end_cta' => [
                'text' => trans('plugins/real-estate::real-estate.process_page.end_text'),
                'cta_label' => trans('plugins/real-estate::real-estate.process_page.end_cta'),
                'cta_link' => '/lien-he#consultation-form',
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => trans('plugins/real-estate::real-estate.api_messages.process_retrieved'),
        ]);
    }

    /**
     * 10. Blogs / News Page RESTful API
     */
    public function blogs(Request $request): JsonResponse
    {
        if (! class_exists(Post::class)) {
            return response()->json(['success' => false, 'message' => trans('plugins/real-estate::real-estate.api_messages.blog_plugin_not_installed')], 404);
        }

        $query = Post::query()->where('status', 'published');

        if ($request->has('category_id') && is_numeric($request->input('category_id'))) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('categories.id', $request->input('category_id'));
            });
        }

        if ($request->has('search')) {
            $search = trim((string) $request->input('search'));
            $query->where('name', 'LIKE', "%{$search}%");
        }

        $perPage = (int) $request->input('per_page', 9);
        $posts = $query->latest('id')->paginate($perPage);

        $categories = class_exists(BlogCategory::class)
            ? BlogCategory::query()->where('status', 'published')->get(['id', 'name'])
            : [];

        $featuredPost = Post::query()->where('status', 'published')->where('is_featured', 1)->first()
            ?: Post::query()->where('status', 'published')->latest('id')->first();

        return response()->json([
            'success' => true,
            'data' => [
                'banner' => $this->resolveMediaUrl(setting('weconstruction_news_banner'), $this->resolveMediaUrl('banners/pg.webp')),
                'title' => setting('weconstruction_blogs_title', trans('plugins/real-estate::real-estate.defaults.blogs_title')),
                'subtitle' => setting('weconstruction_blogs_subtitle', trans('plugins/real-estate::real-estate.defaults.blogs_subtitle')),
                'featured_post' => $featuredPost,
                'categories' => $categories,
                'posts' => $posts,
            ],
            'message' => trans('plugins/real-estate::real-estate.api_messages.blogs_retrieved'),
        ]);
    }

    /**
     * 9. Single Blog Detail RESTful API
     */
    public function blogDetail(string $slugOrId): JsonResponse
    {
        if (! class_exists(Post::class)) {
            return response()->json(['success' => false, 'message' => trans('plugins/real-estate::real-estate.api_messages.blog_plugin_not_installed')], 404);
        }

        $post = Post::query()
            ->when(is_numeric($slugOrId), function ($q) use ($slugOrId) {
                $q->where('id', $slugOrId);
            }, function ($q) use ($slugOrId) {
                $q->whereHas('slugable', function ($sub) use ($slugOrId) {
                    $sub->where('key', $slugOrId);
                });
            })
            ->with(['categories', 'tags'])
            ->first();

        if (! $post) {
            return response()->json([
                'success' => false,
                'message' => trans('plugins/real-estate::real-estate.defaults.post_not_found'),
            ], 404);
        }

        $relatedPosts = Post::query()
            ->where('id', '!=', $post->id)
            ->where('status', 'published')
            ->latest('id')
            ->limit(3)
            ->get(['id', 'name', 'image', 'description', 'created_at']);

        return response()->json([
            'success' => true,
            'data' => [
                'post' => $post,
                'related_posts' => $relatedPosts,
            ],
            'message' => trans('plugins/real-estate::real-estate.api_messages.post_detail_retrieved'),
        ]);
    }

    /**
     * 10. Contact Page RESTful API
     */
    public function contact(): JsonResponse
    {
        $data = [
            'banner' => $this->resolveMediaUrl(setting('weconstruction_contact_banner'), $this->resolveMediaUrl('banners/pg.webp')),
            'hotline' => setting('weconstruction_hotline', trans('plugins/real-estate::real-estate.defaults.hotline')),
            'phone_secondary' => setting('weconstruction_phone_secondary', trans('plugins/real-estate::real-estate.defaults.phone_secondary')),
            'contact_email' => setting('weconstruction_contact_email', trans('plugins/real-estate::real-estate.defaults.contact_email')),
            'email_support' => setting('weconstruction_email_support', trans('plugins/real-estate::real-estate.defaults.email_support')),
            'address' => setting('weconstruction_address', trans('plugins/real-estate::real-estate.defaults.address')),
            'working_hours' => setting('weconstruction_working_hours', trans('plugins/real-estate::real-estate.defaults.working_hours')),
            'map_iframe' => setting('weconstruction_map_iframe', trans('plugins/real-estate::real-estate.defaults.map_iframe')),
            'social' => [
                'zalo' => setting('weconstruction_social_zalo', trans('plugins/real-estate::real-estate.defaults.social_zalo')),
                'facebook' => setting('weconstruction_social_facebook', trans('plugins/real-estate::real-estate.defaults.social_facebook')),
                'tiktok' => setting('weconstruction_social_tiktok', trans('plugins/real-estate::real-estate.defaults.social_tiktok')),
                'youtube' => setting('weconstruction_social_youtube', trans('plugins/real-estate::real-estate.defaults.social_youtube')),
            ],
            'sidebar_image' => $this->resolveMediaUrl(setting('weconstruction_contact_sidebar_image'), $this->resolveMediaUrl('services/image-3.webp')),
            'qr_zalo_image' => $this->resolveMediaUrl('qr-zl/zalo-qr.webp'),
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => trans('plugins/real-estate::real-estate.api_messages.contact_retrieved'),
        ]);
    }

    /**
     * 11. General Layout (Brand, Header, Footer) RESTful API
     */
    public function general(): JsonResponse
    {
        $defaultHeaderNav = (array) trans('plugins/real-estate::real-estate.defaults.navigation_header');
        $defaultExploreLinks = (array) trans('plugins/real-estate::real-estate.defaults.navigation_explore');
        $defaultServicesLinks = (array) trans('plugins/real-estate::real-estate.defaults.navigation_services');

        $data = [
            'logo' => $this->resolveMediaUrl(setting('weconstruction_logo', 'logo/logo.webp'), $this->resolveMediaUrl('logo/logo.webp')),
            'logo_dark' => $this->resolveMediaUrl(setting('weconstruction_logo_dark', 'logo/logo.webp'), $this->resolveMediaUrl('logo/logo.webp')),
            'favicon' => $this->resolveMediaUrl(setting('weconstruction_favicon', 'logo/favicon.ico'), $this->resolveMediaUrl('logo/favicon.ico')),
            'header_cta_text' => setting('weconstruction_header_cta_text', trans('plugins/real-estate::real-estate.defaults.header_cta_text')),
            'header_cta_link' => setting('weconstruction_header_cta_link', trans('plugins/real-estate::real-estate.defaults.header_cta_link')),
            'header_nav' => $this->getDecodedSetting('weconstruction_header_nav_json', $defaultHeaderNav),
            'footer_company_name' => setting('weconstruction_footer_company_name', trans('plugins/real-estate::real-estate.defaults.footer_company_name')),
            'footer_tax_id' => setting('weconstruction_footer_tax_id', trans('plugins/real-estate::real-estate.defaults.footer_tax_id')),
            'footer_about_text' => setting('weconstruction_footer_about_text', trans('plugins/real-estate::real-estate.defaults.footer_about_text')),
            'footer_copyright' => setting('weconstruction_footer_copyright', trans('plugins/real-estate::real-estate.defaults.footer_copyright')),
            'footer_explore_links' => $this->getDecodedSetting('weconstruction_footer_explore_links_json', $defaultExploreLinks),
            'footer_services_links' => $this->getDecodedSetting('weconstruction_footer_services_links_json', $defaultServicesLinks),
            'general_settings' => WeconstructionGeneralSetting::getSettings(),
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => trans('plugins/real-estate::real-estate.api_messages.general_retrieved'),
        ]);
    }

    /**
     * 11b. Ahrefs & Analytics Tracking RESTful API
     */
    public function analytics(): JsonResponse
    {
        $gs = WeconstructionGeneralSetting::getSettings();
        $data = [
            'ahrefs_analytics_key' => $gs['ahrefs_analytics_key'] ?? '1inyAPLurw5U9kqE9BIvuQ',
            'ahrefs_analytics_enabled' => (bool) ($gs['ahrefs_analytics_enabled'] ?? true),
            'ahrefs_analytics_src' => $gs['ahrefs_analytics_src'] ?? 'https://analytics.ahrefs.com/analytics.js',
            'ahrefs_custom_script' => $gs['ahrefs_custom_script'] ?? '<script src="https://analytics.ahrefs.com/analytics.js" data-key="1inyAPLurw5U9kqE9BIvuQ" async></script>',
            'gtag_id' => $gs['gtag_id'] ?? 'G-1JMDD7P3N3',
            'custom_header_script' => $gs['custom_header_script'] ?? null,
            'custom_body_script' => $gs['custom_body_script'] ?? null,
            'general_settings' => $gs,
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => trans('plugins/real-estate::real-estate.api_messages.analytics_retrieved'),
        ]);
    }

    /**
     * 12. Submit Contact / Consultation Form RESTful API
     */
    public function submitContact(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:120',
            'email' => 'nullable|email|max:120',
            'phone' => 'nullable|string|max:30',
            'content' => 'required|string|max:3000',
            'subject' => 'nullable|string|max:255',
            'project_id' => 'nullable|numeric',
            'property_id' => 'nullable|numeric',
            'consult_custom_fields' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = [
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'phone' => $request->input('phone'),
            'content' => $request->input('content'),
            'project_id' => $request->input('project_id'),
            'property_id' => $request->input('property_id'),
            'ip_address' => $request->ip(),
            'status' => 'unread',
        ];

        if ($request->has('consult_custom_fields') && is_array($request->input('consult_custom_fields'))) {
            $data['custom_fields'] = $request->input('consult_custom_fields');
        }

        $consult = Consult::query()->create($data);

        // Safe email dispatch if handler exists
        try {
            if (class_exists(\Botble\Base\Facades\EmailHandler::class) && defined('REAL_ESTATE_MODULE_SCREEN_NAME')) {
                \Botble\Base\Facades\EmailHandler::setModule(REAL_ESTATE_MODULE_SCREEN_NAME)
                    ->setVariableValues([
                        'consult_name' => $consult->name,
                        'consult_email' => $consult->email,
                        'consult_phone' => $consult->phone,
                        'consult_content' => $consult->content,
                        'consult_ip_address' => $consult->ip_address,
                    ])
                    ->sendUsingTemplate('notice');
            }
        } catch (\Throwable $e) {
            // Silently continue if mail is not configured
        }

        return response()->json([
            'success' => true,
            'message' => trans('plugins/real-estate::real-estate.api_messages.consult_form_submitted_success'),
            'data' => $consult,
        ], 201);
    }

    /**
     * 13. Get list of all available pages (Predefined endpoints + Published CMS pages)
     */
    public function index(Request $request): JsonResponse
    {
        $predefinedPages = [
            ['slug' => 'home', 'name' => trans('plugins/real-estate::real-estate.frontend_pages.predefined.home'), 'endpoint' => '/api/v1/pages/home'],
            ['slug' => 'about', 'name' => trans('plugins/real-estate::real-estate.frontend_pages.predefined.about'), 'endpoint' => '/api/v1/pages/about'],
            ['slug' => 'services', 'name' => trans('plugins/real-estate::real-estate.frontend_pages.predefined.services'), 'endpoint' => '/api/v1/pages/services'],
            ['slug' => 'models', 'name' => trans('plugins/real-estate::real-estate.frontend_pages.predefined.models'), 'endpoint' => '/api/v1/pages/models'],
            ['slug' => 'pricing', 'name' => trans('plugins/real-estate::real-estate.frontend_pages.predefined.pricing'), 'endpoint' => '/api/v1/pages/pricing'],
            ['slug' => 'process', 'name' => trans('plugins/real-estate::real-estate.frontend_pages.predefined.process'), 'endpoint' => '/api/v1/pages/process'],
            ['slug' => 'blogs', 'name' => trans('plugins/real-estate::real-estate.frontend_pages.predefined.blogs'), 'endpoint' => '/api/v1/pages/blogs'],
            ['slug' => 'contact', 'name' => trans('plugins/real-estate::real-estate.frontend_pages.predefined.contact'), 'endpoint' => '/api/v1/pages/contact'],
            ['slug' => 'general', 'name' => trans('plugins/real-estate::real-estate.frontend_pages.predefined.general'), 'endpoint' => '/api/v1/pages/general'],
            ['slug' => 'analytics', 'name' => trans('plugins/real-estate::real-estate.frontend_pages.predefined.analytics'), 'endpoint' => '/api/v1/pages/analytics'],
        ];

        $cmsPages = [];
        if (class_exists(FrontendPage::class)) {
            $cmsPages = FrontendPage::query()
                ->where('status', 'published')
                ->withCount(['sections' => fn ($q) => $q->where('status', 'published')])
                ->get()
                ->map(fn ($page) => [
                    'id' => $page->id,
                    'slug' => $page->slug,
                    'name' => $page->name,
                    'endpoint' => "/api/v1/frontend-pages/{$page->slug}",
                    'sections_count' => $page->sections_count ?? 0,
                    'seo_title' => $page->seo['title'] ?? $page->name,
                    'is_cms_page' => true,
                ])
                ->all();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'predefined_pages' => $predefinedPages,
                'cms_pages' => $cmsPages,
                'total' => count($predefinedPages) + count($cmsPages),
            ],
            'message' => trans('plugins/real-estate::real-estate.api_messages.pages_list_retrieved'),
        ]);
    }

    /**
     * 14. Get detail of any page by slug (resolves predefined endpoints or CMS frontend pages)
     */
    public function show(string $slug): JsonResponse
    {
        switch ($slug) {
            case 'home':
                return $this->home();
            case 'about':
                return $this->about();
            case 'services':
                return $this->services();
            case 'models':
                return $this->models(request());
            case 'pricing':
                return $this->pricing();
            case 'process':
                return $this->process();
            case 'blogs':
                return $this->blogs(request());
            case 'contact':
                return $this->contact();
            case 'general':
                return $this->general();
            case 'analytics':
                return $this->analytics();
        }

        if (class_exists(FrontendPage::class)) {
            $cmsPage = FrontendPage::query()
                ->where('slug', $slug)
                ->where('status', 'published')
                ->with(['sections' => fn ($q) => $q->where('status', 'published')->orderBy('sort_order')])
                ->first();

            if ($cmsPage) {
                return response()->json([
                    'success' => true,
                    'data' => FrontendPageHelper::formatPageForApi($cmsPage),
                    'message' => trans('plugins/real-estate::real-estate.frontend_pages.page_retrieved_successfully'),
                ]);
            }
        }

        if (class_exists(\Botble\Page\Models\Page::class)) {
            $botblePage = \Botble\Page\Models\Page::query()
                ->where('status', 'published')
                ->whereHas('slugable', fn ($q) => $q->where('key', $slug))
                ->first();

            if ($botblePage) {
                return response()->json([
                    'success' => true,
                    'data' => $botblePage,
                    'message' => trans('plugins/real-estate::real-estate.frontend_pages.page_retrieved_successfully'),
                ]);
            }
        }

        return response()->json([
            'success' => false,
            'data' => null,
            'message' => trans('plugins/real-estate::real-estate.frontend_pages.page_not_found'),
        ], 404);
    }

    /**
     * 15. Update Specific Page Settings RESTful API
     */
    public function update(Request $request, string $page): JsonResponse
    {
        $controller = app(\Botble\RealEstate\Http\Controllers\Settings\PageSettingController::class);
        $controller->update($request, $page);

        return response()->json([
            'success' => true,
            'message' => trans('plugins/real-estate::real-estate.api_messages.page_settings_updated', ['page' => $page]),
            'data' => [
                'page' => $page,
                'updated' => true,
            ],
        ]);
    }
}

