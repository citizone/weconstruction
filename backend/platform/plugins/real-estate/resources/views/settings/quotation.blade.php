@extends($layout ?? BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    {!! Form::open(['route' => 'real-estate.settings.quotation.update', 'method' => 'PUT', 'id' => 'quotation-form']) !!}

    <input type="hidden" name="weconstruction_quotation_settings" id="weconstruction_quotation_settings" value="{{ json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">

    <x-core-setting::section
        :title="trans('plugins/real-estate::real-estate.quotation_settings')"
        :description="trans('plugins/real-estate::real-estate.quotation_settings_description')"
    >
        <x-core::tab class="card-header-tabs mb-4">
            <x-core::tab.item id="tab-packages" :label="trans('plugins/real-estate::real-estate.quotation.tabs.packages')" icon="ti ti-coin" :is-active="true" />
            <x-core::tab.item id="tab-foundations" :label="trans('plugins/real-estate::real-estate.quotation.tabs.foundations')" icon="ti ti-layers-intersect" />
            <x-core::tab.item id="tab-floors" :label="trans('plugins/real-estate::real-estate.quotation.tabs.floors')" icon="ti ti-building" />
            <x-core::tab.item id="tab-basements" :label="trans('plugins/real-estate::real-estate.quotation.tabs.basements')" icon="ti ti-building-warehouse" />
            <x-core::tab.item id="tab-heights" :label="trans('plugins/real-estate::real-estate.quotation.tabs.heights')" icon="ti ti-ruler-measure" />
            <x-core::tab.item id="tab-roofs" :label="trans('plugins/real-estate::real-estate.quotation.tabs.roofs')" icon="ti ti-home-check" />
            <x-core::tab.item id="tab-yards" :label="trans('plugins/real-estate::real-estate.quotation.tabs.yards')" icon="ti ti-trees" />
            <x-core::tab.item id="tab-quote-items" :label="trans('plugins/real-estate::real-estate.quotation.tabs.quote_items')" icon="ti ti-list-details" />
            <x-core::tab.item id="tab-general" :label="trans('plugins/real-estate::real-estate.quotation.tabs.general')" icon="ti ti-notes" />
            <x-core::tab.item id="tab-simulator" :label="trans('plugins/real-estate::real-estate.quotation.tabs.simulator')" icon="ti ti-calculator" />
        </x-core::tab>

        <x-core::tab.content>
            {{-- TAB 1: GÓI VẬT TƯ & ĐƠN GIÁ --}}
            <x-core::tab.pane id="tab-packages" :is-active="true">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">{{ trans('plugins/real-estate::real-estate.quotation.packages_title') }}</h4>
                        <p class="text-muted small mb-0">{{ trans('plugins/real-estate::real-estate.quotation.packages_desc') }}</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-package">
                        <x-core::icon name="ti ti-plus" class="me-1" /> {{ trans('plugins/real-estate::real-estate.quotation.add_package') }}
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-packages">
                        <thead>
                            <tr>
                                <th style="width: 30%">{{ trans('plugins/real-estate::real-estate.quotation.package_name') }}</th>
                                <th style="width: 25%">{{ trans('plugins/real-estate::real-estate.quotation.package_price') }}</th>
                                <th style="width: 35%">{{ trans('plugins/real-estate::real-estate.quotation.package_desc') }}</th>
                                <th style="width: 10%" class="text-center">{{ trans('core/base::tables.delete') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['packages'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="packages">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="Ví dụ: Sang trọng" required>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="10000" class="form-control item-price" value="{{ $item['price'] ?? 0 }}" placeholder="11000000" required>
                                            <span class="input-group-text">đ/m²</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-desc" value="{{ $item['description'] ?? '' }}" placeholder="Mô tả gói vật tư">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row" title="{{ trans('core/base::tables.delete') }}">
                                            <x-core::icon name="ti ti-trash" />
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-core::tab.pane>

            {{-- TAB 2: LOẠI MÓNG --}}
            <x-core::tab.pane id="tab-foundations">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">{{ trans('plugins/real-estate::real-estate.quotation.foundations_title') }}</h4>
                        <p class="text-muted small mb-0">{{ trans('plugins/real-estate::real-estate.quotation.foundations_desc') }}</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-foundation">
                        <x-core::icon name="ti ti-plus" class="me-1" /> {{ trans('plugins/real-estate::real-estate.quotation.add_foundation') }}
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-foundations">
                        <thead>
                            <tr>
                                <th style="width: 35%">{{ trans('plugins/real-estate::real-estate.quotation.foundation_name') }}</th>
                                <th style="width: 25%">{{ trans('plugins/real-estate::real-estate.quotation.area_percent') }}</th>
                                <th style="width: 30%">{{ trans('plugins/real-estate::real-estate.quotation.note_desc') }}</th>
                                <th style="width: 10%" class="text-center">{{ trans('core/base::tables.delete') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['foundations'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="foundations">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="Ví dụ: Móng băng" required>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="0.1" class="form-control item-percent" value="{{ $item['percent'] ?? 0 }}" placeholder="50" required>
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-desc" value="{{ $item['description'] ?? '' }}" placeholder="Ghi chú mô tả">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row" title="{{ trans('core/base::tables.delete') }}">
                                            <x-core::icon name="ti ti-trash" />
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-core::tab.pane>

            {{-- TAB 3: SỐ TẦNG --}}
            <x-core::tab.pane id="tab-floors">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">{{ trans('plugins/real-estate::real-estate.quotation.floors_title') }}</h4>
                        <p class="text-muted small mb-0">{{ trans('plugins/real-estate::real-estate.quotation.floors_desc') }}</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-floor">
                        <x-core::icon name="ti ti-plus" class="me-1" /> {{ trans('plugins/real-estate::real-estate.quotation.add_floor') }}
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-floors">
                        <thead>
                            <tr>
                                <th style="width: 55%">{{ trans('plugins/real-estate::real-estate.quotation.display_label') }}</th>
                                <th style="width: 35%">{{ trans('plugins/real-estate::real-estate.quotation.floor_quantity') }}</th>
                                <th style="width: 10%" class="text-center">{{ trans('core/base::tables.delete') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['floors'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="floors">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="Ví dụ: 3 tầng" required>
                                    </td>
                                    <td>
                                        <input type="number" step="1" min="1" class="form-control item-value" value="{{ $item['value'] ?? 1 }}" placeholder="3" required>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row" title="{{ trans('core/base::tables.delete') }}">
                                            <x-core::icon name="ti ti-trash" />
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-core::tab.pane>

            {{-- TAB 4: SỐ HẦM & DIỆN TÍCH HẦM --}}
            <x-core::tab.pane id="tab-basements">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">{{ trans('plugins/real-estate::real-estate.quotation.basements_title') }}</h4>
                        <p class="text-muted small mb-0">{{ trans('plugins/real-estate::real-estate.quotation.basements_desc') }}</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-basement">
                        <x-core::icon name="ti ti-plus" class="me-1" /> {{ trans('plugins/real-estate::real-estate.quotation.add_basement') }}
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-basements">
                        <thead>
                            <tr>
                                <th style="width: 30%">{{ trans('plugins/real-estate::real-estate.quotation.basement_name') }}</th>
                                <th style="width: 20%">{{ trans('plugins/real-estate::real-estate.quotation.basement_count') }}</th>
                                <th style="width: 20%">{{ trans('plugins/real-estate::real-estate.quotation.area_percent') }}</th>
                                <th style="width: 20%">{{ trans('plugins/real-estate::real-estate.quotation.note_desc') }}</th>
                                <th style="width: 10%" class="text-center">{{ trans('core/base::tables.delete') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['basements'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="basements">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="Ví dụ: 0 hầm, 1 hầm" required>
                                    </td>
                                    <td>
                                        <input type="number" step="1" min="0" class="form-control item-count" value="{{ $item['count'] ?? 0 }}" placeholder="0" required>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="1" min="0" class="form-control item-percent" value="{{ $item['percent'] ?? 0 }}" placeholder="150" required>
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-desc" value="{{ $item['description'] ?? '' }}" placeholder="Ghi chú">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row" title="{{ trans('core/base::tables.delete') }}">
                                            <x-core::icon name="ti ti-trash" />
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-core::tab.pane>

            {{-- TAB 5: CHIỀU CAO TẦNG TRỆT --}}
            <x-core::tab.pane id="tab-heights">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">{{ trans('plugins/real-estate::real-estate.quotation.heights_title') }}</h4>
                        <p class="text-muted small mb-0">{{ trans('plugins/real-estate::real-estate.quotation.heights_desc') }}</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-height">
                        <x-core::icon name="ti ti-plus" class="me-1" /> {{ trans('plugins/real-estate::real-estate.quotation.add_height') }}
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-heights">
                        <thead>
                            <tr>
                                <th style="width: 30%">{{ trans('plugins/real-estate::real-estate.quotation.height_label') }}</th>
                                <th style="width: 20%">{{ trans('plugins/real-estate::real-estate.quotation.height_value_m') }}</th>
                                <th style="width: 20%">{{ trans('plugins/real-estate::real-estate.quotation.extra_percent_land') }}</th>
                                <th style="width: 20%">{{ trans('plugins/real-estate::real-estate.quotation.note_desc') }}</th>
                                <th style="width: 10%" class="text-center">{{ trans('core/base::tables.delete') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['ground_floor_heights'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="ground_floor_heights">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="Ví dụ: 3.6 m" required>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="0.1" class="form-control item-height" value="{{ $item['height'] ?? 3.3 }}" placeholder="3.6" required>
                                            <span class="input-group-text">m</span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="0.1" class="form-control item-percent" value="{{ $item['extra_percent'] ?? 0 }}" placeholder="1.5" required>
                                            <span class="input-group-text">% đất</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-desc" value="{{ $item['description'] ?? '' }}" placeholder="Ghi chú">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row" title="{{ trans('core/base::tables.delete') }}">
                                            <x-core::icon name="ti ti-trash" />
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-core::tab.pane>

            {{-- TAB 6: LOẠI MÁI --}}
            <x-core::tab.pane id="tab-roofs">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">{{ trans('plugins/real-estate::real-estate.quotation.roofs_title') }}</h4>
                        <p class="text-muted small mb-0">{{ trans('plugins/real-estate::real-estate.quotation.roofs_desc') }}</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-roof">
                        <x-core::icon name="ti ti-plus" class="me-1" /> {{ trans('plugins/real-estate::real-estate.quotation.add_roof') }}
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-roofs">
                        <thead>
                            <tr>
                                <th style="width: 35%">{{ trans('plugins/real-estate::real-estate.quotation.roof_name') }}</th>
                                <th style="width: 25%">{{ trans('plugins/real-estate::real-estate.quotation.area_percent') }}</th>
                                <th style="width: 30%">{{ trans('plugins/real-estate::real-estate.quotation.note_desc') }}</th>
                                <th style="width: 10%" class="text-center">{{ trans('core/base::tables.delete') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['roofs'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="roofs">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="Ví dụ: Mái BTCT" required>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="0.1" class="form-control item-percent" value="{{ $item['percent'] ?? 0 }}" placeholder="50" required>
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-desc" value="{{ $item['description'] ?? '' }}" placeholder="Ghi chú">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row" title="{{ trans('core/base::tables.delete') }}">
                                            <x-core::icon name="ti ti-trash" />
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-core::tab.pane>

            {{-- TAB 7: SÂN TRƯỚC / SAU --}}
            <x-core::tab.pane id="tab-yards">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">{{ trans('plugins/real-estate::real-estate.quotation.yards_title') }}</h4>
                        <p class="text-muted small mb-0">{{ trans('plugins/real-estate::real-estate.quotation.yards_desc') }}</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-yard">
                        <x-core::icon name="ti ti-plus" class="me-1" /> {{ trans('plugins/real-estate::real-estate.quotation.add_yard') }}
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-yards">
                        <thead>
                            <tr>
                                <th style="width: 40%">{{ trans('plugins/real-estate::real-estate.quotation.yard_name') }}</th>
                                <th style="width: 25%">{{ trans('plugins/real-estate::real-estate.quotation.area_percent') }}</th>
                                <th style="width: 25%">{{ trans('plugins/real-estate::real-estate.quotation.note_desc') }}</th>
                                <th style="width: 10%" class="text-center">{{ trans('core/base::tables.delete') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['yards'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="yards">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="Ví dụ: Không có sân" required>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="0.1" class="form-control item-percent" value="{{ $item['percent'] ?? 0 }}" placeholder="0" required>
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-desc" value="{{ $item['description'] ?? '' }}" placeholder="Ghi chú">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row" title="{{ trans('core/base::tables.delete') }}">
                                            <x-core::icon name="ti ti-trash" />
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-core::tab.pane>

            {{-- TAB 8: HẠNG MỤC BÁO GIÁ CHI TIẾT (UPDATE / ADD / DELETE) --}}
            <x-core::tab.pane id="tab-quote-items">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">{{ trans('plugins/real-estate::real-estate.quotation.quote_items_title') }}</h4>
                        <p class="text-muted small mb-0">{{ trans('plugins/real-estate::real-estate.quotation.quote_items_desc') }}</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-quote-item">
                        <x-core::icon name="ti ti-plus" class="me-1" /> {{ trans('plugins/real-estate::real-estate.quotation.add_quote_item') }}
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-quote-items">
                        <thead>
                            <tr>
                                <th style="width: 25%">{{ trans('plugins/real-estate::real-estate.quotation.item_title') }}</th>
                                <th style="width: 15%">{{ trans('plugins/real-estate::real-estate.quotation.item_group') }}</th>
                                <th style="width: 20%">{{ trans('plugins/real-estate::real-estate.quotation.item_unit_price') }}</th>
                                <th style="width: 10%">{{ trans('plugins/real-estate::real-estate.quotation.item_unit') }}</th>
                                <th style="width: 20%">{{ trans('plugins/real-estate::real-estate.quotation.note_desc') }}</th>
                                <th style="width: 10%" class="text-center">{{ trans('core/base::tables.delete') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['quotation_items'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="quotation_items">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="Ví dụ: Thiết kế kiến trúc" required>
                                    </td>
                                    <td>
                                        <select class="form-select item-group">
                                            <option value="design" {{ ($item['group'] ?? '') === 'design' ? 'selected' : '' }}>Thiết kế</option>
                                            <option value="construction" {{ ($item['group'] ?? '') === 'construction' ? 'selected' : '' }}>Thi công</option>
                                        </select>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="1000" class="form-control item-price" value="{{ $item['unit_price'] ?? 0 }}" placeholder="180000" required>
                                            <span class="input-group-text">đ</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-unit" value="{{ $item['unit'] ?? 'm²' }}" placeholder="m²">
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-desc" value="{{ $item['description'] ?? '' }}" placeholder="Nội dung, ghi chú">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row" title="{{ trans('core/base::tables.delete') }}">
                                            <x-core::icon name="ti ti-trash" />
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-core::tab.pane>

            {{-- TAB 9: TIÊU ĐỀ & GHI CHÚ CHUNG --}}
            <x-core::tab.pane id="tab-general">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">{{ trans('plugins/real-estate::real-estate.quotation.tool_title') }}</label>
                        <input type="text" class="form-control" id="cfg-title" value="{{ $config['title'] ?? 'Dự toán xây nhà & Báo giá chi tiết' }}">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">{{ trans('plugins/real-estate::real-estate.quotation.tool_subtitle') }}</label>
                        <input type="text" class="form-control" id="cfg-subtitle" value="{{ $config['subtitle'] ?? 'Ước tính chi phí xây dựng chính xác theo nhu cầu thực tế của quý khách' }}">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Diện tích đất mặc định (m²)</label>
                        <input type="number" class="form-control" id="cfg-default-land-area" value="{{ $config['default_land_area'] ?? 200 }}" min="1">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Diện tích hầm mặc định (m²)</label>
                        <input type="number" class="form-control" id="cfg-default-basement-area" value="{{ $config['default_basement_area'] ?? 20 }}" min="0">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">{{ trans('plugins/real-estate::real-estate.quotation.tool_note') }}</label>
                        <textarea class="form-control" id="cfg-note" rows="3">{{ $config['note'] ?? '' }}</textarea>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">{{ trans('plugins/real-estate::real-estate.quotation.cta_text') }}</label>
                        <input type="text" class="form-control" id="cfg-cta-text" value="{{ $config['cta_text'] ?? 'Nhận dự toán chi tiết miễn phí' }}">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">{{ trans('plugins/real-estate::real-estate.quotation.cta_link') }}</label>
                        <input type="text" class="form-control" id="cfg-cta-link" value="{{ $config['cta_link'] ?? '/lien-he#consultation-form' }}">
                    </div>
                </div>
            </x-core::tab.pane>

            {{-- TAB 10: LIVE SIMULATOR (Y HỆT HÌNH ẢNH) --}}
            <x-core::tab.pane id="tab-simulator">
                <div class="p-4 rounded-3 border" style="background-color: #121316; color: #ffffff;">
                    <h2 class="text-center text-white mb-4 fw-light font-serif">Xem Trước Công Cụ Tính Báo Giá</h2>

                    <div class="row g-4 align-items-stretch">
                        {{-- Cột trái: Form nhập như ảnh --}}
                        <div class="col-12 col-lg-7">
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label text-white-50 small">Diện tích đất</label>
                                    <div class="input-group">
                                        <input type="number" id="sim-land-area-input" class="form-control bg-dark text-white border-secondary" value="200" min="1" step="1">
                                        <span class="input-group-text bg-dark text-white-50 border-secondary">m²</span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-white-50 small">Loại móng</label>
                                    <select id="sim-foundation" class="form-select bg-dark text-white border-secondary"></select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-white-50 small">Số tầng</label>
                                    <select id="sim-floor" class="form-select bg-dark text-white border-secondary"></select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-white-50 small">Số hầm</label>
                                    <select id="sim-basement" class="form-select bg-dark text-white border-secondary"></select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-white-50 small">Diện tích tầng hầm</label>
                                    <div class="input-group">
                                        <input type="number" id="sim-basement-area" class="form-control bg-dark text-white border-secondary" value="20" min="0" step="1">
                                        <span class="input-group-text bg-dark text-white-50 border-secondary">m²</span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-white-50 small">Chiều cao tầng trệt</label>
                                    <select id="sim-height" class="form-select bg-dark text-white border-secondary"></select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-white-50 small">Loại mái</label>
                                    <select id="sim-roof" class="form-select bg-dark text-white border-secondary"></select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-white-50 small">Sân trước / sau</label>
                                    <select id="sim-yard" class="form-select bg-dark text-white border-secondary"></select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label text-white-50 small">Gói vật tư</label>
                                    <div id="sim-packages" class="d-flex flex-wrap gap-2"></div>
                                </div>
                            </div>
                        </div>

                        {{-- Cột phải: Bảng kết quả như ảnh --}}
                        <div class="col-12 col-lg-5">
                            <div class="p-4 rounded-3 h-100 d-flex flex-column justify-content-between" style="background-color: #1e2025; border: 1px solid #2d3039;">
                                <div>
                                    <div class="text-white-50 small mb-1">Tổng Giá Trị Ước Tính</div>
                                    <div class="d-flex align-items-baseline mb-3">
                                        <span id="sim-total-price" class="fs-1 fw-bold text-warning me-2">8.833.000.000</span>
                                        <span class="text-warning">đồng</span>
                                    </div>
                                    <hr class="border-secondary my-3">
                                    <div class="d-flex justify-content-between text-white-50 small mb-2">
                                        <span>Diện tích đất</span>
                                        <span id="sim-res-land-area" class="text-white fw-bold">200 m²</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-white-50 small mb-2">
                                        <span>Diện tích sàn xây dựng</span>
                                        <span id="sim-res-building-area" class="text-white fw-bold">600 m² (3 tầng)</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-white-50 small mb-2">
                                        <span>Tổng m² quy đổi</span>
                                        <span id="sim-res-total-area" class="text-white fw-bold">803 m²</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-white-50 small mb-2">
                                        <span>Đơn giá áp dụng</span>
                                        <span id="sim-res-unit-price" class="text-white fw-bold">11.000.000 đ/m²</span>
                                    </div>
                                </div>

                                <div class="mt-4">
                                    <button type="button" class="btn btn-warning w-100 text-dark fw-bold py-2">
                                        <span id="sim-res-cta-text">Nhận dự toán chi tiết miễn phí</span> <i class="ti ti-arrow-up-right ms-1"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </x-core::tab.pane>
        </x-core::tab.content>
    </x-core-setting::section>

    <div class="form-actions mt-4">
        <button type="submit" class="btn btn-primary">
            <x-core::icon name="ti ti-device-floppy" class="me-1" /> {{ trans('plugins/real-estate::real-estate.quotation.save_settings') }}
        </button>
    </div>

    {!! Form::close() !!}
@stop

@push('footer')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('quotation-form');
            const hiddenInput = document.getElementById('weconstruction_quotation_settings');

            function collectData() {
                const data = {
                    title: document.getElementById('cfg-title')?.value || 'Dự toán xây nhà & Báo giá chi tiết',
                    subtitle: document.getElementById('cfg-subtitle')?.value || '',
                    note: document.getElementById('cfg-note')?.value || '',
                    cta_text: document.getElementById('cfg-cta-text')?.value || 'Nhận dự toán chi tiết miễn phí',
                    cta_link: document.getElementById('cfg-cta-link')?.value || '/lien-he#consultation-form',
                    default_land_area: parseFloat(document.getElementById('cfg-default-land-area')?.value || 200),
                    default_basement_area: parseFloat(document.getElementById('cfg-default-basement-area')?.value || 20),
                    packages: [],
                    foundations: [],
                    floors: [],
                    basements: [],
                    ground_floor_heights: [],
                    roofs: [],
                    yards: [],
                    quotation_items: []
                };

                document.querySelectorAll('#table-packages tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const price = parseFloat(row.querySelector('.item-price')?.value || 0);
                    const desc = row.querySelector('.item-desc')?.value?.trim() || '';
                    if (name) data.packages.push({ id: `pkg_${i}`, name, price, description: desc });
                });

                document.querySelectorAll('#table-foundations tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const percent = parseFloat(row.querySelector('.item-percent')?.value || 0);
                    const desc = row.querySelector('.item-desc')?.value?.trim() || '';
                    if (name) data.foundations.push({ id: `fnd_${i}`, name, percent, description: desc });
                });

                document.querySelectorAll('#table-floors tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const val = parseFloat(row.querySelector('.item-value')?.value || 1);
                    if (name) data.floors.push({ id: `flr_${i}`, name, value: val });
                });

                document.querySelectorAll('#table-basements tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const count = parseFloat(row.querySelector('.item-count')?.value || 0);
                    const percent = parseFloat(row.querySelector('.item-percent')?.value || 0);
                    const desc = row.querySelector('.item-desc')?.value?.trim() || '';
                    if (name) data.basements.push({ id: `bsm_${i}`, name, count, percent, description: desc });
                });

                document.querySelectorAll('#table-heights tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const height = parseFloat(row.querySelector('.item-height')?.value || 3.3);
                    const percent = parseFloat(row.querySelector('.item-percent')?.value || 0);
                    const desc = row.querySelector('.item-desc')?.value?.trim() || '';
                    if (name) data.ground_floor_heights.push({ id: `h_${i}`, name, height, extra_percent: percent, description: desc });
                });

                document.querySelectorAll('#table-roofs tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const percent = parseFloat(row.querySelector('.item-percent')?.value || 0);
                    const desc = row.querySelector('.item-desc')?.value?.trim() || '';
                    if (name) data.roofs.push({ id: `rf_${i}`, name, percent, description: desc });
                });

                document.querySelectorAll('#table-yards tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const percent = parseFloat(row.querySelector('.item-percent')?.value || 0);
                    const desc = row.querySelector('.item-desc')?.value?.trim() || '';
                    if (name) data.yards.push({ id: `yd_${i}`, name, percent, description: desc });
                });

                document.querySelectorAll('#table-quote-items tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const group = row.querySelector('.item-group')?.value || 'design';
                    const price = parseFloat(row.querySelector('.item-price')?.value || 0);
                    const unit = row.querySelector('.item-unit')?.value?.trim() || 'm²';
                    const desc = row.querySelector('.item-desc')?.value?.trim() || '';
                    if (name) data.quotation_items.push({ id: `item_${i}`, name, group, unit_price: price, unit, description: desc });
                });

                return data;
            }

            function syncHiddenInput() {
                const data = collectData();
                hiddenInput.value = JSON.stringify(data);
                updateSimulatorOptions(data);
            }

            // Xóa hàng
            document.addEventListener('click', function (e) {
                const btn = e.target.closest('.btn-remove-row');
                if (btn) {
                    const row = btn.closest('tr');
                    if (row) {
                        row.remove();
                        syncHiddenInput();
                    }
                }
            });

            // Lắng nghe thay đổi input để sync
            document.addEventListener('input', function (e) {
                if (e.target.closest('#quotation-form')) {
                    syncHiddenInput();
                }
            });

            // Thêm gói vật tư
            document.getElementById('btn-add-package')?.addEventListener('click', function () {
                const tbody = document.querySelector('#table-packages tbody');
                const tr = document.createElement('tr');
                tr.className = 'item-row';
                tr.innerHTML = `
                    <td><input type="text" class="form-control item-name" placeholder="Tên gói vật tư" required></td>
                    <td><div class="input-group"><input type="number" step="10000" class="form-control item-price" value="10000000" required><span class="input-group-text">đ/m²</span></div></td>
                    <td><input type="text" class="form-control item-desc" placeholder="Mô tả gói"></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row"><i class="ti ti-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                tr.querySelector('.item-name').focus();
                syncHiddenInput();
            });

            // Thêm loại móng
            document.getElementById('btn-add-foundation')?.addEventListener('click', function () {
                const tbody = document.querySelector('#table-foundations tbody');
                const tr = document.createElement('tr');
                tr.className = 'item-row';
                tr.innerHTML = `
                    <td><input type="text" class="form-control item-name" placeholder="Tên loại móng" required></td>
                    <td><div class="input-group"><input type="number" step="0.1" class="form-control item-percent" value="50" required><span class="input-group-text">%</span></div></td>
                    <td><input type="text" class="form-control item-desc" placeholder="Ghi chú"></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row"><i class="ti ti-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                tr.querySelector('.item-name').focus();
                syncHiddenInput();
            });

            // Thêm số tầng
            document.getElementById('btn-add-floor')?.addEventListener('click', function () {
                const tbody = document.querySelector('#table-floors tbody');
                const nextVal = tbody.querySelectorAll('tr').length + 1;
                const tr = document.createElement('tr');
                tr.className = 'item-row';
                tr.innerHTML = `
                    <td><input type="text" class="form-control item-name" value="${nextVal} tầng" required></td>
                    <td><input type="number" step="1" min="1" class="form-control item-value" value="${nextVal}" required></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row"><i class="ti ti-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                syncHiddenInput();
            });

            // Thêm hầm
            document.getElementById('btn-add-basement')?.addEventListener('click', function () {
                const tbody = document.querySelector('#table-basements tbody');
                const nextVal = tbody.querySelectorAll('tr').length;
                const tr = document.createElement('tr');
                tr.className = 'item-row';
                tr.innerHTML = `
                    <td><input type="text" class="form-control item-name" value="${nextVal} hầm" required></td>
                    <td><input type="number" step="1" min="0" class="form-control item-count" value="${nextVal}" required></td>
                    <td><div class="input-group"><input type="number" step="1" min="0" class="form-control item-percent" value="${nextVal * 150}" required><span class="input-group-text">%</span></div></td>
                    <td><input type="text" class="form-control item-desc" placeholder="Ghi chú"></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row"><i class="ti ti-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                syncHiddenInput();
            });

            // Thêm chiều cao
            document.getElementById('btn-add-height')?.addEventListener('click', function () {
                const tbody = document.querySelector('#table-heights tbody');
                const tr = document.createElement('tr');
                tr.className = 'item-row';
                tr.innerHTML = `
                    <td><input type="text" class="form-control item-name" placeholder="3.8 m" required></td>
                    <td><div class="input-group"><input type="number" step="0.1" class="form-control item-height" value="3.8" required><span class="input-group-text">m</span></div></td>
                    <td><div class="input-group"><input type="number" step="0.1" class="form-control item-percent" value="2.5" required><span class="input-group-text">% đất</span></div></td>
                    <td><input type="text" class="form-control item-desc" placeholder="Ghi chú"></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row"><i class="ti ti-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                syncHiddenInput();
            });

            // Thêm mái
            document.getElementById('btn-add-roof')?.addEventListener('click', function () {
                const tbody = document.querySelector('#table-roofs tbody');
                const tr = document.createElement('tr');
                tr.className = 'item-row';
                tr.innerHTML = `
                    <td><input type="text" class="form-control item-name" placeholder="Tên loại mái" required></td>
                    <td><div class="input-group"><input type="number" step="0.1" class="form-control item-percent" value="50" required><span class="input-group-text">%</span></div></td>
                    <td><input type="text" class="form-control item-desc" placeholder="Ghi chú"></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row"><i class="ti ti-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                syncHiddenInput();
            });

            // Thêm sân
            document.getElementById('btn-add-yard')?.addEventListener('click', function () {
                const tbody = document.querySelector('#table-yards tbody');
                const tr = document.createElement('tr');
                tr.className = 'item-row';
                tr.innerHTML = `
                    <td><input type="text" class="form-control item-name" placeholder="Tùy chọn sân" required></td>
                    <td><div class="input-group"><input type="number" step="0.1" class="form-control item-percent" value="50" required><span class="input-group-text">%</span></div></td>
                    <td><input type="text" class="form-control item-desc" placeholder="Ghi chú"></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row"><i class="ti ti-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                syncHiddenInput();
            });

            // Thêm hạng mục báo giá chi tiết
            document.getElementById('btn-add-quote-item')?.addEventListener('click', function () {
                const tbody = document.querySelector('#table-quote-items tbody');
                const tr = document.createElement('tr');
                tr.className = 'item-row';
                tr.innerHTML = `
                    <td><input type="text" class="form-control item-name" placeholder="Tên hạng mục" required></td>
                    <td>
                        <select class="form-select item-group">
                            <option value="design">Thiết kế</option>
                            <option value="construction">Thi công</option>
                        </select>
                    </td>
                    <td><div class="input-group"><input type="number" step="1000" class="form-control item-price" value="100000" required><span class="input-group-text">đ</span></div></td>
                    <td><input type="text" class="form-control item-unit" value="m²"></td>
                    <td><input type="text" class="form-control item-desc" placeholder="Nội dung, ghi chú"></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row"><i class="ti ti-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                syncHiddenInput();
            });

            form.addEventListener('submit', function () {
                syncHiddenInput();
            });

            // ================= LIVE SIMULATOR =================
            let selectedPackagePrice = 11000000;

            function formatVND(n) {
                return new Intl.NumberFormat('vi-VN').format(Math.round(n));
            }

            function updateSimulatorOptions(data) {
                // Foundation select
                const fndSelect = document.getElementById('sim-foundation');
                if (fndSelect) {
                    const curVal = fndSelect.value;
                    fndSelect.innerHTML = data.foundations.map(f => `<option value="${f.percent}" ${curVal == f.percent ? 'selected' : ''}>${f.name} (${f.percent}%)</option>`).join('');
                    if (!fndSelect.value && data.foundations.length > 1) fndSelect.value = data.foundations[1].percent;
                }

                // Floor select
                const flrSelect = document.getElementById('sim-floor');
                if (flrSelect) {
                    const curVal = flrSelect.value;
                    flrSelect.innerHTML = data.floors.map(f => `<option value="${f.value}" ${curVal == f.value ? 'selected' : ''}>${f.name}</option>`).join('');
                    if (!flrSelect.value && data.floors.length > 2) flrSelect.value = data.floors[2].value;
                }

                // Basement select
                const bsmSelect = document.getElementById('sim-basement');
                if (bsmSelect) {
                    const curVal = bsmSelect.value;
                    bsmSelect.innerHTML = data.basements.map(b => `<option value="${b.count}" data-percent="${b.percent}" ${curVal == b.count ? 'selected' : ''}>${b.name}</option>`).join('');
                    if (!bsmSelect.value && data.basements.length > 0) bsmSelect.value = data.basements[0].count;
                }

                // Height select
                const hSelect = document.getElementById('sim-height');
                if (hSelect) {
                    const curVal = hSelect.value;
                    hSelect.innerHTML = data.ground_floor_heights.map(h => `<option value="${h.extra_percent}" data-height="${h.height}" ${curVal == h.extra_percent ? 'selected' : ''}>${h.name}</option>`).join('');
                    if (!hSelect.value && data.ground_floor_heights.length > 1) hSelect.value = data.ground_floor_heights[1].extra_percent;
                }

                // Roof select
                const rfSelect = document.getElementById('sim-roof');
                if (rfSelect) {
                    const curVal = rfSelect.value;
                    rfSelect.innerHTML = data.roofs.map(r => `<option value="${r.percent}" ${curVal == r.percent ? 'selected' : ''}>${r.name} (${r.percent}%)</option>`).join('');
                    if (!rfSelect.value && data.roofs.length > 1) rfSelect.value = data.roofs[1].percent;
                }

                // Yard select
                const ydSelect = document.getElementById('sim-yard');
                if (ydSelect) {
                    const curVal = ydSelect.value;
                    ydSelect.innerHTML = data.yards.map(y => `<option value="${y.percent}" ${curVal == y.percent ? 'selected' : ''}>${y.name}</option>`).join('');
                    if (!ydSelect.value && data.yards.length > 0) ydSelect.value = data.yards[0].percent;
                }

                // Packages buttons
                const pkgContainer = document.getElementById('sim-packages');
                if (pkgContainer) {
                    pkgContainer.innerHTML = data.packages.map((p, i) => {
                        const isMatch = p.price === selectedPackagePrice || (i === 2 && !selectedPackagePrice);
                        if (isMatch) selectedPackagePrice = p.price;
                        return `<button type="button" class="btn btn-sm ${isMatch ? 'btn-outline-warning text-warning border-warning' : 'btn-dark text-white-50 border-secondary'} sim-pkg-btn" data-price="${p.price}">
                            ${p.name}
                        </button>`;
                    }).join('');
                }

                // CTA text
                const ctaEl = document.getElementById('sim-res-cta-text');
                if (ctaEl && data.cta_text) ctaEl.innerText = data.cta_text;

                calculateSimulator();
            }

            function calculateSimulator() {
                const landArea = parseFloat(document.getElementById('sim-land-area-input')?.value || 0);
                const basementArea = parseFloat(document.getElementById('sim-basement-area')?.value || 0);
                const basementCount = parseFloat(document.getElementById('sim-basement')?.value || 0);

                const fndPercent = parseFloat(document.getElementById('sim-foundation')?.value || 0) / 100;
                const floors = parseFloat(document.getElementById('sim-floor')?.value || 1);
                const heightExtraPercent = parseFloat(document.getElementById('sim-height')?.value || 0) / 100;
                const rfPercent = parseFloat(document.getElementById('sim-roof')?.value || 0) / 100;
                const ydPercent = parseFloat(document.getElementById('sim-yard')?.value || 0) / 100;

                const buildingArea = landArea * floors;
                const fndArea = landArea * fndPercent;
                const roofArea = landArea * rfPercent;
                const yardArea = landArea * ydPercent;
                const basementSqm = basementCount > 0 ? basementArea * basementCount : 0;
                const heightExtraArea = landArea * heightExtraPercent;

                const totalConvertedArea = buildingArea + fndArea + roofArea + yardArea + basementSqm + heightExtraArea;
                const totalPrice = totalConvertedArea * selectedPackagePrice;

                document.getElementById('sim-res-land-area').innerText = `${formatVND(landArea)} m²`;
                document.getElementById('sim-res-building-area').innerText = `${formatVND(buildingArea)} m² (${floors} tầng)`;
                document.getElementById('sim-res-total-area').innerText = `${formatVND(totalConvertedArea)} m²`;
                document.getElementById('sim-res-unit-price').innerText = `${formatVND(selectedPackagePrice)} đ/m²`;
                document.getElementById('sim-total-price').innerText = formatVND(totalPrice);
            }

            // Simulator event listeners
            ['sim-land-area-input', 'sim-foundation', 'sim-floor', 'sim-basement', 'sim-basement-area', 'sim-height', 'sim-roof', 'sim-yard'].forEach(id => {
                document.getElementById(id)?.addEventListener('input', calculateSimulator);
                document.getElementById(id)?.addEventListener('change', calculateSimulator);
            });

            document.getElementById('sim-packages')?.addEventListener('click', function (e) {
                const btn = e.target.closest('.sim-pkg-btn');
                if (btn) {
                    document.querySelectorAll('.sim-pkg-btn').forEach(b => {
                        b.classList.remove('btn-outline-warning', 'text-warning', 'border-warning');
                        b.classList.add('btn-dark', 'text-white-50', 'border-secondary');
                    });
                    btn.classList.remove('btn-dark', 'text-white-50', 'border-secondary');
                    btn.classList.add('btn-outline-warning', 'text-warning', 'border-warning');
                    selectedPackagePrice = parseFloat(btn.getAttribute('data-price') || 0);
                    calculateSimulator();
                }
            });

            // Init options
            updateSimulatorOptions(collectData());
        });
    </script>
@endpush
