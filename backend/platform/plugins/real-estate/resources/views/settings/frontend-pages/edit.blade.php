@extends($layout ?? BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="mb-1">{{ $page->name }}</h1>
            <p class="text-muted mb-0">
                <code>{{ $page->slug }}</code>
                @if ($page->page_type === 'service')
                    <span class="ms-2">→ <code>/dich-vu/{{ substr($page->slug, strlen('service-')) }}</code></span>
                @endif
            </p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ $page->page_type === 'service' ? route('real-estate.settings.frontend-pages.services') : route('real-estate.settings.frontend-pages') }}">
            {{ trans('plugins/real-estate::real-estate.frontend_pages.back_to_pages') }}
        </a>
    </div>

    <div class="card mb-4 shadow-sm border-0">
        <div class="card-body p-2">
            <ul class="nav nav-pills flex-wrap gap-1">
                <li class="nav-item">
                    <a href="{{ route('real-estate.settings.frontend-pages') }}" class="nav-link py-2 px-3 {{ $page->page_type === 'service' ? '' : 'active fw-bold' }}">
                        <i class="ti ti-file-text me-1"></i>
                        {{ trans('plugins/real-estate::real-estate.frontend_pages.general_pages') }}
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('real-estate.settings.frontend-pages.services') }}" class="nav-link py-2 px-3 {{ $page->page_type === 'service' ? 'active fw-bold' : '' }}">
                        <i class="ti ti-tools me-1"></i>
                        {{ trans('plugins/real-estate::real-estate.frontend_pages.service_pages') }}
                    </a>
                </li>
                @foreach ($pages as $p)
                    <li class="nav-item">
                        <a href="{{ route('real-estate.settings.frontend-pages.edit', $p->slug) }}" class="nav-link py-2 px-3 {{ $page->slug === $p->slug ? 'active fw-bold' : '' }}">
                            <i class="ti ti-file me-1"></i>
                            {{ $p->name }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    @if (session('success_msg'))
        <div class="alert alert-success">{{ session('success_msg') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

        @php $weHasSections = $page->sections->isNotEmpty(); @endphp
    <ul class="nav nav-tabs mb-4" role="tablist">
        @foreach ($page->sections as $navSection)
            <li class="nav-item">
                <button class="nav-link we-tab-btn {{ $loop->first ? 'active' : '' }}" type="button" data-we-target="we-section-{{ $navSection->id }}">
                    {{ \Botble\RealEstate\Supports\FrontendPageHelper::sectionLabel($navSection->section_key) }}
                </button>
            </li>
        @endforeach
        <li class="nav-item">
            <button class="nav-link we-tab-btn {{ $weHasSections ? '' : 'active' }}" type="button" data-we-target="we-tab-config">
                <i class="ti ti-settings me-1"></i> Cấu hình &amp; SEO
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <div class="we-section-pane" id="we-tab-config" style="display: {{ $weHasSections ? 'none' : 'block' }}">
            {!! Form::open(['route' => ['real-estate.settings.frontend-pages.update', $page->slug], 'method' => 'PUT']) !!}
        <div class="card mb-4">
            <div class="card-header">
                <h2 class="h5 mb-0">{{ trans('plugins/real-estate::real-estate.frontend_pages.page_settings') }}</h2>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-lg-8">
                        <label class="form-label" for="page-name">{{ trans('plugins/real-estate::real-estate.frontend_pages.name') }}</label>
                        <input id="page-name" class="form-control" name="name" value="{{ old('name', $page->name) }}" required maxlength="120">
                    </div>
                    <div class="col-12 col-lg-4">
                        <label class="form-label" for="page-status">{{ trans('plugins/real-estate::real-estate.frontend_pages.status') }}</label>
                        <select id="page-status" class="form-select" name="status">
                            <option value="draft" @selected(old('status', $page->status) === 'draft')>{{ trans('plugins/real-estate::real-estate.frontend_pages.status_draft') }}</option>
                            <option value="published" @selected(old('status', $page->status) === 'published')>{{ trans('plugins/real-estate::real-estate.frontend_pages.status_published') }}</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        @php
            $seo = old('seo', $page->seo ?? []);
        @endphp
        <div class="card mb-4">
            <div class="card-header">
                <h2 class="h5 mb-0">{{ trans('plugins/real-estate::real-estate.frontend_pages.seo') }}</h2>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.seo_title') }}</label>
                        <input class="form-control" name="seo[title]" value="{{ $seo['title'] ?? '' }}" maxlength="500">
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.seo_description') }}</label>
                        <textarea class="form-control" name="seo[description]" rows="3" maxlength="2000">{{ $seo['description'] ?? '' }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.seo_keywords') }}</label>
                        <textarea class="form-control" name="seo[keywords]" rows="2" maxlength="2000">{{ $seo['keywords'] ?? '' }}</textarea>
                    </div>
                    <div class="col-12 col-lg-8">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.canonical_url') }}</label>
                        <input class="form-control" name="seo[canonical_url]" value="{{ $seo['canonical_url'] ?? '' }}" maxlength="1000" placeholder="/dich-vu/xay-nha-tron-goi">
                        <small class="text-muted">{{ trans('plugins/real-estate::real-estate.frontend_pages.canonical_url_help') }}</small>
                    </div>
                    <div class="col-12 col-lg-4">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.robots') }}</label>
                        <select class="form-select" name="seo[robots]">
                            @foreach (['index,follow', 'index,nofollow', 'noindex,follow', 'noindex,nofollow'] as $robots)
                                <option value="{{ $robots }}" @selected(($seo['robots'] ?? 'index,follow') === $robots)>{{ $robots }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-lg-6">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.og_title') }}</label>
                        <input class="form-control" name="seo[og_title]" value="{{ $seo['og_title'] ?? '' }}" maxlength="500">
                    </div>
                    <div class="col-12 col-lg-6">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.og_image') }}</label>
                        {!! Form::mediaImage('seo[og_image]', $seo['og_image'] ?? null) !!}
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.og_description') }}</label>
                        <textarea class="form-control" name="seo[og_description]" rows="2" maxlength="2000">{{ $seo['og_description'] ?? '' }}</textarea>
                    </div>
                    <div class="col-12 col-lg-4">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.twitter_card') }}</label>
                        <select class="form-select" name="seo[twitter_card]">
                            <option value="summary" @selected(($seo['twitter_card'] ?? 'summary_large_image') === 'summary')>summary</option>
                            <option value="summary_large_image" @selected(($seo['twitter_card'] ?? 'summary_large_image') === 'summary_large_image')>summary_large_image</option>
                        </select>
                    </div>
                    <div class="col-12 col-lg-8">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.twitter_title') }}</label>
                        <input class="form-control" name="seo[twitter_title]" value="{{ $seo['twitter_title'] ?? '' }}" maxlength="500">
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.twitter_description') }}</label>
                        <textarea class="form-control" name="seo[twitter_description]" rows="2" maxlength="2000">{{ $seo['twitter_description'] ?? '' }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.twitter_image') }}</label>
                        {!! Form::mediaImage('seo[twitter_image]', $seo['twitter_image'] ?? null) !!}
                    </div>
                </div>
            </div>
        </div>

        @php $listing = old('settings.listing', $page->settings['listing'] ?? []); @endphp
        <div class="card mb-4">
            <div class="card-header">
                <strong>Cấu hình danh sách</strong>
                <span class="text-muted ms-2">Áp dụng cho các danh sách trên trang này (ví dụ: Mẫu thiết kế ở trang Thiết kế nội thất)</span>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="design-samples-per-page">Số dự án mỗi trang (phân trang)</label>
                        <input
                            id="design-samples-per-page"
                            class="form-control"
                            type="number"
                            name="settings[listing][design_samples_per_page]"
                            value="{{ $listing['design_samples_per_page'] ?? 8 }}"
                            min="1"
                            max="50"
                        >
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="design-samples-sort">Thứ tự sắp xếp mặc định</label>
                        <select id="design-samples-sort" class="form-select" name="settings[listing][design_samples_sort]">
                            @foreach (['newest' => 'Mới nhất trước', 'oldest' => 'Cũ nhất trước', 'name_asc' => 'Tên A → Z', 'name_desc' => 'Tên Z → A', 'featured' => 'Nổi bật trước'] as $sortValue => $sortLabel)
                                <option value="{{ $sortValue }}" @selected(($listing['design_samples_sort'] ?? 'newest') === $sortValue)>{{ $sortLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        @if ($page->slug === 'pricing')
            @php
                $barem = old('settings.estimate_barem', $page->settings['estimate_barem'] ?? []);
                if (! is_array($barem) || empty($barem)) {
                    $barem = [
                        'building_types' => [
                            ['value' => 'nha_pho', 'label' => 'Nhà phố', 'description' => ''],
                            ['value' => 'toa_nha', 'label' => 'Tòa nhà', 'description' => ''],
                            ['value' => 'biet_thu', 'label' => 'Biệt thự', 'description' => ''],
                            ['value' => 'cong_trinh_khac', 'label' => 'Các công trình khác', 'description' => ''],
                        ],
                        'construction_options' => [
                            ['value' => 'thiet_ke', 'label' => 'Thiết kế (2D + 3D)', 'description' => '', 'exclusive' => false],
                            ['value' => 'thi_cong_tho', 'label' => 'Thi công thô', 'description' => '', 'exclusive' => false],
                            ['value' => 'hoan_thien', 'label' => 'Hoàn thiện', 'description' => '', 'exclusive' => false],
                            ['value' => 'tong_thau', 'label' => 'Tổng thầu trọn gói', 'description' => '', 'exclusive' => true],
                        ],
                        'packages' => [
                            ['value' => 'co_ban', 'label' => 'Cơ bản', 'description' => ''],
                            ['value' => 'nang_cao', 'label' => 'Nâng cao', 'description' => ''],
                            ['value' => 'cao_cap', 'label' => 'Cao cấp', 'description' => ''],
                        ],
                        'basement_depths' => [
                            ['value' => 'sau_1_1_3', 'label' => 'Sâu 1 – 1,3m', 'percent' => 150],
                            ['value' => 'sau_1_3_1_7', 'label' => 'Sâu 1,3 – 1,7m', 'percent' => 170],
                            ['value' => 'sau_1_7_2', 'label' => 'Sâu 1,7 – 2m', 'percent' => 190],
                            ['value' => 'sau_tren_2', 'label' => 'Sâu trên 2m', 'percent' => 220],
                        ],
                        'price_matrix' => [],
                        'floor_surcharge_rules' => [],
                        'max_floors' => 18,
                        'max_basements' => 3,
                        'mezzanine_percent' => 50,
                    ];
                }
                $baremTypes = $barem['building_types'] ?? [];
                $baremOptions = $barem['construction_options'] ?? [];
                $baremPackages = $barem['packages'] ?? [];
                $baremDepths = $barem['basement_depths'] ?? [];
                $baremPrices = $barem['price_matrix'] ?? [];
                $baremRules = $barem['floor_surcharge_rules'] ?? [];
            @endphp
            <div class="card mb-4">
                <div class="card-header">
                    <strong>Barem dự toán</strong>
                    <span class="text-muted ms-2">Đơn giá, hệ số % và các lựa chọn cho công cụ dự toán ở trang chủ và trang Báo giá. Sửa xong bấm nút lưu ở cuối tab này.</span>
                </div>
                <div class="card-body">
                    <div class="row g-3 mb-2">
                        <div class="col-md-4">
                            <label class="form-label">Số tầng tối đa</label>
                            <input class="form-control" type="number" min="1" max="100" name="settings[estimate_barem][max_floors]" value="{{ $barem['max_floors'] ?? 18 }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Số tầng hầm tối đa</label>
                            <input class="form-control" type="number" min="0" max="20" name="settings[estimate_barem][max_basements]" value="{{ $barem['max_basements'] ?? 3 }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Gác lửng tính % diện tích sàn</label>
                            <input class="form-control" type="number" min="0" max="100" step="0.5" name="settings[estimate_barem][mezzanine_percent]" value="{{ $barem['mezzanine_percent'] ?? 50 }}">
                        </div>
                    </div>

                    @foreach ([
                        'building_types' => ['title' => 'Loại hình công trình', 'rows' => $baremTypes, 'kind' => 'named'],
                        'construction_options' => ['title' => 'Hạng mục thi công', 'rows' => $baremOptions, 'kind' => 'option'],
                        'packages' => ['title' => 'Gói xây dựng', 'rows' => $baremPackages, 'kind' => 'named'],
                        'basement_depths' => ['title' => 'Độ sâu tầng hầm (hệ số % quy đổi diện tích)', 'rows' => $baremDepths, 'kind' => 'depth'],
                    ] as $listKey => $listDef)
                        <h6 class="mt-4">{{ $listDef['title'] }}</h6>
                        <div data-barem-list="{{ $listKey }}">
                            @foreach ($listDef['rows'] as $rowIdx => $row)
                                <div class="row g-2 mb-2" data-barem-row>
                                    <div class="col-md-2">
                                        <input class="form-control" name="settings[estimate_barem][{{ $listKey }}][{{ $rowIdx }}][value]" value="{{ $row['value'] ?? '' }}" placeholder="Mã (vd: nha_pho)">
                                    </div>
                                    <div class="col-md-3">
                                        <input class="form-control" name="settings[estimate_barem][{{ $listKey }}][{{ $rowIdx }}][label]" value="{{ $row['label'] ?? '' }}" placeholder="Tên hiển thị">
                                    </div>
                                    @if ($listDef['kind'] === 'depth')
                                        <div class="col-md-3">
                                            <input class="form-control" type="number" min="0" step="1" name="settings[estimate_barem][{{ $listKey }}][{{ $rowIdx }}][percent]" value="{{ $row['percent'] ?? 0 }}" placeholder="Hệ số % (vd: 150)">
                                        </div>
                                    @else
                                        <div class="col-md-4">
                                            <input class="form-control" name="settings[estimate_barem][{{ $listKey }}][{{ $rowIdx }}][description]" value="{{ $row['description'] ?? '' }}" placeholder="Mô tả ngắn">
                                        </div>
                                    @endif
                                    @if ($listDef['kind'] === 'option')
                                        <div class="col-md-2 d-flex align-items-center">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" value="1" name="settings[estimate_barem][{{ $listKey }}][{{ $rowIdx }}][exclusive]" @checked(! empty($row['exclusive']))>
                                                <label class="form-check-label">Trọn gói (độc quyền)</label>
                                            </div>
                                        </div>
                                    @endif
                                    <div class="col-md-1">
                                        <button class="btn btn-outline-danger" type="button" data-barem-remove title="Xoá dòng này"><i class="ti ti-trash"></i></button>
                                    </div>
                                </div>
                            @endforeach
                            <template data-barem-template>
                                <div class="row g-2 mb-2" data-barem-row>
                                    <div class="col-md-2">
                                        <input class="form-control" name="settings[estimate_barem][{{ $listKey }}][__INDEX__][value]" placeholder="Mã (vd: nha_pho)">
                                    </div>
                                    <div class="col-md-3">
                                        <input class="form-control" name="settings[estimate_barem][{{ $listKey }}][__INDEX__][label]" placeholder="Tên hiển thị">
                                    </div>
                                    @if ($listDef['kind'] === 'depth')
                                        <div class="col-md-3">
                                            <input class="form-control" type="number" min="0" step="1" name="settings[estimate_barem][{{ $listKey }}][__INDEX__][percent]" placeholder="Hệ số % (vd: 150)">
                                        </div>
                                    @else
                                        <div class="col-md-4">
                                            <input class="form-control" name="settings[estimate_barem][{{ $listKey }}][__INDEX__][description]" placeholder="Mô tả ngắn">
                                        </div>
                                    @endif
                                    @if ($listDef['kind'] === 'option')
                                        <div class="col-md-2 d-flex align-items-center">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" value="1" name="settings[estimate_barem][{{ $listKey }}][__INDEX__][exclusive]">
                                                <label class="form-check-label">Trọn gói (độc quyền)</label>
                                            </div>
                                        </div>
                                    @endif
                                    <div class="col-md-1">
                                        <button class="btn btn-outline-danger" type="button" data-barem-remove title="Xoá dòng này"><i class="ti ti-trash"></i></button>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <button class="btn btn-sm btn-outline-primary" type="button" data-barem-add="{{ $listKey }}"><i class="ti ti-plus"></i> Thêm dòng</button>
                    @endforeach

                    <h6 class="mt-4">Bảng đơn giá (đ/m² diện tích quy đổi)</h6>
                    <p class="text-muted small">Mỗi hàng = một loại hình × một hạng mục thi công; các ô là đơn giá theo từng gói. Sau khi thêm loại hình / hạng mục / gói mới ở trên, hãy lưu trang rồi mở lại để nhập giá cho mục mới.</p>
                    @foreach ($baremTypes as $type)
                        @foreach ($baremOptions as $option)
                            <div class="row g-2 mb-2 align-items-end">
                                <div class="col-md-3">
                                    <strong>{{ $type['label'] ?? $type['value'] }}</strong>
                                    <span class="text-muted">· {{ $option['label'] ?? $option['value'] }}</span>
                                </div>
                                @foreach ($baremPackages as $pkg)
                                    <div class="col">
                                        <label class="form-label small mb-1">{{ $pkg['label'] ?? $pkg['value'] }}</label>
                                        <input class="form-control" type="number" min="0" step="1000" name="settings[estimate_barem][price_matrix][{{ $type['value'] }}][{{ $option['value'] }}][{{ $pkg['value'] }}]" value="{{ $baremPrices[$type['value']][$option['value']][$pkg['value']] ?? 0 }}">
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    @endforeach

                    <h6 class="mt-4">Phụ phí theo số tầng</h6>
                    <p class="text-muted small">Áp dụng cho các loại hình liệt kê (cách nhau bằng dấu phẩy, dùng mã loại hình) khi số tầng nằm trong khoảng Từ – Đến.</p>
                    <div data-barem-list="floor_surcharge_rules">
                        @foreach ($baremRules as $ruleIdx => $rule)
                            <div class="row g-2 mb-2" data-barem-row>
                                <div class="col-md-5">
                                    <input class="form-control" name="settings[estimate_barem][floor_surcharge_rules][{{ $ruleIdx }}][building_types]" value="{{ is_array($rule['building_types'] ?? null) ? implode(',', $rule['building_types']) : ($rule['building_types'] ?? '') }}" placeholder="Mã loại hình, cách nhau bằng dấu phẩy">
                                </div>
                                <div class="col-md-2">
                                    <input class="form-control" type="number" min="0" name="settings[estimate_barem][floor_surcharge_rules][{{ $ruleIdx }}][min_floors]" value="{{ $rule['min_floors'] ?? 0 }}" placeholder="Từ tầng">
                                </div>
                                <div class="col-md-2">
                                    <input class="form-control" type="number" min="0" name="settings[estimate_barem][floor_surcharge_rules][{{ $ruleIdx }}][max_floors]" value="{{ $rule['max_floors'] ?? 0 }}" placeholder="Đến tầng">
                                </div>
                                <div class="col-md-2">
                                    <input class="form-control" type="number" min="0" step="0.5" name="settings[estimate_barem][floor_surcharge_rules][{{ $ruleIdx }}][percent]" value="{{ $rule['percent'] ?? 0 }}" placeholder="% phụ phí">
                                </div>
                                <div class="col-md-1">
                                    <button class="btn btn-outline-danger" type="button" data-barem-remove title="Xoá dòng này"><i class="ti ti-trash"></i></button>
                                </div>
                            </div>
                        @endforeach
                        <template data-barem-template>
                            <div class="row g-2 mb-2" data-barem-row>
                                <div class="col-md-5">
                                    <input class="form-control" name="settings[estimate_barem][floor_surcharge_rules][__INDEX__][building_types]" placeholder="Mã loại hình, cách nhau bằng dấu phẩy">
                                </div>
                                <div class="col-md-2">
                                    <input class="form-control" type="number" min="0" name="settings[estimate_barem][floor_surcharge_rules][__INDEX__][min_floors]" placeholder="Từ tầng">
                                </div>
                                <div class="col-md-2">
                                    <input class="form-control" type="number" min="0" name="settings[estimate_barem][floor_surcharge_rules][__INDEX__][max_floors]" placeholder="Đến tầng">
                                </div>
                                <div class="col-md-2">
                                    <input class="form-control" type="number" min="0" step="0.5" name="settings[estimate_barem][floor_surcharge_rules][__INDEX__][percent]" placeholder="% phụ phí">
                                </div>
                                <div class="col-md-1">
                                    <button class="btn btn-outline-danger" type="button" data-barem-remove title="Xoá dòng này"><i class="ti ti-trash"></i></button>
                                </div>
                            </div>
                        </template>
                    </div>
                    <button class="btn btn-sm btn-outline-primary" type="button" data-barem-add="floor_surcharge_rules"><i class="ti ti-plus"></i> Thêm quy tắc phụ phí</button>
                </div>
            </div>
        @endif

        <button class="btn btn-primary mb-4" type="submit">{{ trans('plugins/real-estate::real-estate.frontend_pages.save_page') }}</button>
    {!! Form::close() !!}
        </div>

        <div id="we-tab-content">

    <p class="text-muted mb-3">Mỗi tab phía trên là một khối (section) trên trang ngoài website — chọn tab để sửa đúng khối bạn cần.</p>

    @forelse ($page->sections as $section)
        @php
            $sectionContentData = $section->content ?? [];
            if (is_string($sectionContentData)) {
                $decoded = json_decode($sectionContentData, true);
                $sectionContentData = is_array($decoded) ? $decoded : [];
            } elseif (! is_array($sectionContentData)) {
                $sectionContentData = (array) $sectionContentData;
            }

            if (old('_section_id') == $section->id) {
                $oldContentData = json_decode((string) old('content'), true);
                if (is_array($oldContentData)) {
                    $sectionContentData = $oldContentData;
                }
            }

            $sectionContent = old('_section_id') == $section->id
                ? old('content')
                : json_encode($section->content ?? new stdClass(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $collectMediaFields = function (array $values, array $path = []) use (&$collectMediaFields): array {
                $fields = [];

                foreach ($values as $key => $value) {
                    $fieldPath = [...$path, (string) $key];

                    if (is_array($value)) {
                        array_push($fields, ...$collectMediaFields($value, $fieldPath));
                        continue;
                    }

                    if (! is_string($value)) {
                        continue;
                    }

                    $mediaType = preg_match('/(^|_)video(_(url|src|path))?$/i', (string) $key)
                        ? 'video'
                        : ((preg_match('/(^|_)(image|img|poster|thumbnail|thumb|banner|background|cover|photo|logo|icon)(_|$|[A-Z])/i', (string) $key) || preg_match('/\.(?:jpe?g|png|webp|gif|svg|avif)(?:\?.*)?$/i', trim($value))) ? 'image' : null);

                    if ($mediaType) {
                        $fields[] = [
                            'path' => $fieldPath,
                            'type' => $mediaType,
                            'value' => $value,
                        ];
                    }
                }

                return $fields;
            };

            $mediaFields = is_array($sectionContentData)
                ? $collectMediaFields($sectionContentData)
                : [];
        @endphp
        <div class="we-section-pane" id="we-section-{{ $section->id }}" style="display: {{ $loop->first ? 'block' : 'none' }}">
        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <strong>{{ \Botble\RealEstate\Supports\FrontendPageHelper::sectionLabel($section->section_key) }}</strong>
                    <span class="text-muted ms-2">{{ $section->section_key }} · {{ $section->section_type }}</span>
                </div>
                <span class="badge {{ $section->status === 'published' ? 'bg-success' : 'bg-secondary' }}">
                    {{ trans('plugins/real-estate::real-estate.frontend_pages.status_' . $section->status) }}
                </span>
            </div>
            <div class="card-body">
                {!! Form::open(['route' => ['real-estate.settings.frontend-pages.sections.update', $page->slug, $section->id], 'method' => 'PUT', 'data-section-form' => 'true']) !!}
                    <input type="hidden" name="_section_id" value="{{ $section->id }}">
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.section_key') }}</label>
                            <input class="form-control" name="section_key" value="{{ old('_section_id') == $section->id ? old('section_key') : $section->section_key }}" required maxlength="120" pattern="[a-z0-9_-]+">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.section_type') }}</label>
                            <input class="form-control" name="section_type" value="{{ old('_section_id') == $section->id ? old('section_type') : $section->section_type }}" required maxlength="80" pattern="[a-z0-9_-]+">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.sort_order') }}</label>
                            <input class="form-control" type="number" name="sort_order" min="0" max="10000" value="{{ old('_section_id') == $section->id ? old('sort_order') : $section->sort_order }}" required>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.status') }}</label>
                            <select class="form-select" name="status">
                                <option value="published" @selected((old('_section_id') == $section->id ? old('status') : $section->status) === 'published')>{{ trans('plugins/real-estate::real-estate.frontend_pages.status_published') }}</option>
                                <option value="draft" @selected((old('_section_id') == $section->id ? old('status') : $section->status) === 'draft')>{{ trans('plugins/real-estate::real-estate.frontend_pages.status_draft') }}</option>
                            </select>
                        </div>
                    </div>
                    @php
                        $categorized = \Botble\RealEstate\Supports\FrontendPageHelper::categorizeContentFields($sectionContentData);
                    @endphp

                    <ul class="nav nav-tabs mb-3" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active" type="button" data-bs-toggle="tab" data-bs-target="#visual-tab-{{ $section->id }}">
                                <i class="ti ti-forms me-1"></i> {{ trans('plugins/real-estate::real-estate.frontend_pages.form_tab_visual') }}
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#json-tab-{{ $section->id }}">
                                <i class="ti ti-code me-1"></i> {{ trans('plugins/real-estate::real-estate.frontend_pages.form_tab_json') }}
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content mb-3">
                        <div class="tab-pane fade show active" id="visual-tab-{{ $section->id }}" data-visual-tab>
                            <p class="text-muted small mb-3">{{ trans('plugins/real-estate::real-estate.frontend_pages.visual_editor_desc') }}</p>

                            @if (!empty($categorized['scalars']))
                                <div class="row g-3 mb-3">
                                    @foreach ($categorized['scalars'] as $field)
                                        <div class="{{ $field['type'] === 'textarea' ? 'col-12' : 'col-12 col-md-6' }}">
                                            <label class="form-label fw-medium">{{ $field['label'] }} <code class="text-muted small">({{ $field['key'] }})</code></label>
                                            @if ($field['type'] === 'image')
                                                <div data-visual-field data-field-type="image" data-field-key="{{ $field['key'] }}">
                                                    {!! Form::mediaImage('visual_media_' . $section->id . '_' . $field['key'], $field['value']) !!}
                                                </div>
                                            @elseif ($field['type'] === 'video')
                                                <div data-visual-field data-field-type="video" data-field-key="{{ $field['key'] }}">
                                                    <input class="form-control mb-1" type="text" data-visual-video-url value="{{ $field['value'] }}" placeholder="https://...mp4">
                                                    {!! Form::mediaFile('visual_media_' . $section->id . '_' . $field['key'], $field['value']) !!}
                                                    <small class="text-muted">{{ trans('plugins/real-estate::real-estate.frontend_pages.video_picker_helper') }}</small>
                                                </div>
                                            @elseif ($field['type'] === 'textarea')
                                                <textarea class="form-control" data-visual-field data-field-type="text" data-field-key="{{ $field['key'] }}" rows="3">{{ $field['value'] }}</textarea>
                                            @elseif ($field['type'] === 'category')
                                                <select class="form-select" data-visual-field data-field-type="select" data-field-key="{{ $field['key'] }}">
                                                    <option value="">-- {{ trans('plugins/real-estate::real-estate.frontend_pages.select_category') ?? 'Chọn danh mục' }} --</option>
                                                    @if (!empty($reCategories) && $reCategories->isNotEmpty())
                                                        <optgroup label="Danh mục Mẫu Nhà / Dự Án / BĐS">
                                                            @foreach ($reCategories as $rcat)
                                                                <option value="{{ $rcat->id }}" @selected((string)$field['value'] === (string)$rcat->id || (string)$field['value'] === $rcat->name)>
                                                                    {{ $rcat->name }} (ID: {{ $rcat->id }})
                                                                </option>
                                                            @endforeach
                                                        </optgroup>
                                                    @endif
                                                    @if (!empty($blogCategories) && $blogCategories->isNotEmpty())
                                                        <optgroup label="Danh mục Bài Viết / Tin Tức">
                                                            @foreach ($blogCategories as $bcat)
                                                                <option value="{{ $bcat->id }}" @selected((string)$field['value'] === (string)$bcat->id || (string)$field['value'] === $bcat->name)>
                                                                    {{ $bcat->name }} (ID: {{ $bcat->id }})
                                                                </option>
                                                            @endforeach
                                                        </optgroup>
                                                    @endif
                                                    <optgroup label="Danh mục Giai đoạn Dịch vụ Chuẩn">
                                                        <option value="01" @selected((string)$field['value'] === '01')>01 / Ý TƯỞNG & THIẾT KẾ KIẾN TRÚC</option>
                                                        <option value="02" @selected((string)$field['value'] === '02')>02 / KẾT CẤU & THI CÔNG PHẦN THÔ</option>
                                                        <option value="03" @selected((string)$field['value'] === '03')>03 / HOÀN THIỆN & XÂY NHÀ TRỌN GÓI</option>
                                                        <option value="04" @selected((string)$field['value'] === '04')>04 / QUẢN LÝ DỰ ÁN & GIÁM SÁT</option>
                                                    </optgroup>
                                                    @if ($field['value'] !== '' && $field['value'] !== null && !in_array((string)$field['value'], ['01', '02', '03', '04']) && (!$reCategories || !$reCategories->contains('id', $field['value'])) && (!$blogCategories || !$blogCategories->contains('id', $field['value'])))
                                                        <option value="{{ $field['value'] }}" selected>{{ $field['value'] }} (Giá trị hiện tại)</option>
                                                    @endif
                                                </select>
                                            @else
                                                <input class="form-control" type="text" data-visual-field data-field-type="text" data-field-key="{{ $field['key'] }}" value="{{ $field['value'] }}">
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @foreach ($categorized['string_arrays'] as $strArray)
                                <div class="border rounded p-3 mb-3" style="background-color: var(--bb-body-bg, #111a28); border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.1)) !important;" data-visual-string-array data-field-key="{{ $strArray['key'] }}">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="form-label fw-bold mb-0">{{ $strArray['label'] }} <code class="text-muted small">({{ $strArray['key'] }})</code></label>
                                        <button class="btn btn-sm btn-outline-primary" type="button" data-add-string-item>
                                            <i class="ti ti-plus"></i> {{ trans('plugins/real-estate::real-estate.frontend_pages.add_item') }}
                                        </button>
                                    </div>
                                    <div class="vstack gap-2" data-string-items-container>
                                        @forelse ($strArray['items'] as $itemIndex => $itemVal)
                                            <div class="input-group" data-string-item-row>
                                                <span class="input-group-text text-muted small" style="background-color: var(--bb-card-bg, #182433); border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.12));">#{{ $loop->iteration }}</span>
                                                <input class="form-control" type="text" data-string-item-input value="{{ $itemVal }}">
                                                <button class="btn btn-outline-danger" type="button" data-remove-string-item title="{{ trans('plugins/real-estate::real-estate.frontend_pages.remove_item') }}">
                                                    <i class="ti ti-trash"></i>
                                                </button>
                                            </div>
                                        @empty
                                            <p class="text-muted small mb-0 empty-text">{{ trans('plugins/real-estate::real-estate.frontend_pages.empty_items') }}</p>
                                        @endforelse
                                    </div>
                                </div>
                            @endforeach

                            @foreach ($categorized['object_arrays'] as $objArray)
                                <div class="border rounded p-3 mb-3" style="background-color: var(--bb-body-bg, #111a28); border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.1)) !important;" data-visual-object-array data-field-key="{{ $objArray['key'] }}" data-object-shape="{{ $objArray['is_object'] ? 'object' : 'array' }}">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <label class="form-label fw-bold mb-0">{{ $objArray['label'] }} <code class="text-muted small">({{ $objArray['key'] }})</code></label>
                                        @if (!$objArray['is_object'])
                                            <button class="btn btn-sm btn-outline-primary" type="button" data-add-object-row>
                                                <i class="ti ti-plus"></i> {{ trans('plugins/real-estate::real-estate.frontend_pages.add_item') }}
                                            </button>
                                        @endif
                                    </div>
                                    <div class="vstack gap-3" data-object-rows-container>
                                        @foreach ($objArray['items'] as $itemIdx => $itemObj)
                                            <div class="card p-3 border" style="background-color: var(--bb-card-bg, #182433) !important; border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.15)) !important;" data-object-row data-row-index="{{ $itemIdx }}">
                                                @if (!$objArray['is_object'])
                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                        <span class="badge bg-secondary">{{ trans('plugins/real-estate::real-estate.frontend_pages.item_number', ['number' => $loop->iteration]) }}</span>
                                                        <button class="btn btn-sm btn-link text-danger p-0" type="button" data-remove-object-row>
                                                            <i class="ti ti-trash"></i> {{ trans('plugins/real-estate::real-estate.frontend_pages.remove_item') }}
                                                        </button>
                                                    </div>
                                                @endif
                                                <div class="row g-2">
                                                    @foreach ((array) $itemObj as $subKey => $subVal)
                                                        @php
                                                            $subStrKey = (string) $subKey;
                                                            $subLabel = \Botble\RealEstate\Supports\FrontendPageHelper::getFieldLabel($subStrKey);
                                                            $isSubImg = \Botble\RealEstate\Supports\FrontendPageHelper::isImageKey($subStrKey);
                                                        @endphp
                                                        <div class="col-12 col-md-6">
                                                            <label class="form-label fw-medium mb-2">{{ $subLabel }} <code class="text-muted small">({{ $subStrKey }})</code></label>
                                                            @if ($isSubImg)
                                                                <div data-object-subfield data-subfield-key="{{ $subStrKey }}" data-subfield-type="image">
                                                                    {!! Form::mediaImage('obj_media_' . $section->id . '_' . $objArray['key'] . '_' . $itemIdx . '_' . $subStrKey, is_string($subVal) ? $subVal : '') !!}
                                                                </div>
                                                            @elseif ($subStrKey === 'project_id' && \Botble\RealEstate\Supports\FrontendPageHelper::isCompletedProjectSection($section->section_key ?? null, $section->section_type ?? null))
                                                                <select class="form-select form-select-sm" data-object-subfield data-subfield-key="project_id" data-subfield-type="select">
                                                                    <option value="">— Chọn dự án —</option>
                                                                    @foreach ($reProjects ?? [] as $reProject)
                                                                        <option value="{{ $reProject->id }}" @selected((string) $subVal === (string) $reProject->id)>{{ $reProject->name }}</option>
                                                                    @endforeach
                                                                    @if ($subVal !== '' && $subVal !== null && !collect($reProjects ?? [])->contains(fn ($projectOption) => (string) $projectOption->id === (string) $subVal))
                                                                        <option value="{{ $subVal }}" selected>Dự án #{{ $subVal }} (giá trị hiện tại)</option>
                                                                    @endif
                                                                </select>
                                                                <small class="form-text text-muted">Ảnh hiển thị và link chi tiết sẽ lấy theo dự án này; ô Image chỉ dùng khi muốn ghi đè ảnh mặc định của dự án.</small>
                                                            @elseif (\Botble\RealEstate\Supports\FrontendPageHelper::isCategoryKey($subStrKey))
                                                                <select class="form-select form-select-sm" data-object-subfield data-subfield-key="{{ $subStrKey }}" data-subfield-type="select">
                                                                    <option value="">-- {{ trans('plugins/real-estate::real-estate.frontend_pages.select_category') ?? 'Chọn danh mục' }} --</option>
                                                                    @if (!empty($reCategories) && $reCategories->isNotEmpty())
                                                                        <optgroup label="Danh mục Mẫu Nhà / Dự Án / BĐS">
                                                                            @foreach ($reCategories as $rcat)
                                                                                <option value="{{ $rcat->id }}" @selected((string)$subVal === (string)$rcat->id || (string)$subVal === $rcat->name)>
                                                                                    {{ $rcat->name }} (ID: {{ $rcat->id }})
                                                                                </option>
                                                                            @endforeach
                                                                        </optgroup>
                                                                    @endif
                                                                    @if (!empty($blogCategories) && $blogCategories->isNotEmpty())
                                                                        <optgroup label="Danh mục Bài Viết / Tin Tức">
                                                                            @foreach ($blogCategories as $bcat)
                                                                                <option value="{{ $bcat->id }}" @selected((string)$subVal === (string)$bcat->id || (string)$subVal === $bcat->name)>
                                                                                    {{ $bcat->name }} (ID: {{ $bcat->id }})
                                                                                </option>
                                                                            @endforeach
                                                                        </optgroup>
                                                                    @endif
                                                                    <optgroup label="Danh mục Giai đoạn Dịch vụ Chuẩn">
                                                                        <option value="01" @selected((string)$subVal === '01')>01 / Ý TƯỞNG & THIẾT KẾ KIẾN TRÚC</option>
                                                                        <option value="02" @selected((string)$subVal === '02')>02 / KẾT CẤU & THI CÔNG PHẦN THÔ</option>
                                                                        <option value="03" @selected((string)$subVal === '03')>03 / HOÀN THIỆN & XÂY NHÀ TRỌN GÓI</option>
                                                                        <option value="04" @selected((string)$subVal === '04')>04 / QUẢN LÝ DỰ ÁN & GIÁM SÁT</option>
                                                                    </optgroup>
                                                                    @if ($subVal !== '' && $subVal !== null && !in_array((string)$subVal, ['01', '02', '03', '04']) && (!$reCategories || !$reCategories->contains('id', $subVal)) && (!$blogCategories || !$blogCategories->contains('id', $subVal)))
                                                                        <option value="{{ $subVal }}" selected>{{ $subVal }} (Giá trị hiện tại)</option>
                                                                    @endif
                                                                </select>
                                                            @elseif (is_array($subVal))
                                                                <div class="border rounded p-3 bg-body-tertiary" data-object-subfield data-subfield-key="{{ $subStrKey }}" data-subfield-type="nested-json" data-initial-json="{{ json_encode($subVal, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}" data-initial-preview-json="{{ json_encode(\Botble\RealEstate\Supports\FrontendPageHelper::resolveMedia($subVal), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}" data-default-image="{{ \Botble\Media\Facades\RvMedia::getDefaultImage() }}"></div>
                                                                <small class="form-text text-muted">{{ trans('plugins/real-estate::real-estate.frontend_pages.nested_json_editor_hint') }}</small>
                                                            @else
                                                                <input class="form-control form-control-sm" type="text" data-object-subfield data-subfield-key="{{ $subStrKey }}" data-subfield-type="text" value="{{ is_scalar($subVal) ? $subVal : '' }}">
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="tab-pane fade" id="json-tab-{{ $section->id }}">
                            <p class="text-muted small mb-2">{{ trans('plugins/real-estate::real-estate.frontend_pages.advanced_json_desc') }}</p>
                            <textarea class="form-control font-monospace mb-3" name="content" data-section-json rows="14" required maxlength="50000">{{ $sectionContent }}</textarea>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-primary" type="submit">{{ trans('plugins/real-estate::real-estate.frontend_pages.save_section') }}</button>
                {!! Form::close() !!}
                        {!! Form::open(['route' => ['real-estate.settings.frontend-pages.sections.destroy', $page->slug, $section->id], 'method' => 'DELETE', 'onsubmit' => 'return confirm("' . e(trans('plugins/real-estate::real-estate.frontend_pages.confirm_delete_section')) . '")']) !!}
                            <button class="btn btn-outline-danger" type="submit">{{ trans('plugins/real-estate::real-estate.frontend_pages.delete_section') }}</button>
                        {!! Form::close() !!}
                    </div>
            </div>
        </div>
        </div>
    @empty
        <div class="alert alert-info">{{ trans('plugins/real-estate::real-estate.frontend_pages.no_sections') }}</div>
    @endforelse

    <div class="card mt-4">
        <div class="card-header">
            <h3 class="h5 mb-0">{{ trans('plugins/real-estate::real-estate.frontend_pages.add_section') }}</h3>
        </div>
        <div class="card-body">
            {!! Form::open(['route' => ['real-estate.settings.frontend-pages.sections.store', $page->slug], 'method' => 'POST']) !!}
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.section_key') }}</label>
                        <input class="form-control" name="section_key" value="{{ old('section_key') }}" required maxlength="120" pattern="[a-z0-9_-]+">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.section_type') }}</label>
                        <input class="form-control" name="section_type" value="{{ old('section_type') }}" required maxlength="80" pattern="[a-z0-9_-]+">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.sort_order') }}</label>
                        <input class="form-control" type="number" name="sort_order" min="0" max="10000" value="{{ old('sort_order', $page->sections->count() + 1) }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ trans('plugins/real-estate::real-estate.frontend_pages.section_json') }}</label>
                        <textarea class="form-control font-monospace" name="content" rows="8" required maxlength="50000">{{ old('content', '{}') }}</textarea>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-outline-primary" type="submit">{{ trans('plugins/real-estate::real-estate.frontend_pages.add_section') }}</button>
                    </div>
                </div>
            {!! Form::close() !!}
        </div>
    </div>

        </div>
    </div>

    @if ($page->slug !== 'home')
        <div class="mt-4">
            {!! Form::open(['route' => ['real-estate.settings.frontend-pages.destroy', $page->slug], 'method' => 'DELETE', 'onsubmit' => 'return confirm("' . e(trans('plugins/real-estate::real-estate.frontend_pages.confirm_delete_page')) . '")']) !!}
                <button class="btn btn-outline-danger" type="submit">{{ trans('plugins/real-estate::real-estate.frontend_pages.delete_page') }}</button>
            {!! Form::close() !!}
        </div>
    @endif
@endsection

@push('footer')
    <script>
        document.querySelectorAll('form[data-section-form]').forEach((form) => {
            const contentField = form.querySelector('[data-section-json]');
            const visualTab = form.querySelector('[data-visual-tab]');

            if (!contentField || !visualTab) {
                return;
            }

            const nestedJsonValues = new WeakMap();
            const nestedJsonTemplates = new WeakMap();
            const nestedJsonPreviews = new WeakMap();
            const nestedJsonPreviewTemplates = new WeakMap();
            const addItemLabel = @json(trans('plugins/real-estate::real-estate.frontend_pages.add_item'));
            const removeItemLabel = @json(trans('plugins/real-estate::real-estate.frontend_pages.remove_item'));
            const addFieldLabel = @json(trans('plugins/real-estate::real-estate.frontend_pages.add_field'));
            const removeFieldLabel = @json(trans('plugins/real-estate::real-estate.frontend_pages.remove_field'));
            const chooseImageLabel = @json(trans('core/base::forms.choose_image'));
            const removeImageLabel = @json(trans('core/base::forms.remove_image'));
            const previewImageLabel = @json(trans('core/base::base.preview_image'));
            const isImageField = (key) => /(?:^|_)(?:image|poster|thumbnail|thumb|banner|background|cover|photo|logo)(?:_url|_src|_path)?$/i.test(key || '');
            let nestedImageCounter = 0;

            const getNestedValue = (value, path) => path.reduce((current, key) => current[key], value);
            const getNestedValueIfPresent = (value, path) => {
                let current = value;
                for (const key of path) {
                    if (!current || typeof current !== 'object' || !Object.prototype.hasOwnProperty.call(current, key)) {
                        return undefined;
                    }
                    current = current[key];
                }
                return current;
            };
            const setNestedValue = (value, path, nextValue) => {
                const parent = getNestedValue(value, path.slice(0, -1));
                Object.defineProperty(parent, path[path.length - 1], {
                    configurable: true,
                    enumerable: true,
                    value: nextValue,
                    writable: true,
                });
            };
            const setNestedProperty = (parent, key, nextValue) => {
                Object.defineProperty(parent, key, {
                    configurable: true,
                    enumerable: true,
                    value: nextValue,
                    writable: true,
                });
            };
            const createEmptyValue = (value) => {
                if (Array.isArray(value)) {
                    return [];
                }

                if (value && typeof value === 'object') {
                    const emptyObject = {};
                    Object.keys(value).forEach((key) => {
                        Object.defineProperty(emptyObject, key, {
                            configurable: true,
                            enumerable: true,
                            value: createEmptyValue(value[key]),
                            writable: true,
                        });
                    });
                    return emptyObject;
                }

                if (typeof value === 'string') {
                    return '';
                }

                if (typeof value === 'number') {
                    return 0;
                }

                if (typeof value === 'boolean') {
                    return false;
                }

                return null;
            };
            const createNestedActionButton = (label, action, path, index) => {
                const button = document.createElement('button');
                button.type = 'button';
                const isRemove = action.startsWith('remove-');
                button.className = isRemove ? 'btn btn-sm btn-link text-danger p-0' : 'btn btn-sm btn-outline-primary';
                button.title = label;
                button.setAttribute('aria-label', label);
                button.dataset.nestedAction = action;
                button.dataset.nestedPath = JSON.stringify(path);
                if (index !== undefined) {
                    button.dataset.nestedIndex = index;
                }
                const icon = document.createElement('i');
                icon.className = isRemove ? 'ti ti-trash' : 'ti ti-plus me-1';
                button.appendChild(icon);
                if (!isRemove) {
                    button.appendChild(document.createTextNode(label));
                }
                return button;
            };
            const initializeNestedImagePicker = (anchor) => {
                const jquery = window.jQuery || window.$;
                if (!jquery || !jquery.fn || !jquery.fn.rvMedia) {
                    throw new Error('The media image picker is not available.');
                }

                jquery(anchor).rvMedia({
                    multiple: false,
                    filter: 'image',
                    view_in: 'all_media',
                    onSelectFiles: (files, $element) => {
                        const selectedImage = files[0];
                        if (!selectedImage) {
                            return;
                        }

                        const $imageBox = $element.closest('.nested-image-field');
                        const input = $imageBox.find('.image-data')[0];
                        const preview = $imageBox.find('.preview-image')[0];
                        const removeButton = $imageBox.find('[data-nested-image-remove]')[0];
                        const previewUrl = selectedImage.thumb || selectedImage.full_url || selectedImage.url;

                        input.value = selectedImage.url;
                        input.dataset.nestedPreviewSrc = previewUrl;
                        preview.src = previewUrl;
                        preview.classList.remove('default-image');
                        removeButton.classList.remove('d-none');
                        input.dispatchEvent(new Event('input', { bubbles: true }));
                    },
                });
            };
            const renderNestedImage = (value, path, editor) => {
                const imageBox = document.createElement('div');
                imageBox.className = 'nested-image-field image-box';

                const resultName = `nested-image-${nestedImageCounter++}`;
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = resultName;
                input.value = value || '';
                input.className = 'image-data';
                input.dataset.nestedValue = '';
                input.dataset.nestedValueType = 'image';
                input.dataset.nestedPath = JSON.stringify(path);
                imageBox.appendChild(input);

                const defaultImage = editor.dataset.defaultImage;
                const previewUrl = value
                    ? (getNestedValueIfPresent(nestedJsonPreviews.get(editor), path) || defaultImage)
                    : defaultImage;
                const previewWrapper = document.createElement('div');
                previewWrapper.className = 'preview-image-wrapper mb-2';
                previewWrapper.style.width = '8rem';
                const previewInner = document.createElement('div');
                previewInner.className = 'preview-image-inner';
                const previewLink = document.createElement('a');
                previewLink.href = '#';
                previewLink.className = 'image-box-actions';
                previewLink.dataset.bbToggle = 'image-picker-choose';
                previewLink.dataset.target = 'popup';
                previewLink.dataset.result = resultName;
                previewLink.dataset.action = 'select-image';
                previewLink.dataset.allowThumb = 'true';
                const previewImage = document.createElement('img');
                previewImage.className = value ? 'preview-image' : 'preview-image default-image';
                previewImage.dataset.default = defaultImage;
                previewImage.src = previewUrl;
                previewImage.alt = previewImageLabel;
                previewLink.appendChild(previewImage);
                const backdrop = document.createElement('span');
                backdrop.className = 'image-picker-backdrop';
                previewLink.appendChild(backdrop);
                previewInner.appendChild(previewLink);

                const removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.className = value ? 'btn btn-sm btn-icon image-picker-remove-button' : 'btn btn-sm btn-icon image-picker-remove-button d-none';
                removeButton.dataset.nestedImageRemove = '';
                removeButton.title = removeImageLabel;
                removeButton.setAttribute('aria-label', removeImageLabel);
                const removeIcon = document.createElement('i');
                removeIcon.className = 'ti ti-x';
                removeButton.appendChild(removeIcon);
                previewInner.appendChild(removeButton);

                previewWrapper.appendChild(previewInner);
                imageBox.appendChild(previewWrapper);

                const chooseLink = document.createElement('a');
                chooseLink.href = '#';
                chooseLink.dataset.bbToggle = 'image-picker-choose';
                chooseLink.dataset.target = 'popup';
                chooseLink.dataset.result = resultName;
                chooseLink.dataset.action = 'select-image';
                chooseLink.dataset.allowThumb = 'true';
                chooseLink.textContent = chooseImageLabel;
                imageBox.appendChild(chooseLink);

                initializeNestedImagePicker(previewLink);
                initializeNestedImagePicker(chooseLink);
                return imageBox;
            };
            const renderNestedNode = (value, path, fieldKey, editor) => {
                const node = document.createElement('div');

                if (Array.isArray(value)) {
                    value.forEach((item, index) => {
                        const row = document.createElement('div');
                        row.className = 'card mb-2';

                        const heading = document.createElement('div');
                        heading.className = 'card-header py-2 d-flex justify-content-between align-items-center';
                        const itemLabel = document.createElement('span');
                        itemLabel.className = 'badge bg-secondary';
                        itemLabel.textContent = `#${index + 1}`;
                        heading.appendChild(itemLabel);
                        heading.appendChild(createNestedActionButton(removeItemLabel, 'remove-array-item', path, index));

                        const body = document.createElement('div');
                        body.className = 'card-body p-3';
                        body.appendChild(renderNestedNode(item, [...path, index], fieldKey, editor));
                        row.appendChild(heading);
                        row.appendChild(body);
                        node.appendChild(row);
                    });

                    node.appendChild(createNestedActionButton(addItemLabel, 'add-array-item', path));
                    return node;
                }

                if (value && typeof value === 'object') {
                    Object.keys(value).forEach((key) => {
                        const field = document.createElement('div');
                        field.className = 'border-start border-2 ps-3 mb-3';

                        const heading = document.createElement('div');
                        heading.className = 'd-flex justify-content-between align-items-center mb-2';
                        const fieldLabel = document.createElement('code');
                        fieldLabel.className = 'fw-semibold text-body';
                        fieldLabel.textContent = key;
                        heading.appendChild(fieldLabel);
                        heading.appendChild(createNestedActionButton(removeFieldLabel, 'remove-object-field', [...path, key]));

                        field.appendChild(heading);
                        field.appendChild(renderNestedNode(value[key], [...path, key], key, editor));
                        node.appendChild(field);
                    });

                    node.appendChild(createNestedActionButton(addFieldLabel, 'add-object-field', path));
                    return node;
                }

                if (isImageField(fieldKey)) {
                    return renderNestedImage(value, path, editor);
                }

                const input = document.createElement('input');
                input.className = 'form-control form-control-sm';
                input.dataset.nestedValue = '';
                input.dataset.nestedPath = JSON.stringify(path);

                if (typeof value === 'boolean') {
                    input.type = 'checkbox';
                    input.className = 'form-check-input';
                    input.checked = value;
                    input.dataset.nestedValueType = 'boolean';
                } else if (typeof value === 'number') {
                    input.type = 'number';
                    input.step = 'any';
                    input.value = String(value);
                    input.dataset.nestedValueType = 'number';
                } else if (value === null) {
                    input.type = 'text';
                    input.value = '';
                    input.dataset.nestedValueType = 'null';
                } else {
                    input.type = 'text';
                    input.value = value;
                    input.dataset.nestedValueType = 'string';
                }

                node.appendChild(input);
                return node;
            };
            const renderNestedEditor = (editor, value, template, preview, previewTemplate) => {
                nestedJsonValues.set(editor, value);
                if (template !== undefined) {
                    nestedJsonTemplates.set(editor, template);
                }
                if (preview !== undefined) {
                    nestedJsonPreviews.set(editor, preview);
                }
                if (previewTemplate !== undefined) {
                    nestedJsonPreviewTemplates.set(editor, previewTemplate);
                }
                editor.innerHTML = '';
                editor.appendChild(renderNestedNode(value, [], null, editor));
            };
            const initializeNestedEditor = (editor) => {
                const value = JSON.parse(editor.dataset.initialJson);
                const preview = JSON.parse(editor.dataset.initialPreviewJson);
                renderNestedEditor(
                    editor,
                    value,
                    JSON.parse(JSON.stringify(value)),
                    preview,
                    JSON.parse(JSON.stringify(preview))
                );
            };

            visualTab.querySelectorAll('[data-subfield-type="nested-json"]').forEach(initializeNestedEditor);

            const syncNestedValue = (event) => {
                const input = event.target.closest('[data-nested-value]');
                if (!input) {
                    return;
                }

                const editor = input.closest('[data-subfield-type="nested-json"]');
                const value = nestedJsonValues.get(editor);
                const path = JSON.parse(input.dataset.nestedPath);
                let nextValue = input.value;

                if (input.dataset.nestedValueType === 'boolean') {
                    nextValue = input.checked;
                } else if (input.dataset.nestedValueType === 'number') {
                    nextValue = input.value === '' ? null : Number(input.value);
                } else if (input.dataset.nestedValueType === 'null') {
                    nextValue = input.value === '' ? null : input.value;
                }

                setNestedValue(value, path, nextValue);
                if (input.dataset.nestedValueType === 'image') {
                    const previews = nestedJsonPreviews.get(editor);
                    setNestedValue(previews, path, input.value ? input.dataset.nestedPreviewSrc : '');
                }
            };

            const syncVisualToJson = () => {
                let content = {};
                try {
                    const parsed = JSON.parse(contentField.value);
                    if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
                        content = parsed;
                    }
                } catch {
                    content = {};
                }

                // 1. Process scalars (text, textarea, image, video)
                visualTab.querySelectorAll('[data-visual-field]').forEach((wrapper) => {
                    const key = wrapper.dataset.fieldKey;
                    const type = wrapper.dataset.fieldType;

                    if (type === 'image') {
                        const imgVal = wrapper.querySelector('.image-data')?.value;
                        if (imgVal !== undefined) {
                            content[key] = imgVal;
                        }
                    } else if (type === 'video') {
                        const videoUrlInput = wrapper.querySelector('[data-visual-video-url]');
                        const videoMediaInput = wrapper.querySelector('.image-data, .attachment-url');
                        const val = videoUrlInput?.value || videoMediaInput?.value || '';
                        content[key] = val;
                    } else {
                        let val = wrapper.value;
                        if (val !== undefined && val !== '' && !isNaN(val) && (key.endsWith('_id') || key === 'category_id')) {
                            val = Number.isInteger(Number(val)) ? parseInt(val, 10) : Number(val);
                        }
                        content[key] = val;
                    }
                });

                // 2. Process string arrays (values, features...)
                visualTab.querySelectorAll('[data-visual-string-array]').forEach((container) => {
                    const key = container.dataset.fieldKey;
                    const items = [...container.querySelectorAll('[data-string-item-input]')]
                        .map((input) => input.value)
                        .filter((val) => val.trim() !== '');
                    content[key] = items;
                });

                // 3. Process object arrays (items, slides, faqs, steps...)
                visualTab.querySelectorAll('[data-visual-object-array]').forEach((container) => {
                    const key = container.dataset.fieldKey;
                    const rows = [];

                    container.querySelectorAll('[data-object-row]').forEach((row) => {
                        const rowData = {};
                        row.querySelectorAll('[data-object-subfield]').forEach((subField) => {
                            const subKey = subField.dataset.subfieldKey;
                            const subType = subField.dataset.subfieldType;

                            if (subType === 'image') {
                                rowData[subKey] = subField.querySelector('.image-data')?.value || '';
                            } else if (subType === 'nested-json') {
                                rowData[subKey] = nestedJsonValues.get(subField);
                            } else {
                                let val = subField.value;
                                if (val !== undefined && val !== '' && !isNaN(val) && (subKey.endsWith('_id') || subKey === 'category_id')) {
                                    val = Number.isInteger(Number(val)) ? parseInt(val, 10) : Number(val);
                                }
                                rowData[subKey] = val;
                            }
                        });
                        rows.push(rowData);
                    });

                    content[key] = container.dataset.objectShape === 'object' ? (rows[0] || {}) : rows;
                });

                contentField.value = JSON.stringify(content, null, 2);
            };

            // Input and change events
            visualTab.addEventListener('input', (event) => {
                syncNestedValue(event);
                syncVisualToJson();
            });
            visualTab.addEventListener('change', (event) => {
                syncNestedValue(event);
                syncVisualToJson();
            });

            visualTab.addEventListener('click', (event) => {
                const imageRemoveButton = event.target.closest('[data-nested-image-remove]');
                if (imageRemoveButton) {
                    event.preventDefault();
                    const imageBox = imageRemoveButton.closest('.nested-image-field');
                    const editor = imageBox.closest('[data-subfield-type="nested-json"]');
                    const input = imageBox.querySelector('.image-data');
                    const preview = imageBox.querySelector('.preview-image');

                    input.value = '';
                    input.dataset.nestedPreviewSrc = '';
                    preview.src = editor.dataset.defaultImage;
                    preview.classList.add('default-image');
                    imageRemoveButton.classList.add('d-none');
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    return;
                }

                const button = event.target.closest('[data-nested-action]');
                if (!button) {
                    return;
                }

                const editor = button.closest('[data-subfield-type="nested-json"]');
                const value = nestedJsonValues.get(editor);
                const previews = nestedJsonPreviews.get(editor);
                const path = JSON.parse(button.dataset.nestedPath);
                const target = getNestedValue(value, path);
                const previewTarget = getNestedValueIfPresent(previews, path);

                if (button.dataset.nestedAction === 'add-array-item') {
                    const templateArray = getNestedValueIfPresent(nestedJsonTemplates.get(editor), path);
                    const itemTemplate = target.length ? target[0] : (Array.isArray(templateArray) ? templateArray[0] : '');
                    target.push(createEmptyValue(itemTemplate));
                    const templatePreviewArray = getNestedValueIfPresent(nestedJsonPreviewTemplates.get(editor), path);
                    const previewItemTemplate = Array.isArray(previewTarget) && previewTarget.length
                        ? previewTarget[0]
                        : (Array.isArray(templatePreviewArray) ? templatePreviewArray[0] : '');
                    if (Array.isArray(previewTarget)) {
                        previewTarget.push(createEmptyValue(previewItemTemplate));
                    }
                } else if (button.dataset.nestedAction === 'remove-array-item') {
                    const index = Number(button.dataset.nestedIndex);
                    target.splice(index, 1);
                    if (Array.isArray(previewTarget)) {
                        previewTarget.splice(index, 1);
                    }
                } else if (button.dataset.nestedAction === 'add-object-field') {
                    let key = 'new_field';
                    let suffix = 1;
                    while (Object.prototype.hasOwnProperty.call(target, key)) {
                        key = `new_field_${suffix++}`;
                    }
                    setNestedProperty(target, key, '');
                    if (previewTarget && typeof previewTarget === 'object') {
                        setNestedProperty(previewTarget, key, '');
                    }
                } else if (button.dataset.nestedAction === 'remove-object-field') {
                    const parent = getNestedValue(value, path.slice(0, -1));
                    const previewParent = getNestedValueIfPresent(previews, path.slice(0, -1));
                    delete parent[path[path.length - 1]];
                    if (previewParent && typeof previewParent === 'object') {
                        delete previewParent[path[path.length - 1]];
                    }
                }

                renderNestedEditor(
                    editor,
                    value,
                    nestedJsonTemplates.get(editor),
                    previews,
                    nestedJsonPreviewTemplates.get(editor)
                );
                syncVisualToJson();
            });

            // Add string item button
            visualTab.querySelectorAll('[data-add-string-item]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const container = btn.closest('[data-visual-string-array]');
                    const listContainer = container.querySelector('[data-string-items-container]');
                    const emptyText = listContainer.querySelector('.empty-text');
                    if (emptyText) emptyText.remove();

                    const count = listContainer.querySelectorAll('[data-string-item-row]').length + 1;
                    const row = document.createElement('div');
                    row.className = 'input-group';
                    row.setAttribute('data-string-item-row', '');
                    row.innerHTML = `
                        <span class="input-group-text text-muted small" style="background-color: var(--bb-card-bg, #182433); border-color: var(--bb-card-border-color, rgba(255, 255, 255, 0.12));">#${count}</span>
                        <input class="form-control" type="text" data-string-item-input value="">
                        <button class="btn btn-outline-danger" type="button" data-remove-string-item title="${@json(trans('plugins/real-estate::real-estate.frontend_pages.remove_item'))}">
                            <i class="ti ti-trash"></i>
                        </button>
                    `;
                    listContainer.appendChild(row);
                    row.querySelector('input').focus();
                    syncVisualToJson();
                });
            });

            // Delegate remove string item button
            visualTab.addEventListener('click', (e) => {
                const removeBtn = e.target.closest('[data-remove-string-item]');
                if (removeBtn) {
                    const row = removeBtn.closest('[data-string-item-row]');
                    row?.remove();
                    syncVisualToJson();
                }
            });

            // Add object row button
            visualTab.querySelectorAll('[data-add-object-row]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const container = btn.closest('[data-visual-object-array]');
                    const rowsContainer = container.querySelector('[data-object-rows-container]');
                    const existingRow = rowsContainer.querySelector('[data-object-row]');

                    if (existingRow) {
                        const newRow = existingRow.cloneNode(true);
                        const count = rowsContainer.querySelectorAll('[data-object-row]').length + 1;
                        const badge = newRow.querySelector('.badge');
                        if (badge) badge.textContent = `${@json(trans('plugins/real-estate::real-estate.frontend_pages.item_number', ['number' => '']))} ${count}`;

                        newRow.querySelectorAll('input, textarea, select').forEach((field) => {
                            if (!field.closest('[data-subfield-type="nested-json"]')) {
                                if (field.type === 'checkbox') {
                                    field.checked = false;
                                } else {
                                    field.value = '';
                                }
                            }
                        });

                        newRow.querySelectorAll('[data-subfield-type="nested-json"]').forEach((editor) => {
                            const template = JSON.parse(editor.dataset.initialJson);
                            const previewTemplate = JSON.parse(editor.dataset.initialPreviewJson);
                            const emptyValue = Array.isArray(template) ? [] : {};
                            const emptyPreview = Array.isArray(previewTemplate) ? [] : {};
                            renderNestedEditor(
                                editor,
                                emptyValue,
                                template,
                                emptyPreview,
                                previewTemplate
                            );
                        });

                        newRow.querySelectorAll('.preview-image').forEach((img) => {
                            img.src = img.dataset.defaultImage || '/vendor/core/core/base/images/placeholder.png';
                        });

                        rowsContainer.appendChild(newRow);
                        syncVisualToJson();
                    }
                });
            });

            // Delegate remove object row button
            visualTab.addEventListener('click', (e) => {
                const removeBtn = e.target.closest('[data-remove-object-row]');
                if (removeBtn) {
                    const row = removeBtn.closest('[data-object-row]');
                    row?.remove();
                    syncVisualToJson();
                }
            });

            // Submit handler
            form.addEventListener('submit', (event) => {
                const activeTab = form.querySelector('.nav-link.active');
                const isVisual = activeTab && activeTab.getAttribute('data-bs-target')?.includes('visual-tab');

                if (isVisual) {
                    syncVisualToJson();
                }

                let content;
                try {
                    content = JSON.parse(contentField.value);
                } catch {
                    event.preventDefault();
                    window.alert(@json(trans('plugins/real-estate::real-estate.frontend_pages.content_must_be_object')));
                    contentField.focus();
                    return;
                }

                if (!content || typeof content !== 'object' || Array.isArray(content)) {
                    event.preventDefault();
                    window.alert(@json(trans('plugins/real-estate::real-estate.frontend_pages.content_must_be_object')));
                    contentField.focus();
                }
            });
        });
    </script>

    <script>
        // Broken or missing image previews in this editor fall back to a
        // neutral placeholder instead of showing a broken-image icon.
        document.addEventListener('error', function (event) {
            var target = event.target;
            if (target && target.tagName === 'IMG' && !target.dataset.weImgFallback) {
                target.dataset.weImgFallback = '1';
                target.src = 'data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='480' height='360'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='%233a3a3a'/><stop offset='1' stop-color='%23171717'/></linearGradient></defs><rect width='480' height='360' fill='url(%23g)'/><g fill='none' stroke='%23c9a86a' stroke-width='6'><rect x='176' y='118' width='128' height='96' rx='10'/><circle cx='214' cy='148' r='10' fill='%23c9a86a' stroke='none'/><path d='M184 206 L232 160 L262 188 L286 166 L296 176 L296 206 Z' fill='%23c9a86a' stroke='none'/></g><text x='240' y='262' font-family='Arial, sans-serif' font-size='19' fill='%23e8e2d4' text-anchor='middle'>Chưa có hình ảnh</text></svg>';
            }
        }, true);
    </script>
    <script>
        // Section tabs for this editor: plain show/hide switching, kept
        // independent from the theme's tab plugin (the panes are nested
        // inside another tab container, which that plugin does not handle).
        document.querySelectorAll('.we-tab-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.we-tab-btn').forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                document.querySelectorAll('.we-section-pane').forEach(function (pane) { pane.style.display = 'none'; });
                var target = document.getElementById(btn.getAttribute('data-we-target'));
                if (target) {
                    target.style.display = 'block';
                }
            });
        });
    </script>
    <script>
        // Barem editor (pricing page): add/remove list rows.
        document.querySelectorAll('[data-barem-add]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var list = document.querySelector('[data-barem-list="' + btn.getAttribute('data-barem-add') + '"]');
                if (!list) {
                    return;
                }
                var template = list.querySelector('[data-barem-template]');
                if (!template) {
                    return;
                }
                var index = 1000 + list.querySelectorAll('[data-barem-row]').length + Math.floor(Math.random() * 500);
                var wrapper = document.createElement('div');
                wrapper.innerHTML = template.innerHTML.replaceAll('__INDEX__', String(index)).trim();
                list.insertBefore(wrapper.firstElementChild, template);
            });
        });
        document.addEventListener('click', function (event) {
            var btn = event.target.closest('[data-barem-remove]');
            if (btn) {
                var row = btn.closest('[data-barem-row]');
                if (row) {
                    row.remove();
                }
            }
        });
    </script>
@endpush
