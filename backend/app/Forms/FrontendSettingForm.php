<?php

namespace App\Forms;

use App\Http\Requests\Admin\FrontendSettingRequest;
use Botble\Base\Forms\FieldOptions\HtmlFieldOption;
use Botble\Base\Forms\FieldOptions\MediaImageFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\Fields\HtmlField;
use Botble\Base\Forms\Fields\MediaImageField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\Setting\Forms\SettingForm;

class FrontendSettingForm extends SettingForm
{
    public function setup(): void
    {
        parent::setup();

        $defaultNavJson = json_encode([
            ['label' => 'Giới thiệu', 'pageHref' => '/gioi-thieu'],
            ['label' => 'Dịch vụ', 'pageHref' => '/dich-vu'],
            ['label' => 'Sản phẩm', 'pageHref' => '/danh-muc-san-pham'],
            ['label' => 'Báo giá', 'pageHref' => '/bao-gia'],
            ['label' => 'Bài viết', 'pageHref' => '/bai-viet'],
            ['label' => 'Liên hệ', 'pageHref' => '/lien-he'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $defaultExploreJson = json_encode([
            ['label' => 'Giới thiệu', 'url' => '/gioi-thieu'],
            ['label' => 'Dịch vụ', 'url' => '/dich-vu'],
            ['label' => 'Dự án', 'url' => '/du-an'],
            ['label' => 'Sản phẩm', 'url' => '/danh-muc-san-pham'],
            ['label' => 'Bài viết', 'url' => '/bai-viet'],
            ['label' => 'Liên hệ', 'url' => '/lien-he'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $defaultServicesJson = json_encode([
            ['label' => 'Báo giá', 'url' => '/bao-gia'],
            ['label' => 'Quy trình thi công', 'url' => '/process'],
            ['label' => 'Tư vấn dự án', 'url' => '/lien-he#consultation-form'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $defaultMetricsJson = json_encode([
            ['value' => '17+', 'label' => 'NĂM KINH NGHIỆM (TỪ 2007)'],
            ['value' => '99 TỶ', 'label' => 'VỐN ĐIỀU LỆ'],
            ['value' => '0305361561', 'label' => 'MST / GPKD TP.HCM'],
            ['value' => '100%', 'label' => 'MINH BẠCH PHÁP LÝ'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $this
            ->setSectionTitle('Cấu hình Frontend (Frontend Settings)')
            ->setSectionDescription('Quản trị thông tin hotline, Zalo, Facebook, Header, Footer, Logo, Menu, Link và Text hiển thị trên website Frontend.')
            ->setUrl(route('settings.frontend.update'))
            ->setValidatorClass(FrontendSettingRequest::class)
            ->contentOnly()
            ->columns(12)
            // SECTION 1: THÔNG TIN LIÊN HỆ & MẠNG XÃ HỘI
            ->add(
                'section_contact_heading',
                HtmlField::class,
                HtmlFieldOption::make()
                    ->content('<div class="col-12"><h4 class="text-primary mb-2 mt-2"><i class="ti ti-phone-call me-1"></i> 1. Thông Tin Liên Hệ & Mạng Xã Hội</h4><hr class="mt-0"></div>')
                    ->colspan(12)
            )
            ->add(
                'hotline',
                TextField::class,
                TextFieldOption::make()
                    ->label('Hotline chính')
                    ->value(setting('hotline', '+84 353 34 93 92'))
                    ->placeholder('+84 353 34 93 92')
                    ->colspan(6)
            )
            ->add(
                'phone_secondary',
                TextField::class,
                TextFieldOption::make()
                    ->label('Hotline phụ / CSKH')
                    ->value(setting('phone_secondary', '0903006985'))
                    ->placeholder('0903006985')
                    ->colspan(6)
            )
            ->add(
                'contact_email',
                TextField::class,
                TextFieldOption::make()
                    ->label('Email hỗ trợ')
                    ->value(setting('contact_email', 'chanh.pth76@gmail.com'))
                    ->placeholder('chanh.pth76@gmail.com')
                    ->colspan(6)
            )
            ->add(
                'working_hours',
                TextField::class,
                TextFieldOption::make()
                    ->label('Thời gian làm việc')
                    ->value(setting('working_hours', 'Thứ 2 - Thứ 7: 8:00 - 17:30'))
                    ->colspan(6)
            )
            ->add(
                'address',
                TextField::class,
                TextFieldOption::make()
                    ->label('Địa chỉ trụ sở')
                    ->value(setting('address', '148-B Cống Quỳnh, Phường Phạm Ngũ Lão, Quận 1, TP. Hồ Chí Minh'))
                    ->colspan(12)
            )
            ->add(
                'social_zalo',
                TextField::class,
                TextFieldOption::make()
                    ->label('Link Zalo (Chat/Gọi)')
                    ->value(setting('social_zalo', 'https://zalo.me/0903006985'))
                    ->placeholder('https://zalo.me/0903006985')
                    ->colspan(6)
            )
            ->add(
                'social_facebook',
                TextField::class,
                TextFieldOption::make()
                    ->label('Link Facebook Fanpage')
                    ->value(setting('social_facebook', 'https://www.facebook.com/'))
                    ->placeholder('https://www.facebook.com/...')
                    ->colspan(6)
            )
            ->add(
                'social_tiktok',
                TextField::class,
                TextFieldOption::make()
                    ->label('Link TikTok')
                    ->value(setting('social_tiktok', 'https://www.tiktok.com/'))
                    ->colspan(6)
            )
            ->add(
                'social_youtube',
                TextField::class,
                TextFieldOption::make()
                    ->label('Link YouTube')
                    ->value(setting('social_youtube', ''))
                    ->colspan(6)
            )
            ->add(
                'map_iframe',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label('Đường dẫn nhúng Google Maps (Iframe/Embed URL)')
                    ->value(setting('map_iframe', 'https://maps.google.com/maps?q=148-B%20Cong%20Quynh%2C%20Ho%20Chi%20Minh%20City&t=&z=15&ie=UTF8&iwloc=&output=embed'))
                    ->rows(3)
                    ->colspan(12)
            )

            // SECTION 2: HEADER & LOGO BRANDING
            ->add(
                'section_header_heading',
                HtmlField::class,
                HtmlFieldOption::make()
                    ->content('<div class="col-12 mt-4"><h4 class="text-primary mb-2"><i class="ti ti-layout-navbar me-1"></i> 2. Header, Menu & Logo Thương Hiệu</h4><hr class="mt-0"></div>')
                    ->colspan(12)
            )
            ->add(
                'frontend_logo',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label('Logo chính Frontend (Header sáng)')
                    ->value(setting('frontend_logo'))
                    ->helperText('Chọn hình ảnh logo trong Media Library. Để trống sẽ dùng logo mặc định.')
                    ->colspan(4)
            )
            ->add(
                'frontend_logo_dark',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label('Logo Footer / Nền tối')
                    ->value(setting('frontend_logo_dark'))
                    ->helperText('Logo hiển thị ở chân trang hoặc nền tối.')
                    ->colspan(4)
            )
            ->add(
                'frontend_favicon',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label('Favicon')
                    ->value(setting('frontend_favicon'))
                    ->colspan(4)
            )
            ->add(
                'header_cta_text',
                TextField::class,
                TextFieldOption::make()
                    ->label('Tiêu đề nút CTA Header')
                    ->value(setting('header_cta_text', 'Nhận tư vấn'))
                    ->colspan(6)
            )
            ->add(
                'header_cta_link',
                TextField::class,
                TextFieldOption::make()
                    ->label('Liên kết nút CTA Header')
                    ->value(setting('header_cta_link', '/lien-he#consultation-form'))
                    ->colspan(6)
            )
            ->add(
                'header_nav_json',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label('Menu điều hướng chính Header (Định dạng JSON)')
                    ->value(setting('header_nav_json', $defaultNavJson))
                    ->rows(6)
                    ->helperText('Cấu hình danh sách link menu header: [{"label": "Tên Menu", "pageHref": "/duong-dan"}]')
                    ->colspan(12)
            )

            // SECTION 3: FOOTER & THÔNG TIN DOANH NGHIỆP
            ->add(
                'section_footer_heading',
                HtmlField::class,
                HtmlFieldOption::make()
                    ->content('<div class="col-12 mt-4"><h4 class="text-primary mb-2"><i class="ti ti-layout-bottombar me-1"></i> 3. Chân Trang (Footer) & Pháp Lý Doanh Nghiệp</h4><hr class="mt-0"></div>')
                    ->colspan(12)
            )
            ->add(
                'footer_company_name',
                TextField::class,
                TextFieldOption::make()
                    ->label('Tên pháp nhân công ty')
                    ->value(setting('footer_company_name', 'CÔNG TY CỔ PHẦN XÂY DỰNG WECONS'))
                    ->colspan(6)
            )
            ->add(
                'footer_tax_id',
                TextField::class,
                TextFieldOption::make()
                    ->label('Mã số thuế / GPKD')
                    ->value(setting('footer_tax_id', '0305361561'))
                    ->colspan(6)
            )
            ->add(
                'footer_about_text',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label('Đoạn giới thiệu ngắn ở Footer')
                    ->value(setting('footer_about_text', 'WECONS - Đơn vị thiết kế & thi công xây dựng chuyên nghiệp. Minh bạch pháp lý, chất lượng bền vững.'))
                    ->rows(3)
                    ->colspan(12)
            )
            ->add(
                'footer_copyright',
                TextField::class,
                TextFieldOption::make()
                    ->label('Dòng chữ bản quyền (Copyright)')
                    ->value(setting('footer_copyright', '© 2026 WECONS JSC. Tất cả quyền được bảo lưu.'))
                    ->colspan(12)
            )
            ->add(
                'footer_explore_json',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label('Liên kết cột "Khám phá" (JSON)')
                    ->value(setting('footer_explore_json', $defaultExploreJson))
                    ->rows(5)
                    ->colspan(6)
            )
            ->add(
                'footer_services_json',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label('Liên kết cột "Dịch vụ" (JSON)')
                    ->value(setting('footer_services_json', $defaultServicesJson))
                    ->rows(5)
                    ->colspan(6)
            )

            // SECTION 4: NỘI DUNG TRANG CHỦ, TEXT & LINK NỔI BẬT
            ->add(
                'section_content_heading',
                HtmlField::class,
                HtmlFieldOption::make()
                    ->content('<div class="col-12 mt-4"><h4 class="text-primary mb-2"><i class="ti ti-file-text me-1"></i> 4. Nội Dung, Banner & Bài Viết/Dự Án Nổi Bật</h4><hr class="mt-0"></div>')
                    ->colspan(12)
            )
            ->add(
                'frontend_site_title',
                TextField::class,
                TextFieldOption::make()
                    ->label('Tiêu đề chính website (SEO Title)')
                    ->value(setting('frontend_site_title', 'WECONS - Thiết kế & Thi công xây dựng uy tín'))
                    ->colspan(6)
            )
            ->add(
                'hero_title',
                TextField::class,
                TextFieldOption::make()
                    ->label('Tiêu đề chính Banner Hero')
                    ->value(setting('hero_title', 'Kiến tạo không gian sống - Vững bền cùng thời gian'))
                    ->colspan(6)
            )
            ->add(
                'frontend_site_description',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label('Mô tả trang (SEO Description)')
                    ->value(setting('frontend_site_description', 'WE Construction - Chuyên thiết kế kiến trúc, nội thất, thi công xây dựng trọn gói.'))
                    ->rows(2)
                    ->colspan(12)
            )
            ->add(
                'hero_subtitle',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label('Mô tả phụ Banner Hero')
                    ->value(setting('hero_subtitle', 'Đồng hành xuyên suốt từ hồ sơ thiết kế đến hoàn thiện, giúp gia chủ an tâm trong từng quyết định.'))
                    ->rows(2)
                    ->colspan(6)
            )
            ->add(
                'hero_banner_image',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label('Ảnh nền Banner Hero')
                    ->value(setting('hero_banner_image'))
                    ->colspan(6)
            )
            ->add(
                'metrics_json',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label('Thông số năng lực nổi bật (Metrics JSON)')
                    ->value(setting('metrics_json', $defaultMetricsJson))
                    ->rows(5)
                    ->colspan(12)
            )
            ->add(
                'featured_project_slugs',
                TextField::class,
                TextFieldOption::make()
                    ->label('Slug dự án tiêu biểu (cách nhau bởi dấu phẩy)')
                    ->value(setting('featured_project_slugs', 'modern-villa,contemporary-townhouse,resort-villa'))
                    ->placeholder('modern-villa,contemporary-townhouse,resort-villa')
                    ->colspan(6)
            )
            ->add(
                'featured_post_slugs',
                TextField::class,
                TextFieldOption::make()
                    ->label('Slug bài viết nổi bật (cách nhau bởi dấu phẩy)')
                    ->value(setting('featured_post_slugs', ''))
                    ->placeholder('slug-bai-viet-1,slug-bai-viet-2')
                    ->colspan(6)
            );
    }
}
