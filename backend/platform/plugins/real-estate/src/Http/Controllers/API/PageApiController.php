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
use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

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
        $defaultMetrics = [
            ['value' => '17+', 'label' => 'NĂM KINH NGHIỆM (TỪ 2007)'],
            ['value' => '99 TỶ', 'label' => 'VỐN ĐIỀU LỆ'],
            ['value' => '0305361561', 'label' => 'MST / GPKD TP.HCM'],
            ['value' => '100%', 'label' => 'MINH BẠCH PHÁP LÝ'],
        ];

        $defaultHomeValues = [
            ['title' => 'Tư Vấn Tận Tâm', 'subtitle' => 'Lắng Nghe Mọi Mong Muốn', 'description' => 'Chúng tôi dành thời gian thấu hiểu phong cách sống và nhu cầu thực tế của từng gia chủ.'],
            ['title' => 'Thiết Kế Đột Phá', 'subtitle' => 'Tối Ưu Hóa Không Gian', 'description' => 'Mỗi bản vẽ là sự kết hợp hài hòa giữa thẩm mỹ tinh tế và công năng sử dụng.'],
            ['title' => 'Thi Cam Kết', 'subtitle' => 'Tiến Độ & Chất Lượng', 'description' => 'Quy trình kiểm soát chất lượng nghiêm ngặt, sử dụng vật liệu chính hãng.'],
        ];

        $defaultServices = [
            ['title' => 'Thiết Kế Nội Thất Đẳng Cấp', 'description' => 'Sáng tạo không gian sống hoàn mỹ...', 'icon' => 'fa-solid fa-compass-drafting', 'slug' => 'thiet-ke-noi-that'],
            ['title' => 'Thi Công Xây Dựng Trọn Gói', 'description' => 'Đảm bảo tiến độ, chất lượng...', 'icon' => 'fa-solid fa-trowel-bricks', 'slug' => 'thi-cong-xay-dung'],
            ['title' => 'Thiết Kế Kiến Trúc', 'description' => 'Giải pháp kiến trúc hiện đại...', 'icon' => 'fa-solid fa-building', 'slug' => 'thiet-ke-kien-truc'],
            ['title' => 'Cải Tạo & Nâng Cấp Công Trình', 'description' => 'Hô biến không gian cũ...', 'icon' => 'fa-solid fa-hammer', 'slug' => 'cai-tao-nha'],
        ];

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
                'title' => setting('weconstruction_hero_title', 'Kiến tạo không gian sống - Vững bền cùng thời gian'),
                'subtitle' => setting('weconstruction_hero_subtitle', 'Đồng hành xuyên suốt từ hồ sơ thiết kế đến hoàn thiện, giúp gia chủ an tâm trong từng quyết định.'),
                'banner_image' => $this->resolveMediaUrl(setting('weconstruction_hero_banner_image'), $this->resolveMediaUrl('banners/bg-3.webp')),
                'video_url' => setting('weconstruction_hero_video_url', 'https://admin.wecons.vn/storage/introwecons.mp4'),
                'cta_text' => setting('weconstruction_header_cta_text', 'Nhận tư vấn'),
                'cta_link' => setting('weconstruction_header_cta_link', '/lien-he#consultation-form'),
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
            'message' => 'Home page data retrieved successfully',
        ]);
    }

    /**
     * 2. About Us Page RESTful API
     */
    public function about(): JsonResponse
    {
        $defaultCompanyValues = [
            ['title' => 'Chất Lượng Vượt Trội', 'description' => 'Tiêu chuẩn kỹ thuật cao, vật liệu chính hãng, độ bền dài lâu.', 'icon' => 'fa-solid fa-award'],
            ['title' => 'Thiết Kế Độc Bản', 'description' => 'Không gian sống mang dấu ấn riêng biệt của từng chủ nhân.', 'icon' => 'fa-solid fa-compass-drafting'],
            ['title' => 'Minh Bạch Chi Phí', 'description' => 'Dự toán chính xác, cam kết không phát sinh chi phí vô lý.', 'icon' => 'fa-solid fa-comments'],
            ['title' => 'Đúng Tiến Độ', 'description' => 'Kỷ luật thi công nghiêm ngặt, bàn giao công trình đúng hẹn.', 'icon' => 'fa-solid fa-screwdriver-wrench'],
            ['title' => 'Bảo Hành Dài Hạn', 'description' => 'Chính sách bảo hành và bảo trì chu đáo trọn đời công trình.', 'icon' => 'fa-solid fa-piggy-bank'],
            ['title' => 'Pháp Lý An Toàn', 'description' => 'Đầy đủ hồ sơ năng lực, giấy phép xây dựng và an toàn lao động.', 'icon' => 'fa-solid fa-house-circle-check'],
        ];

        $defaultStory = [
            'history_title' => 'Hành Trình Kiến Tạo & Phát Triển',
            'history_badge' => 'CÂU CHUYỆN THƯƠNG HIỆU',
            'history_description' => 'Trải qua gần hai thập kỷ xây dựng và khẳng định vị thế, WECONS đã đồng hành cùng hàng trăm dự án biệt thự, dinh thự và căn hộ cao cấp trên khắp Việt Nam.',
            'history_image' => $this->resolveMediaUrl(setting('weconstruction_about_vision_image'), $this->resolveMediaUrl('about/imae-home-1.webp')),
            'milestones' => [
                ['year' => '2007', 'title' => 'Thành lập công ty', 'description' => 'Khởi đầu với các công trình nhà ở riêng lẻ tại TP.HCM.'],
                ['year' => '2015', 'title' => 'Mở rộng quy mô', 'description' => 'Phát triển dịch vụ tổng thầu thiết kế và thi công trọn gói.'],
                ['year' => '2020', 'title' => 'Chuẩn hóa quy trình', 'description' => 'Áp dụng công nghệ quản lý hiện đại và hệ thống kiểm soát chất lượng 5 sao.'],
                ['year' => '2026', 'title' => 'Vươn tầm vị thế', 'description' => 'Định vị thương hiệu xây dựng cao cấp với vốn điều lệ 99 tỷ đồng.'],
            ],
            'vision_title' => 'Định Hình Đẳng Cấp Sống Đương Đại',
            'vision_description' => 'WECONS hướng tới vị thế dẫn đầu trong phân khúc kiến trúc & xây dựng cao cấp, kiến tạo những không gian sống đậm chất nghệ thuật và trường tồn cùng năm tháng.',
            'vision_image' => $this->resolveMediaUrl(setting('weconstruction_about_vision_image'), $this->resolveMediaUrl('about/imae-home-1.webp')),
            'mission_title' => 'Hiện Thực Hóa Không Gian Ước Mơ',
            'mission_description' => 'Chúng tôi cam kết mang lại sự an tâm tuyệt đối cho khách hàng thông qua sự minh bạch, chuẩn mực kỹ thuật và cái tâm trong từng đường nét thi công.',
            'mission_image' => $this->resolveMediaUrl(setting('weconstruction_about_mission_image'), $this->resolveMediaUrl('about/image-1.webp')),
        ];

        $data = [
            'banner' => $this->resolveMediaUrl(setting('weconstruction_about_banner'), $this->resolveMediaUrl('banners/bg-3.webp')),
            'overview' => [
                'title' => '17+ Năm Kinh Nghiệm Kiến Tạo Công Trình Đẳng Cấp',
                'subtitle' => 'Hành trình phát triển bền vững',
                'description' => 'Khởi đầu từ một văn phòng tư vấn thiết kế nhỏ vào năm 2007, WECONS đã vươn mình trở thành một trong những thương hiệu uy tín hàng đầu trong lĩnh vực thiết kế và thi công xây dựng cao cấp.',
                'image' => $this->resolveMediaUrl(setting('weconstruction_about_overview_image'), $this->resolveMediaUrl('banners/bg-3.webp')),
            ],
            'story' => $this->getDecodedSetting('weconstruction_about_story_json', $defaultStory),
            'portfolio' => [
                'title' => 'Dự Án Tiêu Biểu & Đẳng Cấp',
                'description' => 'Mỗi công trình là một kiệt tác kiến trúc được kiến tạo bởi tâm huyết và chuyên môn vững vàng của đội ngũ WECONS.',
                'image' => $this->resolveMediaUrl(setting('weconstruction_about_portfolio_image'), $this->resolveMediaUrl('about/image-2.webp')),
            ],
            'company_values' => $this->getDecodedSetting('weconstruction_company_values_json', $defaultCompanyValues),
            'metrics' => $this->getDecodedSetting('weconstruction_metrics_json', []),
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => 'About page data retrieved successfully',
        ]);
    }

    /**
     * 3. Services Page RESTful API
     */
    public function services(): JsonResponse
    {
        $defaultServices = [
            ['title' => 'Thiết Kế Nội Thất Đẳng Cấp', 'description' => 'Sáng tạo không gian sống hoàn mỹ, tối ưu hóa công năng và thẩm mỹ theo phong cách riêng của gia chủ.', 'icon' => 'fa-solid fa-compass-drafting', 'slug' => 'thiet-ke-noi-that', 'image' => $this->resolveMediaUrl('services/image-3.webp')],
            ['title' => 'Thi Công Xây Dựng Trọn Gói', 'description' => 'Đảm bảo tiến độ, chất lượng tiêu chuẩn 5 sao với quy trình giám sát nghiêm ngặt từ phần thô đến hoàn thiện.', 'icon' => 'fa-solid fa-trowel-bricks', 'slug' => 'thi-cong-xay-dung', 'image' => $this->resolveMediaUrl('services/image-4.webp')],
            ['title' => 'Thiết Kế Kiến Trúc', 'description' => 'Giải pháp kiến trúc hiện đại, bền vững, kết hợp hài hòa giữa công năng và yếu tố phong thủy.', 'icon' => 'fa-solid fa-building', 'slug' => 'thiet-ke-kien-truc', 'image' => $this->resolveMediaUrl('services/image-5.webp')],
            ['title' => 'Cải Tạo & Nâng Cấp Công Trình', 'description' => 'Hô biến không gian cũ thành diện mạo mới sang trọng, hiện đại với chi phí tối ưu nhất.', 'icon' => 'fa-solid fa-hammer', 'slug' => 'cai-tao-nha', 'image' => $this->resolveMediaUrl('services/image-6.webp')],
        ];

        $defaultProcess = [
            ['step' => '01', 'title' => 'Tiếp Nhận & Khảo Sát Hiện Trạng', 'description' => 'Lắng nghe nhu cầu, mong muốn và tiến hành đo đạc hiện trạng thực tế công trình để đưa ra định hướng ban đầu.', 'icon' => 'fa-solid fa-comments'],
            ['step' => '02', 'title' => 'Lên Phương Án Mặt Bằng & Ý Tưởng 3D', 'description' => 'Thiết kế bố trí mặt bằng công năng và phối cảnh không gian 3D chi tiết để khách hàng hình dung rõ nét.', 'icon' => 'fa-solid fa-compass-drafting'],
            ['step' => '03', 'title' => 'Báo Giá Dự Toán & Ký Hợp Đồng', 'description' => 'Bóc tách khối lượng chi tiết, báo giá minh bạch từng hạng mục và ký kết hợp đồng thi công rõ ràng.', 'icon' => 'fa-solid fa-file-signature'],
            ['step' => '04', 'title' => 'Triển Khai Thi Công & Giám Sát', 'description' => 'Thi công chuẩn kỹ thuật theo bản vẽ, đảm bảo an toàn lao động và có đội ngũ kỹ sư giám sát hàng ngày.', 'icon' => 'fa-solid fa-helmet-safety'],
            ['step' => '05', 'title' => 'Nghiệm Thu, Bàn Giao & Bảo Hành', 'description' => 'Vệ sinh công nghiệp sạch sẽ, cùng chủ đầu tư nghiệm thu từng hạng mục, bàn giao chìa khóa trao tay và kích hoạt bảo hành.', 'icon' => 'fa-solid fa-key'],
        ];

        $data = [
            'banner' => $this->resolveMediaUrl(setting('weconstruction_services_banner'), $this->resolveMediaUrl('banners/pg.webp')),
            'title' => setting('weconstruction_services_title', 'Các Dịch Vụ Tại WECONS'),
            'subtitle' => 'Giải pháp toàn diện từ bản vẽ ý tưởng đến hiện thực hóa công trình kiến trúc hoàn mỹ.',
            'services' => $this->getDecodedSetting('weconstruction_service_highlights_json', $defaultServices),
            'process_steps' => $this->getDecodedSetting('weconstruction_process_steps_json', $defaultProcess),
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => 'Services page data retrieved successfully',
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
            if (($srv['slug'] ?? '') === $slug) {
                $found = $srv;
                break;
            }
        }

        if (! $found) {
            return response()->json([
                'success' => false,
                'message' => 'Dịch vụ không tồn tại',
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
            'message' => 'Service detail retrieved successfully',
        ]);
    }

    /**
     * 5. House Models / Mẫu Nhà Page RESTful API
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
                'title' => setting('weconstruction_models_title', 'Mẫu Nhà Đẹp'),
                'subtitle' => setting('weconstruction_models_subtitle', 'Tuyển tập các mẫu thiết kế biệt thự, nhà phố hiện đại.'),
                'categories' => $categories,
                'models' => $models,
            ],
            'message' => 'House models retrieved successfully',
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
                'message' => 'Mẫu nhà không tồn tại',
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
            'message' => 'Model detail retrieved successfully',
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
            'title' => 'Báo Giá & Dự Toán Chi Phí Xây Dựng',
            'subtitle' => 'Dự toán trực tuyến chính xác theo m² quy đổi, minh bạch từng chủng loại vật tư.',
            'estimation_config' => $config,
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => 'Pricing page data retrieved successfully',
        ]);
    }

    /**
     * 8. Blogs / News Page RESTful API
     */
    public function blogs(Request $request): JsonResponse
    {
        if (! class_exists(Post::class)) {
            return response()->json(['success' => false, 'message' => 'Blog plugin not installed'], 404);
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
                'title' => setting('weconstruction_blogs_title', 'Tin Tức & Cẩm Nang Xây Dựng'),
                'subtitle' => setting('weconstruction_blogs_subtitle', 'Chia sẻ kinh nghiệm thiết kế kiến trúc, phong thủy và bảng giá xây dựng'),
                'featured_post' => $featuredPost,
                'categories' => $categories,
                'posts' => $posts,
            ],
            'message' => 'Blogs retrieved successfully',
        ]);
    }

    /**
     * 9. Single Blog Detail RESTful API
     */
    public function blogDetail(string $slugOrId): JsonResponse
    {
        if (! class_exists(Post::class)) {
            return response()->json(['success' => false, 'message' => 'Blog plugin not installed'], 404);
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
                'message' => 'Bài viết không tồn tại',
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
            'message' => 'Post detail retrieved successfully',
        ]);
    }

    /**
     * 10. Contact Page RESTful API
     */
    public function contact(): JsonResponse
    {
        $data = [
            'banner' => $this->resolveMediaUrl(setting('weconstruction_contact_banner'), $this->resolveMediaUrl('banners/pg.webp')),
            'hotline' => setting('weconstruction_hotline', '+84 353 34 93 92'),
            'phone_secondary' => setting('weconstruction_phone_secondary', '0903006985'),
            'contact_email' => setting('weconstruction_contact_email', 'chanh.pth76@gmail.com'),
            'email_support' => setting('weconstruction_email_support', 'chanh.pth76@gmail.com'),
            'address' => setting('weconstruction_address', '148-B Cống Quỳnh, Phường Phạm Ngũ Lão, Quận 1, TP. Hồ Chí Minh'),
            'working_hours' => setting('weconstruction_working_hours', 'Thứ 2 - Thứ 7: 8:00 - 17:30'),
            'map_iframe' => setting('weconstruction_map_iframe', 'https://maps.google.com/maps?q=148-B%20Cong%20Quynh%2C%20Ho%20Chi%20Minh%20City&t=&z=15&ie=UTF8&iwloc=&output=embed'),
            'social' => [
                'zalo' => setting('weconstruction_social_zalo', 'https://zalo.me/0903006985'),
                'facebook' => setting('weconstruction_social_facebook', 'https://www.facebook.com/'),
                'tiktok' => setting('weconstruction_social_tiktok', 'https://www.tiktok.com/'),
                'youtube' => setting('weconstruction_social_youtube', ''),
            ],
            'sidebar_image' => $this->resolveMediaUrl(setting('weconstruction_contact_sidebar_image'), $this->resolveMediaUrl('services/image-3.webp')),
            'qr_zalo_image' => $this->resolveMediaUrl('qr-zl/zalo-qr.webp'),
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => 'Contact page data retrieved successfully',
        ]);
    }

    /**
     * 11. General Layout (Brand, Header, Footer) RESTful API
     */
    public function general(): JsonResponse
    {
        $defaultHeaderNav = [
            ['label' => 'Giới thiệu', 'pageHref' => '/gioi-thieu'],
            ['label' => 'Dịch vụ', 'pageHref' => '/dich-vu'],
            ['label' => 'Dự án', 'pageHref' => '/du-an'],
            ['label' => 'Sản phẩm', 'pageHref' => '/danh-muc-san-pham'],
            ['label' => 'Báo giá', 'pageHref' => '/bao-gia'],
            ['label' => 'Bài viết', 'pageHref' => '/tin-tuc'],
            ['label' => 'Liên hệ', 'pageHref' => '/lien-he'],
        ];

        $defaultExploreLinks = [
            ['label' => 'Giới thiệu', 'url' => '/gioi-thieu'],
            ['label' => 'Dịch vụ', 'url' => '/dich-vu'],
            ['label' => 'Dự án', 'url' => '/du-an'],
            ['label' => 'Sản phẩm', 'url' => '/danh-muc-san-pham'],
            ['label' => 'Bài viết', 'url' => '/tin-tuc'],
            ['label' => 'Liên hệ', 'url' => '/lien-he'],
        ];

        $defaultServicesLinks = [
            ['label' => 'Báo giá', 'url' => '/bao-gia'],
            ['label' => 'Quy trình', 'url' => '/process'],
            ['label' => 'Nhận tư vấn', 'url' => '/lien-he#consultation-form'],
        ];

        $data = [
            'logo' => $this->resolveMediaUrl(setting('weconstruction_logo', 'logo/logo.webp'), $this->resolveMediaUrl('logo/logo.webp')),
            'logo_dark' => $this->resolveMediaUrl(setting('weconstruction_logo_dark', 'logo/logo.webp'), $this->resolveMediaUrl('logo/logo.webp')),
            'favicon' => $this->resolveMediaUrl(setting('weconstruction_favicon', 'logo/favicon.ico'), $this->resolveMediaUrl('logo/favicon.ico')),
            'header_cta_text' => setting('weconstruction_header_cta_text', 'Nhận tư vấn'),
            'header_cta_link' => setting('weconstruction_header_cta_link', '/lien-he#consultation-form'),
            'header_nav' => $this->getDecodedSetting('weconstruction_header_nav_json', $defaultHeaderNav),
            'footer_company_name' => setting('weconstruction_footer_company_name', 'CÔNG TY CỔ PHẦN XÂY DỰNG WECONS'),
            'footer_tax_id' => setting('weconstruction_footer_tax_id', '0305361561'),
            'footer_about_text' => setting('weconstruction_footer_about_text', 'WECONS - Đơn vị thiết kế & thi công xây dựng chuyên nghiệp. Minh bạch pháp lý, chất lượng bền vững.'),
            'footer_copyright' => setting('weconstruction_footer_copyright', '© 2026 WECONS JSC. Tất cả quyền được bảo lưu.'),
            'footer_explore_links' => $this->getDecodedSetting('weconstruction_footer_explore_links_json', $defaultExploreLinks),
            'footer_services_links' => $this->getDecodedSetting('weconstruction_footer_services_links_json', $defaultServicesLinks),
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => 'General branding and layout settings retrieved successfully',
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
            'message' => 'Yêu cầu tư vấn của bạn đã được gửi thành công. WECONS sẽ liên hệ lại trong thời gian sớm nhất!',
            'data' => $consult,
        ], 201);
    }
}

