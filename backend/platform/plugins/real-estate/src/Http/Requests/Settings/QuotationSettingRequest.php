<?php

namespace Botble\RealEstate\Http\Requests\Settings;

use Botble\Support\Http\Requests\Request;

class QuotationSettingRequest extends Request
{
    public function rules(): array
    {
        return [
            'weconstruction_quotation_settings' => ['nullable', 'string'],
            'weconstruction_quotation_interior_settings' => ['nullable', 'string'],
            'title' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'cta_text' => ['nullable', 'string', 'max:100'],
            'cta_link' => ['nullable', 'string', 'max:255'],
            'cta_note' => ['nullable', 'string', 'max:500'],
            'default_land_area' => ['nullable', 'numeric', 'min:1'],
            'default_basement_area' => ['nullable', 'numeric', 'min:0'],
            'building_types' => ['nullable', 'array'],
            'packages' => ['nullable', 'array'],
            'foundations' => ['nullable', 'array'],
            'floors' => ['nullable', 'array'],
            'mezzanines' => ['nullable', 'array'],
            'basements' => ['nullable', 'array'],
            'ground_floor_heights' => ['nullable', 'array'],
            'roofs' => ['nullable', 'array'],
            'yards' => ['nullable', 'array'],
            'quotation_items' => ['nullable', 'array'],
            'other_items' => ['nullable', 'array'],
            'vat_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'vat_enabled_default' => ['nullable'],
            'vat_note' => ['nullable', 'string', 'max:500'],
        ];
    }
}

