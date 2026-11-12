@include('plugins/real-estate::settings.quotation', [
    'formRoute' => 'real-estate.settings.quotation-interior.update',
    'hiddenInputName' => 'weconstruction_quotation_interior_settings',
    'pageHeading' => 'Báo giá Thiết kế Nội thất & Ngoại thất',
    'pageDescription' => 'Cấu hình chi tiết bảng giá, gói thiết kế, hệ số diện tích và công thức tính tiền cho trang Thiết kế Nội thất & Ngoại thất.',
    'config' => $config,
])
