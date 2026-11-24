@extends($layout ?? BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    @if ($showStart)
        {!! Form::open(Arr::except($formOptions, ['template'])) !!}
    @endif

    @php
        $rawMetrics = setting('weconstruction_metrics_json');
        $metrics = is_string($rawMetrics) ? json_decode($rawMetrics, true) : $rawMetrics;
        if (!is_array($metrics) || empty($metrics)) {
            $metrics = (array) trans('plugins/real-estate::real-estate.defaults.metrics');
        }

        $rawServices = setting('weconstruction_service_highlights_json');
        $services = is_string($rawServices) ? json_decode($rawServices, true) : $rawServices;
        if (!is_array($services) || empty($services)) {
            $services = (array) trans('plugins/real-estate::real-estate.defaults.services');
        }

        $rawSteps = setting('weconstruction_process_steps_json');
        $processSteps = is_string($rawSteps) ? json_decode($rawSteps, true) : $rawSteps;
        if (!is_array($processSteps) || empty($processSteps)) {
            $processSteps = (array) trans('plugins/real-estate::real-estate.defaults.process');
        }

        $rawHomeValues = setting('weconstruction_home_values_json');
        $homeValues = is_string($rawHomeValues) ? json_decode($rawHomeValues, true) : $rawHomeValues;
        if (!is_array($homeValues) || empty($homeValues)) {
            $homeValues = (array) trans('plugins/real-estate::real-estate.defaults.home_values');
        }
    @endphp

    <x-core-setting::section
        :title="$formOptions['section_title'] ?? ''"
        :description="$formOptions['section_description'] ?? ''"
    >
        {{-- Action Bar: Điều Khiển Cache, Đồng Bộ Ảnh & Render Cache Tự Động --}}
        <div class="card mb-4 border-primary shadow-sm">
            <div class="card-header bg-primary bg-opacity-10 py-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h4 class="card-title text-primary mb-1 d-flex align-items-center gap-2">
                            <i class="ti ti-server-cog fs-2"></i>
                            <span>BỘ ĐIỀU KHIỂN ĐỒNG NHẤT VÀ TỐI ƯU TỐC ĐỘ (BACKEND ⇄ FRONTEND)</span>
                        </h4>
                        <p class="text-muted mb-0 small">
                            Quản lý làm sạch cache tức thì, đồng bộ hình ảnh 2 chiều giữa Admin và Website Nuxt 3, tự động render cache mới để tối ưu tốc độ 0s delay.
                        </p>
                    </div>
                    <div class="d-flex align-items-center">
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fs-7 d-flex align-items-center gap-1">
                            <i class="ti ti-bolt"></i> Auto Cache Invalidation Active
                        </span>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-3 align-items-stretch">
                    {{-- Nút 1: Clear Cache Backend tới Frontend --}}
                    <div class="col-12 col-md-4">
                        <div class="card h-100 border-warning-subtle bg-warning-subtle bg-opacity-10 shadow-none p-3 d-flex flex-column justify-content-between">
                            <div>
                                <h5 class="text-warning-emphasis mb-1 d-flex align-items-center gap-2">
                                    <i class="ti ti-trash fs-3"></i>
                                    <span>1. Clear Cache Hệ Thống</span>
                                </h5>
                                <p class="text-muted small mb-3">
                                    Xóa sạch cache Laravel Backend, Redis, Nginx và bộ nhớ Nitro Frontend để nạp lại dữ liệu tươi mới.
                                </p>
                            </div>
                            <button type="button" class="btn btn-warning w-100 d-flex align-items-center justify-content-center gap-2 py-2" id="btn-clear-cache-system">
                                <i class="ti ti-trash" id="icon-clear-cache"></i>
                                <span id="text-clear-cache">Clear Cache Backend ➔ Frontend</span>
                            </button>
                        </div>
                    </div>

                    {{-- Nút 2: Đồng bộ hình ảnh Backend & Frontend --}}
                    <div class="col-12 col-md-4">
                        <div class="card h-100 border-info-subtle bg-info-subtle bg-opacity-10 shadow-none p-3 d-flex flex-column justify-content-between">
                            <div>
                                <h5 class="text-info-emphasis mb-1 d-flex align-items-center gap-2">
                                    <i class="ti ti-photo-share fs-3"></i>
                                    <span>2. Đồng Bộ Hình Ảnh 2 Chiều</span>
                                </h5>
                                <p class="text-muted small mb-3">
                                    Đồng bộ toàn bộ ảnh từ Admin sang Frontend & ngược lại, tự động tối ưu WebP, dọn dẹp thumbnail rác và đẩy lên Git develop.
                                </p>
                            </div>
                            <button type="button" class="btn btn-info w-100 d-flex align-items-center justify-content-center gap-2 py-2" id="btn-sync-frontend-media">
                                <i class="ti ti-refresh" id="icon-sync-media"></i>
                                <span id="text-sync-media">Đồng bộ hình ảnh Backend ⇄ Frontend</span>
                            </button>
                        </div>
                    </div>

                    {{-- Nút 3: Xóa cache cũ & Render lại Cache mới --}}
                    <div class="col-12 col-md-4">
                        <div class="card h-100 border-success-subtle bg-success-subtle bg-opacity-10 shadow-none p-3 d-flex flex-column justify-content-between">
                            <div>
                                <h5 class="text-success-emphasis mb-1 d-flex align-items-center gap-2">
                                    <i class="ti ti-rocket fs-3"></i>
                                    <span>3. Xóa & Render Cache Mới</span>
                                </h5>
                                <p class="text-muted small mb-3">
                                    Xóa cache cũ và chạy cURL nạp trước (Warm-up) sẵn toàn bộ các trang, hình ảnh & API để website chạy cực nhanh.
                                </p>
                            </div>
                            <button type="button" class="btn btn-success w-100 d-flex align-items-center justify-content-center gap-2 py-2" id="btn-purge-warmup-cache">
                                <i class="ti ti-bolt" id="icon-warmup-cache"></i>
                                <span id="text-warmup-cache">Xóa & Render Cache Mới (Warm-up)</span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Nút Master All-in-One: Đồng bộ toàn diện như manage.sh refresh-all --}}
                <div class="mt-3 p-3 rounded border border-primary bg-primary bg-opacity-10 d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="p-2 bg-primary text-white rounded-circle">
                            <i class="ti ti-sparkles fs-2"></i>
                        </div>
                        <div>
                            <h5 class="text-primary mb-1 fw-bold">Quy trình Trọn Gói Master All-in-One (Không cần gõ lệnh trên VPS)</h5>
                            <p class="text-muted mb-0 small">
                                Tự động thực hiện chuỗi: Đồng bộ ảnh 2 chiều ➔ Tối ưu chuẩn WebP ➔ Xóa sạch mọi tầng Cache (Backend, Redis, Nginx, Frontend) ➔ Nạp sẵn (Warm-up) toàn bộ Website tốc độ 0s delay.
                            </p>
                        </div>
                    </div>
                    <button type="button" class="btn btn-primary px-4 py-2 fs-6 fw-bold shadow-sm d-flex align-items-center gap-2" id="btn-refresh-all-cache">
                        <i class="ti ti-rotate-clockwise-2" id="icon-refresh-all"></i>
                        <span id="text-refresh-all">⚡ Đồng Bộ & Làm Mới Toàn Bộ (All-in-One)</span>
                    </button>
                </div>

                {{-- Tùy chọn Tự động Xóa Cache & Render khi có nội dung mới --}}
                <div class="mt-3 pt-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <i class="ti ti-sparkles text-primary fs-3"></i>
                        <div>
                            <span class="fw-semibold text-dark">Chế độ tự động hóa Frontend:</span>
                            <span class="text-muted small ms-1">Khi tải hình ảnh mới hoặc cập nhật nội dung (bài viết, dự án, thông tin liên hệ), hệ thống sẽ tự xóa cache cũ và render sẵn cache mới cho Frontend.</span>
                        </div>
                    </div>
                    <div style="min-width: 220px;">
                        {!! $form->getField('weconstruction_auto_cache_refresh')->render() !!}
                    </div>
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
        <input type="hidden" name="weconstruction_home_values_json" id="weconstruction_home_values_json" value="{{ json_encode($homeValues, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">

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
                            {!! $form->getField('weconstruction_hero_video_media_path')->render() !!}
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
                        <div id="home-values-rows">
                            @foreach ($homeValues as $index => $item)
                                <div class="home-value-row border rounded p-3 mb-3" style="background-color: var(--bb-card-bg, #182433) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.15)) !important;" data-index="{{ $index }}">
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
                                <div class="service-row border rounded p-3 mb-3" style="background-color: var(--bb-card-bg, #182433) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.15)) !important;" data-index="{{ $index }}">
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
                                <div class="process-row border rounded p-3 mb-3" style="background-color: var(--bb-card-bg, #182433) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.15)) !important;" data-index="{{ $index }}">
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
                    @if ($form->has('weconstruction_models_banner'))
                    <div class="col">
                        <div class="card h-100 p-3 shadow-none border bg-body-tertiary">
                            {!! $form->getField('weconstruction_models_banner')->render() !!}
                        </div>
                    </div>
                    @endif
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
                            <input type="text" class="form-control metric-input-value" placeholder="{{ trans('plugins/real-estate::real-estate.metrics.placeholder_value') }}">
                        </div>
                        <div class="col-10 col-md-7">
                            <input type="text" class="form-control metric-input-label" placeholder="{{ trans('plugins/real-estate::real-estate.metrics.placeholder_label') }}">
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
                    newRow.className = 'service-row border rounded p-3 mb-3';
                    newRow.setAttribute('style', 'background-color: var(--bb-card-bg, #182433) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.15)) !important;');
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
                    newRow.className = 'process-row border rounded p-3 mb-3';
                    newRow.setAttribute('style', 'background-color: var(--bb-card-bg, #182433) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.15)) !important;');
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
                valuesInput.value = JSON.stringify(data);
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
                    newRow.className = 'home-value-row border rounded p-3 mb-3';
                    newRow.setAttribute('style', 'background-color: var(--bb-card-bg, #182433) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.15)) !important;');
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

            // Helper gọi AJAX an toàn cho các nút điều khiển
            function handleAjaxAction(btnId, iconId, textId, url, loadingText, defaultText, reloadAfter = false) {
                const btn = document.getElementById(btnId);
                if (!btn) return;

                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (btn.disabled) return;

                    const icon = document.getElementById(iconId);
                    const text = document.getElementById(textId);

                    btn.disabled = true;
                    if (icon) icon.classList.add('ti-spin');
                    if (text) text.textContent = loadingText;

                    fetch(url, {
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
                        btn.disabled = false;
                        if (icon) icon.classList.remove('ti-spin');
                        if (text) text.textContent = defaultText;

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
                            if (reloadAfter) {
                                setTimeout(() => window.location.reload(), 1500);
                            }
                        }
                    })
                    .catch(err => {
                        btn.disabled = false;
                        if (icon) icon.classList.remove('ti-spin');
                        if (text) text.textContent = defaultText;

                        const errMsg = err?.message || 'Có lỗi xảy ra khi thực hiện thao tác!';
                        if (window.Botble && Botble.showError) {
                            Botble.showError(errMsg);
                        } else {
                            alert(errMsg);
                        }
                    });
                });
            }

            // 1. Clear Cache Backend tới Frontend
            handleAjaxAction(
                'btn-clear-cache-system',
                'icon-clear-cache',
                'text-clear-cache',
                '{{ route('real-estate.settings.frontend.clear-cache') }}',
                'Đang xóa toàn bộ cache...',
                'Clear Cache Backend ➔ Frontend'
            );

            // 2. Đồng bộ hình ảnh 2 chiều Backend ⇄ Frontend
            handleAjaxAction(
                'btn-sync-frontend-media',
                'icon-sync-media',
                'text-sync-media',
                '{{ route('real-estate.settings.frontend.sync-media') }}',
                'Đang đồng bộ 2 chiều & WebP...',
                'Đồng bộ hình ảnh Backend ⇄ Frontend',
                true
            );

            // 3. Xóa cache cũ & Render lại Cache mới (Warm-Up)
            handleAjaxAction(
                'btn-purge-warmup-cache',
                'icon-warmup-cache',
                'text-warmup-cache',
                '{{ route('real-estate.settings.frontend.purge-and-warmup') }}',
                'Đang xóa cache & render trang mới...',
                'Xóa & Render Cache Mới (Warm-up)'
            );

            // 4. Quy trình Trọn Gói Master All-in-One
            handleAjaxAction(
                'btn-refresh-all-cache',
                'icon-refresh-all',
                'text-refresh-all',
                '{{ route('real-estate.settings.frontend.refresh-all') }}',
                'Đang chạy toàn bộ quy trình All-in-One...',
                '⚡ Đồng Bộ & Làm Mới Toàn Bộ (All-in-One)',
                true
            );
        });
    </script>
@endpush
