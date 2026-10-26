<?php

namespace Botble\RealEstate\Forms\Settings;

use Botble\Base\Forms\FieldOptions\MediaImageFieldOption;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\MediaImageField;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\Base\Forms\Fields\TextField;
use Botble\RealEstate\Http\Requests\Settings\SeoSettingRequest;
use Botble\Setting\Forms\SettingForm;

class SeoSettingForm extends SettingForm
{
    public function setup(): void
    {
        parent::setup();

        $this
            ->setSectionTitle(trans('plugins/real-estate::real-estate.seo_settings'))
            ->setSectionDescription('Cấu hình Meta SEO, OpenGraph và từ khóa mặc định cho Frontend NuxtJS.')
            ->setValidatorClass(SeoSettingRequest::class)
            ->add(
                'weconstruction_site_title',
                TextField::class,
                TextFieldOption::make()
                    ->label('Tiêu đề trang web mặc định (Site Title / Meta Title)')
                    ->placeholder('WECONS - Thiết kế & Thi công xây dựng uy tín')
                    ->value(setting('weconstruction_site_title', 'WECONS - Thiết kế & Thi công xây dựng uy tín'))
            )
            ->add(
                'weconstruction_site_description',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label('Mô tả SEO mặc định (Meta Description)')
                    ->rows(3)
                    ->placeholder('Chuyên gia thiết kế kiến trúc, nội thất & thi công xây dựng trọn gói')
                    ->value(setting('weconstruction_site_description', 'Chuyên gia thiết kế kiến trúc, nội thất & thi công xây dựng trọn gói'))
            )
            ->add(
                'weconstruction_seo_keywords',
                TextField::class,
                TextFieldOption::make()
                    ->label('Từ khóa SEO (Meta Keywords - cách nhau bằng dấu phẩy)')
                    ->placeholder('thiết kế nội thất, thi công xây dựng, kiến trúc, wecons')
                    ->value(setting('weconstruction_seo_keywords', 'thiết kế nội thất, thi công xây dựng, thiết kế kiến trúc, wecons, weconstruction'))
            )
            ->add(
                'weconstruction_seo_og_image',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label('Ảnh chia sẻ mạng xã hội mặc định (OpenGraph Image)')
                    ->value(setting('weconstruction_seo_og_image', '/images/logo.png'))
            );
    }
}
