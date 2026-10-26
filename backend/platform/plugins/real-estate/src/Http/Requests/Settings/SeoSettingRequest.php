<?php

namespace Botble\RealEstate\Http\Requests\Settings;

use Botble\Support\Http\Requests\Request;

class SeoSettingRequest extends Request
{
    public function rules(): array
    {
        return [
            'weconstruction_site_title' => ['nullable', 'string', 'max:255'],
            'weconstruction_site_description' => ['nullable', 'string', 'max:500'],
            'weconstruction_seo_keywords' => ['nullable', 'string', 'max:500'],
            'weconstruction_seo_og_image' => ['nullable', 'string', 'max:255'],
        ];
    }
}
