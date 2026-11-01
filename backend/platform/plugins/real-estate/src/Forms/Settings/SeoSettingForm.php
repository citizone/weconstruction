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
            ->setSectionDescription(trans('plugins/real-estate::real-estate.seo_settings_description'))
            ->setValidatorClass(SeoSettingRequest::class)
            ->add(
                'weconstruction_site_title',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.seo.site_title'))
                    ->placeholder(trans('plugins/real-estate::real-estate.seo.placeholders.site_title'))
                    ->value(setting('weconstruction_site_title', trans('plugins/real-estate::real-estate.seo.placeholders.site_title')))
            )
            ->add(
                'weconstruction_site_description',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.seo.site_description'))
                    ->rows(3)
                    ->placeholder(trans('plugins/real-estate::real-estate.seo.placeholders.site_description'))
                    ->value(setting('weconstruction_site_description', trans('plugins/real-estate::real-estate.seo.placeholders.site_description')))
            )
            ->add(
                'weconstruction_seo_keywords',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.seo.seo_keywords'))
                    ->placeholder(trans('plugins/real-estate::real-estate.seo.placeholders.seo_keywords'))
                    ->value(setting('weconstruction_seo_keywords', trans('plugins/real-estate::real-estate.seo.placeholders.seo_keywords')))
            )
            ->add(
                'weconstruction_seo_og_image',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/real-estate::real-estate.seo.og_image'))
                    ->value(setting('weconstruction_seo_og_image', '/images/logo.png'))
            );
    }
}
