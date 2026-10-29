@extends($layout ?? BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    @if ($showStart)
        {!! Form::open(Arr::except($formOptions, ['template'])) !!}
    @endif

    @php
        $rawMetrics = setting('weconstruction_metrics_json');
        $metrics = is_string($rawMetrics) ? json_decode($rawMetrics, true) : $rawMetrics;
        if (!is_array($metrics) || empty($metrics)) {
            $metrics = [
                ['value' => '17+', 'label' => 'NĂM KINH NGHIỆM (TỪ 2007)'],
                ['value' => '99 TỶ', 'label' => 'VỐN ĐIỀU LỆ'],
                ['value' => '0305361561', 'label' => 'MST / GPKD TP.HCM'],
                ['value' => '100%', 'label' => 'MINH BẠCH PHÁP LÝ'],
            ];
        }

        $rawServices = setting('weconstruction_service_highlights_json');
        $services = is_string($rawServices) ? json_decode($rawServices, true) : $rawServices;
        if (!is_array($services) || empty($services)) {
            $services = [
                ['title' => 'Thiết Kế Nội Thất Đẳng Cấp', 'description' => 'Sáng tạo không gian sống hoàn mỹ...', 'icon' => 'fa-solid fa-compass-drafting', 'slug' => 'thiet-ke-noi-that'],
                ['title' => 'Thi Công Xây Dựng Trọn Gói', 'description' => 'Đảm bảo tiến độ, chất lượng...', 'icon' => 'fa-solid fa-trowel-bricks', 'slug' => 'thi-cong-xay-dung'],
                ['title' => 'Thiết Kế Kiến Trúc', 'description' => 'Giải pháp kiến trúc hiện đại...', 'icon' => 'fa-solid fa-building', 'slug' => 'thiet-ke-kien-truc'],
                ['title' => 'Cải Tạo & Nâng Cấp Công Trình', 'description' => 'Hô biến không gian cũ...', 'icon' => 'fa-solid fa-hammer', 'slug' => 'cai-tao-nha'],
            ];
        }

        $rawSteps = setting('weconstruction_process_steps_json');
        $processSteps = is_string($rawSteps) ? json_decode($rawSteps, true) : $rawSteps;
        if (!is_array($processSteps) || empty($processSteps)) {
            $processSteps = [
                ['step' => '01', 'title' => 'Tiếp Nhận & Khảo Sát Hiện Trạng', 'description' => 'Lắng nghe nhu cầu...', 'icon' => 'fa-solid fa-comments'],
                ['step' => '02', 'title' => 'Lên Phương Án Mặt Bằng & Ý Tưởng 3D', 'description' => 'Thiết kế bố trí...', 'icon' => 'fa-solid fa-compass-drafting'],
                ['step' => '03', 'title' => 'Báo Giá Dự Toán & Ký Hợp Đồng', 'description' => 'Bóc tách khối lượng...', 'icon' => 'fa-solid fa-file-signature'],
                ['step' => '04', 'title' => 'Triển Khai Thi Công & Giám Sát', 'description' => 'Thi công chuẩn kỹ thuật...', 'icon' => 'fa-solid fa-helmet-safety'],
                ['step' => '05', 'title' => 'Nghiệm Thu, Bàn Giao & Bảo Hành', 'description' => 'Vệ sinh công nghiệp...', 'icon' => 'fa-solid fa-key'],
            ];
        }

        $defaultHomeValues = [
                ['title' => 'Tư Vấn Tận Tâm', 'subtitle' => 'Lắng Nghe Mọi Mong Muốn', 'description' => 'Chúng tôi dành thời gian thấu hiểu phong cách sống và nhu cầu thực tế của từng gia chủ.'],
                ['title' => 'Thiết Kế Đột Phá', 'subtitle' => 'Tối Ưu Hóa Không Gian', 'description' => 'Mỗi bản vẽ là sự kết hợp hài hòa giữa thẩm mỹ tinh tế và công năng sử dụng.'],
                ['title' => 'Thi Công Chuẩn Mực', 'subtitle' => 'Cam Kết Tiến Độ & Chất Lượng', 'description' => 'Quy trình kiểm soát chất lượng nghiêm ngặt, sử dụng vật liệu chính hãng.'],
        ];
        $rawHomeValues = setting('weconstruction_home_values_json');
        $storedHomeValues = is_string($rawHomeValues) ? json_decode($rawHomeValues, true) : $rawHomeValues;

        if (is_array($storedHomeValues) && (array_key_exists('default', $storedHomeValues) || array_key_exists('pages', $storedHomeValues))) {
            $homeValuesConfig = [
                'default' => is_array($storedHomeValues['default'] ?? null) ? $storedHomeValues['default'] : $defaultHomeValues,
                'pages' => is_array($storedHomeValues['pages'] ?? null) ? $storedHomeValues['pages'] : [],
            ];
        } else {
            $homeValuesConfig = [
                'default' => is_array($storedHomeValues) && array_is_list($storedHomeValues) && !empty($storedHomeValues)
                    ? $storedHomeValues
                    : $defaultHomeValues,
                'pages' => [],
            ];
        }
        $homeValues = $homeValuesConfig['default'];
    @endphp

    <x-core-setting::section
        :title="$formOptions['section_title'] ?? ''"
        :description="$formOptions['section_description'] ?? ''"
    >
        {{-- Action Bar: Đồng bộ ảnh WebP, Media Gallery & Git Push --}}
        <div class="card mb-4 border-info shadow-sm">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h4 class="card-title text-info mb-1 d-flex align-items-center gap-2">
                        <i class="ti ti-photo-check fs-2"></i>
                        <span>Đồng Bộ & Tối Ưu Hình Ảnh WebP (Frontend ➔ Backend & Git)</span>
                    </h4>
                    <p class="text-muted mb-0 small">
                        Tự động quét các hình ảnh mới từ Frontend, nén tối ưu sang chuẩn WebP, nạp vào Media Gallery CMS, cập nhật cấu hình Plugin sang WebP và tự động lưu & đẩy lên Git nhánh <code>develop</code>.
                    </p>
                </div>
                <div>
                    <button type="button" class="btn btn-info d-flex align-items-center gap-2 px-3 py-2" id="btn-sync-frontend-media">
                        <i class="ti ti-refresh" id="icon-sync-media"></i>
                        <span id="text-sync-media">Đồng Bộ WebP & Git Push</span>
                    </button>
                </div>
            </div>
        </div>

        <x-core::tab class="card-header-tabs mb-4">
            <x-core::tab.item id="tab-contact" :label="trans('plugins/real-estate::real-estate.tabs.contact')" icon="ti ti-phone-call" :is-active="true" />
            <x-core::tab.item id="tab-social" :label="trans('plugins/real-estate::real-estate.tabs.social')" icon="ti ti-share" />
            <x-core::tab.item id="tab-brand" :label="trans('plugins/real-estate::real-estate.tabs.brand')" icon="ti ti-palette" />
            <x-core::tab.item id="tab-footer" :label="trans('plugins/real-estate::real-estate.tabs.footer')" icon="ti ti-layout-bottombar" />
            <x-core::tab.item id="tab-home" :label="trans('plugins/real-estate::real-estate.tabs.home')" icon="ti ti-home" />
            <x-core::tab.item id="tab-services-process" :label="trans('plugins/real-estate::real-estate.tabs.services_process')" icon="ti ti-briefcase" />
            <x-core::tab.item id="tab-about" :label="trans('plugins/real-estate::real-estate.tabs.about')" icon="ti ti-photo" />
            <x-core::tab.item id="tab-contents" :label="trans('plugins/real-estate::real-estate.tabs.contents')" icon="ti ti-photo-edit" />
        </x-core::tab>

        {{-- Hidden JSON inputs --}}
        <input type="hidden" name="weconstruction_metrics_json" id="weconstruction_metrics_json" value="{{ json_encode($metrics, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
        <input type="hidden" name="weconstruction_service_highlights_json" id="weconstruction_service_highlights_json" value="{{ json_encode($services, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
        <input type="hidden" name="weconstruction_process_steps_json" id="weconstruction_process_steps_json" value="{{ json_encode($processSteps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
        <input type="hidden" name="weconstruction_home_values_json" id="weconstruction_home_values_json" value="{{ json_encode($homeValuesConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">

        <x-core::tab.content>
            {{-- TAB 1: Thông tin liên hệ --}}
            {{-- TAB 1: Thông tin liên hệ --}}
            <x-core::tab.pane id="tab-contact" :is-active="true">
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_hotline')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_phone_secondary')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_contact_email')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_email_support')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_working_hours')->render() !!}
                        </div>
                    </div>
                    <div class="col-12 col-md-12 col-lg-12">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_address')->render() !!}
                        </div>
                    </div>
                    <div class="col-12 col-md-12 col-lg-12">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_map_iframe')->render() !!}
                        </div>
                    </div>
                </div>
            </x-core::tab.pane>

            {{-- TAB 2: Mạng xã hội --}}
            <x-core::tab.pane id="tab-social">
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-3">
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_social_zalo')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_social_facebook')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_social_tiktok')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_social_youtube')->render() !!}
                        </div>
                    </div>
                </div>
            </x-core::tab.pane>

            {{-- TAB 3: Thương hiệu & Header --}}
            <x-core::tab.pane id="tab-brand">
                <div class="row row-cols-1 row-cols-md-3 g-3 mb-3">
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_logo')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_logo_dark')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_favicon')->render() !!}
                        </div>
                    </div>
                </div>
                <div class="row row-cols-1 row-cols-md-2 g-3">
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_header_cta_text')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_header_cta_link')->render() !!}
                        </div>
                    </div>
                </div>
            </x-core::tab.pane>

            {{-- TAB 4: Chân trang (Footer) --}}
            <x-core::tab.pane id="tab-footer">
                <div class="row row-cols-1 row-cols-md-2 g-3 mb-3">
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_footer_company_name')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_footer_tax_id')->render() !!}
                        </div>
                    </div>
                    <div class="col-12 col-md-12">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_footer_about_text')->render() !!}
                        </div>
                    </div>
                    <div class="col-12 col-md-12">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_footer_copyright')->render() !!}
                        </div>
                    </div>
                </div>
            </x-core::tab.pane>

            {{-- TAB 5: Trang chủ & Chỉ số nổi bật --}}
            <x-core::tab.pane id="tab-home">
                <div class="row row-cols-1 row-cols-md-2 g-3 mb-3">
                    <div class="col-12 col-md-12">
                        <div class="card p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_hero_title')->render() !!}
                        </div>
                    </div>
                    <div class="col-12 col-md-12">
                        <div class="card p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_hero_subtitle')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_hero_banner_image')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_trust_intro_image')->render() !!}
                        </div>
                    </div>
                    <div class="col-12 col-md-12">
                        <div class="card p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_hero_video_url')->render() !!}
                        </div>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.metrics.title') }}</label>
                    <p class="text-muted small">{{ trans('plugins/real-estate::real-estate.metrics.description') }}</p>

                    <div id="metrics-items-container" class="border rounded p-3 mb-2 bg-body-tertiary">
                        <div class="row g-2 mb-2 text-muted small fw-semibold d-none d-md-flex px-1">
                            <div class="col-4">{{ trans('plugins/real-estate::real-estate.metrics.value') }}</div>
                            <div class="col-7">{{ trans('plugins/real-estate::real-estate.metrics.label') }}</div>
                            <div class="col-1 text-center">{{ trans('core/base::tables.delete') }}</div>
                        </div>

                        <div id="metrics-rows">
                            @foreach ($metrics as $index => $item)
                                <div class="metric-row row g-2 mb-2 align-items-center" data-index="{{ $index }}">
                                    <div class="col-12 col-md-4">
                                        <input
                                            type="text"
                                            class="form-control metric-input-value"
                                            value="{{ $item['value'] ?? '' }}"
                                            placeholder="{{ trans('plugins/real-estate::real-estate.metrics.placeholder_value') }}"
                                        >
                                    </div>
                                    <div class="col-10 col-md-7">
                                        <input
                                            type="text"
                                            class="form-control metric-input-label"
                                            value="{{ $item['label'] ?? '' }}"
                                            placeholder="{{ trans('plugins/real-estate::real-estate.metrics.placeholder_label') }}"
                                        >
                                    </div>
                                    <div class="col-2 col-md-1 text-center">
                                        <button
                                            type="button"
                                            class="btn btn-outline-danger btn-icon btn-sm remove-metric-btn"
                                            title="{{ trans('plugins/real-estate::real-estate.metrics.delete_item') }}"
                                        >
                                            <x-core::icon name="ti ti-trash" />
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-3">
                            <button type="button" id="add-metric-row-btn" class="btn btn-outline-primary btn-sm">
                                <x-core::icon name="ti ti-plus" class="me-1" /> {{ trans('plugins/real-estate::real-estate.metrics.add_item') }}
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Home values --}}
                <div class="mb-3">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.home_values.title') }}</label>
                    <p class="text-muted small">{{ trans('plugins/real-estate::real-estate.home_values.description') }}</p>

                    <div class="border rounded p-3 mb-2 bg-body-tertiary">
                        <div class="mb-3">
                            <label for="home-values-page-select" class="form-label">Trang áp dụng</label>
                            <select id="home-values-page-select" class="form-select" data-pages-url="{{ route('real-estate.settings.frontend.pages') }}">
                                <option value="default">Mặc định / Trang chủ</option>
                            </select>
                            <div id="home-values-pages-status" class="form-text" role="status">Đang tải danh sách trang...</div>
                        </div>
                        <div id="home-values-rows">
                            @foreach ($homeValues as $index => $item)
                                <div class="home-value-row border rounded p-3 mb-3 bg-white" data-index="{{ $index }}">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0 text-primary">{{ trans('plugins/real-estate::real-estate.home_values.badge', ['number' => $index + 1]) }}</h6>
                                        <button type="button" class="btn btn-outline-danger btn-sm remove-home-value-btn">
                                            <x-core::icon name="ti ti-trash" class="me-1" /> {{ trans('plugins/real-estate::real-estate.home_values.delete_item') }}
                                        </button>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-6">
                                            <input type="text" class="form-control home-val-title" value="{{ $item['title'] ?? '' }}" placeholder="{{ trans('plugins/real-estate::real-estate.home_values.placeholder_title') }}">
                                        </div>
                                        <div class="col-md-6">
                                            <input type="text" class="form-control home-val-subtitle" value="{{ $item['subtitle'] ?? '' }}" placeholder="{{ trans('plugins/real-estate::real-estate.home_values.placeholder_subtitle') }}">
                                        </div>
                                    </div>
                                    <textarea class="form-control home-val-desc" rows="2" placeholder="{{ trans('plugins/real-estate::real-estate.home_values.placeholder_description') }}">{{ $item['description'] ?? '' }}</textarea>
                                </div>
                            @endforeach
                        </div>

                        <button type="button" id="add-home-value-btn" class="btn btn-outline-primary btn-sm">
                            <x-core::icon name="ti ti-plus" class="me-1" /> {{ trans('plugins/real-estate::real-estate.home_values.add_item') }}
                        </button>
                    </div>
                </div>
            </x-core::tab.pane>

            {{-- TAB 6: Dịch vụ & Quy trình --}}
            <x-core::tab.pane id="tab-services-process">
                {{-- Service Highlights --}}
                <div class="mb-4">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.services.title') }}</label>
                    <p class="text-muted small">{{ trans('plugins/real-estate::real-estate.services.description') }}</p>

                    <div class="border rounded p-3 mb-2 bg-body-tertiary">
                        <div id="service-rows">
                            @foreach ($services as $index => $item)
                                <div class="service-row border rounded p-3 mb-3 bg-white" data-index="{{ $index }}">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0 text-success">{{ trans('plugins/real-estate::real-estate.services.badge', ['number' => $index + 1]) }}</h6>
                                        <button type="button" class="btn btn-outline-danger btn-sm remove-service-btn">
                                            <x-core::icon name="ti ti-trash" class="me-1" /> {{ trans('plugins/real-estate::real-estate.services.delete_item') }}
                                        </button>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-4">
                                            <input type="text" class="form-control srv-title" value="{{ $item['title'] ?? '' }}" placeholder="{{ trans('plugins/real-estate::real-estate.services.placeholder_title') }}">
                                        </div>
                                        <div class="col-md-4">
                                            <input type="text" class="form-control srv-icon" value="{{ $item['icon'] ?? '' }}" placeholder="{{ trans('plugins/real-estate::real-estate.services.placeholder_icon') }}">
                                        </div>
                                        <div class="col-md-4">
                                            <input type="text" class="form-control srv-slug" value="{{ $item['slug'] ?? '' }}" placeholder="{{ trans('plugins/real-estate::real-estate.services.placeholder_slug') }}">
                                        </div>
                                    </div>
                                    <textarea class="form-control srv-desc" rows="2" placeholder="{{ trans('plugins/real-estate::real-estate.services.placeholder_description') }}">{{ $item['description'] ?? '' }}</textarea>
                                </div>
                            @endforeach
                        </div>

                        <button type="button" id="add-service-btn" class="btn btn-outline-success btn-sm">
                            <x-core::icon name="ti ti-plus" class="me-1" /> {{ trans('plugins/real-estate::real-estate.services.add_item') }}
                        </button>
                    </div>
                </div>

                {{-- Process Steps --}}
                <div class="mb-3">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.process.title') }}</label>
                    <p class="text-muted small">{{ trans('plugins/real-estate::real-estate.process.description') }}</p>

                    <div class="border rounded p-3 mb-2 bg-body-tertiary">
                        <div id="process-rows">
                            @foreach ($processSteps as $index => $item)
                                <div class="process-row border rounded p-3 mb-3 bg-white" data-index="{{ $index }}">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0 text-info">{{ trans('plugins/real-estate::real-estate.process.badge', ['step' => $item['step'] ?? ($index + 1)]) }}</h6>
                                        <button type="button" class="btn btn-outline-danger btn-sm remove-process-btn">
                                            <x-core::icon name="ti ti-trash" class="me-1" /> {{ trans('plugins/real-estate::real-estate.process.delete_item') }}
                                        </button>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-2">
                                            <input type="text" class="form-control prc-step" value="{{ $item['step'] ?? sprintf('%02d', $index + 1) }}" placeholder="{{ trans('plugins/real-estate::real-estate.process.placeholder_step') }}">
                                        </div>
                                        <div class="col-md-5">
                                            <input type="text" class="form-control prc-title" value="{{ $item['title'] ?? '' }}" placeholder="{{ trans('plugins/real-estate::real-estate.process.placeholder_title') }}">
                                        </div>
                                        <div class="col-md-5">
                                            <input type="text" class="form-control prc-icon" value="{{ $item['icon'] ?? '' }}" placeholder="{{ trans('plugins/real-estate::real-estate.process.placeholder_icon') }}">
                                        </div>
                                    </div>
                                    <textarea class="form-control prc-desc" rows="2" placeholder="{{ trans('plugins/real-estate::real-estate.process.placeholder_description') }}">{{ $item['description'] ?? '' }}</textarea>
                                </div>
                            @endforeach
                        </div>

                        <button type="button" id="add-process-btn" class="btn btn-outline-info btn-sm">
                            <x-core::icon name="ti ti-plus" class="me-1" /> {{ trans('plugins/real-estate::real-estate.process.add_item') }}
                        </button>
                    </div>
                </div>
            </x-core::tab.pane>

            {{-- TAB 7: Trang Giới Thiệu & Hình Ảnh --}}
            <x-core::tab.pane id="tab-about">
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-3">
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_about_overview_image')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_about_portfolio_image')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_about_vision_image')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_about_mission_image')->render() !!}
                        </div>
                    </div>
                </div>
            </x-core::tab.pane>

            {{-- TAB 8: Nội dung & Hình ảnh banner các trang --}}
            <x-core::tab.pane id="tab-contents">
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 g-3">
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_default_page_banner')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_default_page_banner_mobile')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_about_banner')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_projects_banner')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_services_banner')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_pricing_banner')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_news_banner')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_contact_banner')->render() !!}
                        </div>
                    </div>
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_contact_sidebar_image')->render() !!}
                        </div>
                    </div>
                </div>
            </x-core::tab.pane>
        </x-core::tab.content>
    </x-core-setting::section>

    {!! $form->getActionButtons() !!}

    @if ($showEnd)
        {!! Form::close() !!}
    @endif

    @pushif($form->getValidatorClass(), 'footer')
    {!! $form->renderValidatorJs() !!}
    @endpushif
@stop

@push('footer')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Sync Metrics
            const metricsContainer = document.getElementById('metrics-rows');
            const metricsInput = document.getElementById('weconstruction_metrics_json');
            const addMetricBtn = document.getElementById('add-metric-row-btn');

            function syncMetrics() {
                if (!metricsContainer || !metricsInput) return;
                const rows = metricsContainer.querySelectorAll('.metric-row');
                const data = [];
                rows.forEach(row => {
                    const valInput = row.querySelector('.metric-input-value');
                    const lblInput = row.querySelector('.metric-input-label');
                    const value = valInput ? valInput.value.trim() : '';
                    const label = lblInput ? lblInput.value.trim() : '';
                    if (value !== '' || label !== '') {
                        data.push({ value, label });
                    }
                });
                metricsInput.value = JSON.stringify(data);
            }

            if (metricsContainer) {
                metricsContainer.addEventListener('input', function (e) {
                    if (e.target.classList.contains('metric-input-value') || e.target.classList.contains('metric-input-label')) {
                        syncMetrics();
                    }
                });
                metricsContainer.addEventListener('click', function (e) {
                    const removeBtn = e.target.closest('.remove-metric-btn');
                    if (removeBtn) {
                        const row = removeBtn.closest('.metric-row');
                        if (row) {
                            row.remove();
                            syncMetrics();
                        }
                    }
                });
            }

            if (addMetricBtn && metricsContainer) {
                addMetricBtn.addEventListener('click', function () {
                    const newRow = document.createElement('div');
                    newRow.className = 'metric-row row g-2 mb-2 align-items-center';
                    newRow.innerHTML = `
                        <div class="col-12 col-md-4">
                            <input type="text" class="form-control metric-input-value" placeholder="Ví dụ: 17+, 99 TỶ, 100%">
                        </div>
                        <div class="col-10 col-md-7">
                            <input type="text" class="form-control metric-input-label" placeholder="Ví dụ: NĂM KINH NGHIỆM (TỪ 2007)">
                        </div>
                        <div class="col-2 col-md-1 text-center">
                            <button type="button" class="btn btn-outline-danger btn-icon btn-sm remove-metric-btn">
                                <svg class="icon icon-left svg-icon-ti-ti-trash" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 7l16 0" /><path d="M10 11l0 6" /><path d="M14 11l0 6" /><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" /><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3" /></svg>
                            </button>
                        </div>
                    `;
                    metricsContainer.appendChild(newRow);
                    const first = newRow.querySelector('.metric-input-value');
                    if (first) first.focus();
                    syncMetrics();
                });
            }

            // 2. Sync Services
            const servicesContainer = document.getElementById('service-rows');
            const servicesInput = document.getElementById('weconstruction_service_highlights_json');
            const addServiceBtn = document.getElementById('add-service-btn');

            function syncServices() {
                if (!servicesContainer || !servicesInput) return;
                const rows = servicesContainer.querySelectorAll('.service-row');
                const data = [];
                rows.forEach(row => {
                    const title = row.querySelector('.srv-title')?.value.trim() || '';
                    const icon = row.querySelector('.srv-icon')?.value.trim() || '';
                    const slug = row.querySelector('.srv-slug')?.value.trim() || '';
                    const desc = row.querySelector('.srv-desc')?.value.trim() || '';
                    if (title !== '') {
                        data.push({ title, description: desc, icon, slug });
                    }
                });
                servicesInput.value = JSON.stringify(data);
            }

            if (servicesContainer) {
                servicesContainer.addEventListener('input', syncServices);
                servicesContainer.addEventListener('click', function (e) {
                    const removeBtn = e.target.closest('.remove-service-btn');
                    if (removeBtn) {
                        removeBtn.closest('.service-row')?.remove();
                        syncServices();
                    }
                });
            }

            if (addServiceBtn && servicesContainer) {
                addServiceBtn.addEventListener('click', function () {
                    const count = servicesContainer.querySelectorAll('.service-row').length + 1;
                    const newRow = document.createElement('div');
                    newRow.className = 'service-row border rounded p-3 mb-3 bg-white';
                    newRow.innerHTML = `
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0 text-success">{{ trans('plugins/real-estate::real-estate.services.badge', ['number' => '${count}']) }}</h6>
                            <button type="button" class="btn btn-outline-danger btn-sm remove-service-btn">
                                <svg class="icon icon-left svg-icon-ti-ti-trash" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 7l16 0" /><path d="M10 11l0 6" /><path d="M14 11l0 6" /><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" /><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3" /></svg> {{ trans('plugins/real-estate::real-estate.services.delete_item') }}
                            </button>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-4">
                                <input type="text" class="form-control srv-title" placeholder="{{ trans('plugins/real-estate::real-estate.services.placeholder_title') }}">
                            </div>
                            <div class="col-md-4">
                                <input type="text" class="form-control srv-icon" placeholder="{{ trans('plugins/real-estate::real-estate.services.placeholder_icon') }}">
                            </div>
                            <div class="col-md-4">
                                <input type="text" class="form-control srv-slug" placeholder="{{ trans('plugins/real-estate::real-estate.services.placeholder_slug') }}">
                            </div>
                        </div>
                        <textarea class="form-control srv-desc" rows="2" placeholder="{{ trans('plugins/real-estate::real-estate.services.placeholder_description') }}"></textarea>
                    `;
                    servicesContainer.appendChild(newRow);
                    newRow.querySelector('.srv-title')?.focus();
                    syncServices();
                });
            }

            // 3. Sync Process Steps
            const processContainer = document.getElementById('process-rows');
            const processInput = document.getElementById('weconstruction_process_steps_json');
            const addProcessBtn = document.getElementById('add-process-btn');

            function syncProcess() {
                if (!processContainer || !processInput) return;
                const rows = processContainer.querySelectorAll('.process-row');
                const data = [];
                rows.forEach(row => {
                    const step = row.querySelector('.prc-step')?.value.trim() || '';
                    const title = row.querySelector('.prc-title')?.value.trim() || '';
                    const icon = row.querySelector('.prc-icon')?.value.trim() || '';
                    const desc = row.querySelector('.prc-desc')?.value.trim() || '';
                    if (title !== '' || step !== '') {
                        data.push({ step, title, description: desc, icon });
                    }
                });
                processInput.value = JSON.stringify(data);
            }

            if (processContainer) {
                processContainer.addEventListener('input', syncProcess);
                processContainer.addEventListener('click', function (e) {
                    const removeBtn = e.target.closest('.remove-process-btn');
                    if (removeBtn) {
                        removeBtn.closest('.process-row')?.remove();
                        syncProcess();
                    }
                });
            }

            if (addProcessBtn && processContainer) {
                addProcessBtn.addEventListener('click', function () {
                    const count = processContainer.querySelectorAll('.process-row').length + 1;
                    const stepNum = count < 10 ? '0' + count : count;
                    const newRow = document.createElement('div');
                    newRow.className = 'process-row border rounded p-3 mb-3 bg-white';
                    newRow.innerHTML = `
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0 text-info">{{ trans('plugins/real-estate::real-estate.process.badge', ['step' => '${stepNum}']) }}</h6>
                            <button type="button" class="btn btn-outline-danger btn-sm remove-process-btn">
                                <svg class="icon icon-left svg-icon-ti-ti-trash" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 7l16 0" /><path d="M10 11l0 6" /><path d="M14 11l0 6" /><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" /><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3" /></svg> {{ trans('plugins/real-estate::real-estate.process.delete_item') }}
                            </button>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-2">
                                <input type="text" class="form-control prc-step" value="${stepNum}" placeholder="{{ trans('plugins/real-estate::real-estate.process.placeholder_step') }}">
                            </div>
                            <div class="col-md-5">
                                <input type="text" class="form-control prc-title" placeholder="{{ trans('plugins/real-estate::real-estate.process.placeholder_title') }}">
                            </div>
                            <div class="col-md-5">
                                <input type="text" class="form-control prc-icon" placeholder="{{ trans('plugins/real-estate::real-estate.process.placeholder_icon') }}">
                            </div>
                        </div>
                        <textarea class="form-control prc-desc" rows="2" placeholder="{{ trans('plugins/real-estate::real-estate.process.placeholder_description') }}"></textarea>
                    `;
                    processContainer.appendChild(newRow);
                    newRow.querySelector('.prc-title')?.focus();
                    syncProcess();
                });
            }

            // 4. Sync Home Values
            const valuesContainer = document.getElementById('home-values-rows');
            const valuesInput = document.getElementById('weconstruction_home_values_json');
            const addValueBtn = document.getElementById('add-home-value-btn');
            const pageSelect = document.getElementById('home-values-page-select');
            const pagesStatus = document.getElementById('home-values-pages-status');
            let homeValuesConfig = { default: [], pages: {} };

            try {
                const parsedHomeValues = JSON.parse(valuesInput?.value || '{}');
                if (Array.isArray(parsedHomeValues)) {
                    homeValuesConfig.default = parsedHomeValues;
                } else if (parsedHomeValues && typeof parsedHomeValues === 'object') {
                    homeValuesConfig.default = Array.isArray(parsedHomeValues.default) ? parsedHomeValues.default : [];
                    homeValuesConfig.pages = parsedHomeValues.pages && typeof parsedHomeValues.pages === 'object'
                        ? parsedHomeValues.pages
                        : {};
                }
            } catch (error) {
                console.error('Unable to parse saved home values configuration.', error);
            }
            let activeHomeValuesKey = 'default';

            function renderHomeValues(items) {
                if (!valuesContainer) return;
                valuesContainer.replaceChildren();

                items.forEach((item, index) => {
                    const row = document.createElement('div');
                    row.className = 'home-value-row border rounded p-3 mb-3 bg-white';

                    const header = document.createElement('div');
                    header.className = 'd-flex justify-content-between align-items-center mb-2';
                    const heading = document.createElement('h6');
                    heading.className = 'mb-0 text-primary';
                    heading.textContent = `Giá trị ${index + 1}`;
                    const removeButton = document.createElement('button');
                    removeButton.type = 'button';
                    removeButton.className = 'btn btn-outline-danger btn-sm remove-home-value-btn';
                    removeButton.textContent = 'Xóa mục';
                    header.append(heading, removeButton);

                    const fields = document.createElement('div');
                    fields.className = 'row g-2 mb-2';
                    const titleColumn = document.createElement('div');
                    titleColumn.className = 'col-md-6';
                    const titleInput = document.createElement('input');
                    titleInput.type = 'text';
                    titleInput.className = 'form-control home-val-title';
                    titleInput.value = item.title || '';
                    titleInput.placeholder = 'Tiêu đề';
                    titleColumn.append(titleInput);

                    const subtitleColumn = document.createElement('div');
                    subtitleColumn.className = 'col-md-6';
                    const subtitleInput = document.createElement('input');
                    subtitleInput.type = 'text';
                    subtitleInput.className = 'form-control home-val-subtitle';
                    subtitleInput.value = item.subtitle || '';
                    subtitleInput.placeholder = 'Tiêu đề phụ';
                    subtitleColumn.append(subtitleInput);
                    fields.append(titleColumn, subtitleColumn);

                    const description = document.createElement('textarea');
                    description.className = 'form-control home-val-desc';
                    description.rows = 2;
                    description.value = item.description || '';
                    description.placeholder = 'Mô tả';

                    row.append(header, fields, description);
                    valuesContainer.append(row);
                });
            }

            function syncHomeValues() {
                if (!valuesContainer || !valuesInput) return;
                const rows = valuesContainer.querySelectorAll('.home-value-row');
                const data = [];
                rows.forEach(row => {
                    const title = row.querySelector('.home-val-title')?.value.trim() || '';
                    const subtitle = row.querySelector('.home-val-subtitle')?.value.trim() || '';
                    const desc = row.querySelector('.home-val-desc')?.value.trim() || '';
                    if (title !== '') {
                        data.push({ title, subtitle, description: desc });
                    }
                });
                if (activeHomeValuesKey === 'default') {
                    homeValuesConfig.default = data;
                } else {
                    homeValuesConfig.pages[activeHomeValuesKey] = data;
                }
                valuesInput.value = JSON.stringify(homeValuesConfig);
            }

            if (valuesContainer) {
                valuesContainer.addEventListener('input', syncHomeValues);
                valuesContainer.addEventListener('click', function (e) {
                    const removeBtn = e.target.closest('.remove-home-value-btn');
                    if (removeBtn) {
                        removeBtn.closest('.home-value-row')?.remove();
                        syncHomeValues();
                    }
                });
            }

            if (addValueBtn && valuesContainer) {
                addValueBtn.addEventListener('click', function () {
                    const count = valuesContainer.querySelectorAll('.home-value-row').length + 1;
                    const newRow = document.createElement('div');
                    newRow.className = 'home-value-row border rounded p-3 mb-3 bg-white';
                    newRow.innerHTML = `
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0 text-primary">{{ trans('plugins/real-estate::real-estate.home_values.badge', ['number' => '${count}']) }}</h6>
                            <button type="button" class="btn btn-outline-danger btn-sm remove-home-value-btn">
                                <svg class="icon icon-left svg-icon-ti-ti-trash" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 7l16 0" /><path d="M10 11l0 6" /><path d="M14 11l0 6" /><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" /><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3" /></svg> {{ trans('plugins/real-estate::real-estate.home_values.delete_item') }}
                            </button>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <input type="text" class="form-control home-val-title" placeholder="{{ trans('plugins/real-estate::real-estate.home_values.placeholder_title') }}">
                            </div>
                            <div class="col-md-6">
                                <input type="text" class="form-control home-val-subtitle" placeholder="{{ trans('plugins/real-estate::real-estate.home_values.placeholder_subtitle') }}">
                            </div>
                        </div>
                        <textarea class="form-control home-val-desc" rows="2" placeholder="{{ trans('plugins/real-estate::real-estate.home_values.placeholder_description') }}"></textarea>
                    `;
                    valuesContainer.appendChild(newRow);
                    newRow.querySelector('.home-val-title')?.focus();
                    syncHomeValues();
                });
            }

            if (pageSelect && valuesContainer) {
                pageSelect.addEventListener('change', function () {
                    syncHomeValues();
                    activeHomeValuesKey = pageSelect.value;
                    const activeItems = activeHomeValuesKey === 'default'
                        ? homeValuesConfig.default
                        : (homeValuesConfig.pages[activeHomeValuesKey] || []);
                    renderHomeValues(activeItems);
                });

                const pagesUrl = pageSelect.dataset.pagesUrl;
                if (pagesUrl) {
                    fetch(pagesUrl, { headers: { Accept: 'application/json' } })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error(`Danh sách trang trả về HTTP ${response.status}`);
                            }
                            return response.json();
                        })
                        .then(response => {
                            if (!response.success || !Array.isArray(response.data)) {
                                throw new Error(response.message || 'Dữ liệu danh sách trang không hợp lệ.');
                            }

                            response.data.forEach(page => {
                                const option = document.createElement('option');
                                option.value = String(page.id);
                                option.textContent = page.name || `Trang #${page.id}`;
                                pageSelect.append(option);
                            });

                            if (pagesStatus) {
                                pagesStatus.textContent = `${response.data.length} trang đã tải. Chọn trang để chỉnh sửa value riêng.`;
                            }
                        })
                        .catch(error => {
                            console.error('Unable to load CMS pages for home values.', error);
                            if (pagesStatus) {
                                pagesStatus.textContent = `Không tải được danh sách trang: ${error.message}`;
                            }
                        });
                }
            }

            // Sync on Form Submit
            const form = metricsInput ? metricsInput.closest('form') : null;
            if (form) {
                form.addEventListener('submit', function () {
                    syncMetrics();
                    syncServices();
                    syncProcess();
                    syncHomeValues();
                });
            }

            // Sync Media AJAX Handler
            const syncMediaBtn = document.getElementById('btn-sync-frontend-media');
            if (syncMediaBtn) {
                syncMediaBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (syncMediaBtn.disabled) return;

                    const icon = document.getElementById('icon-sync-media');
                    const text = document.getElementById('text-sync-media');

                    syncMediaBtn.disabled = true;
                    if (icon) icon.classList.add('ti-spin');
                    if (text) text.textContent = 'Đang tối ưu WebP & đồng bộ...';

                    fetch('{{ route('real-estate.settings.frontend.sync-media') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({})
                    })
                    .then(response => response.json())
                    .then(data => {
                        syncMediaBtn.disabled = false;
                        if (icon) icon.classList.remove('ti-spin');
                        if (text) text.textContent = 'Đồng Bộ WebP & Git Push';

                        if (data.error) {
                            if (window.Botble && Botble.showError) {
                                Botble.showError(data.message);
                            } else {
                                alert(data.message);
                            }
                        } else {
                            if (window.Botble && Botble.showSuccess) {
                                Botble.showSuccess(data.message);
                            } else {
                                alert(data.message);
                            }
                            setTimeout(() => window.location.reload(), 1500);
                        }
                    })
                    .catch(err => {
                        syncMediaBtn.disabled = false;
                        if (icon) icon.classList.remove('ti-spin');
                        if (text) text.textContent = 'Đồng Bộ WebP & Git Push';

                        const errMsg = err?.message || 'Có lỗi xảy ra khi thực hiện đồng bộ!';
                        if (window.Botble && Botble.showError) {
                            Botble.showError(errMsg);
                        } else {
                            alert(errMsg);
                        }
                    });
                });
            }
        });
    </script>
@endpush
