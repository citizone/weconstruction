<?php

use Botble\RealEstate\Models\FrontendPage;
use Illuminate\Database\Migrations\Migration;

return new class () extends Migration {
    /**
     * Seed the estimate barem (prices, percentages, choices) into the
     * pricing page settings so /bao-gia and the homepage calculator are
     * fully manageable from admin (Quản trị Website → Báo giá → Cấu hình
     * & SEO → Barem dự toán). Values mirror the previous static defaults
     * in frontend/app/data/estimateBarem.ts.
     */
    public function up(): void
    {
        $page = FrontendPage::query()->where('slug', 'pricing')->first();

        if (! $page) {
            return;
        }

        $settings = $page->settings ?? [];

        if (! empty($settings['estimate_barem'])) {
            return;
        }

        $settings['estimate_barem'] = [
            'building_types' => [
                ['value' => 'nha_pho', 'label' => 'Nhà phố', 'description' => 'Nhà phố, nhà ống liền kề'],
                ['value' => 'toa_nha', 'label' => 'Tòa nhà', 'description' => 'Tòa nhà, cao ốc, văn phòng'],
                ['value' => 'biet_thu', 'label' => 'Biệt thự', 'description' => 'Biệt thự, villa'],
                ['value' => 'cong_trinh_khac', 'label' => 'Các công trình khác', 'description' => 'Nhà hàng, thẩm mỹ, spa, nha khoa...'],
            ],
            'construction_options' => [
                ['value' => 'thiet_ke', 'label' => 'Thiết kế (2D + 3D)', 'description' => 'Hồ sơ thiết kế 2D và phối cảnh 3D', 'exclusive' => false],
                ['value' => 'thi_cong_tho', 'label' => 'Thi công thô', 'description' => 'Phần thô: móng, khung, sàn, mái', 'exclusive' => false],
                ['value' => 'hoan_thien', 'label' => 'Hoàn thiện', 'description' => 'Hoàn thiện nội/ngoại thất', 'exclusive' => false],
                ['value' => 'tong_thau', 'label' => 'Tổng thầu trọn gói', 'description' => 'Trọn gói từ thiết kế đến hoàn thiện', 'exclusive' => true],
            ],
            'packages' => [
                ['value' => 'co_ban', 'label' => 'Cơ bản', 'description' => 'Vật tư phổ thông, đáp ứng nhu cầu cơ bản'],
                ['value' => 'nang_cao', 'label' => 'Nâng cao', 'description' => 'Vật tư khá, hoàn thiện chi tiết hơn'],
                ['value' => 'cao_cap', 'label' => 'Cao cấp', 'description' => 'Vật tư cao cấp, tiêu chuẩn hoàn thiện cao'],
            ],
            'basement_depths' => [
                ['value' => 'sau_1_1_3', 'label' => 'Sâu 1 – 1,3m', 'percent' => 150],
                ['value' => 'sau_1_3_1_7', 'label' => 'Sâu 1,3 – 1,7m', 'percent' => 170],
                ['value' => 'sau_1_7_2', 'label' => 'Sâu 1,7 – 2m', 'percent' => 190],
                ['value' => 'sau_tren_2', 'label' => 'Sâu trên 2m', 'percent' => 220],
            ],
            'price_matrix' => [
                'nha_pho' => [
                    'thiet_ke' => ['co_ban' => 250000, 'nang_cao' => 300000, 'cao_cap' => 350000],
                    'thi_cong_tho' => ['co_ban' => 3500000, 'nang_cao' => 3800000, 'cao_cap' => 4200000],
                    'hoan_thien' => ['co_ban' => 2200000, 'nang_cao' => 2600000, 'cao_cap' => 3200000],
                    'tong_thau' => ['co_ban' => 5500000, 'nang_cao' => 6200000, 'cao_cap' => 7000000],
                ],
                'toa_nha' => [
                    'thiet_ke' => ['co_ban' => 300000, 'nang_cao' => 350000, 'cao_cap' => 400000],
                    'thi_cong_tho' => ['co_ban' => 3800000, 'nang_cao' => 4200000, 'cao_cap' => 4800000],
                    'hoan_thien' => ['co_ban' => 2600000, 'nang_cao' => 3000000, 'cao_cap' => 3600000],
                    'tong_thau' => ['co_ban' => 6200000, 'nang_cao' => 7000000, 'cao_cap' => 8000000],
                ],
                'biet_thu' => [
                    'thiet_ke' => ['co_ban' => 350000, 'nang_cao' => 400000, 'cao_cap' => 500000],
                    'thi_cong_tho' => ['co_ban' => 4200000, 'nang_cao' => 4800000, 'cao_cap' => 5500000],
                    'hoan_thien' => ['co_ban' => 3000000, 'nang_cao' => 3600000, 'cao_cap' => 4500000],
                    'tong_thau' => ['co_ban' => 6800000, 'nang_cao' => 7800000, 'cao_cap' => 9500000],
                ],
                'cong_trinh_khac' => [
                    'thiet_ke' => ['co_ban' => 300000, 'nang_cao' => 350000, 'cao_cap' => 450000],
                    'thi_cong_tho' => ['co_ban' => 3800000, 'nang_cao' => 4200000, 'cao_cap' => 4800000],
                    'hoan_thien' => ['co_ban' => 2800000, 'nang_cao' => 3400000, 'cao_cap' => 4200000],
                    'tong_thau' => ['co_ban' => 6500000, 'nang_cao' => 7400000, 'cao_cap' => 8600000],
                ],
            ],
            'floor_surcharge_rules' => [
                ['building_types' => ['nha_pho', 'biet_thu', 'cong_trinh_khac'], 'min_floors' => 4, 'max_floors' => 7, 'percent' => 10],
                ['building_types' => ['toa_nha'], 'min_floors' => 13, 'max_floors' => 18, 'percent' => 10],
            ],
            'max_floors' => 18,
            'max_basements' => 3,
            'mezzanine_percent' => 50,
        ];

        $page->update(['settings' => $settings]);
    }

    public function down(): void
    {
        $page = FrontendPage::query()->where('slug', 'pricing')->first();

        if ($page) {
            $settings = $page->settings ?? [];
            unset($settings['estimate_barem']);
            $page->update(['settings' => $settings]);
        }
    }
};
