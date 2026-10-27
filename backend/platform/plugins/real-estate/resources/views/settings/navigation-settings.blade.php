@extends($layout ?? BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    @if ($showStart)
        {!! Form::open(Arr::except($formOptions, ['template'])) !!}
    @endif

    @php
        $rawHeaderNav = setting('weconstruction_header_nav_json');
        $headerNav = is_string($rawHeaderNav) ? json_decode($rawHeaderNav, true) : $rawHeaderNav;
        if (!is_array($headerNav) || empty($headerNav)) {
            $headerNav = [
                ['label' => 'Giới thiệu', 'pageHref' => '/gioi-thieu'],
                ['label' => 'Dịch vụ', 'pageHref' => '/dich-vu'],
                ['label' => 'Dự án', 'pageHref' => '/du-an'],
                ['label' => 'Sản phẩm', 'pageHref' => '/danh-muc-san-pham'],
                ['label' => 'Báo giá', 'pageHref' => '/bao-gia'],
                ['label' => 'Bài viết', 'pageHref' => '/tin-tuc'],
                ['label' => 'Liên hệ', 'pageHref' => '/lien-he'],
            ];
        }

        $rawExplore = setting('weconstruction_footer_explore_links_json');
        $exploreLinks = is_string($rawExplore) ? json_decode($rawExplore, true) : $rawExplore;
        if (!is_array($exploreLinks) || empty($exploreLinks)) {
            $exploreLinks = [
                ['label' => 'Giới thiệu', 'url' => '/gioi-thieu'],
                ['label' => 'Dịch vụ', 'url' => '/dich-vu'],
                ['label' => 'Dự án', 'url' => '/du-an'],
                ['label' => 'Sản phẩm', 'url' => '/danh-muc-san-pham'],
                ['label' => 'Bài viết', 'url' => '/tin-tuc'],
                ['label' => 'Liên hệ', 'url' => '/lien-he'],
            ];
        }

        $rawServices = setting('weconstruction_footer_services_links_json');
        $servicesLinks = is_string($rawServices) ? json_decode($rawServices, true) : $rawServices;
        if (!is_array($servicesLinks) || empty($servicesLinks)) {
            $servicesLinks = [
                ['label' => 'Báo giá', 'url' => '/bao-gia'],
                ['label' => 'Quy trình', 'url' => '/process'],
                ['label' => 'Nhận tư vấn', 'url' => '/lien-he#consultation-form'],
            ];
        }
    @endphp

    <x-core-setting::section
        :title="$formOptions['section_title'] ?? ''"
        :description="$formOptions['section_description'] ?? ''"
    >
        <x-core::tab class="card-header-tabs mb-4">
            <x-core::tab.item id="tab-nav-header" :label="trans('plugins/real-estate::real-estate.tabs.navigation_header')" icon="ti ti-layout-navbar" :is-active="true" />
            <x-core::tab.item id="tab-nav-explore" :label="trans('plugins/real-estate::real-estate.tabs.navigation_explore')" icon="ti ti-compass" />
            <x-core::tab.item id="tab-nav-services" :label="trans('plugins/real-estate::real-estate.tabs.navigation_services')" icon="ti ti-tools" />
        </x-core::tab>

        {{-- Hidden fields for storage sync --}}
        <input type="hidden" name="weconstruction_header_nav_json" id="weconstruction_header_nav_json" value="{{ json_encode($headerNav, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
        <input type="hidden" name="weconstruction_footer_explore_links_json" id="weconstruction_footer_explore_links_json" value="{{ json_encode($exploreLinks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
        <input type="hidden" name="weconstruction_footer_services_links_json" id="weconstruction_footer_services_links_json" value="{{ json_encode($servicesLinks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">

        <x-core::tab.content>
            {{-- TAB 1: Menu Header --}}
            <x-core::tab.pane id="tab-nav-header" :is-active="true">
                <div class="mb-3">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.navigation_editor.header_title') }}</label>
                    <p class="text-muted small">{{ trans('plugins/real-estate::real-estate.navigation_editor.header_desc') }}</p>

                    <div class="border rounded p-3 mb-2 bg-body-tertiary">
                        <div class="row g-2 mb-2 text-muted small fw-semibold d-none d-md-flex px-1">
                            <div class="col-5">{{ trans('plugins/real-estate::real-estate.navigation_editor.label') }}</div>
                            <div class="col-6">{{ trans('plugins/real-estate::real-estate.navigation_editor.url') }}</div>
                            <div class="col-1 text-center">{{ trans('plugins/real-estate::real-estate.navigation_editor.delete_item') }}</div>
                        </div>

                        <div id="header-nav-rows">
                            @foreach ($headerNav as $index => $item)
                                <div class="header-nav-row row g-2 mb-2 align-items-center" data-index="{{ $index }}">
                                    <div class="col-12 col-md-5">
                                        <input
                                            type="text"
                                            class="form-control nav-input-label"
                                            value="{{ $item['label'] ?? '' }}"
                                            placeholder="{{ trans('plugins/real-estate::real-estate.navigation_editor.placeholder_header_label') }}"
                                        >
                                    </div>
                                    <div class="col-10 col-md-6">
                                        <input
                                            type="text"
                                            class="form-control nav-input-url"
                                            value="{{ $item['pageHref'] ?? $item['url'] ?? '' }}"
                                            placeholder="{{ trans('plugins/real-estate::real-estate.navigation_editor.placeholder_header_url') }}"
                                        >
                                    </div>
                                    <div class="col-2 col-md-1 text-center">
                                        <button type="button" class="btn btn-outline-danger btn-icon btn-sm remove-nav-row-btn" title="{{ trans('plugins/real-estate::real-estate.navigation_editor.delete_item') }}">
                                            <x-core::icon name="ti ti-trash" />
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-3">
                            <button type="button" id="add-header-nav-btn" class="btn btn-outline-primary btn-sm">
                                <x-core::icon name="ti ti-plus" class="me-1" /> {{ trans('plugins/real-estate::real-estate.navigation_editor.add_item') }}
                            </button>
                        </div>
                    </div>
                </div>
            </x-core::tab.pane>

            {{-- TAB 2: Footer Explore Links --}}
            <x-core::tab.pane id="tab-nav-explore">
                <div class="mb-3">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.navigation_editor.explore_title') }}</label>
                    <p class="text-muted small">{{ trans('plugins/real-estate::real-estate.navigation_editor.explore_desc') }}</p>

                    <div class="border rounded p-3 mb-2 bg-body-tertiary">
                        <div class="row g-2 mb-2 text-muted small fw-semibold d-none d-md-flex px-1">
                            <div class="col-5">{{ trans('plugins/real-estate::real-estate.navigation_editor.label') }}</div>
                            <div class="col-6">{{ trans('plugins/real-estate::real-estate.navigation_editor.url') }}</div>
                            <div class="col-1 text-center">{{ trans('plugins/real-estate::real-estate.navigation_editor.delete_item') }}</div>
                        </div>

                        <div id="explore-nav-rows">
                            @foreach ($exploreLinks as $index => $item)
                                <div class="explore-nav-row row g-2 mb-2 align-items-center" data-index="{{ $index }}">
                                    <div class="col-12 col-md-5">
                                        <input
                                            type="text"
                                            class="form-control nav-input-label"
                                            value="{{ $item['label'] ?? '' }}"
                                            placeholder="{{ trans('plugins/real-estate::real-estate.navigation_editor.placeholder_link_label') }}"
                                        >
                                    </div>
                                    <div class="col-10 col-md-6">
                                        <input
                                            type="text"
                                            class="form-control nav-input-url"
                                            value="{{ $item['url'] ?? '' }}"
                                            placeholder="{{ trans('plugins/real-estate::real-estate.navigation_editor.placeholder_link_url') }}"
                                        >
                                    </div>
                                    <div class="col-2 col-md-1 text-center">
                                        <button type="button" class="btn btn-outline-danger btn-icon btn-sm remove-nav-row-btn" title="{{ trans('plugins/real-estate::real-estate.navigation_editor.delete_item') }}">
                                            <x-core::icon name="ti ti-trash" />
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-3">
                            <button type="button" id="add-explore-nav-btn" class="btn btn-outline-primary btn-sm">
                                <x-core::icon name="ti ti-plus" class="me-1" /> {{ trans('plugins/real-estate::real-estate.navigation_editor.add_item') }}
                            </button>
                        </div>
                    </div>
                </div>
            </x-core::tab.pane>

            {{-- TAB 3: Footer Services Links --}}
            <x-core::tab.pane id="tab-nav-services">
                <div class="mb-3">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.navigation_editor.services_title') }}</label>
                    <p class="text-muted small">{{ trans('plugins/real-estate::real-estate.navigation_editor.services_desc') }}</p>

                    <div class="border rounded p-3 mb-2 bg-body-tertiary">
                        <div class="row g-2 mb-2 text-muted small fw-semibold d-none d-md-flex px-1">
                            <div class="col-5">{{ trans('plugins/real-estate::real-estate.navigation_editor.label') }}</div>
                            <div class="col-6">{{ trans('plugins/real-estate::real-estate.navigation_editor.url') }}</div>
                            <div class="col-1 text-center">{{ trans('plugins/real-estate::real-estate.navigation_editor.delete_item') }}</div>
                        </div>

                        <div id="services-nav-rows">
                            @foreach ($servicesLinks as $index => $item)
                                <div class="services-nav-row row g-2 mb-2 align-items-center" data-index="{{ $index }}">
                                    <div class="col-12 col-md-5">
                                        <input
                                            type="text"
                                            class="form-control nav-input-label"
                                            value="{{ $item['label'] ?? '' }}"
                                            placeholder="{{ trans('plugins/real-estate::real-estate.navigation_editor.placeholder_link_label') }}"
                                        >
                                    </div>
                                    <div class="col-10 col-md-6">
                                        <input
                                            type="text"
                                            class="form-control nav-input-url"
                                            value="{{ $item['url'] ?? '' }}"
                                            placeholder="{{ trans('plugins/real-estate::real-estate.navigation_editor.placeholder_link_url') }}"
                                        >
                                    </div>
                                    <div class="col-2 col-md-1 text-center">
                                        <button type="button" class="btn btn-outline-danger btn-icon btn-sm remove-nav-row-btn" title="{{ trans('plugins/real-estate::real-estate.navigation_editor.delete_item') }}">
                                            <x-core::icon name="ti ti-trash" />
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-3">
                            <button type="button" id="add-services-nav-btn" class="btn btn-outline-primary btn-sm">
                                <x-core::icon name="ti ti-plus" class="me-1" /> {{ trans('plugins/real-estate::real-estate.navigation_editor.add_item') }}
                            </button>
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
@stop

@push('footer')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            function syncRepeater(containerId, hiddenInputId, isHeader) {
                const container = document.getElementById(containerId);
                const hiddenInput = document.getElementById(hiddenInputId);
                if (!container || !hiddenInput) return;

                const rows = container.querySelectorAll('.row.align-items-center');
                const data = [];

                rows.forEach(row => {
                    const labelInput = row.querySelector('.nav-input-label');
                    const urlInput = row.querySelector('.nav-input-url');
                    const label = labelInput ? labelInput.value.trim() : '';
                    const url = urlInput ? urlInput.value.trim() : '';

                    if (label !== '' || url !== '') {
                        if (isHeader) {
                            data.push({ label: label, pageHref: url });
                        } else {
                            data.push({ label: label, url: url });
                        }
                    }
                });

                hiddenInput.value = JSON.stringify(data);
            }

            function setupRepeater(containerId, hiddenInputId, addBtnId, isHeader, defaultPlaceholder) {
                const container = document.getElementById(containerId);
                const addBtn = document.getElementById(addBtnId);

                if (container) {
                    container.addEventListener('input', function (e) {
                        if (e.target.classList.contains('nav-input-label') || e.target.classList.contains('nav-input-url')) {
                            syncRepeater(containerId, hiddenInputId, isHeader);
                        }
                    });

                    container.addEventListener('click', function (e) {
                        const removeBtn = e.target.closest('.remove-nav-row-btn');
                        if (removeBtn) {
                            const row = removeBtn.closest('.row.align-items-center');
                            if (row) {
                                row.remove();
                                syncRepeater(containerId, hiddenInputId, isHeader);
                            }
                        }
                    });
                }

                if (addBtn && container) {
                    addBtn.addEventListener('click', function () {
                        const newRow = document.createElement('div');
                        newRow.className = `${isHeader ? 'header-nav-row' : (containerId.includes('explore') ? 'explore-nav-row' : 'services-nav-row')} row g-2 mb-2 align-items-center`;
                        newRow.innerHTML = `
                            <div class="col-12 col-md-5">
                                <input
                                    type="text"
                                    class="form-control nav-input-label"
                                    placeholder="${defaultPlaceholder.label}"
                                >
                            </div>
                            <div class="col-10 col-md-6">
                                <input
                                    type="text"
                                    class="form-control nav-input-url"
                                    placeholder="${defaultPlaceholder.url}"
                                >
                            </div>
                            <div class="col-2 col-md-1 text-center">
                                <button type="button" class="btn btn-outline-danger btn-icon btn-sm remove-nav-row-btn">
                                    <svg class="icon icon-left svg-icon-ti-ti-trash" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 7l16 0" /><path d="M10 11l0 6" /><path d="M14 11l0 6" /><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" /><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3" /></svg>
                                </button>
                            </div>
                        `;
                        container.appendChild(newRow);
                        const firstInput = newRow.querySelector('.nav-input-label');
                        if (firstInput) firstInput.focus();
                        syncRepeater(containerId, hiddenInputId, isHeader);
                    });
                }
            }

            setupRepeater('header-nav-rows', 'weconstruction_header_nav_json', 'add-header-nav-btn', true, {
                label: '{{ trans('plugins/real-estate::real-estate.navigation_editor.placeholder_header_label') }}',
                url: '{{ trans('plugins/real-estate::real-estate.navigation_editor.placeholder_header_url') }}'
            });
            setupRepeater('explore-nav-rows', 'weconstruction_footer_explore_links_json', 'add-explore-nav-btn', false, {
                label: '{{ trans('plugins/real-estate::real-estate.navigation_editor.placeholder_link_label') }}',
                url: '{{ trans('plugins/real-estate::real-estate.navigation_editor.placeholder_link_url') }}'
            });
            setupRepeater('services-nav-rows', 'weconstruction_footer_services_links_json', 'add-services-nav-btn', false, {
                label: '{{ trans('plugins/real-estate::real-estate.navigation_editor.placeholder_link_label') }}',
                url: '{{ trans('plugins/real-estate::real-estate.navigation_editor.placeholder_link_url') }}'
            });

            const form = document.getElementById('weconstruction_header_nav_json')?.closest('form');
            if (form) {
                form.addEventListener('submit', function () {
                    syncRepeater('header-nav-rows', 'weconstruction_header_nav_json', true);
                    syncRepeater('explore-nav-rows', 'weconstruction_footer_explore_links_json', false);
                    syncRepeater('services-nav-rows', 'weconstruction_footer_services_links_json', false);
                });
            }
        });
    </script>
@endpush
