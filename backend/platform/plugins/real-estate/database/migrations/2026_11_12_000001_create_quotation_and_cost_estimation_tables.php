<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // 1. Bảng Báo giá Xây dựng (Dự án xây dựng - https://wecons.vn/bao-gia)
        if (! Schema::hasTable('quotation_construction_settings')) {
            Schema::create('quotation_construction_settings', function (Blueprint $table): void {
                $table->id();
                $table->string('title', 255)->nullable();
                $table->text('subtitle')->nullable();
                $table->text('note')->nullable();
                $table->string('cta_text', 120)->nullable();
                $table->string('cta_link', 255)->nullable();
                $table->double('default_land_area')->default(80);
                $table->double('default_basement_area')->default(20);
                $table->json('building_types')->nullable();
                $table->json('packages')->nullable();
                $table->json('floors')->nullable();
                $table->json('mezzanines')->nullable();
                $table->json('foundations')->nullable();
                $table->json('ground_floor_heights')->nullable();
                $table->json('basements')->nullable();
                $table->json('roofs')->nullable();
                $table->json('yards')->nullable();
                $table->json('quotation_items')->nullable();
                $table->json('extra_config')->nullable();
                $table->timestamps();
            });
        }

        // 2. Bảng Báo giá Thiết kế Nội thất & Ngoại thất
        if (! Schema::hasTable('quotation_interior_settings')) {
            Schema::create('quotation_interior_settings', function (Blueprint $table): void {
                $table->id();
                $table->string('title', 255)->nullable();
                $table->text('subtitle')->nullable();
                $table->text('note')->nullable();
                $table->string('cta_text', 120)->nullable();
                $table->string('cta_link', 255)->nullable();
                $table->double('default_land_area')->default(80);
                $table->double('default_basement_area')->default(20);
                $table->json('building_types')->nullable();
                $table->json('packages')->nullable();
                $table->json('floors')->nullable();
                $table->json('mezzanines')->nullable();
                $table->json('foundations')->nullable();
                $table->json('ground_floor_heights')->nullable();
                $table->json('basements')->nullable();
                $table->json('roofs')->nullable();
                $table->json('yards')->nullable();
                $table->json('quotation_items')->nullable();
                $table->json('extra_config')->nullable();
                $table->timestamps();
            });
        }

        // 3. Bảng Dự toán xây nhà ở trang chủ
        if (! Schema::hasTable('cost_estimation_settings')) {
            Schema::create('cost_estimation_settings', function (Blueprint $table): void {
                $table->id();
                $table->string('title', 255)->nullable();
                $table->text('subtitle')->nullable();
                $table->text('note')->nullable();
                $table->string('cta_text', 120)->nullable();
                $table->string('cta_link', 255)->nullable();
                $table->json('foundations')->nullable();
                $table->json('floors')->nullable();
                $table->json('roofs')->nullable();
                $table->json('yards')->nullable();
                $table->json('packages')->nullable();
                $table->json('extra_config')->nullable();
                $table->timestamps();
            });
        }

        // Chạy seeder an toàn đảm bảo 100% không mất dữ liệu
        $this->seedInitialData();
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_construction_settings');
        Schema::dropIfExists('quotation_interior_settings');
        Schema::dropIfExists('cost_estimation_settings');
    }

    protected function seedInitialData(): void
    {
        $now = now();

        // 1. Seed Báo giá Xây dựng
        if (DB::table('quotation_construction_settings')->count() === 0) {
            $oldRaw = DB::table('settings')->where('key', 'weconstruction_quotation_settings')->value('value');
            $oldData = $oldRaw ? json_decode($oldRaw, true) : null;
            if (! is_array($oldData)) {
                $oldData = [];
            }

            $buildingTypes = [
                ['id' => 'nha_pho', 'name' => 'Nhà phố', 'unit_price' => 5500000, 'description' => 'Áp dụng cho nhà phố liền kề, nhà ống tiêu chuẩn'],
                ['id' => 'biet_thu', 'name' => 'Biệt thự hiện đại', 'unit_price' => 6800000, 'description' => 'Áp dụng cho biệt thự hiện đại, không gian mở'],
                ['id' => 'villa', 'name' => 'Villa cao cấp', 'unit_price' => 8500000, 'description' => 'Villa kiến trúc đẳng cấp, vật tư cao cấp'],
                ['id' => 'biet_thu_co_dien', 'name' => 'Biệt thự tân cổ điển / Cổ điển', 'unit_price' => 9500000, 'description' => 'Biệt thự phào chỉ hoa văn, kết cấu cầu kỳ'],
                ['id' => 'nha_cao_tang', 'name' => 'Nhà cao tầng / Tòa nhà văn phòng', 'unit_price' => 6200000, 'description' => 'Công trình thương mại, nhà ở kết hợp văn phòng'],
            ];

            $packages = ! empty($oldData['packages']) ? $oldData['packages'] : [
                ['id' => 'co_ban', 'name' => 'Gói cơ bản', 'price' => 0, 'description' => 'Vật tư thi công đạt chuẩn tiêu chuẩn chất lượng'],
                ['id' => 'trung_binh', 'name' => 'Gói trung bình', 'price' => 600000, 'description' => 'Vật tư thi công chất lượng nâng cao, bền bỉ'],
                ['id' => 'cao_cap', 'name' => 'Gói cao cấp', 'price' => 1500000, 'description' => 'Vật tư nhập khẩu cao cấp, hoàn thiện tỉ mỉ'],
                ['id' => 'dac_biet', 'name' => 'Gói đặc biệt (Luxury)', 'price' => 2800000, 'description' => 'Vật tư chuẩn Luxury độc quyền và công nghệ tiên tiến'],
            ];

            $floors = ! empty($oldData['floors']) ? $oldData['floors'] : [
                ['id' => 'tang_1', 'name' => '1 Tầng (Trệt)', 'value' => 1, 'percent' => 100],
                ['id' => 'tang_2', 'name' => '2 Tầng (Trệt + 1 lầu)', 'value' => 2, 'percent' => 100],
                ['id' => 'tang_3', 'name' => '3 Tầng (Trệt + 2 lầu)', 'value' => 3, 'percent' => 100],
                ['id' => 'tang_4', 'name' => '4 Tầng (Trệt + 3 lầu)', 'value' => 4, 'percent' => 100],
                ['id' => 'tang_5', 'name' => '5 Tầng (Trệt + 4 lầu)', 'value' => 5, 'percent' => 100],
                ['id' => 'tang_6', 'name' => '6 Tầng (Trệt + 5 lầu)', 'value' => 6, 'percent' => 100],
            ];

            $mezzanines = [
                ['id' => 'khong_lung', 'name' => 'Không có gác lửng', 'percent' => 0, 'description' => 'Không thi công sàn lửng'],
                ['id' => 'co_lung', 'name' => 'Có gác lửng (BTCT)', 'percent' => 50, 'description' => 'Hệ số tính bằng 50% diện tích sàn xây dựng'],
            ];

            $foundations = ! empty($oldData['foundations']) ? $oldData['foundations'] : [
                ['id' => 'mong_coc', 'name' => 'Móng cọc (chưa gồm phần cọc)', 'percent' => 50, 'description' => 'Hệ số tính bằng 50% diện tích'],
                ['id' => 'mong_bang', 'name' => 'Móng băng', 'percent' => 50, 'description' => 'Hệ số tính bằng 50% diện tích'],
                ['id' => 'mong_don', 'name' => 'Móng đơn', 'percent' => 30, 'description' => 'Hệ số tính bằng 30% diện tích'],
                ['id' => 'mong_be', 'name' => 'Móng bè', 'percent' => 70, 'description' => 'Hệ số tính bằng 70% diện tích'],
            ];

            $roofs = ! empty($oldData['roofs']) ? $oldData['roofs'] : [
                ['id' => 'mai_btct_tum', 'name' => 'Mái bê tông cốt thép trên tum', 'percent' => 50],
                ['id' => 'san_thuong', 'name' => 'Sân thượng không có mái che', 'percent' => 50],
                ['id' => 'mai_ton', 'name' => 'Mái tôn', 'percent' => 30],
                ['id' => 'mai_ngoi_sat', 'name' => 'Mái ngói vì kèo sắt', 'percent' => 70],
                ['id' => 'mai_ngoi_btct', 'name' => 'Mái ngói bê tông cốt thép', 'percent' => 100],
            ];

            $yards = ! empty($oldData['yards']) ? $oldData['yards'] : [
                ['id' => 'san_truoc_sau', 'name' => 'Sân trước và sân sau', 'percent' => 70],
                ['id' => 'san_co_mong', 'name' => 'Sân có móng chịu lực', 'percent' => 50],
                ['id' => 'san_khong_mong', 'name' => 'Sân không đổ móng', 'percent' => 30],
                ['id' => 'khong_san', 'name' => 'Không có sân', 'percent' => 0],
            ];

            DB::table('quotation_construction_settings')->insert([
                'title' => $oldData['title'] ?? 'Báo giá & Dự toán thi công xây dựng',
                'subtitle' => $oldData['subtitle'] ?? 'Công cụ tính toán dự toán ngân sách thi công trọn gói chính xác, minh bạch từ WE Construction.',
                'note' => $oldData['note'] ?? 'Đơn giá phần thô áp dụng theo thời điểm hiện tại và được cập nhật theo giá vật tư thực tế. Dự toán chưa gồm phần ép cọc chuyên sâu.',
                'cta_text' => $oldData['cta_text'] ?? 'Nhận hồ sơ dự toán chi tiết',
                'cta_link' => $oldData['cta_link'] ?? '/lien-he#consultation-form',
                'default_land_area' => $oldData['default_land_area'] ?? 80,
                'default_basement_area' => $oldData['default_basement_area'] ?? 20,
                'building_types' => json_encode($buildingTypes, JSON_UNESCAPED_UNICODE),
                'packages' => json_encode($packages, JSON_UNESCAPED_UNICODE),
                'floors' => json_encode($floors, JSON_UNESCAPED_UNICODE),
                'mezzanines' => json_encode($mezzanines, JSON_UNESCAPED_UNICODE),
                'foundations' => json_encode($foundations, JSON_UNESCAPED_UNICODE),
                'ground_floor_heights' => json_encode($oldData['ground_floor_heights'] ?? [
                    ['id' => 'chuan', 'name' => 'Chiều cao chuẩn (≤ 3.8m)', 'extra_percent' => 0],
                    ['id' => 'cao', 'name' => 'Chiều cao đặc biệt (> 3.8m)', 'extra_percent' => 5],
                ], JSON_UNESCAPED_UNICODE),
                'basements' => json_encode($oldData['basements'] ?? [
                    ['id' => 'khong_ham', 'name' => 'Không có tầng hầm', 'count' => 0, 'percent' => 0],
                    ['id' => 'ham_nong', 'name' => 'Hầm có độ sâu ≤ 1.3m', 'count' => 1, 'percent' => 150],
                    ['id' => 'ham_vua', 'name' => 'Hầm có độ sâu 1.3m - 1.7m', 'count' => 1, 'percent' => 170],
                ], JSON_UNESCAPED_UNICODE),
                'roofs' => json_encode($roofs, JSON_UNESCAPED_UNICODE),
                'yards' => json_encode($yards, JSON_UNESCAPED_UNICODE),
                'quotation_items' => json_encode($oldData['quotation_items'] ?? [
                    ['id' => 1, 'name' => 'Phần ngầm & móng', 'description' => 'Đào móng, đổ bê tông lót, đan thép móng, đổ bê tông móng', 'group' => 'Phần kết cấu', 'unit_price' => 550000, 'unit' => 'm²'],
                    ['id' => 2, 'name' => 'Khung bê tông cốt thép', 'description' => 'Cột, dầm, sàn các tầng, cầu thang', 'group' => 'Phần kết cấu', 'unit_price' => 1850000, 'unit' => 'm²'],
                    ['id' => 3, 'name' => 'Xây tô tường bao & ngăn phòng', 'description' => 'Gạch ống, vữa xi măng tô trát 2 mặt phẳng mịn', 'group' => 'Phần hoàn thiện thô', 'unit_price' => 950000, 'unit' => 'm²'],
                    ['id' => 4, 'name' => 'Hệ thống điện nước âm tường', 'description' => 'Ống luồn ruột gà, dây điện Cadivi, ống cấp thoát nước Bình Minh', 'group' => 'Cơ điện M&E', 'unit_price' => 450000, 'unit' => 'm²'],
                ], JSON_UNESCAPED_UNICODE),
                'extra_config' => json_encode([], JSON_UNESCAPED_UNICODE),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 2. Seed Báo giá Thiết kế Nội thất & Ngoại thất (sao chép giống cấu trúc trên, độc lập 100%)
        if (DB::table('quotation_interior_settings')->count() === 0) {
            $buildingTypesInterior = [
                ['id' => 'nha_pho', 'name' => 'Thiết kế nội thất Nhà phố', 'unit_price' => 250000, 'description' => 'Bản vẽ 3D và hồ sơ kỹ thuật thi công nội thất'],
                ['id' => 'biet_thu', 'name' => 'Thiết kế nội thất Biệt thự', 'unit_price' => 350000, 'description' => 'Thiết kế cao cấp không gian biệt thự'],
                ['id' => 'villa', 'name' => 'Thiết kế nội thất Villa', 'unit_price' => 450000, 'description' => 'Thiết kế Luxury cá nhân hóa không gian'],
                ['id' => 'chung_cu', 'name' => 'Thiết kế nội thất Căn hộ / Chung cư', 'unit_price' => 220000, 'description' => 'Tối ưu công năng và không gian căn hộ'],
                ['id' => 'ngoai_that', 'name' => 'Thiết kế Ngoại thất & Cảnh quan', 'unit_price' => 280000, 'description' => 'Mặt đứng, sân vườn và kiến trúc cảnh quan ngoại thất'],
            ];

            $packagesInterior = [
                ['id' => 'goi_basic', 'name' => 'Gói Hiện đại (Modern)', 'price' => 0, 'description' => 'Phong cách hiện đại tinh gọn, thẩm mỹ cao'],
                ['id' => 'goi_neoclassic', 'name' => 'Gói Tân cổ điển (Neo Classic)', 'price' => 80000, 'description' => 'Phào chỉ tinh tế, vật liệu sang trọng'],
                ['id' => 'goi_luxury', 'name' => 'Gói Đẳng cấp (Luxury / Indochine)', 'price' => 150000, 'description' => 'Vật liệu độc bản, gia công tỉ mỉ từng chi tiết'],
            ];

            $floorsInterior = [
                ['id' => 'tang_1', 'name' => '1 Tầng', 'value' => 1, 'percent' => 100],
                ['id' => 'tang_2', 'name' => '2 Tầng', 'value' => 2, 'percent' => 100],
                ['id' => 'tang_3', 'name' => '3 Tầng', 'value' => 3, 'percent' => 100],
                ['id' => 'tang_4', 'name' => '4 Tầng', 'value' => 4, 'percent' => 100],
            ];

            $mezzaninesInterior = [
                ['id' => 'khong_lung', 'name' => 'Không có gác lửng', 'percent' => 0, 'description' => 'Không có gác lửng'],
                ['id' => 'co_lung', 'name' => 'Có gác lửng', 'percent' => 50, 'description' => 'Thiết kế nội thất khu vực gác lửng'],
            ];

            DB::table('quotation_interior_settings')->insert([
                'title' => 'Báo giá Thiết kế Nội thất & Ngoại thất',
                'subtitle' => 'Dự toán kinh phí thiết kế phối cảnh 3D và hồ sơ kỹ thuật thi công nội - ngoại thất chi tiết.',
                'note' => 'Đơn giá thiết kế tính theo m² diện tích sàn sử dụng. Chi phí thiết kế sẽ được hoàn lại 50% - 100% khi quý khách ký hợp đồng thi công trọn gói.',
                'cta_text' => 'Tư vấn thiết kế nội thất',
                'cta_link' => '/lien-he#consultation-form',
                'default_land_area' => 80,
                'default_basement_area' => 0,
                'building_types' => json_encode($buildingTypesInterior, JSON_UNESCAPED_UNICODE),
                'packages' => json_encode($packagesInterior, JSON_UNESCAPED_UNICODE),
                'floors' => json_encode($floorsInterior, JSON_UNESCAPED_UNICODE),
                'mezzanines' => json_encode($mezzaninesInterior, JSON_UNESCAPED_UNICODE),
                'foundations' => json_encode([], JSON_UNESCAPED_UNICODE),
                'ground_floor_heights' => json_encode([], JSON_UNESCAPED_UNICODE),
                'basements' => json_encode([], JSON_UNESCAPED_UNICODE),
                'roofs' => json_encode([], JSON_UNESCAPED_UNICODE),
                'yards' => json_encode([], JSON_UNESCAPED_UNICODE),
                'quotation_items' => json_encode([], JSON_UNESCAPED_UNICODE),
                'extra_config' => json_encode([], JSON_UNESCAPED_UNICODE),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 3. Seed Dự toán xây nhà ở trang chủ (từ weconstruction_cost_estimation_settings nếu có)
        if (DB::table('cost_estimation_settings')->count() === 0) {
            $costRaw = DB::table('settings')->where('key', 'weconstruction_cost_estimation_settings')->value('value');
            $costData = $costRaw ? json_decode($costRaw, true) : null;
            if (! is_array($costData)) {
                $costData = [];
            }

            $costFoundations = ! empty($costData['foundations']) ? $costData['foundations'] : [
                ['id' => 'mong_don', 'name' => 'Móng đơn', 'percent' => 30, 'description' => 'Móng đơn độc lập'],
                ['id' => 'mong_bang', 'name' => 'Móng băng', 'percent' => 50, 'description' => 'Móng băng 1 phương hoặc 2 phương'],
                ['id' => 'mong_coc', 'name' => 'Móng cọc', 'percent' => 40, 'description' => 'Móng cọc đài giằng'],
                ['id' => 'mong_be', 'name' => 'Móng bè', 'percent' => 70, 'description' => 'Móng bè toàn bộ diện tích sàn'],
            ];

            $costFloors = ! empty($costData['floors']) ? $costData['floors'] : [
                ['id' => 'tang_1', 'name' => '1 Tầng', 'value' => 1],
                ['id' => 'tang_2', 'name' => '2 Tầng', 'value' => 2],
                ['id' => 'tang_3', 'name' => '3 Tầng', 'value' => 3],
                ['id' => 'tang_4', 'name' => '4 Tầng', 'value' => 4],
                ['id' => 'tang_5', 'name' => '5 Tầng', 'value' => 5],
                ['id' => 'tang_6', 'name' => '6 Tầng', 'value' => 6],
            ];

            $costRoofs = ! empty($costData['roofs']) ? $costData['roofs'] : [
                ['id' => 'mai_ton', 'name' => 'Mái tôn', 'percent' => 30, 'description' => 'Hệ khung sắt lợp tôn sóng'],
                ['id' => 'mai_btct', 'name' => 'Mái BTCT', 'percent' => 50, 'description' => 'Mái bằng bê tông cốt thép'],
                ['id' => 'mai_ngoi_sat', 'name' => 'Mái ngói vì kèo sắt', 'percent' => 70, 'description' => 'Hệ khung sắt lợp ngói'],
                ['id' => 'mai_ngoi_btct', 'name' => 'Mái ngói BTCT', 'percent' => 100, 'description' => 'Đổ bê tông dán ngói'],
            ];

            $costYards = ! empty($costData['yards']) ? $costData['yards'] : [
                ['id' => 'khong_san', 'name' => 'Không có sân', 'percent' => 0],
                ['id' => 'san_co_mong', 'name' => 'Sân có móng', 'percent' => 50],
                ['id' => 'san_khong_mong', 'name' => 'Sân không móng', 'percent' => 30],
            ];

            $costPackages = ! empty($costData['packages']) ? $costData['packages'] : [
                ['id' => 'goi_tho', 'name' => 'Gói thi công thô', 'price' => 3800000, 'description' => 'Thi công hoàn thiện phần kết cấu và xây tô'],
                ['id' => 'goi_tieu_chuan', 'name' => 'Gói trọn gói tiêu chuẩn', 'price' => 7500000, 'description' => 'Xây thô và hoàn thiện vật tư tiêu chuẩn'],
                ['id' => 'goi_nang_cao', 'name' => 'Gói trọn gói cao cấp', 'price' => 9000000, 'description' => 'Xây thô và hoàn thiện vật tư cao cấp'],
            ];

            DB::table('cost_estimation_settings')->insert([
                'title' => $costData['title'] ?? 'Dự toán xây nhà',
                'subtitle' => $costData['subtitle'] ?? 'Công cụ tính toán chi phí xây dựng dự kiến cho ngôi nhà của bạn',
                'note' => $costData['note'] ?? 'Bảng dự toán mang tính chất tham khảo. Chi phí chính xác phụ thuộc vào bản vẽ thiết kế và địa chất công trình.',
                'cta_text' => $costData['cta_text'] ?? 'Nhận tư vấn chi tiết',
                'cta_link' => $costData['cta_link'] ?? '/lien-he#consultation-form',
                'foundations' => json_encode($costFoundations, JSON_UNESCAPED_UNICODE),
                'floors' => json_encode($costFloors, JSON_UNESCAPED_UNICODE),
                'roofs' => json_encode($costRoofs, JSON_UNESCAPED_UNICODE),
                'yards' => json_encode($costYards, JSON_UNESCAPED_UNICODE),
                'packages' => json_encode($costPackages, JSON_UNESCAPED_UNICODE),
                'extra_config' => json_encode([], JSON_UNESCAPED_UNICODE),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};

