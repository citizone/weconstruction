@extends($layout ?? BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    @php
        $pageTitles = [
            'home' => trans('plugins/real-estate::real-estate.menu.page_home'),
            'about' => trans('plugins/real-estate::real-estate.menu.page_about'),
            'services' => trans('plugins/real-estate::real-estate.menu.page_services'),
            'models' => trans('plugins/real-estate::real-estate.menu.page_models'),
            'pricing' => trans('plugins/real-estate::real-estate.menu.page_pricing'),
            'blogs' => trans('plugins/real-estate::real-estate.menu.page_blogs'),
            'contact' => trans('plugins/real-estate::real-estate.menu.page_contact'),
            'general' => trans('plugins/real-estate::real-estate.menu.page_general'),
            'analytics' => trans('plugins/real-estate::real-estate.menu.page_analytics'),
        ];

        $pageIcons = [
            'home' => 'ti ti-home',
            'about' => 'ti ti-info-circle',
            'services' => 'ti ti-briefcase',
            'models' => 'ti ti-building',
            'pricing' => 'ti ti-calculator',
            'blogs' => 'ti ti-news',
            'contact' => 'ti ti-phone-call',
            'general' => 'ti ti-palette',
            'analytics' => 'ti ti-chart-dots',
        ];

        // Decoded settings for repeaters
        $rawMetrics = setting('weconstruction_metrics_json');
        $metrics = is_string($rawMetrics) ? json_decode($rawMetrics, true) : $rawMetrics;
        if (!is_array($metrics) || empty($metrics)) {
            $metrics = (array) trans('plugins/real-estate::real-estate.defaults.metrics');
        }

        $rawHomeValues = setting('weconstruction_home_values_json');
        $homeValues = is_string($rawHomeValues) ? json_decode($rawHomeValues, true) : $rawHomeValues;
        if (!is_array($homeValues) || empty($homeValues)) {
            $homeValues = (array) trans('plugins/real-estate::real-estate.defaults.home_values');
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

        $rawCompanyValues = setting('weconstruction_company_values_json');
        $companyValues = is_string($rawCompanyValues) ? json_decode($rawCompanyValues, true) : $rawCompanyValues;
        if (!is_array($companyValues) || empty($companyValues)) {
            $companyValues = (array) trans('plugins/real-estate::real-estate.defaults.company_values');
        }
    @endphp

    {{-- Submenu Navigation Bar --}}
    <div class="card mb-3 shadow-sm border-0">
        <div class="card-body p-2">
            <ul class="nav nav-pills flex-wrap gap-1">
                @foreach ($pageTitles as $pKey => $pLabel)
                    @php
                        $isActive = $currentPage === $pKey;
                        $pUrl = $pKey === 'pricing'
                            ? route('real-estate.settings.cost-estimation')
                            : route('real-estate.settings.pages', ['page' => $pKey]);
                    @endphp
                    <li class="nav-item">
                        <a href="{{ $pUrl }}" class="nav-link py-2 px-3 {{ $isActive ? 'active fw-bold' : '' }}">
                            <i class="{{ $pageIcons[$pKey] ?? 'ti ti-file' }} me-1"></i>
                            {{ $pLabel }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    {{-- Action Bar: Đồng bộ ảnh WebP, Media Gallery & Cập nhật CSDL --}}
    <div class="card mb-4 border-info shadow-sm">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h4 class="card-title text-info mb-1 d-flex align-items-center gap-2">
                    <i class="ti ti-photo-check fs-2"></i>
                    <span>{{ trans('plugins/real-estate::real-estate.sync_media.title') }}</span>
                </h4>
                <p class="text-muted mb-0 small">
                    {{ trans('plugins/real-estate::real-estate.sync_media.description') }}
                </p>
            </div>
            <div>
                <button type="button" class="btn btn-info d-flex align-items-center gap-2 px-3 py-2" id="btn-sync-frontend-media">
                    <i class="ti ti-refresh" id="icon-sync-media"></i>
                    <span id="text-sync-media">{{ trans('plugins/real-estate::real-estate.sync_media.button') }}</span>
                </button>
            </div>
        </div>
    </div>

    {!! Form::open(['route' => ['real-estate.settings.pages.update', $currentPage], 'method' => 'PUT', 'id' => 'page-setting-form']) !!}

    <x-core-setting::section
        :title="trans('plugins/real-estate::real-estate.pages.' . $currentPage)"
        :description="trans('plugins/real-estate::real-estate.pages.' . $currentPage . '_description')"
    >
        @if ($currentPage === 'home')
            {{-- PAGE: HOME --}}
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.hero_title') }}</label>
                    <input type="text" name="weconstruction_hero_title" class="form-control" value="{{ setting('weconstruction_hero_title', trans('plugins/real-estate::real-estate.defaults.hero_title')) }}">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.hero_video_url') }}</label>
                    <input type="text" name="weconstruction_hero_video_url" class="form-control" value="{{ setting('weconstruction_hero_video_url', trans('plugins/real-estate::real-estate.defaults.hero_video_url')) }}">
                    <small class="form-text text-muted">{{ trans('plugins/real-estate::real-estate.fields.hero_video_url_helper') }}</small>
                    <div class="mt-2">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.fields.hero_video_file') }}</label>
                        {!! Form::mediaFile('weconstruction_hero_video_media_path', setting('weconstruction_hero_video_media_path')) !!}
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.hero_subtitle') }}</label>
                    <textarea name="weconstruction_hero_subtitle" class="form-control" rows="2">{{ setting('weconstruction_hero_subtitle', trans('plugins/real-estate::real-estate.defaults.hero_subtitle')) }}</textarea>
                </div>
                <div class="col-12 col-md-6">
                    <div class="card p-3 border bg-body-tertiary">
                        <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.hero_banner_image') }}</label>
                        {!! Form::mediaImage('weconstruction_hero_banner_image', setting('weconstruction_hero_banner_image', 'banners/bg-3.webp')) !!}
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="card p-3 border bg-body-tertiary">
                        <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.trust_intro_image') }}</label>
                        {!! Form::mediaImage('weconstruction_trust_intro_image', setting('weconstruction_trust_intro_image', 'banners/bg-3.webp')) !!}
                    </div>
                </div>
            </div>

            {{-- Metrics Repeater --}}
            <div class="card mb-4 border p-3" style="background-color: var(--bb-body-bg, #111a28) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.1)) !important;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 text-primary d-flex align-items-center gap-2">
                        <i class="ti ti-numbers"></i>
                        <span>{{ trans('plugins/real-estate::real-estate.metrics.title') }}</span>
                    </h5>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="add-metric-btn">
                        <i class="ti ti-plus"></i> {{ trans('plugins/real-estate::real-estate.metrics.add_item') }}
                    </button>
                </div>
                <div id="metrics-rows">
                    @foreach ($metrics as $idx => $m)
                        <div class="metric-row row g-2 mb-2 align-items-center p-2 border rounded" style="background-color: var(--bb-card-bg, #182433) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.15)) !important;" data-index="{{ $idx }}">
                            <div class="col-12 col-md-4">
                                <input type="text" class="form-control metric-val" value="{{ $m['value'] ?? '' }}" placeholder="{{ trans('plugins/real-estate::real-estate.metrics.placeholder_value') }}">
                            </div>
                            <div class="col-10 col-md-7">
                                <input type="text" class="form-control metric-lbl" value="{{ $m['label'] ?? '' }}" placeholder="{{ trans('plugins/real-estate::real-estate.metrics.placeholder_label') }}">
                            </div>
                            <div class="col-2 col-md-1 text-center">
                                <button type="button" class="btn btn-outline-danger btn-sm remove-metric-btn">
                                    <i class="ti ti-trash"></i>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
                <input type="hidden" name="weconstruction_metrics_json" id="weconstruction_metrics_json" value="{{ json_encode($metrics, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
            </div>

            {{-- Home Values Repeater --}}
            <div class="card mb-3 border p-3" style="background-color: var(--bb-body-bg, #111a28) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.1)) !important;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 text-primary d-flex align-items-center gap-2">
                        <i class="ti ti-shield-check"></i>
                        <span>{{ trans('plugins/real-estate::real-estate.home_values.title') }}</span>
                    </h5>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="add-home-val-btn">
                        <i class="ti ti-plus"></i> {{ trans('plugins/real-estate::real-estate.home_values.add_item') }}
                    </button>
                </div>
                <div id="home-val-rows">
                    @foreach ($homeValues as $idx => $hv)
                        <div class="home-val-row p-3 border rounded mb-3" style="background-color: var(--bb-card-bg, #182433) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.15)) !important;" data-index="{{ $idx }}">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-primary">{{ trans('plugins/real-estate::real-estate.home_values.badge', ['number' => $idx + 1]) }}</span>
                                <button type="button" class="btn btn-outline-danger btn-sm remove-home-val-btn">
                                    <i class="ti ti-trash"></i> {{ trans('plugins/real-estate::real-estate.home_values.delete_item') }}
                                </button>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-12 col-md-6">
                                    <input type="text" class="form-control hv-title" value="{{ $hv['title'] ?? '' }}" placeholder="{{ trans('plugins/real-estate::real-estate.home_values.placeholder_title') }}">
                                </div>
                                <div class="col-12 col-md-6">
                                    <input type="text" class="form-control hv-subtitle" value="{{ $hv['subtitle'] ?? '' }}" placeholder="{{ trans('plugins/real-estate::real-estate.home_values.placeholder_subtitle') }}">
                                </div>
                            </div>
                            <textarea class="form-control hv-desc" rows="2" placeholder="{{ trans('plugins/real-estate::real-estate.home_values.placeholder_description') }}">{{ $hv['description'] ?? '' }}</textarea>
                        </div>
                    @endforeach
                </div>
                <input type="hidden" name="weconstruction_home_values_json" id="weconstruction_home_values_json" value="{{ json_encode($homeValues, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
            </div>

        @elseif ($currentPage === 'about')
            {{-- PAGE: ABOUT US --}}
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <div class="card p-3 border bg-body-tertiary">
                        <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.about_banner') }}</label>
                        {!! Form::mediaImage('weconstruction_about_banner', setting('weconstruction_about_banner', 'banners/bg-3.webp')) !!}
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="card p-3 border bg-body-tertiary">
                        <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.about_overview_image') }}</label>
                        {!! Form::mediaImage('weconstruction_about_overview_image', setting('weconstruction_about_overview_image', 'banners/bg-3.webp')) !!}
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card p-3 border bg-body-tertiary">
                        <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.about_vision_image') }}</label>
                        {!! Form::mediaImage('weconstruction_about_vision_image', setting('weconstruction_about_vision_image', 'about/imae-home-1.webp')) !!}
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card p-3 border bg-body-tertiary">
                        <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.about_mission_image') }}</label>
                        {!! Form::mediaImage('weconstruction_about_mission_image', setting('weconstruction_about_mission_image', 'about/image-1.webp')) !!}
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card p-3 border bg-body-tertiary">
                        <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.about_portfolio_image') }}</label>
                        {!! Form::mediaImage('weconstruction_about_portfolio_image', setting('weconstruction_about_portfolio_image', 'about/image-2.webp')) !!}
                    </div>
                </div>
            </div>

            {{-- 6 Company Values Repeater --}}
            <div class="card mb-3 border p-3" style="background-color: var(--bb-body-bg, #111a28) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.1)) !important;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 text-success d-flex align-items-center gap-2">
                        <i class="ti ti-award"></i>
                        <span>{{ trans('plugins/real-estate::real-estate.company_values.title') }}</span>
                    </h5>
                    <button type="button" class="btn btn-sm btn-outline-success" id="add-comp-val-btn">
                        <i class="ti ti-plus"></i> {{ trans('plugins/real-estate::real-estate.company_values.add_item') }}
                    </button>
                </div>
                <div id="comp-val-rows">
                    @foreach ($companyValues as $idx => $cv)
                        <div class="comp-val-row p-3 border rounded mb-3" style="background-color: var(--bb-card-bg, #182433) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.15)) !important;" data-index="{{ $idx }}">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-success">{{ trans('plugins/real-estate::real-estate.company_values.badge', ['number' => $idx + 1]) }}</span>
                                <button type="button" class="btn btn-outline-danger btn-sm remove-comp-val-btn">
                                    <i class="ti ti-trash"></i> {{ trans('plugins/real-estate::real-estate.company_values.delete_item') }}
                                </button>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-12 col-md-6">
                                    <input type="text" class="form-control cv-title" value="{{ $cv['title'] ?? '' }}" placeholder="{{ trans('plugins/real-estate::real-estate.company_values.placeholder_title') }}">
                                </div>
                                <div class="col-12 col-md-6">
                                    <input type="text" class="form-control cv-icon" value="{{ $cv['icon'] ?? '' }}" placeholder="{{ trans('plugins/real-estate::real-estate.company_values.placeholder_icon') }}">
                                </div>
                            </div>
                            <textarea class="form-control cv-desc" rows="2" placeholder="{{ trans('plugins/real-estate::real-estate.company_values.placeholder_description') }}">{{ $cv['description'] ?? '' }}</textarea>
                        </div>
                    @endforeach
                </div>
                <input type="hidden" name="weconstruction_company_values_json" id="weconstruction_company_values_json" value="{{ json_encode($companyValues, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
            </div>

        @elseif ($currentPage === 'services')
            {{-- PAGE: SERVICES & PROCESS --}}
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.services_title') }}</label>
                    <input type="text" name="weconstruction_services_title" class="form-control" value="{{ setting('weconstruction_services_title', trans('plugins/real-estate::real-estate.defaults.services_title')) }}">
                </div>
                <div class="col-12 col-md-6">
                    <div class="card p-3 border bg-body-tertiary">
                        <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.services_banner') }}</label>
                        {!! Form::mediaImage('weconstruction_services_banner', setting('weconstruction_services_banner', 'banners/pg.webp')) !!}
                    </div>
                </div>
            </div>

            {{-- Service Highlights Repeater --}}
            <div class="card mb-4 border p-3" style="background-color: var(--bb-body-bg, #111a28) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.1)) !important;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 text-success d-flex align-items-center gap-2">
                        <i class="ti ti-briefcase"></i>
                        <span>{{ trans('plugins/real-estate::real-estate.services.title') }}</span>
                    </h5>
                    <button type="button" class="btn btn-sm btn-outline-success" id="add-srv-btn">
                        <i class="ti ti-plus"></i> {{ trans('plugins/real-estate::real-estate.services.add_item') }}
                    </button>
                </div>
                <div id="srv-rows">
                    @foreach ($services as $idx => $s)
                        <div class="srv-row p-3 border rounded mb-3" style="background-color: var(--bb-card-bg, #182433) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.15)) !important;" data-index="{{ $idx }}">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-success">{{ trans('plugins/real-estate::real-estate.services.badge', ['number' => $idx + 1]) }}</span>
                                <button type="button" class="btn btn-outline-danger btn-sm remove-srv-btn">
                                    <i class="ti ti-trash"></i> {{ trans('plugins/real-estate::real-estate.services.delete_item') }}
                                </button>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-12 col-md-4">
                                    <input type="text" class="form-control srv-title" value="{{ $s['title'] ?? '' }}" placeholder="{{ trans('plugins/real-estate::real-estate.services.placeholder_title') }}">
                                </div>
                                <div class="col-12 col-md-4">
                                    <input type="text" class="form-control srv-icon" value="{{ $s['icon'] ?? '' }}" placeholder="{{ trans('plugins/real-estate::real-estate.services.placeholder_icon') }}">
                                </div>
                                <div class="col-12 col-md-4">
                                    <input type="text" class="form-control srv-slug" value="{{ $s['slug'] ?? '' }}" placeholder="{{ trans('plugins/real-estate::real-estate.services.placeholder_slug') }}">
                                </div>
                            </div>
                            <textarea class="form-control srv-desc" rows="2" placeholder="{{ trans('plugins/real-estate::real-estate.services.placeholder_description') }}">{{ $s['description'] ?? '' }}</textarea>
                        </div>
                    @endforeach
                </div>
                <input type="hidden" name="weconstruction_service_highlights_json" id="weconstruction_service_highlights_json" value="{{ json_encode($services, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
            </div>

            {{-- Process Steps Repeater --}}
            <div class="card mb-3 border p-3" style="background-color: var(--bb-body-bg, #111a28) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.1)) !important;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 text-info d-flex align-items-center gap-2">
                        <i class="ti ti-list-check"></i>
                        <span>{{ trans('plugins/real-estate::real-estate.process.title') }}</span>
                    </h5>
                    <button type="button" class="btn btn-sm btn-outline-info" id="add-prc-btn">
                        <i class="ti ti-plus"></i> {{ trans('plugins/real-estate::real-estate.process.add_item') }}
                    </button>
                </div>
                <div id="prc-rows">
                    @foreach ($processSteps as $idx => $ps)
                        <div class="prc-row p-3 border rounded mb-3" style="background-color: var(--bb-card-bg, #182433) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.15)) !important;" data-index="{{ $idx }}">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-info">{{ trans('plugins/real-estate::real-estate.process.badge', ['step' => $ps['step'] ?? ($idx + 1)]) }}</span>
                                <button type="button" class="btn btn-outline-danger btn-sm remove-prc-btn">
                                    <i class="ti ti-trash"></i> {{ trans('plugins/real-estate::real-estate.process.delete_item') }}
                                </button>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-12 col-md-2">
                                    <input type="text" class="form-control prc-step" value="{{ $ps['step'] ?? sprintf('%02d', $idx + 1) }}" placeholder="01">
                                </div>
                                <div class="col-12 col-md-5">
                                    <input type="text" class="form-control prc-title" value="{{ $ps['title'] ?? '' }}" placeholder="{{ trans('plugins/real-estate::real-estate.process.placeholder_title') }}">
                                </div>
                                <div class="col-12 col-md-5">
                                    <input type="text" class="form-control prc-icon" value="{{ $ps['icon'] ?? '' }}" placeholder="{{ trans('plugins/real-estate::real-estate.process.placeholder_icon') }}">
                                </div>
                            </div>
                            <textarea class="form-control prc-desc" rows="2" placeholder="{{ trans('plugins/real-estate::real-estate.process.placeholder_description') }}">{{ $ps['description'] ?? '' }}</textarea>
                        </div>
                    @endforeach
                </div>
                <input type="hidden" name="weconstruction_process_steps_json" id="weconstruction_process_steps_json" value="{{ json_encode($processSteps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
            </div>

        @elseif ($currentPage === 'models')
            {{-- PAGE: HOUSE MODELS --}}
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.models_title') }}</label>
                    <input type="text" name="weconstruction_models_title" class="form-control" value="{{ setting('weconstruction_models_title', trans('plugins/real-estate::real-estate.defaults.models_title')) }}">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.models_subtitle') }}</label>
                    <input type="text" name="weconstruction_models_subtitle" class="form-control" value="{{ setting('weconstruction_models_subtitle', trans('plugins/real-estate::real-estate.defaults.models_subtitle')) }}">
                </div>
                <div class="col-12 col-md-6">
                    <div class="card p-3 border bg-body-tertiary">
                        <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.models_banner') }}</label>
                        {!! Form::mediaImage('weconstruction_models_banner', setting('weconstruction_models_banner', 'banners/pg.webp')) !!}
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="card p-3 border bg-body-tertiary">
                        <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.projects_banner') }}</label>
                        {!! Form::mediaImage('weconstruction_projects_banner', setting('weconstruction_projects_banner', 'banners/pg.webp')) !!}
                    </div>
                </div>
            </div>

        @elseif ($currentPage === 'blogs')
            {{-- PAGE: BLOGS & NEWS --}}
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.blogs_title') }}</label>
                    <input type="text" name="weconstruction_blogs_title" class="form-control" value="{{ setting('weconstruction_blogs_title', trans('plugins/real-estate::real-estate.defaults.blogs_title')) }}">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.blogs_subtitle') }}</label>
                    <input type="text" name="weconstruction_blogs_subtitle" class="form-control" value="{{ setting('weconstruction_blogs_subtitle', trans('plugins/real-estate::real-estate.defaults.blogs_subtitle')) }}">
                </div>
                <div class="col-12 col-md-6">
                    <div class="card p-3 border bg-body-tertiary">
                        <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.blogs_banner') }}</label>
                        {!! Form::mediaImage('weconstruction_news_banner', setting('weconstruction_news_banner', 'banners/pg.webp')) !!}
                    </div>
                </div>
            </div>

        @elseif ($currentPage === 'contact')
            {{-- PAGE: CONTACT --}}
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.hotline') }}</label>
                    <input type="text" name="weconstruction_hotline" class="form-control" value="{{ setting('weconstruction_hotline', trans('plugins/real-estate::real-estate.defaults.hotline')) }}">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.phone_secondary') }}</label>
                    <input type="text" name="weconstruction_phone_secondary" class="form-control" value="{{ setting('weconstruction_phone_secondary', trans('plugins/real-estate::real-estate.defaults.phone_secondary')) }}">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.contact_email') }}</label>
                    <input type="text" name="weconstruction_contact_email" class="form-control" value="{{ setting('weconstruction_contact_email', trans('plugins/real-estate::real-estate.defaults.contact_email')) }}">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.email_support') }}</label>
                    <input type="text" name="weconstruction_email_support" class="form-control" value="{{ setting('weconstruction_email_support', trans('plugins/real-estate::real-estate.defaults.email_support')) }}">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.working_hours') }}</label>
                    <input type="text" name="weconstruction_working_hours" class="form-control" value="{{ setting('weconstruction_working_hours', trans('plugins/real-estate::real-estate.defaults.working_hours')) }}">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.social_zalo') }}</label>
                    <input type="text" name="weconstruction_social_zalo" class="form-control" value="{{ setting('weconstruction_social_zalo', trans('plugins/real-estate::real-estate.defaults.social_zalo')) }}">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.social_facebook') }}</label>
                    <input type="text" name="weconstruction_social_facebook" class="form-control" value="{{ setting('weconstruction_social_facebook', trans('plugins/real-estate::real-estate.defaults.social_facebook')) }}">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.social_tiktok') }}</label>
                    <input type="text" name="weconstruction_social_tiktok" class="form-control" value="{{ setting('weconstruction_social_tiktok', trans('plugins/real-estate::real-estate.defaults.social_tiktok')) }}">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.social_youtube') }}</label>
                    <input type="text" name="weconstruction_social_youtube" class="form-control" value="{{ setting('weconstruction_social_youtube', trans('plugins/real-estate::real-estate.defaults.social_youtube')) }}">
                </div>
                <div class="col-12">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.address') }}</label>
                    <input type="text" name="weconstruction_address" class="form-control" value="{{ setting('weconstruction_address', trans('plugins/real-estate::real-estate.defaults.address')) }}">
                </div>
                <div class="col-12">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.map_iframe') }}</label>
                    <textarea name="weconstruction_map_iframe" class="form-control" rows="2">{{ setting('weconstruction_map_iframe', trans('plugins/real-estate::real-estate.defaults.map_iframe')) }}</textarea>
                </div>
                <div class="col-12 col-md-6">
                    <div class="card p-3 border bg-body-tertiary">
                        <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.contact_banner') }}</label>
                        {!! Form::mediaImage('weconstruction_contact_banner', setting('weconstruction_contact_banner', 'banners/pg.webp')) !!}
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="card p-3 border bg-body-tertiary">
                        <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.contact_sidebar_image') }}</label>
                        {!! Form::mediaImage('weconstruction_contact_sidebar_image', setting('weconstruction_contact_sidebar_image', 'services/image-3.webp')) !!}
                    </div>
                </div>
            </div>

        @elseif ($currentPage === 'general')
            {{-- PAGE: GENERAL CONFIGURATION (SEO, SOCIAL, SCHEMA, GEO, BRAND) --}}
            @php
                $gs = $generalSettings ?? \Botble\RealEstate\Models\WeconstructionGeneralSetting::getSettings();
            @endphp

            {{-- 1. SEO & META TOÀN TRANG --}}
            <div class="card mb-4 border">
                <div class="card-header bg-body-tertiary">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-seo me-2 text-primary"></i> {{ trans('plugins/real-estate::real-estate.fields.general_seo_section') }}
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.site_title') }}</label>
                            <input type="text" name="site_title" class="form-control" value="{{ $gs['site_title'] ?? '' }}">
                            <small class="text-muted">{{ trans('plugins/real-estate::real-estate.fields.site_title_helper') }}</small>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.meta_author') }}</label>
                            <input type="text" name="meta_author" class="form-control" value="{{ $gs['meta_author'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.gtag_id') }}</label>
                            <input type="text" name="gtag_id" class="form-control" placeholder="G-XXXXXXXXXX" value="{{ $gs['gtag_id'] ?? '' }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.meta_keywords') }}</label>
                            <textarea name="meta_keywords" class="form-control" rows="3">{{ $gs['meta_keywords'] ?? '' }}</textarea>
                            <small class="text-muted">{{ trans('plugins/real-estate::real-estate.fields.meta_keywords_helper') }}</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.meta_description') }}</label>
                            <textarea name="meta_description" class="form-control" rows="3">{{ $gs['meta_description'] ?? '' }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. OPEN GRAPH & MẠNG XÃ HỘI --}}
            <div class="card mb-4 border">
                <div class="card-header bg-body-tertiary">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-share me-2 text-info"></i> {{ trans('plugins/real-estate::real-estate.fields.general_social_section') }}
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.og_site_name') }}</label>
                            <input type="text" name="og_site_name" class="form-control" value="{{ $gs['og_site_name'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.twitter_card') }}</label>
                            <select name="twitter_card" class="form-select">
                                <option value="summary_large_image" @selected(($gs['twitter_card'] ?? '') === 'summary_large_image')>{{ trans('plugins/real-estate::real-estate.fields.twitter_card_large') }}</option>
                                <option value="summary" @selected(($gs['twitter_card'] ?? '') === 'summary')>{{ trans('plugins/real-estate::real-estate.fields.twitter_card_summary') }}</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.og_title') }}</label>
                            <input type="text" name="og_title" class="form-control" value="{{ $gs['og_title'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.twitter_title') }}</label>
                            <input type="text" name="twitter_title" class="form-control" value="{{ $gs['twitter_title'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.og_description') }}</label>
                            <textarea name="og_description" class="form-control" rows="2">{{ $gs['og_description'] ?? '' }}</textarea>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.twitter_description') }}</label>
                            <textarea name="twitter_description" class="form-control" rows="2">{{ $gs['twitter_description'] ?? '' }}</textarea>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.og_image') }}</label>
                            <input type="text" name="og_image" class="form-control" value="{{ $gs['og_image'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.twitter_image') }}</label>
                            <input type="text" name="twitter_image" class="form-control" value="{{ $gs['twitter_image'] ?? '' }}">
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. ĐỊNH VỊ ĐỊA LÝ & TỌA ĐỘ --}}
            <div class="card mb-4 border">
                <div class="card-header bg-body-tertiary">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-map-pin me-2 text-danger"></i> {{ trans('plugins/real-estate::real-estate.fields.general_geo_section') }}
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.geo_placename') }}</label>
                            <input type="text" name="geo_placename" class="form-control" value="{{ $gs['geo_placename'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.geo_region') }}</label>
                            <input type="text" name="geo_region" class="form-control" value="{{ $gs['geo_region'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.geo_position') }}</label>
                            <input type="text" name="geo_position" class="form-control" value="{{ $gs['geo_position'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.geo_icbm') }}</label>
                            <input type="text" name="geo_icbm" class="form-control" value="{{ $gs['geo_icbm'] ?? '' }}">
                        </div>
                    </div>
                </div>
            </div>

            {{-- 4. THÔNG TIN DOANH NGHIỆP & SCHEMA.ORG --}}
            <div class="card mb-4 border">
                <div class="card-header bg-body-tertiary">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-building me-2 text-success"></i> {{ trans('plugins/real-estate::real-estate.fields.general_schema_section') }}
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.company_name') }}</label>
                            <input type="text" name="company_name" class="form-control" value="{{ $gs['company_name'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.company_legal_name') }}</label>
                            <input type="text" name="company_legal_name" class="form-control" value="{{ $gs['company_legal_name'] ?? '' }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.company_alternate_names') }}</label>
                            <textarea name="company_alternate_names" class="form-control" rows="2">{{ $gs['company_alternate_names'] ?? '' }}</textarea>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.company_tax_id') }}</label>
                            <input type="text" name="company_tax_id" class="form-control" value="{{ $gs['company_tax_id'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.company_founding_date') }}</label>
                            <input type="text" name="company_founding_date" class="form-control" value="{{ $gs['company_founding_date'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.company_telephone') }}</label>
                            <input type="text" name="company_telephone" class="form-control" value="{{ $gs['company_telephone'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.company_fax') }}</label>
                            <input type="text" name="company_fax" class="form-control" value="{{ $gs['company_fax'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.company_email') }}</label>
                            <input type="email" name="company_email" class="form-control" value="{{ $gs['company_email'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.company_postal_code') }}</label>
                            <input type="text" name="company_postal_code" class="form-control" value="{{ $gs['company_postal_code'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.company_street_address') }}</label>
                            <input type="text" name="company_street_address" class="form-control" value="{{ $gs['company_street_address'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.company_address_locality') }}</label>
                            <input type="text" name="company_address_locality" class="form-control" value="{{ $gs['company_address_locality'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.company_address_region') }}</label>
                            <input type="text" name="company_address_region" class="form-control" value="{{ $gs['company_address_region'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.company_country') }}</label>
                            <input type="text" name="company_country" class="form-control" value="{{ $gs['company_country'] ?? 'VN' }}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.company_latitude') }}</label>
                            <input type="text" name="company_latitude" class="form-control" value="{{ $gs['company_latitude'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.company_longitude') }}</label>
                            <input type="text" name="company_longitude" class="form-control" value="{{ $gs['company_longitude'] ?? '' }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.company_same_as') }}</label>
                            <textarea name="company_same_as" class="form-control" rows="2" placeholder="{{ trans('plugins/real-estate::real-estate.fields.company_same_as_placeholder') }}">{{ $gs['company_same_as'] ?? '' }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 5. THƯƠNG HIỆU & FOOTER --}}
            <div class="card mb-4 border">
                <div class="card-header bg-body-tertiary">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-brush me-2 text-warning"></i> {{ trans('plugins/real-estate::real-estate.fields.general_brand_section') }}
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <div class="card p-3 border bg-body-tertiary">
                                <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.logo') }}</label>
                                {!! Form::mediaImage('weconstruction_logo', setting('weconstruction_logo', 'logo/logo.webp')) !!}
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="card p-3 border bg-body-tertiary">
                                <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.logo_dark') }}</label>
                                {!! Form::mediaImage('weconstruction_logo_dark', setting('weconstruction_logo_dark', 'logo/logo.webp')) !!}
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="card p-3 border bg-body-tertiary">
                                <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.favicon') }}</label>
                                {!! Form::mediaImage('weconstruction_favicon', setting('weconstruction_favicon', 'logo/favicon.ico')) !!}
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.header_cta_text') }}</label>
                            <input type="text" name="weconstruction_header_cta_text" class="form-control" value="{{ setting('weconstruction_header_cta_text', trans('plugins/real-estate::real-estate.defaults.header_cta_text')) }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.header_cta_link') }}</label>
                            <input type="text" name="weconstruction_header_cta_link" class="form-control" value="{{ setting('weconstruction_header_cta_link', trans('plugins/real-estate::real-estate.defaults.header_cta_link')) }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.footer_company_name') }}</label>
                            <input type="text" name="weconstruction_footer_company_name" class="form-control" value="{{ setting('weconstruction_footer_company_name', $gs['company_name'] ?? trans('plugins/real-estate::real-estate.defaults.footer_company_name')) }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.footer_tax_id') }}</label>
                            <input type="text" name="weconstruction_footer_tax_id" class="form-control" value="{{ setting('weconstruction_footer_tax_id', $gs['company_tax_id'] ?? trans('plugins/real-estate::real-estate.defaults.footer_tax_id')) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.footer_about_text') }}</label>
                            <textarea name="weconstruction_footer_about_text" class="form-control" rows="2">{{ setting('weconstruction_footer_about_text', trans('plugins/real-estate::real-estate.defaults.footer_about_text')) }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.fields.footer_copyright') }}</label>
                            <input type="text" name="weconstruction_footer_copyright" class="form-control" value="{{ setting('weconstruction_footer_copyright', trans('plugins/real-estate::real-estate.defaults.footer_copyright')) }}">
                        </div>
                    </div>
                </div>
            </div>

            {{-- 6. CẤU HÌNH AHREFS ANALYTICS & TRACKING CODES --}}
            <div class="card mb-4 border border-primary-subtle shadow-sm">
                <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 text-primary">
                        <i class="ti ti-chart-dots me-2"></i> 6. Cấu hình Ahrefs Analytics &amp; Mã Theo Dõi (Tracking Codes)
                    </h5>
                    <a href="{{ route('real-estate.settings.pages', ['page' => 'analytics']) }}" class="btn btn-sm btn-primary">
                        <i class="ti ti-settings me-1"></i> Quản lý chuyên sâu
                    </a>
                </div>
                <div class="card-body">
                    <input type="hidden" name="ahrefs_analytics_enabled_present" value="1">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" role="switch" id="ahrefs_enabled_gen" name="ahrefs_analytics_enabled" value="1" @checked(!empty($gs['ahrefs_analytics_enabled']))>
                                <label class="form-check-label fw-bold" for="ahrefs_enabled_gen">Bật Ahrefs Analytics</label>
                            </div>
                            <small class="text-muted d-block mt-1">Đồng bộ tự động xuống thẻ &lt;head&gt; của Frontend Nuxt</small>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold">Ahrefs Data-Key (data-key)</label>
                            <input type="text" name="ahrefs_analytics_key" class="form-control font-monospace" placeholder="1inyAPLurw5U9kqE9BIvuQ" value="{{ $gs['ahrefs_analytics_key'] ?? '1inyAPLurw5U9kqE9BIvuQ' }}">
                            <small class="text-muted">Giá trị data-key được Ahrefs cung cấp</small>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold">Đường dẫn Script (Script URL)</label>
                            <input type="text" name="ahrefs_analytics_src" class="form-control font-monospace" value="{{ $gs['ahrefs_analytics_src'] ?? 'https://analytics.ahrefs.com/analytics.js' }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Mã nhúng tùy chỉnh Ahrefs / Custom Script</label>
                            <textarea name="ahrefs_custom_script" class="form-control font-monospace" rows="2" placeholder='<script src="https://analytics.ahrefs.com/analytics.js" data-key="1inyAPLurw5U9kqE9BIvuQ" async></script>'>{{ $gs['ahrefs_custom_script'] ?? '<script src="https://analytics.ahrefs.com/analytics.js" data-key="1inyAPLurw5U9kqE9BIvuQ" async></script>' }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

        @elseif ($currentPage === 'analytics')
            {{-- PAGE: AHREFS ANALYTICS & TRACKING CODES --}}
            @php
                $gs = $generalSettings ?? \Botble\RealEstate\Models\WeconstructionGeneralSetting::getSettings();
                $ahrefsKey = $gs['ahrefs_analytics_key'] ?? '1inyAPLurw5U9kqE9BIvuQ';
                $ahrefsSrc = $gs['ahrefs_analytics_src'] ?? 'https://analytics.ahrefs.com/analytics.js';
                $ahrefsSnippet = $gs['ahrefs_custom_script'] ?? '<script src="https://analytics.ahrefs.com/analytics.js" data-key="' . $ahrefsKey . '" async></script>';
            @endphp

            <input type="hidden" name="ahrefs_analytics_enabled_present" value="1">

            {{-- 1. HƯỚNG DẪN CÀI ĐẶT TỪ AHREFS --}}
            <div class="card mb-4 border border-info shadow-sm">
                <div class="card-header bg-info-subtle d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 text-info fw-bold d-flex align-items-center gap-2">
                        <i class="ti ti-brand-google-analytics fs-3"></i>
                        <span>Ahrefs Web Analytics - Hướng dẫn &amp; Đoạn mã cài đặt</span>
                    </h5>
                    <span class="badge bg-success px-3 py-2">Đã tích hợp Frontend &amp; Backend</span>
                </div>
                <div class="card-body">
                    <p class="mb-3 text-muted">
                        Hệ thống tự động nhúng đoạn mã script Ahrefs vào phần <code>&lt;head&gt;</code> của toàn bộ website Frontend Nuxt. Sau khi lưu thông số, bạn chỉ cần quay lại trang quản trị Ahrefs và nhấn nút <strong>“Recheck installation”</strong> để hoàn tất xác thực.
                    </p>

                    <div class="row g-3">
                        <div class="col-12 col-lg-6">
                            <div class="card h-100 bg-body-tertiary border">
                                <div class="card-header fw-bold bg-transparent d-flex justify-content-between align-items-center">
                                    <span><i class="ti ti-code me-1 text-primary"></i> Cách 1: Chèn trực tiếp vào thẻ &lt;head&gt;</span>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText(document.getElementById('ahrefs_head_snippet').innerText); alert('Đã sao chép mã snippet!');">
                                        <i class="ti ti-copy me-1"></i> Copy snippet
                                    </button>
                                </div>
                                <div class="card-body">
                                    <pre id="ahrefs_head_snippet" class="p-3 bg-dark text-light rounded font-monospace small mb-0" style="white-space: pre-wrap;">&lt;script src="{{ $ahrefsSrc }}" data-key="{{ $ahrefsKey }}" async&gt;&lt;/script&gt;</pre>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg-6">
                            <div class="card h-100 bg-body-tertiary border">
                                <div class="card-header fw-bold bg-transparent d-flex justify-content-between align-items-center">
                                    <span><i class="ti ti-brand-google me-1 text-danger"></i> Cách 2: Cài đặt qua Google Tag Manager (GTM)</span>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText(document.getElementById('ahrefs_gtm_snippet').innerText); alert('Đã sao chép mã GTM!');">
                                        <i class="ti ti-copy me-1"></i> Copy GTM Code
                                    </button>
                                </div>
                                <div class="card-body">
                                    <pre id="ahrefs_gtm_snippet" class="p-3 bg-dark text-light rounded font-monospace small mb-0" style="white-space: pre-wrap;">&lt;script&gt;
  var ahrefs_analytics_script = document.createElement('script');
  ahrefs_analytics_script.async = true;
  ahrefs_analytics_script.src = '{{ $ahrefsSrc }}';
  ahrefs_analytics_script.setAttribute('data-key', '{{ $ahrefsKey }}');
  document.getElementsByTagName('head')[0].appendChild(ahrefs_analytics_script);
&lt;/script&gt;</pre>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. THÔNG SỐ CẤU HÌNH BIẾN AHREFS --}}
            <div class="card mb-4 border">
                <div class="card-header bg-body-tertiary">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-adjustments me-2 text-primary"></i> Thông số biến Ahrefs Analytics (Lưu trữ CSDL)
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <div class="card p-3 border bg-body-tertiary h-100">
                                <label class="form-label fw-bold mb-2">Trạng thái kích hoạt</label>
                                <div class="form-check form-switch mt-1">
                                    <input class="form-check-input" type="checkbox" role="switch" id="ahrefs_analytics_enabled" name="ahrefs_analytics_enabled" value="1" @checked(!empty($gs['ahrefs_analytics_enabled']))>
                                    <label class="form-check-label fw-bold" for="ahrefs_analytics_enabled">
                                        Kích hoạt theo dõi Ahrefs
                                    </label>
                                </div>
                                <small class="text-muted mt-2">Bật để kích hoạt script trên toàn bộ các trang Frontend.</small>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold">Ahrefs Data-Key (<span class="text-danger">*</span>)</label>
                            <input type="text" name="ahrefs_analytics_key" class="form-control font-monospace" placeholder="1inyAPLurw5U9kqE9BIvuQ" value="{{ $ahrefsKey }}" required>
                            <small class="text-muted">Mã định danh dự án trên Ahrefs (data-key).</small>
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold">Đường dẫn Script (Script URL)</label>
                            <input type="text" name="ahrefs_analytics_src" class="form-control font-monospace" value="{{ $ahrefsSrc }}">
                            <small class="text-muted">Mặc định: <code>https://analytics.ahrefs.com/analytics.js</code></small>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold">Toàn bộ mã nhúng tùy chỉnh Ahrefs (Custom Snippet)</label>
                            <textarea name="ahrefs_custom_script" class="form-control font-monospace" rows="3">{{ $ahrefsSnippet }}</textarea>
                            <small class="text-muted">Được dùng khi bạn muốn chèn trực tiếp custom tag hoặc mã đặc thù.</small>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. CÁC CÔNG CỤ TRACKING KHÁC (GOOGLE ANALYTICS / CUSTOM SCRIPTS) --}}
            <div class="card mb-4 border">
                <div class="card-header bg-body-tertiary">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-code-plus me-2 text-warning"></i> Công cụ phân tích khác &amp; Custom Scripts (Gtag / Header / Body)
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">Google Analytics Measurement ID (gtag_id)</label>
                            <input type="text" name="gtag_id" class="form-control font-monospace" placeholder="G-1JMDD7P3N3" value="{{ $gs['gtag_id'] ?? 'G-1JMDD7P3N3' }}">
                            <small class="text-muted">Mã theo dõi Google Analytics 4 (GA4).</small>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold">RESTful API Endpoint đồng bộ</label>
                            <input type="text" class="form-control font-monospace bg-body-tertiary" value="/api/v1/settings/analytics" readonly>
                            <small class="text-muted">Endpoint chuẩn JSON cung cấp dữ liệu cho NuxtJS.</small>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold">Custom Header Script (Chèn trước thẻ &lt;/head&gt;)</label>
                            <textarea name="custom_header_script" class="form-control font-monospace" rows="3" placeholder="<!-- Meta tags, pixel scripts, verification codes... -->">{{ $gs['custom_header_script'] ?? '' }}</textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold">Custom Body Script (Chèn sau thẻ &lt;body&gt;)</label>
                            <textarea name="custom_body_script" class="form-control font-monospace" rows="3" placeholder="<!-- GTM noscript, chat widgets, marketing pixels... -->">{{ $gs['custom_body_script'] ?? '' }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="mt-4 pt-3 border-top d-flex gap-2">
            <button type="submit" class="btn btn-primary px-4">
                <i class="ti ti-device-floppy me-1"></i> {{ trans('plugins/real-estate::real-estate.fields.save_page_settings') }}
            </button>
            <a href="{{ route('real-estate.settings.frontend') }}" class="btn btn-outline-secondary">
                {{ trans('plugins/real-estate::real-estate.fields.back_to_pages') }}
            </a>
        </div>
    </x-core-setting::section>

    {!! Form::close() !!}
@stop

@push('footer')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Metrics JSON Sync
            const metricsBox = document.getElementById('metrics-rows');
            const metricsInput = document.getElementById('weconstruction_metrics_json');
            const addMetricBtn = document.getElementById('add-metric-btn');

            function syncMetrics() {
                if (!metricsBox || !metricsInput) return;
                const rows = metricsBox.querySelectorAll('.metric-row');
                const data = [];
                rows.forEach(r => {
                    const val = r.querySelector('.metric-val')?.value.trim() || '';
                    const lbl = r.querySelector('.metric-lbl')?.value.trim() || '';
                    if (val || lbl) data.push({ value: val, label: lbl });
                });
                metricsInput.value = JSON.stringify(data);
            }

            if (metricsBox) {
                metricsBox.addEventListener('input', syncMetrics);
                metricsBox.addEventListener('click', function (e) {
                    const rm = e.target.closest('.remove-metric-btn');
                    if (rm) {
                        rm.closest('.metric-row')?.remove();
                        syncMetrics();
                    }
                });
            }

            if (addMetricBtn && metricsBox) {
                addMetricBtn.addEventListener('click', function () {
                    const div = document.createElement('div');
                    div.className = 'metric-row row g-2 mb-2 align-items-center p-2 border rounded';
                    div.setAttribute('style', 'background-color: var(--bb-card-bg, #182433) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.15)) !important;');
                    div.innerHTML = `
                        <div class="col-12 col-md-4">
                            <input type="text" class="form-control metric-val" placeholder="{{ trans('plugins/real-estate::real-estate.metrics.placeholder_value') }}">
                        </div>
                        <div class="col-10 col-md-7">
                            <input type="text" class="form-control metric-lbl" placeholder="{{ trans('plugins/real-estate::real-estate.metrics.placeholder_label') }}">
                        </div>
                        <div class="col-2 col-md-1 text-center">
                            <button type="button" class="btn btn-outline-danger btn-sm remove-metric-btn">
                                <i class="ti ti-trash"></i>
                            </button>
                        </div>
                    `;
                    metricsBox.appendChild(div);
                    div.querySelector('.metric-val')?.focus();
                    syncMetrics();
                });
            }

            // 2. Home Values JSON Sync
            const hvBox = document.getElementById('home-val-rows');
            const hvInput = document.getElementById('weconstruction_home_values_json');
            const addHvBtn = document.getElementById('add-home-val-btn');

            function syncHomeValues() {
                if (!hvBox || !hvInput) return;
                const rows = hvBox.querySelectorAll('.home-val-row');
                const data = [];
                rows.forEach(r => {
                    const title = r.querySelector('.hv-title')?.value.trim() || '';
                    const subtitle = r.querySelector('.hv-subtitle')?.value.trim() || '';
                    const desc = r.querySelector('.hv-desc')?.value.trim() || '';
                    if (title) data.push({ title, subtitle, description: desc });
                });
                hvInput.value = JSON.stringify(data);
            }

            if (hvBox) {
                hvBox.addEventListener('input', syncHomeValues);
                hvBox.addEventListener('click', function (e) {
                    const rm = e.target.closest('.remove-home-val-btn');
                    if (rm) {
                        rm.closest('.home-val-row')?.remove();
                        syncHomeValues();
                    }
                });
            }

            if (addHvBtn && hvBox) {
                addHvBtn.addEventListener('click', function () {
                    const count = hvBox.querySelectorAll('.home-val-row').length + 1;
                    const div = document.createElement('div');
                    div.className = 'home-val-row p-3 border rounded mb-3';
                    div.setAttribute('style', 'background-color: var(--bb-card-bg, #182433) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.15)) !important;');
                    div.innerHTML = `
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-primary">{{ trans('plugins/real-estate::real-estate.home_values.badge', ['number' => '']) }}${count}</span>
                            <button type="button" class="btn btn-outline-danger btn-sm remove-home-val-btn">
                                <i class="ti ti-trash"></i> {{ trans('plugins/real-estate::real-estate.home_values.delete_item') }}
                            </button>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-12 col-md-6">
                                <input type="text" class="form-control hv-title" placeholder="{{ trans('plugins/real-estate::real-estate.home_values.placeholder_title') }}">
                            </div>
                            <div class="col-12 col-md-6">
                                <input type="text" class="form-control hv-subtitle" placeholder="{{ trans('plugins/real-estate::real-estate.home_values.placeholder_subtitle') }}">
                            </div>
                        </div>
                        <textarea class="form-control hv-desc" rows="2" placeholder="{{ trans('plugins/real-estate::real-estate.home_values.placeholder_description') }}"></textarea>
                    `;
                    hvBox.appendChild(div);
                    div.querySelector('.hv-title')?.focus();
                    syncHomeValues();
                });
            }

            // 3. Service Highlights JSON Sync
            const srvBox = document.getElementById('srv-rows');
            const srvInput = document.getElementById('weconstruction_service_highlights_json');
            const addSrvBtn = document.getElementById('add-srv-btn');

            function syncServices() {
                if (!srvBox || !srvInput) return;
                const rows = srvBox.querySelectorAll('.srv-row');
                const data = [];
                rows.forEach(r => {
                    const title = r.querySelector('.srv-title')?.value.trim() || '';
                    const icon = r.querySelector('.srv-icon')?.value.trim() || '';
                    const slug = r.querySelector('.srv-slug')?.value.trim() || '';
                    const desc = r.querySelector('.srv-desc')?.value.trim() || '';
                    if (title) data.push({ title, description: desc, icon, slug });
                });
                srvInput.value = JSON.stringify(data);
            }

            if (srvBox) {
                srvBox.addEventListener('input', syncServices);
                srvBox.addEventListener('click', function (e) {
                    const rm = e.target.closest('.remove-srv-btn');
                    if (rm) {
                        rm.closest('.srv-row')?.remove();
                        syncServices();
                    }
                });
            }

            if (addSrvBtn && srvBox) {
                addSrvBtn.addEventListener('click', function () {
                    const count = srvBox.querySelectorAll('.srv-row').length + 1;
                    const div = document.createElement('div');
                    div.className = 'srv-row p-3 border rounded mb-3';
                    div.setAttribute('style', 'background-color: var(--bb-card-bg, #182433) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.15)) !important;');
                    div.innerHTML = `
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-success">{{ trans('plugins/real-estate::real-estate.services.badge', ['number' => '']) }}${count}</span>
                            <button type="button" class="btn btn-outline-danger btn-sm remove-srv-btn">
                                <i class="ti ti-trash"></i> {{ trans('plugins/real-estate::real-estate.services.delete_item') }}
                            </button>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-12 col-md-4">
                                <input type="text" class="form-control srv-title" placeholder="{{ trans('plugins/real-estate::real-estate.services.placeholder_title') }}">
                            </div>
                            <div class="col-12 col-md-4">
                                <input type="text" class="form-control srv-icon" placeholder="{{ trans('plugins/real-estate::real-estate.services.placeholder_icon') }}">
                            </div>
                            <div class="col-12 col-md-4">
                                <input type="text" class="form-control srv-slug" placeholder="{{ trans('plugins/real-estate::real-estate.services.placeholder_slug') }}">
                            </div>
                        </div>
                        <textarea class="form-control srv-desc" rows="2" placeholder="{{ trans('plugins/real-estate::real-estate.services.placeholder_description') }}"></textarea>
                    `;
                    srvBox.appendChild(div);
                    div.querySelector('.srv-title')?.focus();
                    syncServices();
                });
            }

            // 4. Process Steps JSON Sync
            const prcBox = document.getElementById('prc-rows');
            const prcInput = document.getElementById('weconstruction_process_steps_json');
            const addPrcBtn = document.getElementById('add-prc-btn');

            function syncProcess() {
                if (!prcBox || !prcInput) return;
                const rows = prcBox.querySelectorAll('.prc-row');
                const data = [];
                rows.forEach(r => {
                    const step = r.querySelector('.prc-step')?.value.trim() || '';
                    const title = r.querySelector('.prc-title')?.value.trim() || '';
                    const icon = r.querySelector('.prc-icon')?.value.trim() || '';
                    const desc = r.querySelector('.prc-desc')?.value.trim() || '';
                    if (title || step) data.push({ step, title, description: desc, icon });
                });
                prcInput.value = JSON.stringify(data);
            }

            if (prcBox) {
                prcBox.addEventListener('input', syncProcess);
                prcBox.addEventListener('click', function (e) {
                    const rm = e.target.closest('.remove-prc-btn');
                    if (rm) {
                        rm.closest('.prc-row')?.remove();
                        syncProcess();
                    }
                });
            }

            if (addPrcBtn && prcBox) {
                addPrcBtn.addEventListener('click', function () {
                    const count = prcBox.querySelectorAll('.prc-row').length + 1;
                    const stepNum = count < 10 ? '0' + count : count;
                    const div = document.createElement('div');
                    div.className = 'prc-row p-3 border rounded mb-3';
                    div.setAttribute('style', 'background-color: var(--bb-card-bg, #182433) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.15)) !important;');
                    div.innerHTML = `
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-info">{{ trans('plugins/real-estate::real-estate.process.badge', ['step' => '']) }}${stepNum}</span>
                            <button type="button" class="btn btn-outline-danger btn-sm remove-prc-btn">
                                <i class="ti ti-trash"></i> {{ trans('plugins/real-estate::real-estate.process.delete_item') }}
                            </button>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-12 col-md-2">
                                <input type="text" class="form-control prc-step" value="${stepNum}" placeholder="01">
                            </div>
                            <div class="col-12 col-md-5">
                                <input type="text" class="form-control prc-title" placeholder="{{ trans('plugins/real-estate::real-estate.process.placeholder_title') }}">
                            </div>
                            <div class="col-12 col-md-5">
                                <input type="text" class="form-control prc-icon" placeholder="{{ trans('plugins/real-estate::real-estate.process.placeholder_icon') }}">
                            </div>
                        </div>
                        <textarea class="form-control prc-desc" rows="2" placeholder="{{ trans('plugins/real-estate::real-estate.process.placeholder_description') }}"></textarea>
                    `;
                    prcBox.appendChild(div);
                    div.querySelector('.prc-title')?.focus();
                    syncProcess();
                });
            }

            // 5. Company Values JSON Sync
            const cvBox = document.getElementById('comp-val-rows');
            const cvInput = document.getElementById('weconstruction_company_values_json');
            const addCvBtn = document.getElementById('add-comp-val-btn');

            function syncCompanyValues() {
                if (!cvBox || !cvInput) return;
                const rows = cvBox.querySelectorAll('.comp-val-row');
                const data = [];
                rows.forEach(r => {
                    const title = r.querySelector('.cv-title')?.value.trim() || '';
                    const icon = r.querySelector('.cv-icon')?.value.trim() || '';
                    const desc = r.querySelector('.cv-desc')?.value.trim() || '';
                    if (title) data.push({ title, description: desc, icon });
                });
                cvInput.value = JSON.stringify(data);
            }

            if (cvBox) {
                cvBox.addEventListener('input', syncCompanyValues);
                cvBox.addEventListener('click', function (e) {
                    const rm = e.target.closest('.remove-comp-val-btn');
                    if (rm) {
                        rm.closest('.comp-val-row')?.remove();
                        syncCompanyValues();
                    }
                });
            }

            if (addCvBtn && cvBox) {
                addCvBtn.addEventListener('click', function () {
                    const count = cvBox.querySelectorAll('.comp-val-row').length + 1;
                    const div = document.createElement('div');
                    div.className = 'comp-val-row p-3 border rounded mb-3';
                    div.setAttribute('style', 'background-color: var(--bb-card-bg, #182433) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.15)) !important;');
                    div.innerHTML = `
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-success">{{ trans('plugins/real-estate::real-estate.company_values.badge', ['number' => '']) }}${count}</span>
                            <button type="button" class="btn btn-outline-danger btn-sm remove-comp-val-btn">
                                <i class="ti ti-trash"></i> {{ trans('plugins/real-estate::real-estate.company_values.delete_item') }}
                            </button>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-12 col-md-6">
                                <input type="text" class="form-control cv-title" placeholder="{{ trans('plugins/real-estate::real-estate.company_values.placeholder_title') }}">
                            </div>
                            <div class="col-12 col-md-6">
                                <input type="text" class="form-control cv-icon" placeholder="{{ trans('plugins/real-estate::real-estate.company_values.placeholder_icon') }}">
                            </div>
                        </div>
                        <textarea class="form-control cv-desc" rows="2" placeholder="{{ trans('plugins/real-estate::real-estate.company_values.placeholder_description') }}"></textarea>
                    `;
                    cvBox.appendChild(div);
                    div.querySelector('.cv-title')?.focus();
                    syncCompanyValues();
                });
            }

            // Sync on Form Submit
            const form = document.getElementById('page-setting-form');
            if (form) {
                form.addEventListener('submit', function () {
                    syncMetrics();
                    syncHomeValues();
                    syncServices();
                    syncProcess();
                    syncCompanyValues();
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
                    if (text) text.textContent = '{{ trans('plugins/real-estate::real-estate.sync_media.syncing') }}';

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
                        if (text) text.textContent = '{{ trans('plugins/real-estate::real-estate.sync_media.button') }}';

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
                        if (text) text.textContent = '{{ trans('plugins/real-estate::real-estate.sync_media.button') }}';

                        const errMsg = err?.message || '{{ trans('plugins/real-estate::real-estate.sync_media.default_error') }}';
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
