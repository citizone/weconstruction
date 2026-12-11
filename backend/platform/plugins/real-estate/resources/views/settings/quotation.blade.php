@extends($layout ?? BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    {!! Form::open(['route' => $formRoute ?? 'real-estate.settings.quotation.update', 'method' => 'PUT', 'id' => 'quotation-form']) !!}

    <input type="hidden" name="{{ $hiddenInputName ?? 'weconstruction_quotation_settings' }}" id="weconstruction_quotation_settings" value="{{ json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">

    <x-core-setting::section
        :title="$pageHeading ?? trans('plugins/real-estate::real-estate.quotation_settings')"
        :description="$pageDescription ?? trans('plugins/real-estate::real-estate.quotation_settings_description')"
    >
        <x-core::tab class="card-header-tabs mb-4">
            <x-core::tab.item id="tab-building-types" :label="($isInterior ?? false) ? '1. Loại hình thiết kế' : '1. Loại hình công trình'" icon="ti ti-home" :is-active="true" />
            <x-core::tab.item id="tab-packages" :label="($isInterior ?? false) ? '2. Phong cách thiết kế' : '2. Gói dịch vụ'" icon="ti ti-coin" />
            @if (! ($isInterior ?? false))
                <x-core::tab.item id="tab-floors" label="3. Số tầng" icon="ti ti-building" />
                <x-core::tab.item id="tab-mezzanines" label="4. Gác lửng" icon="ti ti-stairs" />
                <x-core::tab.item id="tab-foundations" label="5. Móng nhà" icon="ti ti-layers-intersect" />
                <x-core::tab.item id="tab-roofs" label="6. Mái" icon="ti ti-home-check" />
                <x-core::tab.item id="tab-yards" label="7. Sân & Sân thượng" icon="ti ti-trees" />
            @endif
            <x-core::tab.item id="tab-quote-items" :label="($isInterior ?? false) ? '3. Hạng mục thiết kế & dự trù' : '8. Hạng mục chi tiết'" icon="ti ti-list-details" />
            @if ($isInterior ?? false)
                <x-core::tab.item id="tab-other-items" label="4. Hạng mục khác" icon="ti ti-folder-plus" />
            @endif
            <x-core::tab.item id="tab-general" :label="($isInterior ?? false) ? '5. Cài đặt chung & VAT' : 'Cài đặt chung'" icon="ti ti-notes" />
            @if (! ($isInterior ?? false))
                <x-core::tab.item id="tab-simulator" label="Công cụ tính thử" icon="ti ti-calculator" />
            @endif
        </x-core::tab>

        <x-core::tab.content>
            {{-- TAB 1: LOẠI HÌNH CÔNG TRÌNH XÂY DỰNG --}}
            <x-core::tab.pane id="tab-building-types" :is-active="true">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">1. Loại hình công trình xây dựng</h4>
                        <p class="text-muted small mb-0">Quản lý tên loại hình và đơn giá thi công chuẩn (đ/m²). Có thể thêm, sửa, xóa tùy ý.</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-building-type">
                        <x-core::icon name="ti ti-plus" class="me-1" /> Thêm loại hình
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-building-types">
                        <thead>
                            <tr>
                                <th style="width: 30%">Tên loại hình</th>
                                <th style="width: 25%">Đơn giá chuẩn (đ/m²)</th>
                                <th style="width: 35%">Mô tả ghi chú</th>
                                <th style="width: 10%" class="text-center">{{ trans('core/base::tables.delete') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['building_types'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="building_types">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="Ví dụ: Nhà phố" required>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="10000" class="form-control item-price" value="{{ $item['unit_price'] ?? 5500000 }}" placeholder="5500000" required>
                                            <span class="input-group-text">đ/m²</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-desc" value="{{ $item['description'] ?? '' }}" placeholder="Mô tả loại hình">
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

            {{-- TAB 2: GÓI DỊCH VỤ --}}
            <x-core::tab.pane id="tab-packages">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">2. Gói dịch vụ thi công</h4>
                        <p class="text-muted small mb-0">Các gói dịch vụ (Cơ bản, Trung bình, Cao cấp, Đặc biệt...). Đơn giá tính theo đ/m² hoặc phụ phí cộng thêm.</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-package">
                        <x-core::icon name="ti ti-plus" class="me-1" /> Thêm gói dịch vụ
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-packages">
                        <thead>
                            <tr>
                                <th style="width: 30%">Tên gói dịch vụ</th>
                                <th style="width: 25%">Đơn giá / Phụ phí (đ/m²)</th>
                                <th style="width: 35%">Mô tả gói</th>
                                <th style="width: 10%" class="text-center">{{ trans('core/base::tables.delete') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['packages'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="packages">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="Ví dụ: Cơ bản" required>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="10000" class="form-control item-price" value="{{ $item['price'] ?? 0 }}" placeholder="0" required>
                                            <span class="input-group-text">đ/m²</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-desc" value="{{ $item['description'] ?? '' }}" placeholder="Mô tả gói dịch vụ">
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

            @if (! ($isInterior ?? false))
            {{-- TAB 3: SỐ TẦNG --}}
            <x-core::tab.pane id="tab-floors">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">3. Số tầng xây dựng</h4>
                        <p class="text-muted small mb-0">Các tùy chọn số tầng mà khách hàng có thể chọn (1 tầng trệt = 100%, lầu 1 = 100%...).</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-floor">
                        <x-core::icon name="ti ti-plus" class="me-1" /> Thêm số tầng
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-floors">
                        <thead>
                            <tr>
                                <th style="width: 45%">Tên hiển thị</th>
                                <th style="width: 25%">Số tầng (Value)</th>
                                <th style="width: 20%">Hệ số mỗi sàn (%)</th>
                                <th style="width: 10%" class="text-center">{{ trans('core/base::tables.delete') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['floors'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="floors">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="Ví dụ: 3 tầng (Trệt + 2 lầu)" required>
                                    </td>
                                    <td>
                                        <input type="number" step="1" min="1" class="form-control item-value" value="{{ $item['value'] ?? 1 }}" required>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="1" min="1" class="form-control item-percent" value="{{ $item['percent'] ?? 100 }}" required>
                                            <span class="input-group-text">%</span>
                                        </div>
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

            {{-- TAB 4: GÁC LỬNG --}}
            <x-core::tab.pane id="tab-mezzanines">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">4. Gác lửng (Có / Không)</h4>
                        <p class="text-muted small mb-0">Tùy chọn khách hàng chọn có gác lửng hay không. Hệ số tính theo % diện tích sàn xây dựng.</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-mezzanine">
                        <x-core::icon name="ti ti-plus" class="me-1" /> Thêm tùy chọn gác lửng
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-mezzanines">
                        <thead>
                            <tr>
                                <th style="width: 35%">Tùy chọn gác lửng</th>
                                <th style="width: 25%">Hệ số tính (%)</th>
                                <th style="width: 30%">Mô tả ghi chú</th>
                                <th style="width: 10%" class="text-center">{{ trans('core/base::tables.delete') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['mezzanines'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="mezzanines">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="Ví dụ: Có gác lửng (BTCT)" required>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="0.1" class="form-control item-percent" value="{{ $item['percent'] ?? 0 }}" placeholder="50" required>
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-desc" value="{{ $item['description'] ?? '' }}" placeholder="Mô tả">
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

            {{-- TAB 5: MÓNG NHÀ --}}
            <x-core::tab.pane id="tab-foundations">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">5. Móng nhà</h4>
                        <p class="text-muted small mb-0">Hệ số quy đổi diện tích móng (Móng cọc 50%, Móng băng 50%, Móng đơn 30%, Móng bè 70%...).</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-foundation">
                        <x-core::icon name="ti ti-plus" class="me-1" /> Thêm loại móng
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-foundations">
                        <thead>
                            <tr>
                                <th style="width: 35%">Tên loại móng</th>
                                <th style="width: 25%">Hệ số tính (%)</th>
                                <th style="width: 30%">Ghi chú mô tả</th>
                                <th style="width: 10%" class="text-center">{{ trans('core/base::tables.delete') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['foundations'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="foundations">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="Ví dụ: Móng cọc" required>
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

            {{-- TAB 6: MÁI --}}
            <x-core::tab.pane id="tab-roofs">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">6. Mái nhà</h4>
                        <p class="text-muted small mb-0">Hệ số quy đổi diện tích phần mái (Mái BTCT 50%, Mái tôn 30%, Mái ngói 70%...).</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-roof">
                        <x-core::icon name="ti ti-plus" class="me-1" /> Thêm loại mái
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-roofs">
                        <thead>
                            <tr>
                                <th style="width: 40%">Tên loại mái</th>
                                <th style="width: 25%">Hệ số tính (%)</th>
                                <th style="width: 25%">Mô tả</th>
                                <th style="width: 10%" class="text-center">{{ trans('core/base::tables.delete') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['roofs'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="roofs">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="Ví dụ: Mái BTCT trên tum" required>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="0.1" class="form-control item-percent" value="{{ $item['percent'] ?? 0 }}" placeholder="50" required>
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-desc" value="{{ $item['description'] ?? '' }}" placeholder="Mô tả">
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

            {{-- TAB 7: SÂN & SÂN THƯỢNG --}}
            <x-core::tab.pane id="tab-yards">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">7. Sân & Sân thượng</h4>
                        <p class="text-muted small mb-0">Hệ số quy đổi diện tích sân trước, sân sau, sân thượng không mái che (70%, 50%...).</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-yard">
                        <x-core::icon name="ti ti-plus" class="me-1" /> Thêm tùy chọn sân
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-yards">
                        <thead>
                            <tr>
                                <th style="width: 40%">Tên loại sân</th>
                                <th style="width: 25%">Hệ số tính (%)</th>
                                <th style="width: 25%">Mô tả</th>
                                <th style="width: 10%" class="text-center">{{ trans('core/base::tables.delete') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['yards'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="yards">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="Ví dụ: Sân trước và sân sau" required>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="0.1" class="form-control item-percent" value="{{ $item['percent'] ?? 0 }}" placeholder="70" required>
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-desc" value="{{ $item['description'] ?? '' }}" placeholder="Mô tả">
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
            @endif

            {{-- TAB 8: HẠNG MỤC DỰ TOÁN CHI TIẾT --}}
            <x-core::tab.pane id="tab-quote-items">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">{{ ($isInterior ?? false) ? '3. Bảng giá thiết kế & dự trù nội - ngoại thất' : '8. Hạng mục dự toán chi tiết' }}</h4>
                        <p class="text-muted small mb-0">{{ ($isInterior ?? false) ? 'Các hạng mục thiết kế kiến trúc, điện nước, phối cảnh 3D, triển khai 2D và dự trù thi công.' : 'Các hạng mục công việc chi tiết hiển thị trong bảng dự toán phân tích.' }}</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-quote-item">
                        <x-core::icon name="ti ti-plus" class="me-1" /> Thêm hạng mục
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-quote-items">
                        <thead>
                            <tr>
                                <th style="width: 25%">Tên hạng mục</th>
                                <th style="width: 15%">Nhóm</th>
                                <th style="width: 20%">Đơn giá</th>
                                <th style="width: 10%">Đơn vị</th>
                                <th style="width: 20%">Mô tả ghi chú</th>
                                <th style="width: 10%" class="text-center">{{ trans('core/base::tables.delete') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['quotation_items'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="quote_items">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="Tên công việc" required>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-group" value="{{ $item['group'] ?? 'Phần kết cấu' }}" placeholder="Nhóm">
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="1000" class="form-control item-price" value="{{ $item['unit_price'] ?? 0 }}" required>
                                            <span class="input-group-text">đ</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-unit" value="{{ $item['unit'] ?? 'm²' }}" placeholder="m²">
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

            @if ($isInterior ?? false)
            {{-- TAB: HẠNG MỤC KHÁC (DÀNH CHO ADMIN BỔ SUNG) --}}
            <x-core::tab.pane id="tab-other-items">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">4. Hạng mục khác (Tùy chọn bổ sung)</h4>
                        <p class="text-muted small mb-0">Admin có thể tự do thêm các hạng mục bổ sung ngoài bảng giá chuẩn. Các mục này sẽ được trả về qua RESTful API và hiển thị, tính toán tại bảng báo giá frontend.</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-other-item">
                        <x-core::icon name="ti ti-plus" class="me-1" /> Thêm hạng mục khác
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-other-items">
                        <thead>
                            <tr>
                                <th style="width: 25%">Tên hạng mục</th>
                                <th style="width: 15%">Nhóm</th>
                                <th style="width: 20%">Đơn giá (VND)</th>
                                <th style="width: 10%">Đơn vị</th>
                                <th style="width: 20%">Mô tả ghi chú</th>
                                <th style="width: 10%" class="text-center">{{ trans('core/base::tables.delete') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['other_items'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="other_items">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="Ví dụ: Giám sát tác giả / Smarthome" required>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-group" value="{{ $item['group'] ?? 'other' }}" placeholder="other">
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="1000" class="form-control item-price" value="{{ $item['unit_price'] ?? 0 }}" required>
                                            <span class="input-group-text">đ</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-unit" value="{{ $item['unit'] ?? 'm²' }}" placeholder="m²">
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-desc" value="{{ $item['description'] ?? '' }}" placeholder="Mô tả ghi chú">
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
            @endif

            {{-- TAB 9: CÀI ĐẶT CHUNG --}}
            <x-core::tab.pane id="tab-general">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label">Tiêu đề bảng báo giá</label>
                        <input type="text" class="form-control" name="title" id="inp-title" value="{{ $config['title'] ?? '' }}" placeholder="Báo giá & Dự toán thi công xây dựng">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Diện tích xây dựng mặc định (m²)</label>
                        <input type="number" step="1" min="1" class="form-control" name="default_land_area" id="inp-default-land-area" value="{{ $config['default_land_area'] ?? 80 }}" placeholder="80">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Phụ đề mô tả</label>
                        <textarea class="form-control" name="subtitle" id="inp-subtitle" rows="2" placeholder="Công cụ tính toán dự toán ngân sách thi công trọn gói chính xác, minh bạch">{{ $config['subtitle'] ?? '' }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Ghi chú chân trang / Lưu ý báo giá</label>
                        <textarea class="form-control" name="note" id="inp-note" rows="3" placeholder="Đơn giá phần thô áp dụng theo thời điểm hiện tại và được cập nhật theo giá vật tư thực tế.">{{ $config['note'] ?? '' }}</textarea>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Chữ hiển thị trên nút CTA</label>
                        <input type="text" class="form-control" name="cta_text" id="inp-cta-text" value="{{ $config['cta_text'] ?? 'Nhận hồ sơ dự toán chi tiết' }}" placeholder="Nhận hồ sơ dự toán chi tiết">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Đường dẫn liên kết nút CTA</label>
                        <input type="text" class="form-control" name="cta_link" id="inp-cta-link" value="{{ $config['cta_link'] ?? '/lien-he#consultation-form' }}" placeholder="/lien-he#consultation-form">
                    </div>
                    @if (! ($isInterior ?? false))
                    <div class="col-12">
                        <label class="form-label">Chữ nổi bật dưới nút CTA (màu vàng)</label>
                        <textarea class="form-control" name="cta_note" id="inp-cta-note" rows="2" maxlength="500" placeholder="Nhập nội dung muốn hiển thị dưới nút CTA…">{{ $config['cta_note'] ?? '' }}</textarea>
                        <div class="form-text">Hiển thị ngay dưới nút “Liên hệ tư vấn &amp; Nhận báo giá” trong khung tổng chi phí của component báo giá, chữ vàng to nổi bật. Để trống sẽ ẩn hẳn. Xuống dòng được giữ nguyên khi hiển thị.</div>
                    </div>
                    @endif

                    @if ($isInterior ?? false)
                    <div class="col-12"><hr class="my-2"></div>
                    <div class="col-12">
                        <h5 class="mb-1 text-primary">Cấu hình Thuế VAT (Giá trị gia tăng)</h5>
                        <p class="text-muted small mb-2">Cho phép cấu hình phần trăm VAT và tùy chọn tính VAT mặc định. Khách hàng tại frontend có quyền bật hoặc tắt tính thuế VAT trực tiếp.</p>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">Thuế suất VAT (%)</label>
                        <div class="input-group">
                            <input type="number" step="0.5" min="0" max="100" class="form-control" name="vat_percent" id="inp-vat-percent" value="{{ $config['vat_percent'] ?? 10 }}" placeholder="10">
                            <span class="input-group-text">%</span>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">Mặc định tính VAT tại Frontend</label>
                        <select class="form-select" name="vat_enabled_default" id="inp-vat-enabled-default">
                            <option value="0" {{ empty($config['vat_enabled_default']) ? 'selected' : '' }}>Không bật mặc định (Khách tự tick chọn)</option>
                            <option value="1" {{ !empty($config['vat_enabled_default']) ? 'selected' : '' }}>Bật tính VAT mặc định</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">Ghi chú hiển thị VAT</label>
                        <input type="text" class="form-control" name="vat_note" id="inp-vat-note" value="{{ $config['vat_note'] ?? 'Thuế giá trị gia tăng (VAT 10%)' }}" placeholder="Thuế giá trị gia tăng (VAT 10%)">
                    </div>
                    @endif
                </div>
            </x-core::tab.pane>

            @if (! ($isInterior ?? false))
            {{-- TAB 10: SIMULATOR --}}
            <x-core::tab.pane id="tab-simulator">
                <div class="row g-4">
                    <div class="col-12 col-lg-7">
                        <div class="card p-3 shadow-none border">
                            <h5 class="card-title mb-3">Mô phỏng 8 bước tính dự toán công trình</h5>
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-bold">1. Diện tích xây dựng thực (m²)</label>
                                    <input type="number" step="1" min="1" id="sim-land-area" class="form-control" value="{{ $config['default_land_area'] ?? 80 }}">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-bold">2. Loại hình công trình</label>
                                    <select id="sim-building-type" class="form-select"></select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-bold">3. Gói dịch vụ</label>
                                    <select id="sim-package" class="form-select"></select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-bold">4. Số tầng</label>
                                    <select id="sim-floor" class="form-select"></select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-bold">5. Gác lửng</label>
                                    <select id="sim-mezzanine" class="form-select"></select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-bold">6. Móng nhà</label>
                                    <select id="sim-foundation" class="form-select"></select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-bold">7. Mái nhà</label>
                                    <select id="sim-roof" class="form-select"></select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-bold">8. Sân</label>
                                    <select id="sim-yard" class="form-select"></select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-lg-5">
                        <div class="card p-3 shadow-none border bg-dark text-white">
                            <h5 class="card-title text-warning mb-3">Bảng phân tích quy đổi & Dự toán</h5>
                            <div class="table-responsive mb-3">
                                <table class="table table-sm table-dark table-borderless small mb-0" id="sim-breakdown-table">
                                    <thead>
                                        <tr class="border-bottom border-secondary text-muted">
                                            <th>Phần công trình</th>
                                            <th class="text-end">DT thực</th>
                                            <th class="text-end">Hệ số</th>
                                            <th class="text-end">DT quy đổi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="sim-breakdown-body"></tbody>
                                    <tfoot>
                                        <tr class="border-top border-warning fw-bold text-warning">
                                            <td colspan="3">Tổng diện tích xây dựng (quy đổi)</td>
                                            <td class="text-end" id="sim-total-converted-area">0 m²</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <div class="border-top border-secondary pt-3">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-white-50">Đơn giá áp dụng:</span>
                                    <strong id="sim-applied-price" class="text-white">0 đ/m²</strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="text-white-50">Dự toán ngân sách:</span>
                                    <h3 class="text-warning mb-0" id="sim-total-price">0 đ</h3>
                                </div>
                                <div class="alert alert-secondary py-2 px-3 small text-muted mb-0">
                                    Công thức: Tổng diện tích quy đổi × Đơn giá loại hình & dịch vụ = Tổng kinh phí dự toán.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </x-core::tab.pane>
            @endif
        </x-core::tab.content>

        <div class="mt-4">
            <button type="submit" class="btn btn-primary">
                <x-core::icon name="ti ti-device-floppy" class="me-1" /> {{ trans('core/base::forms.save') }}
            </button>
        </div>
    </x-core-setting::section>

    {!! Form::close() !!}
@endsection

@push('footer')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('quotation-form');
            const hiddenInput = document.getElementById('weconstruction_quotation_settings');

            function collectData() {
                const data = {
                    title: document.getElementById('inp-title')?.value || '',
                    subtitle: document.getElementById('inp-subtitle')?.value || '',
                    note: document.getElementById('inp-note')?.value || '',
                    cta_text: document.getElementById('inp-cta-text')?.value || '',
                    cta_link: document.getElementById('inp-cta-link')?.value || '',
                    ...(document.getElementById('inp-cta-note')
                        ? { cta_note: document.getElementById('inp-cta-note').value || '' }
                        : {}),
                    default_land_area: parseFloat(document.getElementById('inp-default-land-area')?.value || 80),
                    default_basement_area: 20,
                    building_types: [],
                    packages: [],
                    floors: [],
                    mezzanines: [],
                    foundations: [],
                    roofs: [],
                    yards: [],
                    quotation_items: [],
                    other_items: [],
                    vat_percent: parseFloat(document.getElementById('inp-vat-percent')?.value || 10),
                    vat_enabled_default: document.getElementById('inp-vat-enabled-default')?.value === '1',
                    vat_note: document.getElementById('inp-vat-note')?.value || 'Thuế giá trị gia tăng (VAT 10%)'
                };

                // Building Types
                document.querySelectorAll('#table-building-types tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const price = parseFloat(row.querySelector('.item-price')?.value || 0);
                    const desc = row.querySelector('.item-desc')?.value?.trim() || '';
                    if (name) data.building_types.push({ id: `bt_${i}`, name, unit_price: price, description: desc });
                });

                // Packages
                document.querySelectorAll('#table-packages tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const price = parseFloat(row.querySelector('.item-price')?.value || 0);
                    const desc = row.querySelector('.item-desc')?.value?.trim() || '';
                    if (name) data.packages.push({ id: `pkg_${i}`, name, price, description: desc });
                });

                // Floors
                document.querySelectorAll('#table-floors tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const val = parseFloat(row.querySelector('.item-value')?.value || 1);
                    const percent = parseFloat(row.querySelector('.item-percent')?.value || 100);
                    if (name) data.floors.push({ id: `flr_${i}`, name, value: val, percent });
                });

                // Mezzanines
                document.querySelectorAll('#table-mezzanines tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const percent = parseFloat(row.querySelector('.item-percent')?.value || 0);
                    const desc = row.querySelector('.item-desc')?.value?.trim() || '';
                    if (name) data.mezzanines.push({ id: `mez_${i}`, name, percent, description: desc });
                });

                // Foundations
                document.querySelectorAll('#table-foundations tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const percent = parseFloat(row.querySelector('.item-percent')?.value || 0);
                    const desc = row.querySelector('.item-desc')?.value?.trim() || '';
                    if (name) data.foundations.push({ id: `fnd_${i}`, name, percent, description: desc });
                });

                // Roofs
                document.querySelectorAll('#table-roofs tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const percent = parseFloat(row.querySelector('.item-percent')?.value || 0);
                    const desc = row.querySelector('.item-desc')?.value?.trim() || '';
                    if (name) data.roofs.push({ id: `rf_${i}`, name, percent, description: desc });
                });

                // Yards
                document.querySelectorAll('#table-yards tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const percent = parseFloat(row.querySelector('.item-percent')?.value || 0);
                    const desc = row.querySelector('.item-desc')?.value?.trim() || '';
                    if (name) data.yards.push({ id: `yd_${i}`, name, percent, description: desc });
                });

                // Quote Items
                document.querySelectorAll('#table-quote-items tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const group = row.querySelector('.item-group')?.value || 'Phần kết cấu';
                    const price = parseFloat(row.querySelector('.item-price')?.value || 0);
                    const unit = row.querySelector('.item-unit')?.value?.trim() || 'm²';
                    const desc = row.querySelector('.item-desc')?.value?.trim() || '';
                    if (name) data.quotation_items.push({ id: `item_${i}`, name, group, unit_price: price, unit, description: desc });
                });

                // Other Items (Tab Khác)
                document.querySelectorAll('#table-other-items tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const group = row.querySelector('.item-group')?.value?.trim() || 'other';
                    const price = parseFloat(row.querySelector('.item-price')?.value || 0);
                    const unit = row.querySelector('.item-unit')?.value?.trim() || 'm²';
                    const desc = row.querySelector('.item-desc')?.value?.trim() || '';
                    if (name) data.other_items.push({ id: `other_${i}`, name, group, unit_price: price, unit, description: desc });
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

            // Thêm Loại hình công trình
            document.getElementById('btn-add-building-type')?.addEventListener('click', function () {
                const tbody = document.querySelector('#table-building-types tbody');
                const tr = document.createElement('tr');
                tr.className = 'item-row';
                tr.innerHTML = `
                    <td><input type="text" class="form-control item-name" placeholder="Tên loại hình công trình" required></td>
                    <td><div class="input-group"><input type="number" step="10000" class="form-control item-price" value="5500000" required><span class="input-group-text">đ/m²</span></div></td>
                    <td><input type="text" class="form-control item-desc" placeholder="Mô tả ghi chú"></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row"><i class="ti ti-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                tr.querySelector('.item-name').focus();
                syncHiddenInput();
            });

            // Thêm Gói dịch vụ
            document.getElementById('btn-add-package')?.addEventListener('click', function () {
                const tbody = document.querySelector('#table-packages tbody');
                const tr = document.createElement('tr');
                tr.className = 'item-row';
                tr.innerHTML = `
                    <td><input type="text" class="form-control item-name" placeholder="Tên gói dịch vụ" required></td>
                    <td><div class="input-group"><input type="number" step="10000" class="form-control item-price" value="0" required><span class="input-group-text">đ/m²</span></div></td>
                    <td><input type="text" class="form-control item-desc" placeholder="Mô tả gói dịch vụ"></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row"><i class="ti ti-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                tr.querySelector('.item-name').focus();
                syncHiddenInput();
            });

            // Thêm Số tầng
            document.getElementById('btn-add-floor')?.addEventListener('click', function () {
                const tbody = document.querySelector('#table-floors tbody');
                const nextVal = tbody.querySelectorAll('tr').length + 1;
                const tr = document.createElement('tr');
                tr.className = 'item-row';
                tr.innerHTML = `
                    <td><input type="text" class="form-control item-name" value="${nextVal} Tầng" required></td>
                    <td><input type="number" step="1" min="1" class="form-control item-value" value="${nextVal}" required></td>
                    <td><div class="input-group"><input type="number" step="1" min="1" class="form-control item-percent" value="100" required><span class="input-group-text">%</span></div></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row"><i class="ti ti-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                syncHiddenInput();
            });

            // Thêm Gác lửng
            document.getElementById('btn-add-mezzanine')?.addEventListener('click', function () {
                const tbody = document.querySelector('#table-mezzanines tbody');
                const tr = document.createElement('tr');
                tr.className = 'item-row';
                tr.innerHTML = `
                    <td><input type="text" class="form-control item-name" placeholder="Tùy chọn gác lửng" required></td>
                    <td><div class="input-group"><input type="number" step="0.1" class="form-control item-percent" value="50" required><span class="input-group-text">%</span></div></td>
                    <td><input type="text" class="form-control item-desc" placeholder="Mô tả"></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row"><i class="ti ti-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                syncHiddenInput();
            });

            // Thêm Móng
            document.getElementById('btn-add-foundation')?.addEventListener('click', function () {
                const tbody = document.querySelector('#table-foundations tbody');
                const tr = document.createElement('tr');
                tr.className = 'item-row';
                tr.innerHTML = `
                    <td><input type="text" class="form-control item-name" placeholder="Tên loại móng" required></td>
                    <td><div class="input-group"><input type="number" step="0.1" class="form-control item-percent" value="50" required><span class="input-group-text">%</span></div></td>
                    <td><input type="text" class="form-control item-desc" placeholder="Ghi chú mô tả"></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row"><i class="ti ti-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                syncHiddenInput();
            });

            // Thêm Mái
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

            // Thêm Sân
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
                    <td><input type="text" class="form-control item-group" value="Phần kết cấu" placeholder="Nhóm"></td>
                    <td><div class="input-group"><input type="number" step="1000" class="form-control item-price" value="500000" required><span class="input-group-text">đ</span></div></td>
                    <td><input type="text" class="form-control item-unit" value="m²"></td>
                    <td><input type="text" class="form-control item-desc" placeholder="Nội dung, ghi chú"></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row"><i class="ti ti-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                syncHiddenInput();
            });

            // Thêm hạng mục khác (Tab Khác)
            document.getElementById('btn-add-other-item')?.addEventListener('click', function () {
                const tbody = document.querySelector('#table-other-items tbody');
                if (!tbody) return;
                const tr = document.createElement('tr');
                tr.className = 'item-row';
                tr.setAttribute('data-type', 'other_items');
                tr.innerHTML = `
                    <td><input type="text" class="form-control item-name" placeholder="Tên hạng mục khác" required></td>
                    <td><input type="text" class="form-control item-group" value="other" placeholder="other"></td>
                    <td><div class="input-group"><input type="number" step="1000" class="form-control item-price" value="0" required><span class="input-group-text">đ</span></div></td>
                    <td><input type="text" class="form-control item-unit" value="m²"></td>
                    <td><input type="text" class="form-control item-desc" placeholder="Mô tả ghi chú"></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row"><i class="ti ti-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                tr.querySelector('.item-name').focus();
                syncHiddenInput();
            });

            form.addEventListener('submit', function () {
                syncHiddenInput();
            });

            // ================= LIVE SIMULATOR =================
            function formatVND(n) {
                return new Intl.NumberFormat('vi-VN').format(Math.round(n));
            }

            function updateSimulatorOptions(data) {
                // Building types select
                const btSelect = document.getElementById('sim-building-type');
                if (btSelect) {
                    const curVal = btSelect.value;
                    btSelect.innerHTML = (data.building_types || []).map(b => `<option value="${b.unit_price}" ${curVal == b.unit_price ? 'selected' : ''}>${b.name} (${formatVND(b.unit_price)} đ/m²)</option>`).join('');
                    if (!btSelect.value && data.building_types?.length > 0) btSelect.value = data.building_types[0].unit_price;
                }

                // Packages select
                const pkgSelect = document.getElementById('sim-package');
                if (pkgSelect) {
                    const curVal = pkgSelect.value;
                    pkgSelect.innerHTML = (data.packages || []).map(p => `<option value="${p.price}" ${curVal == p.price ? 'selected' : ''}>${p.name} (+${formatVND(p.price)} đ/m²)</option>`).join('');
                    if (!pkgSelect.value && data.packages?.length > 0) pkgSelect.value = data.packages[0].price;
                }

                // Floor select
                const flrSelect = document.getElementById('sim-floor');
                if (flrSelect) {
                    const curVal = flrSelect.value;
                    flrSelect.innerHTML = (data.floors || []).map(f => `<option value="${f.value}" ${curVal == f.value ? 'selected' : ''}>${f.name}</option>`).join('');
                    if (!flrSelect.value && data.floors?.length > 1) flrSelect.value = data.floors[1].value;
                }

                // Mezzanine select
                const mezSelect = document.getElementById('sim-mezzanine');
                if (mezSelect) {
                    const curVal = mezSelect.value;
                    mezSelect.innerHTML = (data.mezzanines || []).map(m => `<option value="${m.percent}" ${curVal == m.percent ? 'selected' : ''}>${m.name} (${m.percent}%)</option>`).join('');
                    if (!mezSelect.value && data.mezzanines?.length > 0) mezSelect.value = data.mezzanines[0].percent;
                }

                // Foundation select
                const fndSelect = document.getElementById('sim-foundation');
                if (fndSelect) {
                    const curVal = fndSelect.value;
                    fndSelect.innerHTML = (data.foundations || []).map(f => `<option value="${f.percent}" ${curVal == f.percent ? 'selected' : ''}>${f.name} (${f.percent}%)</option>`).join('');
                    if (!fndSelect.value && data.foundations?.length > 0) fndSelect.value = data.foundations[0].percent;
                }

                // Roof select
                const rfSelect = document.getElementById('sim-roof');
                if (rfSelect) {
                    const curVal = rfSelect.value;
                    rfSelect.innerHTML = (data.roofs || []).map(r => `<option value="${r.percent}" ${curVal == r.percent ? 'selected' : ''}>${r.name} (${r.percent}%)</option>`).join('');
                    if (!rfSelect.value && data.roofs?.length > 0) rfSelect.value = data.roofs[0].percent;
                }

                // Yard select
                const ydSelect = document.getElementById('sim-yard');
                if (ydSelect) {
                    const curVal = ydSelect.value;
                    ydSelect.innerHTML = (data.yards || []).map(y => `<option value="${y.percent}" ${curVal == y.percent ? 'selected' : ''}>${y.name} (${y.percent}%)</option>`).join('');
                    if (!ydSelect.value && data.yards?.length > 0) ydSelect.value = data.yards[0].percent;
                }

                calculateSimulator();
            }

            function calculateSimulator() {
                const landArea = parseFloat(document.getElementById('sim-land-area')?.value || 80);
                const buildingPrice = parseFloat(document.getElementById('sim-building-type')?.value || 5500000);
                const packagePrice = parseFloat(document.getElementById('sim-package')?.value || 0);
                const floors = parseInt(document.getElementById('sim-floor')?.value || 1);
                const mezPercent = parseFloat(document.getElementById('sim-mezzanine')?.value || 0);
                const fndPercent = parseFloat(document.getElementById('sim-foundation')?.value || 0);
                const rfPercent = parseFloat(document.getElementById('sim-roof')?.value || 0);
                const ydPercent = parseFloat(document.getElementById('sim-yard')?.value || 0);

                const unitPrice = buildingPrice + packagePrice;

                // Breakdown list (giống như ảnh thực tế XHome)
                const rows = [];

                // 1. Móng
                if (fndPercent > 0) {
                    const fndName = document.getElementById('sim-foundation')?.selectedOptions[0]?.text?.split('(')[0]?.trim() || 'Móng nhà';
                    rows.push({
                        name: fndName,
                        realArea: landArea,
                        percent: fndPercent,
                        converted: landArea * (fndPercent / 100)
                    });
                }

                // 2. Sàn trệt
                rows.push({
                    name: 'Sàn trệt',
                    realArea: landArea,
                    percent: 100,
                    converted: landArea
                });

                // 3. Các lầu
                for (let i = 1; i < floors; i++) {
                    rows.push({
                        name: `Lầu ${i}`,
                        realArea: landArea,
                        percent: 100,
                        converted: landArea
                    });
                }

                // 4. Gác lửng
                if (mezPercent > 0) {
                    rows.push({
                        name: 'Gác lửng',
                        realArea: landArea,
                        percent: mezPercent,
                        converted: landArea * (mezPercent / 100)
                    });
                }

                // 5. Mái
                if (rfPercent > 0) {
                    const rfName = document.getElementById('sim-roof')?.selectedOptions[0]?.text?.split('(')[0]?.trim() || 'Mái';
                    rows.push({
                        name: rfName,
                        realArea: landArea,
                        percent: rfPercent,
                        converted: landArea * (rfPercent / 100)
                    });
                }

                // 6. Sân
                if (ydPercent > 0) {
                    const ydName = document.getElementById('sim-yard')?.selectedOptions[0]?.text?.split('(')[0]?.trim() || 'Sân';
                    rows.push({
                        name: ydName,
                        realArea: landArea,
                        percent: ydPercent,
                        converted: landArea * (ydPercent / 100)
                    });
                }

                let totalConverted = 0;
                const tbody = document.getElementById('sim-breakdown-body');
                if (tbody) {
                    tbody.innerHTML = rows.map(r => {
                        totalConverted += r.converted;
                        return `<tr>
                            <td>${r.name}</td>
                            <td class="text-end">${formatVND(r.realArea)} m²</td>
                            <td class="text-end">${r.percent}%</td>
                            <td class="text-end fw-bold text-white">${formatVND(r.converted)} m²</td>
                        </tr>`;
                    }).join('');
                }

                const totalPrice = totalConverted * unitPrice;

                document.getElementById('sim-total-converted-area').innerText = `${formatVND(totalConverted)} m²`;
                document.getElementById('sim-applied-price').innerText = `${formatVND(unitPrice)} đ/m²`;
                document.getElementById('sim-total-price').innerText = `${formatVND(totalPrice)} đ`;
            }

            // Simulator event listeners
            ['sim-land-area', 'sim-building-type', 'sim-package', 'sim-floor', 'sim-mezzanine', 'sim-foundation', 'sim-roof', 'sim-yard'].forEach(id => {
                document.getElementById(id)?.addEventListener('input', calculateSimulator);
                document.getElementById(id)?.addEventListener('change', calculateSimulator);
            });

            // Init options
            updateSimulatorOptions(collectData());
        });
    </script>
@endpush
