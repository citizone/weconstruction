@extends($layout ?? BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    {!! Form::open(['route' => 'real-estate.settings.cost-estimation.update', 'method' => 'PUT', 'id' => 'cost-estimation-form']) !!}

    <input type="hidden" name="weconstruction_cost_estimation_settings" id="weconstruction_cost_estimation_settings" value="{{ json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">

    <x-core-setting::section
        title="Dự toán xây nhà (Cost Estimation)"
        description="Cấu hình hệ số quy đổi diện tích, danh mục móng, mái, số tầng, sân và đơn giá gói vật tư động cho công cụ tính tiền xây nhà."
    >
        <x-core::tab class="card-header-tabs mb-4">
            <x-core::tab.item id="tab-foundations" label="1. Loại móng" icon="ti ti-layers-intersect" :is-active="true" />
            <x-core::tab.item id="tab-floors" label="2. Số tầng" icon="ti ti-building" />
            <x-core::tab.item id="tab-roofs" label="3. Loại mái" icon="ti ti-home-check" />
            <x-core::tab.item id="tab-yards" label="4. Sân trước / sau" icon="ti ti-trees" />
            <x-core::tab.item id="tab-packages" label="5. Gói vật tư & Đơn giá" icon="ti ti-coin" />
            <x-core::tab.item id="tab-general" label="6. Tiêu đề & Ghi chú" icon="ti ti-notes" />
            <x-core::tab.item id="tab-simulator" label="7. Thử nghiệm tính tiền" icon="ti ti-calculator" />
        </x-core::tab>

        <x-core::tab.content>
            {{-- TAB 1: LOẠI MÓNG --}}
            <x-core::tab.pane id="tab-foundations" :is-active="true">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">Danh mục loại móng</h4>
                        <p class="text-muted small mb-0">Hệ số % diện tích tính theo diện tích sàn trệt (ví dụ: Móng băng 50% = 0.5 x S đất).</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-foundation">
                        <x-core::icon name="ti ti-plus" class="me-1" /> Thêm loại móng
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-foundations">
                        <thead>
                            <tr>
                                <th style="width: 40%">Tên loại móng</th>
                                <th style="width: 25%">Hệ số diện tích (%)</th>
                                <th style="width: 25%">Ghi chú / Mô tả</th>
                                <th style="width: 10%" class="text-center">Xóa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['foundations'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="foundations">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="VD: Móng băng" required>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="0.1" class="form-control item-percent" value="{{ $item['percent'] ?? 0 }}" placeholder="50" required>
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-desc" value="{{ $item['description'] ?? '' }}" placeholder="50% diện tích sàn trệt">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row" title="Xóa">
                                            <x-core::icon name="ti ti-trash" />
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-core::tab.pane>

            {{-- TAB 2: SỐ TẦNG --}}
            <x-core::tab.pane id="tab-floors">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">Tùy chọn số tầng (Không tính mái/tum)</h4>
                        <p class="text-muted small mb-0">Diện tích sàn xây dựng = Diện tích đất x Số tầng (mỗi tầng 100% diện tích sàn).</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-floor">
                        <x-core::icon name="ti ti-plus" class="me-1" /> Thêm số tầng
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-floors">
                        <thead>
                            <tr>
                                <th style="width: 55%">Nhãn hiển thị</th>
                                <th style="width: 35%">Số lượng tầng sàn</th>
                                <th style="width: 10%" class="text-center">Xóa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['floors'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="floors">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="VD: 3 tầng" required>
                                    </td>
                                    <td>
                                        <input type="number" step="1" min="1" class="form-control item-value" value="{{ $item['value'] ?? 1 }}" placeholder="3" required>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row" title="Xóa">
                                            <x-core::icon name="ti ti-trash" />
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-core::tab.pane>

            {{-- TAB 3: LOẠI MÁI --}}
            <x-core::tab.pane id="tab-roofs">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">Danh mục loại mái</h4>
                        <p class="text-muted small mb-0">Hệ số % diện tích tính thêm cho phần mái (ví dụ: Mái BTCT 50% = 0.5 x S đất).</p>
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
                                <th style="width: 25%">Hệ số diện tích (%)</th>
                                <th style="width: 25%">Ghi chú / Mô tả</th>
                                <th style="width: 10%" class="text-center">Xóa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['roofs'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="roofs">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="VD: Mái bê tông cốt thép" required>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="0.1" class="form-control item-percent" value="{{ $item['percent'] ?? 0 }}" placeholder="50" required>
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-desc" value="{{ $item['description'] ?? '' }}" placeholder="50% diện tích">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row" title="Xóa">
                                            <x-core::icon name="ti ti-trash" />
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-core::tab.pane>

            {{-- TAB 4: SÂN TRƯỚC / SAU --}}
            <x-core::tab.pane id="tab-yards">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">Tùy chọn Sân trước / sau</h4>
                        <p class="text-muted small mb-0">Hệ số quy đổi tính thêm cho phần sân trước hoặc sân sau (tính theo % diện tích đất).</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-yard">
                        <x-core::icon name="ti ti-plus" class="me-1" /> Thêm tùy chọn sân
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-yards">
                        <thead>
                            <tr>
                                <th style="width: 60%">Tên tùy chọn</th>
                                <th style="width: 30%">Hệ số diện tích (%)</th>
                                <th style="width: 10%" class="text-center">Xóa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['yards'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="yards">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="VD: Không có sân" required>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="0.1" class="form-control item-percent" value="{{ $item['percent'] ?? 0 }}" placeholder="0" required>
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row" title="Xóa">
                                            <x-core::icon name="ti ti-trash" />
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-core::tab.pane>

            {{-- TAB 5: GÓI VẬT TƯ & ĐƠN GIÁ --}}
            <x-core::tab.pane id="tab-packages">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="mb-1">Gói vật tư & Đơn giá xây dựng</h4>
                        <p class="text-muted small mb-0">Đơn giá áp dụng tính trên mỗi m² quy đổi (VNĐ/m²). Tổng tiền = Tổng m² quy đổi x Đơn giá.</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-package">
                        <x-core::icon name="ti ti-plus" class="me-1" /> Thêm gói vật tư
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped" id="table-packages">
                        <thead>
                            <tr>
                                <th style="width: 35%">Tên gói vật tư</th>
                                <th style="width: 30%">Đơn giá áp dụng (VNĐ/m²)</th>
                                <th style="width: 25%">Mô tả vật tư</th>
                                <th style="width: 10%" class="text-center">Xóa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($config['packages'] ?? [] as $idx => $item)
                                <tr class="item-row" data-type="packages">
                                    <td>
                                        <input type="text" class="form-control item-name" value="{{ $item['name'] ?? '' }}" placeholder="VD: Xây nhà trọn gói - tiêu chuẩn" required>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="number" step="10000" class="form-control item-price" value="{{ $item['price'] ?? 0 }}" placeholder="7500000" required>
                                            <span class="input-group-text">đ/m²</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control item-desc" value="{{ $item['description'] ?? '' }}" placeholder="Vật tư khá, hoàn thiện tốt">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row" title="Xóa">
                                            <x-core::icon name="ti ti-trash" />
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-core::tab.pane>

            {{-- TAB 6: TIÊU ĐỀ & GHI CHÚ --}}
            <x-core::tab.pane id="tab-general">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Tiêu đề công cụ tính tiền</label>
                        <input type="text" class="form-control" id="cfg-title" value="{{ $config['title'] ?? 'Dự toán xây nhà' }}" placeholder="Dự toán xây nhà">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Phụ đề</label>
                        <input type="text" class="form-control" id="cfg-subtitle" value="{{ $config['subtitle'] ?? '' }}" placeholder="Ước tính chi phí xây dựng nhanh chóng">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Đoạn ghi chú dưới bảng kết quả</label>
                        <textarea class="form-control" id="cfg-note" rows="3" placeholder="Kết quả mang tính tham khảo...">{{ $config['note'] ?? '' }}</textarea>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Chữ hiển thị trên nút CTA</label>
                        <input type="text" class="form-control" id="cfg-cta-text" value="{{ $config['cta_text'] ?? 'Nhận dự toán chi tiết miễn phí' }}">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Đường dẫn nút CTA (Link)</label>
                        <input type="text" class="form-control" id="cfg-cta-link" value="{{ $config['cta_link'] ?? '/lien-he#consultation-form' }}">
                    </div>
                </div>
            </x-core::tab.pane>

            {{-- TAB 7: LIVE SIMULATOR --}}
            <x-core::tab.pane id="tab-simulator">
                <div class="p-4 rounded-3 border" style="background-color: #121316; color: #ffffff;">
                    <h2 class="text-center text-white mb-4 fw-light font-serif">Dự toán xây nhà (Mô phỏng trực tiếp)</h2>

                    <div class="row g-4 align-items-stretch">
                        {{-- Cột trái: Form nhập --}}
                        <div class="col-12 col-lg-7">
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label text-white-50 small">Chiều ngang đất (m)</label>
                                    <input type="number" id="sim-width" class="form-control bg-dark text-white border-secondary" value="5" min="1" step="0.1">
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-white-50 small">Chiều dài đất (m)</label>
                                    <input type="number" id="sim-length" class="form-control bg-dark text-white border-secondary" value="20" min="1" step="0.1">
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-white-50 small">Loại móng</label>
                                    <select id="sim-foundation" class="form-select bg-dark text-white border-secondary"></select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-white-50 small">Số tầng (không tính tum/mái)</label>
                                    <select id="sim-floor" class="form-select bg-dark text-white border-secondary"></select>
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

                        {{-- Cột phải: Bảng kết quả --}}
                        <div class="col-12 col-lg-5">
                            <div class="p-4 rounded-3 h-100 d-flex flex-column justify-content-between" style="background-color: #1e2025; border: 1px solid #2d3039;">
                                <div>
                                    <div class="text-white-50 small mb-1">Tổng Giá Trị Ước Tính</div>
                                    <div class="d-flex align-items-baseline mb-3">
                                        <span id="sim-total-price" class="fs-1 fw-bold text-warning me-2">3.000.000.000</span>
                                        <span class="text-warning">đồng</span>
                                    </div>
                                    <hr class="border-secondary my-3">
                                    <div class="d-flex justify-content-between text-white-50 small mb-2">
                                        <span>Diện tích đất</span>
                                        <span id="sim-land-area" class="text-white fw-bold">100 m²</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-white-50 small mb-2">
                                        <span>Diện tích sàn xây dựng</span>
                                        <span id="sim-building-area" class="text-white fw-bold">300 m² (3 tầng)</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-white-50 small mb-2">
                                        <span>Tổng m² quy đổi</span>
                                        <span id="sim-total-area" class="text-white fw-bold">400 m²</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-white-50 small mb-2">
                                        <span>Đơn giá áp dụng</span>
                                        <span id="sim-unit-price" class="text-white fw-bold">7.500.000 đ/m²</span>
                                    </div>
                                </div>

                                <div class="mt-4">
                                    <p class="text-white-50 small mb-3" style="font-size: 0.75rem;">
                                        Kết quả mang tính tham khảo theo cách tính diện tích quy đổi phổ biến. Chi phí ép cọc (nếu có) tính riêng. Để nhận bảng dự toán chi tiết từng hạng mục, hãy gửi thông tin cho chúng tôi.
                                    </p>
                                    <button type="button" class="btn btn-warning w-100 text-dark fw-bold py-2">
                                        Nhận dự toán chi tiết miễn phí <i class="ti ti-arrow-up-right ms-1"></i>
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
            <x-core::icon name="ti ti-device-floppy" class="me-1" /> Lưu cấu hình Dự toán
        </button>
    </div>

    {!! Form::close() !!}
@stop

@push('footer')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('cost-estimation-form');
            const hiddenInput = document.getElementById('weconstruction_cost_estimation_settings');

            function collectData() {
                const data = {
                    title: document.getElementById('cfg-title')?.value || 'Dự toán xây nhà',
                    subtitle: document.getElementById('cfg-subtitle')?.value || '',
                    note: document.getElementById('cfg-note')?.value || '',
                    cta_text: document.getElementById('cfg-cta-text')?.value || 'Nhận dự toán chi tiết miễn phí',
                    cta_link: document.getElementById('cfg-cta-link')?.value || '/lien-he#consultation-form',
                    foundations: [],
                    floors: [],
                    roofs: [],
                    yards: [],
                    packages: []
                };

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

                document.querySelectorAll('#table-roofs tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const percent = parseFloat(row.querySelector('.item-percent')?.value || 0);
                    const desc = row.querySelector('.item-desc')?.value?.trim() || '';
                    if (name) data.roofs.push({ id: `rf_${i}`, name, percent, description: desc });
                });

                document.querySelectorAll('#table-yards tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const percent = parseFloat(row.querySelector('.item-percent')?.value || 0);
                    if (name) data.yards.push({ id: `yd_${i}`, name, percent });
                });

                document.querySelectorAll('#table-packages tbody tr').forEach((row, i) => {
                    const name = row.querySelector('.item-name')?.value?.trim();
                    const price = parseFloat(row.querySelector('.item-price')?.value || 0);
                    const desc = row.querySelector('.item-desc')?.value?.trim() || '';
                    if (name) data.packages.push({ id: `pkg_${i}`, name, price, description: desc });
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
                if (e.target.closest('#cost-estimation-form')) {
                    syncHiddenInput();
                }
            });

            // Thêm loại móng
            document.getElementById('btn-add-foundation')?.addEventListener('click', function () {
                const tbody = document.querySelector('#table-foundations tbody');
                const tr = document.createElement('tr');
                tr.className = 'item-row';
                tr.innerHTML = `
                    <td><input type="text" class="form-control item-name" placeholder="VD: Móng bè" required></td>
                    <td><div class="input-group"><input type="number" step="0.1" class="form-control item-percent" value="50" required><span class="input-group-text">%</span></div></td>
                    <td><input type="text" class="form-control item-desc" placeholder="Mô tả"></td>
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

            // Thêm loại mái
            document.getElementById('btn-add-roof')?.addEventListener('click', function () {
                const tbody = document.querySelector('#table-roofs tbody');
                const tr = document.createElement('tr');
                tr.className = 'item-row';
                tr.innerHTML = `
                    <td><input type="text" class="form-control item-name" placeholder="VD: Mái ngói" required></td>
                    <td><div class="input-group"><input type="number" step="0.1" class="form-control item-percent" value="50" required><span class="input-group-text">%</span></div></td>
                    <td><input type="text" class="form-control item-desc" placeholder="Mô tả"></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row"><i class="ti ti-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                syncHiddenInput();
            });

            // Thêm tùy chọn sân
            document.getElementById('btn-add-yard')?.addEventListener('click', function () {
                const tbody = document.querySelector('#table-yards tbody');
                const tr = document.createElement('tr');
                tr.className = 'item-row';
                tr.innerHTML = `
                    <td><input type="text" class="form-control item-name" placeholder="VD: Sân có móng" required></td>
                    <td><div class="input-group"><input type="number" step="0.1" class="form-control item-percent" value="50" required><span class="input-group-text">%</span></div></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row"><i class="ti ti-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                syncHiddenInput();
            });

            // Thêm gói vật tư
            document.getElementById('btn-add-package')?.addEventListener('click', function () {
                const tbody = document.querySelector('#table-packages tbody');
                const tr = document.createElement('tr');
                tr.className = 'item-row';
                tr.innerHTML = `
                    <td><input type="text" class="form-control item-name" placeholder="Tên gói vật tư" required></td>
                    <td><div class="input-group"><input type="number" step="10000" class="form-control item-price" value="7000000" required><span class="input-group-text">đ/m²</span></div></td>
                    <td><input type="text" class="form-control item-desc" placeholder="Mô tả gói"></td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-icon btn-sm btn-remove-row"><i class="ti ti-trash"></i></button></td>
                `;
                tbody.appendChild(tr);
                syncHiddenInput();
            });

            form.addEventListener('submit', function () {
                syncHiddenInput();
            });

            // ================= LIVE SIMULATOR =================
            let selectedPackagePrice = 7500000;

            function formatVND(n) {
                return new Intl.NumberFormat('vi-VN').format(Math.round(n));
            }

            function updateSimulatorOptions(data) {
                // Foundation select
                const fndSelect = document.getElementById('sim-foundation');
                if (fndSelect) {
                    const curVal = fndSelect.value;
                    fndSelect.innerHTML = data.foundations.map(f => `<option value="${f.percent}" ${curVal == f.percent ? 'selected' : ''}>${f.name} (${f.percent}%)</option>`).join('');
                    if (!fndSelect.value && data.foundations[1]) fndSelect.value = data.foundations[1].percent;
                }

                // Floor select
                const flrSelect = document.getElementById('sim-floor');
                if (flrSelect) {
                    const curVal = flrSelect.value;
                    flrSelect.innerHTML = data.floors.map(f => `<option value="${f.value}" ${curVal == f.value ? 'selected' : ''}>${f.name}</option>`).join('');
                    if (!flrSelect.value && data.floors[2]) flrSelect.value = data.floors[2].value;
                }

                // Roof select
                const rfSelect = document.getElementById('sim-roof');
                if (rfSelect) {
                    const curVal = rfSelect.value;
                    rfSelect.innerHTML = data.roofs.map(r => `<option value="${r.percent}" ${curVal == r.percent ? 'selected' : ''}>${r.name} (${r.percent}%)</option>`).join('');
                    if (!rfSelect.value && data.roofs[1]) rfSelect.value = data.roofs[1].percent;
                }

                // Yard select
                const ydSelect = document.getElementById('sim-yard');
                if (ydSelect) {
                    const curVal = ydSelect.value;
                    ydSelect.innerHTML = data.yards.map(y => `<option value="${y.percent}" ${curVal == y.percent ? 'selected' : ''}>${y.name} (${y.percent}%)</option>`).join('');
                    if (!ydSelect.value && data.yards[0]) ydSelect.value = data.yards[0].percent;
                }

                // Packages buttons
                const pkgContainer = document.getElementById('sim-packages');
                if (pkgContainer) {
                    pkgContainer.innerHTML = data.packages.map((p, i) => {
                        const active = p.price === selectedPackagePrice || (i === 1 && !selectedPackagePrice);
                        if (active) selectedPackagePrice = p.price;
                        return `<button type="button" class="btn btn-sm ${active ? 'btn-outline-warning text-warning border-warning' : 'btn-dark text-white-50 border-secondary'} sim-pkg-btn" data-price="${p.price}">
                            ${p.name}
                        </button>`;
                    }).join('');
                }

                calculateSimulator();
            }

            function calculateSimulator() {
                const width = parseFloat(document.getElementById('sim-width')?.value || 0);
                const length = parseFloat(document.getElementById('sim-length')?.value || 0);
                const landArea = width * length;

                const fndPercent = parseFloat(document.getElementById('sim-foundation')?.value || 0) / 100;
                const floors = parseFloat(document.getElementById('sim-floor')?.value || 1);
                const rfPercent = parseFloat(document.getElementById('sim-roof')?.value || 0) / 100;
                const ydPercent = parseFloat(document.getElementById('sim-yard')?.value || 0) / 100;

                const buildingArea = landArea * floors;
                const fndArea = landArea * fndPercent;
                const roofArea = landArea * rfPercent;
                const yardArea = landArea * ydPercent;
                const totalConvertedArea = buildingArea + fndArea + roofArea + yardArea;

                const totalPrice = totalConvertedArea * selectedPackagePrice;

                document.getElementById('sim-land-area').innerText = `${formatVND(landArea)} m²`;
                document.getElementById('sim-building-area').innerText = `${formatVND(buildingArea)} m² (${floors} tầng)`;
                document.getElementById('sim-total-area').innerText = `${formatVND(totalConvertedArea)} m²`;
                document.getElementById('sim-unit-price').innerText = `${formatVND(selectedPackagePrice)} đ/m²`;
                document.getElementById('sim-total-price').innerText = formatVND(totalPrice);
            }

            // Simulator event listeners
            ['sim-width', 'sim-length', 'sim-foundation', 'sim-floor', 'sim-roof', 'sim-yard'].forEach(id => {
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
