@php
    echo view('plugins/real-estate::settings.quotation', array_merge(get_defined_vars(), [
        'formRoute' => $formRoute ?? 'real-estate.settings.quotation-interior.update',
        'hiddenInputName' => $hiddenInputName ?? 'weconstruction_quotation_interior_settings',
        'pageHeading' => $pageHeading ?? 'Báo giá Thiết kế Nội thất & Ngoại thất',
        'pageDescription' => $pageDescription ?? 'Cấu hình chi tiết bảng giá, gói thiết kế, hệ số diện tích và công thức tính tiền cho trang Thiết kế Nội thất & Ngoại thất.',
    ]))->render();
@endphp
