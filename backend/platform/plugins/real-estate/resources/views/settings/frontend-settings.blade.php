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
    @endphp

    <x-core-setting::section
        :title="$formOptions['section_title'] ?? ''"
        :description="$formOptions['section_description'] ?? ''"
    >
        <x-core::tab class="card-header-tabs mb-4">
            <x-core::tab.item id="tab-contact" :label="trans('plugins/real-estate::real-estate.tabs.contact')" icon="ti ti-phone-call" :is-active="true" />
            <x-core::tab.item id="tab-social" :label="trans('plugins/real-estate::real-estate.tabs.social')" icon="ti ti-share" />
            <x-core::tab.item id="tab-brand" :label="trans('plugins/real-estate::real-estate.tabs.brand')" icon="ti ti-palette" />
            <x-core::tab.item id="tab-footer" :label="trans('plugins/real-estate::real-estate.tabs.footer')" icon="ti ti-layout-bottombar" />
            <x-core::tab.item id="tab-home" :label="trans('plugins/real-estate::real-estate.tabs.home')" icon="ti ti-home" />
            <x-core::tab.item id="tab-about" label="Trang Giới Thiệu & Hình Ảnh" icon="ti ti-photo" />
        </x-core::tab>

        <x-core::tab.content>
            {{-- TAB 1: Thông tin liên hệ --}}
            <x-core::tab.pane id="tab-contact" :is-active="true">
                {!! $form->getField('weconstruction_hotline')->render() !!}
                {!! $form->getField('weconstruction_phone_secondary')->render() !!}
                {!! $form->getField('weconstruction_contact_email')->render() !!}
                {!! $form->getField('weconstruction_email_support')->render() !!}
                {!! $form->getField('weconstruction_address')->render() !!}
                {!! $form->getField('weconstruction_working_hours')->render() !!}
                {!! $form->getField('weconstruction_map_iframe')->render() !!}
            </x-core::tab.pane>

            {{-- TAB 2: Mạng xã hội --}}
            <x-core::tab.pane id="tab-social">
                {!! $form->getField('weconstruction_social_zalo')->render() !!}
                {!! $form->getField('weconstruction_social_facebook')->render() !!}
                {!! $form->getField('weconstruction_social_tiktok')->render() !!}
                {!! $form->getField('weconstruction_social_youtube')->render() !!}
            </x-core::tab.pane>

            {{-- TAB 3: Thương hiệu & Header --}}
            <x-core::tab.pane id="tab-brand">
                {!! $form->getField('weconstruction_logo')->render() !!}
                {!! $form->getField('weconstruction_logo_dark')->render() !!}
                {!! $form->getField('weconstruction_favicon')->render() !!}
                {!! $form->getField('weconstruction_header_cta_text')->render() !!}
                {!! $form->getField('weconstruction_header_cta_link')->render() !!}
            </x-core::tab.pane>

            {{-- TAB 4: Chân trang (Footer) --}}
            <x-core::tab.pane id="tab-footer">
                {!! $form->getField('weconstruction_footer_company_name')->render() !!}
                {!! $form->getField('weconstruction_footer_tax_id')->render() !!}
                {!! $form->getField('weconstruction_footer_about_text')->render() !!}
                {!! $form->getField('weconstruction_footer_copyright')->render() !!}
            </x-core::tab.pane>

            {{-- TAB 5: Trang chủ & Chỉ số nổi bật (Input thay thế JSON) --}}
            <x-core::tab.pane id="tab-home">
                {!! $form->getField('weconstruction_hero_title')->render() !!}
                {!! $form->getField('weconstruction_hero_subtitle')->render() !!}
                {!! $form->getField('weconstruction_hero_banner_image')->render() !!}
                {!! $form->getField('weconstruction_hero_video_url')->render() !!}
                {!! $form->getField('weconstruction_trust_intro_image')->render() !!}

                <div class="mb-3">
                    <label class="form-label fw-bold">{{ trans('plugins/real-estate::real-estate.metrics.title') }}</label>
                    <p class="text-muted small">{{ trans('plugins/real-estate::real-estate.metrics.description') }}</p>

                    <input type="hidden" name="weconstruction_metrics_json" id="weconstruction_metrics_json" value="{{ json_encode($metrics, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">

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
                                            name="metrics[{{ $index }}][value]"
                                            value="{{ $item['value'] ?? '' }}"
                                            placeholder="{{ trans('plugins/real-estate::real-estate.metrics.placeholder_value') }}"
                                        >
                                    </div>
                                    <div class="col-10 col-md-7">
                                        <input
                                            type="text"
                                            class="form-control metric-input-label"
                                            name="metrics[{{ $index }}][label]"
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
            </x-core::tab.pane>

            {{-- TAB 6: Trang Giới Thiệu & Hình Ảnh Khác --}}
            <x-core::tab.pane id="tab-about">
                <div class="row">
                    <div class="col-md-6">
                        {!! $form->getField('weconstruction_about_overview_image')->render() !!}
                    </div>
                    <div class="col-md-6">
                        {!! $form->getField('weconstruction_about_portfolio_image')->render() !!}
                    </div>
                    <div class="col-md-6">
                        {!! $form->getField('weconstruction_about_vision_image')->render() !!}
                    </div>
                    <div class="col-md-6">
                        {!! $form->getField('weconstruction_about_mission_image')->render() !!}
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
            const container = document.getElementById('metrics-rows');
            const hiddenInput = document.getElementById('weconstruction_metrics_json');
            const addBtn = document.getElementById('add-metric-row-btn');

            function syncMetrics() {
                if (!container || !hiddenInput) return;
                const rows = container.querySelectorAll('.metric-row');
                const data = [];

                rows.forEach((row, idx) => {
                    const valInput = row.querySelector('.metric-input-value');
                    const lblInput = row.querySelector('.metric-input-label');
                    if (valInput) valInput.setAttribute('name', `metrics[${idx}][value]`);
                    if (lblInput) lblInput.setAttribute('name', `metrics[${idx}][label]`);

                    const value = valInput ? valInput.value.trim() : '';
                    const label = lblInput ? lblInput.value.trim() : '';
                    if (value !== '' || label !== '') {
                        data.push({ value, label });
                    }
                });

                hiddenInput.value = JSON.stringify(data);
            }

            if (container) {
                container.addEventListener('input', function (e) {
                    if (e.target.classList.contains('metric-input-value') || e.target.classList.contains('metric-input-label')) {
                        syncMetrics();
                    }
                });

                container.addEventListener('click', function (e) {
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

            if (addBtn && container) {
                addBtn.addEventListener('click', function () {
                    const nextIndex = container.querySelectorAll('.metric-row').length;
                    const newRow = document.createElement('div');
                    newRow.className = 'metric-row row g-2 mb-2 align-items-center';
                    newRow.setAttribute('data-index', nextIndex);
                    newRow.innerHTML = `
                        <div class="col-12 col-md-4">
                            <input
                                type="text"
                                class="form-control metric-input-value"
                                name="metrics[${nextIndex}][value]"
                                placeholder="Ví dụ: 17+, 99 TỶ, 100%"
                            >
                        </div>
                        <div class="col-10 col-md-7">
                            <input
                                type="text"
                                class="form-control metric-input-label"
                                name="metrics[${nextIndex}][label]"
                                placeholder="Ví dụ: NĂM KINH NGHIỆM (TỪ 2007)"
                            >
                        </div>
                        <div class="col-2 col-md-1 text-center">
                            <button
                                type="button"
                                class="btn btn-outline-danger btn-icon btn-sm remove-metric-btn"
                                title="Xóa chỉ số này"
                            >
                                <svg class="icon icon-left svg-icon-ti-ti-trash" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 7l16 0" /><path d="M10 11l0 6" /><path d="M14 11l0 6" /><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" /><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3" /></svg>
                            </button>
                        </div>
                    `;
                    container.appendChild(newRow);
                    const firstInput = newRow.querySelector('.metric-input-value');
                    if (firstInput) firstInput.focus();
                    syncMetrics();
                });
            }

            const form = hiddenInput ? hiddenInput.closest('form') : null;
            if (form) {
                form.addEventListener('submit', function () {
                    syncMetrics();
                });
            }
        });
    </script>
@endpush
