<?php

namespace Botble\RealEstate\Http\Requests\Settings;

use Botble\Support\Http\Requests\Request;

class QuotationSettingRequest extends Request
{
    public function rules(): array
    {
        return [
            'weconstruction_quotation_settings' => ['nullable', 'string'],
            'title' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'cta_text' => ['nullable', 'string', 'max:100'],
            'cta_link' => ['nullable', 'string', 'max:255'],
            'packages' => ['nullable', 'array'],
            'foundations' => ['nullable', 'array'],
            'floors' => ['nullable', 'array'],
            'basements' => ['nullable', 'array'],
            'ground_floor_heights' => ['nullable', 'array'],
            'roofs' => ['nullable', 'array'],
            'yards' => ['nullable', 'array'],
            'quotation_items' => ['nullable', 'array'],
        ];
    }
}

