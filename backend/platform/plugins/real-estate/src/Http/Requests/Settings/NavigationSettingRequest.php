<?php

namespace Botble\RealEstate\Http\Requests\Settings;

use Botble\Support\Http\Requests\Request;

class NavigationSettingRequest extends Request
{
    public function rules(): array
    {
        return [
            'weconstruction_header_nav_json' => ['nullable', 'string'],
            'weconstruction_footer_explore_links_json' => ['nullable', 'string'],
            'weconstruction_footer_services_links_json' => ['nullable', 'string'],
        ];
    }
}
