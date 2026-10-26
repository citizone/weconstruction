<?php

namespace Botble\RealEstate\Http\Requests\Settings;

use Botble\Support\Http\Requests\Request;

class CostEstimationSettingRequest extends Request
{
    public function rules(): array
    {
        return [
            'weconstruction_cost_estimation_settings' => ['nullable', 'string'],
            'title' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
            'cta_text' => ['nullable', 'string', 'max:100'],
            'cta_link' => ['nullable', 'string', 'max:255'],
            'foundations' => ['nullable', 'array'],
            'foundations.*.name' => ['nullable', 'string', 'max:150'],
            'foundations.*.percent' => ['nullable', 'numeric', 'min:0'],
            'foundations.*.description' => ['nullable', 'string', 'max:255'],
            'floors' => ['nullable', 'array'],
            'floors.*.name' => ['nullable', 'string', 'max:150'],
            'floors.*.value' => ['nullable', 'numeric', 'min:1'],
            'roofs' => ['nullable', 'array'],
            'roofs.*.name' => ['nullable', 'string', 'max:150'],
            'roofs.*.percent' => ['nullable', 'numeric', 'min:0'],
            'roofs.*.description' => ['nullable', 'string', 'max:255'],
            'yards' => ['nullable', 'array'],
            'yards.*.name' => ['nullable', 'string', 'max:150'],
            'yards.*.percent' => ['nullable', 'numeric', 'min:0'],
            'packages' => ['nullable', 'array'],
            'packages.*.name' => ['nullable', 'string', 'max:150'],
            'packages.*.price' => ['nullable', 'numeric', 'min:0'],
            'packages.*.description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
